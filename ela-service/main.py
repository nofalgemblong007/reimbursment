"""
Klaimku — Hybrid ELA + Deep Learning (CNN) Receipt Forensics Microservice
PT Pukka Indonusa

Tahap 1 (ELA):
  Decode universal (JPEG/JPG/PNG/WEBP) -> RGB -> Kompresi ulang JPEG (Q=90)
  -> E(x,y,c) = min(255, alpha * |I_asli - I_kompresi|) dengan alpha=15..20 -> Peta ELA

Tahap 2 (CNN / Fallback):
  Resize peta ELA 224x224, normalisasi 0-1 -> Klasifikasi CNN (MobileNetV2/Custom CNN, Sigmoid)
  -> Prediksi: "Cenderung Asli" vs "Terindikasi Manipulasi" + Confidence %
  Fallback: Jika bobot .h5/.onnx belum tersedia, gunakan analisis statistik anomali ELA + cek metadata EXIF.
"""

from __future__ import annotations

import base64
import io
import os
import time
from pathlib import Path
from typing import Any

import numpy as np
from fastapi import FastAPI, File, Form, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from PIL import ExifTags, Image, ImageOps

BASE_DIR = Path(__file__).resolve().parent
MODELS_DIR = BASE_DIR / "models"
ONNX_MODEL_PATH = MODELS_DIR / "ela_cnn.onnx"
KERAS_MODEL_PATH = MODELS_DIR / "ela_cnn.h5"

DISCLAIMER = (
    "Hasil analisis Hybrid ELA + AI merupakan alat bantu informasi pendukung untuk "
    "mendeteksi indikasi awal manipulasi citra berdasarkan perbedaan tingkat kompresi, "
    "bukan bukti mutlak. Tetap lakukan verifikasi manual terhadap nominal, tanggal, "
    "dan kelengkapan data pengajuan."
)

SUSPICIOUS_SOFTWARE_KEYWORDS = (
    "photoshop",
    "canva",
    "gimp",
    "lightroom",
    "picsart",
    "snapseed",
    "pixelmator",
    "paint.net",
    "corel",
    "illustrator",
    "figma",
    "affinity",
    "facetune",
    "remini",
    "editor",
)

app = FastAPI(
    title="Klaimku ELA + CNN Forensics Service",
    version="1.0.0",
    description="Microservice analisis keaslian bon reimbursement (ELA + Deep Learning).",
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_methods=["GET", "POST"],
    allow_headers=["*"],
)


class CnnModelHolder:
    def __init__(self) -> None:
        self.engine = "ela_statistical_exif_fallback"
        self.onnx_session = None
        self.keras_model = None
        self._load_models()

    def _load_models(self) -> None:
        if ONNX_MODEL_PATH.is_file():
            try:
                import onnxruntime as ort  # type: ignore

                self.onnx_session = ort.InferenceSession(str(ONNX_MODEL_PATH))
                self.engine = "onnx_cnn"
                return
            except Exception:
                self.onnx_session = None

        if KERAS_MODEL_PATH.is_file():
            try:
                import tensorflow as tf  # type: ignore

                self.keras_model = tf.keras.models.load_model(str(KERAS_MODEL_PATH))
                self.engine = "keras_cnn"
                return
            except Exception:
                self.keras_model = None

    def predict_ela_224(self, ela_rgb_arr: np.ndarray) -> float | None:
        """Return probability of manipulation in [0, 1] if a CNN model is loaded."""
        if self.onnx_session is None and self.keras_model is None:
            return None

        ela_img = Image.fromarray(ela_rgb_arr, mode="RGB").resize(
            (224, 224), Image.Resampling.BILINEAR
        )
        tensor = (np.asarray(ela_img, dtype=np.float32) / 255.0)[None, ...]

        if self.onnx_session is not None:
            input_name = self.onnx_session.get_inputs()[0].name
            outputs = self.onnx_session.run(None, {input_name: tensor})
            prob = float(np.ravel(outputs[0])[0])
            return float(np.clip(prob, 0.0, 1.0))

        if self.keras_model is not None:
            preds = self.keras_model.predict(tensor, verbose=0)
            prob = float(np.ravel(preds)[0])
            return float(np.clip(prob, 0.0, 1.0))

        return None


MODEL_HOLDER = CnnModelHolder()


def extract_exif_metadata(img: Image.Image) -> dict[str, Any]:
    software = ""
    camera_make = ""
    camera_model = ""
    datetime_str = ""
    has_exif = False
    suspicious_matches: list[str] = []

    try:
        exif = img.getexif()
        if exif:
            has_exif = len(exif) > 0
            tag_map = {ExifTags.TAGS.get(k, str(k)): v for k, v in exif.items()}
            software = str(tag_map.get("Software") or tag_map.get("ProcessingSoftware") or "").strip()
            camera_make = str(tag_map.get("Make") or "").strip()
            camera_model = str(tag_map.get("Model") or "").strip()
            datetime_str = str(tag_map.get("DateTimeOriginal") or tag_map.get("DateTime") or "").strip()

            sw_lower = software.lower()
            for kw in SUSPICIOUS_SOFTWARE_KEYWORDS:
                if kw in sw_lower:
                    suspicious_matches.append(kw)
    except Exception:
        pass

    # Also check PNG/WebP text info chunks for Software/Creator
    if not software and hasattr(img, "info") and isinstance(img.info, dict):
        for key in ("Software", "software", "Creator", "creator", "Comment"):
            val = img.info.get(key)
            if isinstance(val, str) and val.strip():
                software = val.strip()
                sw_lower = software.lower()
                for kw in SUSPICIOUS_SOFTWARE_KEYWORDS:
                    if kw in sw_lower and kw not in suspicious_matches:
                        suspicious_matches.append(kw)
                break

    camera = " ".join(p for p in (camera_make, camera_model) if p).strip()
    notes: list[str] = []
    if suspicious_matches:
        notes.append(f"Metadata software editor terdeteksi: {software}")
    elif camera:
        notes.append(f"Perangkat kamera tercatat: {camera}")
    elif not has_exif:
        notes.append("Metadata EXIF tidak ditemukan (umum pada gambar hasil screenshot, ekspor aplikasi, atau kompresi ulang).")

    return {
        "has_exif": has_exif,
        "software": software or None,
        "camera": camera or None,
        "datetime": datetime_str or None,
        "suspicious_software": len(suspicious_matches) > 0,
        "suspicious_keywords": suspicious_matches,
        "notes": " ".join(notes) if notes else "Metadata EXIF standar.",
    }


def apply_heatmap(gray_arr: np.ndarray) -> np.ndarray:
    """Map 0..255 intensity to forensic heatmap (black -> blue -> cyan -> yellow -> red)."""
    v = gray_arr.astype(np.int32)
    r = np.zeros_like(v)
    g = np.zeros_like(v)
    b = np.zeros_like(v)

    m1 = v < 64
    b[m1] = v[m1] * 4

    m2 = (v >= 64) & (v < 128)
    g[m2] = (v[m2] - 64) * 4
    b[m2] = 255

    m3 = (v >= 128) & (v < 192)
    t3 = v[m3] - 128
    r[m3] = t3 * 4
    g[m3] = 255
    b[m3] = 255 - (t3 * 4)

    m4 = v >= 192
    t4 = v[m4] - 192
    r[m4] = 255
    g[m4] = np.maximum(0, 255 - (t4 * 4))

    return np.stack([r, g, b], axis=-1).astype(np.uint8)


def detect_flat_box_anomaly(orig_arr: np.ndarray) -> int:
    """
    Detect unnatural solid-color / whiteout cover boxes (e.g. used to hide/replace receipt text or amounts)
    in the center ROI (12%-88% H and 12%-88% W) using 16x16 pixel blocks.
    - Blocks with mean in [15.0, 252.0] and std < 1.1 are flagged as flat painted patches.
    - On camera-like photos (median ROI block std >= 1.8), even pure whiteout patches (> 252.0, std < 0.6)
      are flagged because real camera paper always has sensor noise.
    """
    h, w = orig_arr.shape[:2]
    y_start, y_end = int(h * 0.12), int(h * 0.88)
    x_start, x_end = int(w * 0.12), int(w * 0.88)
    block_size = 16

    block_stats: list[tuple[float, float]] = []
    for y in range(y_start, y_end - block_size + 1, block_size):
        for x in range(x_start, x_end - block_size + 1, block_size):
            block = orig_arr[y : y + block_size, x : x + block_size]
            block_stats.append((float(block.mean()), float(block.std())))

    if not block_stats:
        return 0

    median_roi_std = float(np.median([s for _, s in block_stats]))
    is_noisy_camera = median_roi_std >= 1.8

    flat_blocks = 0
    for mean_val, std_val in block_stats:
        if 15.0 <= mean_val <= 252.0 and std_val < 1.1:
            flat_blocks += 1
        elif is_noisy_camera and mean_val > 252.0 and std_val < 0.6:
            flat_blocks += 1

    return flat_blocks


def compute_block_anomaly_ratio(diff_gray: np.ndarray) -> tuple[float, float]:
    """
    Patch-Based Local Anomaly on a fine 20x20 grid.
    Takes the average of the top 2 hottest blocks (top2_mean) to detect small localized edits
    (e.g., altered nominal or date) and returns (block_ratio, peak_z_score).
    """
    h, w = diff_gray.shape
    grid_rows, grid_cols = 20, 20
    block_means: list[float] = []

    for gy in range(grid_rows):
        y0 = int(gy * h / grid_rows)
        y1 = max(y0 + 1, int((gy + 1) * h / grid_rows)) if gy < grid_rows - 1 else h
        if y1 - y0 < 1:
            continue
        for gx in range(grid_cols):
            x0 = int(gx * w / grid_cols)
            x1 = max(x0 + 1, int((gx + 1) * w / grid_cols)) if gx < grid_cols - 1 else w
            if x1 - x0 < 1:
                continue
            block_means.append(float(diff_gray[y0:y1, x0:x1].mean()))

    if len(block_means) < 4:
        return 1.0, 0.0

    arr = np.array(block_means, dtype=np.float32)
    sorted_desc = np.sort(arr)[::-1]
    top2_mean = float(sorted_desc[:2].mean()) if len(sorted_desc) >= 2 else float(sorted_desc[0])
    median_val = float(np.median(arr))
    std_val = float(np.std(arr))

    block_ratio = round(top2_mean / max(0.25, median_val), 2)
    peak_z_score = round((top2_mean - median_val) / max(0.25, std_val), 2)
    return block_ratio, peak_z_score


def fallback_statistical_score(
    mean_diff: float,
    max_diff: int,
    high_diff_pct: float,
    block_ratio: float,
    peak_z_score: float,
    flat_blocks: int,
    exif: dict[str, Any],
) -> float:
    """
    Balanced Patch-Based Local Anomaly + Flat-Box + EXIF fallback score in [0, 1]
    when CNN weights (.h5/.onnx) are not yet loaded. Avoids false positives on
    normal receipt text edges & WhatsApp re-compression while catching flat-box
    coverups, editor EXIF, and severe localized splicing.
    """
    score = 0.10  # baseline authentic prior

    if exif.get("suspicious_software"):
        score += 0.48

    if flat_blocks >= 2:
        score += 0.42
    elif flat_blocks == 1:
        score += 0.25

    if block_ratio >= 7.5:
        score += 0.28
    elif block_ratio >= 4.2:
        score += 0.18
    elif block_ratio >= 2.8:
        score += 0.10

    if peak_z_score >= 4.5:
        score += 0.22
    elif peak_z_score >= 3.2:
        score += 0.13
    elif peak_z_score >= 2.2:
        score += 0.06

    if max_diff >= 60:
        score += 0.10
    elif max_diff >= 28:
        score += 0.05

    if high_diff_pct >= 10.0:
        score += 0.10

    # Foto tanpa EXIF (WhatsApp / screenshot) yang memiliki kotak polos atau anomali lokal kuat
    if not exif.get("has_exif") and (flat_blocks >= 1 or (block_ratio >= 4.0 and peak_z_score >= 4.0)):
        score += 0.12

    return float(np.clip(score, 0.05, 0.97))


@app.get("/health")
def health() -> dict[str, Any]:
    return {
        "ok": True,
        "service": "klaimku-ela-cnn",
        "model_engine": MODEL_HOLDER.engine,
        "onnx_loaded": MODEL_HOLDER.onnx_session is not None,
        "keras_loaded": MODEL_HOLDER.keras_model is not None,
    }


@app.post("/analyze")
async def analyze_receipt(
    file: UploadFile = File(...),
    quality: int = Form(85),
    alpha: int = Form(18),
    mode: str = Form("rgb"),
    max_dimension: int = Form(1600),
) -> dict[str, Any]:
    started = time.perf_counter()

    quality = max(50, min(98, int(quality)))
    alpha = max(5, min(50, int(alpha)))
    mode = mode if mode in ("rgb", "heatmap") else "rgb"
    max_dimension = max(400, min(2400, int(max_dimension)))

    raw_bytes = await file.read()
    if not raw_bytes:
        raise HTTPException(status_code=422, detail="File gambar kosong atau tidak dapat dibaca.")

    try:
        orig_pil = Image.open(io.BytesIO(raw_bytes))
        source_format = (orig_pil.format or "UNKNOWN").upper()
        exif_info = extract_exif_metadata(orig_pil)
        orig_pil = ImageOps.exif_transpose(orig_pil)
    except Exception as exc:
        raise HTTPException(status_code=422, detail=f"Format gambar tidak valid: {exc}") from exc

    # Universal decode to RGB (flatten alpha onto white background)
    if orig_pil.mode in ("RGBA", "LA") or (orig_pil.mode == "P" and "transparency" in orig_pil.info):
        rgba = orig_pil.convert("RGBA")
        bg = Image.new("RGB", rgba.size, (255, 255, 255))
        bg.paste(rgba, mask=rgba.split()[3])
        rgb_img = bg
    else:
        rgb_img = orig_pil.convert("RGB")

    w, h = rgb_img.size
    if max(w, h) > max_dimension:
        ratio = max_dimension / float(max(w, h))
        rgb_img = rgb_img.resize(
            (max(1, int(round(w * ratio))), max(1, int(round(h * ratio)))),
            Image.Resampling.BILINEAR,
        )
        w, h = rgb_img.size

    # Tahap 1: Re-compress to JPEG (default Q=90) and compute E(x,y,c) = min(255, alpha * |I_asli - I_kompresi|)
    buf_recomp = io.BytesIO()
    rgb_img.save(buf_recomp, format="JPEG", quality=quality)
    buf_recomp.seek(0)
    recomp_img = Image.open(buf_recomp).convert("RGB")

    orig_arr = np.asarray(rgb_img, dtype=np.int16)
    recomp_arr = np.asarray(recomp_img, dtype=np.int16)
    abs_diff = np.abs(orig_arr - recomp_arr)

    diff_gray = abs_diff.mean(axis=2)
    mean_diff = round(float(diff_gray.mean()), 2)
    max_diff = int(abs_diff.max())
    high_diff_pct = round(float((diff_gray >= 6.0).mean() * 100.0), 2)
    max_to_median_ratio, peak_z_score = compute_block_anomaly_ratio(diff_gray)
    flat_blocks = detect_flat_box_anomaly(orig_arr)

    ela_rgb_arr = np.clip(alpha * abs_diff, 0, 255).astype(np.uint8)

    if mode == "heatmap":
        intensity = np.clip(np.round(diff_gray * alpha), 0, 255).astype(np.uint8)
        vis_arr = apply_heatmap(intensity)
    else:
        vis_arr = ela_rgb_arr

    out_buf = io.BytesIO()
    Image.fromarray(vis_arr, mode="RGB").save(out_buf, format="PNG", optimize=True)
    ela_b64 = base64.b64encode(out_buf.getvalue()).decode("ascii")

    # Tahap 2: CNN inference (224x224 normalized) or 20x20 patch Z-score + flat-box + EXIF fallback
    cnn_prob = MODEL_HOLDER.predict_ela_224(ela_rgb_arr)
    if cnn_prob is not None:
        tamper_score = cnn_prob
        model_engine = MODEL_HOLDER.engine
    else:
        tamper_score = fallback_statistical_score(
            mean_diff, max_diff, high_diff_pct, max_to_median_ratio, peak_z_score, flat_blocks, exif_info
        )
        model_engine = "ela_patch20_flatbox_zscore_exif_fallback"

    is_manipulated = tamper_score >= 0.50
    prediction = "Terindikasi Manipulasi" if is_manipulated else "Cenderung Asli"
    confidence = tamper_score if is_manipulated else (1.0 - tamper_score)
    confidence_pct = round(float(np.clip(confidence * 100.0, 50.0, 99.5)), 1)

    flat_box_note = (
        f" Terdeteksi {flat_blocks} area kotak polos tidak wajar (std < 1.2) yang berpotensi menutupi teks/nominal."
        if flat_blocks > 0
        else ""
    )

    if is_manipulated:
        forensic_note = (
            f"Prediksi AI/ELA: {prediction} (Confidence {confidence_pct}%). "
            f"Anomali Patch 20x20: Z-Score {peak_z_score}, Rasio {max_to_median_ratio}x, Max Diff {max_diff}, Kontras Tinggi {high_diff_pct}%, Kotak Polos: {flat_blocks}.{flat_box_note} "
            f"{exif_info['notes']}"
        )
    else:
        forensic_note = (
            f"Prediksi AI/ELA: {prediction} (Confidence {confidence_pct}%). "
            f"Distribusi kompresi relatif konsisten (Mean Diff {mean_diff}, Z-Score {peak_z_score}, Rasio {max_to_median_ratio}x, Kotak Polos: {flat_blocks}).{flat_box_note} "
            f"{exif_info['notes']}"
        )

    elapsed_ms = round((time.perf_counter() - started) * 1000.0, 1)

    return {
        "ok": True,
        "prediction": prediction,
        "is_manipulated": is_manipulated,
        "confidence_pct": confidence_pct,
        "tamper_score": round(tamper_score, 4),
        "model_engine": model_engine,
        "ela_data_uri": f"data:image/png;base64,{ela_b64}",
        "width": w,
        "height": h,
        "quality": quality,
        "alpha": alpha,
        "mode": mode,
        "source_format": source_format,
        "mean_diff": mean_diff,
        "max_diff": max_diff,
        "high_diff_pct": high_diff_pct,
        "block_anomaly_ratio": max_to_median_ratio,
        "max_to_median_ratio": max_to_median_ratio,
        "peak_z_score": peak_z_score,
        "flat_blocks": flat_blocks,
        "exif": exif_info,
        "forensic_note": forensic_note,
        "disclaimer": DISCLAIMER,
        "processing_ms": elapsed_ms,
    }


if __name__ == "__main__":
    import uvicorn

    port = int(os.environ.get("ELA_SERVICE_PORT", "8001"))
    uvicorn.run("main:app", host="127.0.0.1", port=port, reload=False)
