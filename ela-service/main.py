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


def compute_block_anomaly_ratio(diff_gray: np.ndarray) -> float:
    """Measure localized tampering via 8x8 block mean variance (max block / median block)."""
    h, w = diff_gray.shape
    bh = max(16, h // 8)
    bw = max(16, w // 8)
    block_means: list[float] = []
    for y in range(0, h - bh + 1, bh):
        for x in range(0, w - bw + 1, bw):
            block_means.append(float(diff_gray[y : y + bh, x : x + bw].mean()))

    if len(block_means) < 4:
        return 1.0

    arr = np.array(block_means, dtype=np.float32)
    median_val = float(np.median(arr))
    p95_val = float(np.percentile(arr, 95))
    return round(p95_val / max(0.35, median_val), 2)


def fallback_statistical_score(
    source_format: str,
    mean_diff: float,
    max_diff: int,
    high_diff_pct: float,
    block_ratio: float,
    exif: dict[str, Any],
) -> float:
    """
    Heuristic anomaly score in [0, 1] when CNN weights (.h5/.onnx) are not yet loaded.
    Combines localized block ELA variance, high-diff pixel ratio, max diff, and EXIF software flags.
    """
    score = 0.14  # baseline authentic prior

    if exif.get("suspicious_software"):
        score += 0.42

    if block_ratio >= 3.2:
        score += 0.24
    elif block_ratio >= 2.2:
        score += 0.12

    if high_diff_pct >= 18.0:
        score += 0.22
    elif high_diff_pct >= 9.0:
        score += 0.12
    elif high_diff_pct >= 4.0:
        score += 0.05

    if max_diff >= 45:
        score += 0.14
    elif max_diff >= 28:
        score += 0.07

    # Non-JPEG formats naturally show edge compression differences when re-saved as JPEG
    if source_format != "JPEG" and not exif.get("suspicious_software"):
        score -= 0.08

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
    quality: int = Form(90),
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
    block_ratio = compute_block_anomaly_ratio(diff_gray)

    ela_rgb_arr = np.clip(alpha * abs_diff, 0, 255).astype(np.uint8)

    if mode == "heatmap":
        intensity = np.clip(np.round(diff_gray * alpha), 0, 255).astype(np.uint8)
        vis_arr = apply_heatmap(intensity)
    else:
        vis_arr = ela_rgb_arr

    out_buf = io.BytesIO()
    Image.fromarray(vis_arr, mode="RGB").save(out_buf, format="PNG", optimize=True)
    ela_b64 = base64.b64encode(out_buf.getvalue()).decode("ascii")

    # Tahap 2: CNN inference (224x224 normalized) or statistical + EXIF fallback
    cnn_prob = MODEL_HOLDER.predict_ela_224(ela_rgb_arr)
    if cnn_prob is not None:
        tamper_score = cnn_prob
        model_engine = MODEL_HOLDER.engine
    else:
        tamper_score = fallback_statistical_score(
            source_format, mean_diff, max_diff, high_diff_pct, block_ratio, exif_info
        )
        model_engine = "ela_statistical_exif_fallback"

    is_manipulated = tamper_score >= 0.50
    prediction = "Terindikasi Manipulasi" if is_manipulated else "Cenderung Asli"
    confidence = tamper_score if is_manipulated else (1.0 - tamper_score)
    confidence_pct = round(float(np.clip(confidence * 100.0, 50.0, 99.5)), 1)

    if is_manipulated:
        forensic_note = (
            f"Prediksi AI/ELA: {prediction} (Confidence {confidence_pct}%). "
            f"Rasio anomali blok {block_ratio}x, Max Diff {max_diff}, Area Kontras Tinggi {high_diff_pct}%. "
            f"{exif_info['notes']}"
        )
    else:
        forensic_note = (
            f"Prediksi AI/ELA: {prediction} (Confidence {confidence_pct}%). "
            f"Distribusi kompresi relatif konsisten (Mean Diff {mean_diff}, Rasio Blok {block_ratio}x). "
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
        "block_anomaly_ratio": block_ratio,
        "exif": exif_info,
        "forensic_note": forensic_note,
        "disclaimer": DISCLAIMER,
        "processing_ms": elapsed_ms,
    }


if __name__ == "__main__":
    import uvicorn

    port = int(os.environ.get("ELA_SERVICE_PORT", "8001"))
    uvicorn.run("main:app", host="127.0.0.1", port=port, reload=False)
