"""
Skrip Training CNN (MobileNetV2 + Sigmoid) untuk Klasifikasi Peta ELA Bon Reimbursement
Klaimku — PT Pukka Indonusa

Struktur dataset yang diharapkan:
  dataset/
    authentic/      -> foto bon asli (JPEG/PNG/WEBP)
    manipulated/    -> foto bon hasil editan (Photoshop/Canva/splicing)

Jalankan:
  python train_cnn.py --data-dir ./dataset --epochs 15 --output ./models/ela_cnn.h5
"""

from __future__ import annotations

import argparse
import io
from pathlib import Path

import numpy as np
from PIL import Image, ImageOps


def compute_ela_224(image_path: Path, quality: int = 90, alpha: int = 18) -> np.ndarray:
    img = Image.open(image_path)
    img = ImageOps.exif_transpose(img).convert("RGB")
    buf = io.BytesIO()
    img.save(buf, format="JPEG", quality=quality)
    buf.seek(0)
    recomp = Image.open(buf).convert("RGB")

    diff = np.abs(np.asarray(img, dtype=np.int16) - np.asarray(recomp, dtype=np.int16))
    ela = np.clip(alpha * diff, 0, 255).astype(np.uint8)
    ela_224 = Image.fromarray(ela, mode="RGB").resize((224, 224), Image.Resampling.BILINEAR)
    return np.asarray(ela_224, dtype=np.float32) / 255.0


def load_dataset(data_dir: Path) -> tuple[np.ndarray, np.ndarray]:
    images: list[np.ndarray] = []
    labels: list[float] = []
    exts = {".jpg", ".jpeg", ".png", ".webp"}

    for label_val, folder_name in ((0.0, "authentic"), (1.0, "manipulated")):
        folder = data_dir / folder_name
        if not folder.is_dir():
            continue
        for file_path in folder.rglob("*"):
            if file_path.suffix.lower() not in exts:
                continue
            try:
                images.append(compute_ela_224(file_path))
                labels.append(label_val)
            except Exception as exc:
                print(f"[SKIP] {file_path}: {exc}")

    if not images:
        raise RuntimeError(f"Tidak ada gambar valid ditemukan di {data_dir}/authentic atau manipulated.")

    return np.stack(images, axis=0), np.array(labels, dtype=np.float32)


def build_mobilenet_model():
    import tensorflow as tf  # type: ignore

    base = tf.keras.applications.MobileNetV2(
        input_shape=(224, 224, 3),
        include_top=False,
        weights="imagenet",
    )
    base.trainable = False

    inputs = tf.keras.Input(shape=(224, 224, 3))
    x = base(inputs, training=False)
    x = tf.keras.layers.GlobalAveragePooling2D()(x)
    x = tf.keras.layers.Dropout(0.3)(x)
    x = tf.keras.layers.Dense(64, activation="relu")(x)
    outputs = tf.keras.layers.Dense(1, activation="sigmoid")(x)

    model = tf.keras.Model(inputs, outputs)
    model.compile(
        optimizer=tf.keras.optimizers.Adam(learning_rate=1e-4),
        loss="binary_crossentropy",
        metrics=["accuracy"],
    )
    return model


def main() -> None:
    parser = argparse.ArgumentParser(description="Train MobileNetV2 ELA classifier")
    parser.add_argument("--data-dir", type=Path, required=True)
    parser.add_argument("--epochs", type=int, default=15)
    parser.add_argument("--batch-size", type=int, default=16)
    parser.add_argument("--output", type=Path, default=Path("models/ela_cnn.h5"))
    args = parser.parse_args()

    x, y = load_dataset(args.data_dir)
    idx = np.random.permutation(len(x))
    x, y = x[idx], y[idx]

    split = max(1, int(0.8 * len(x)))
    x_train, x_val = x[:split], x[split:]
    y_train, y_val = y[:split], y[split:]

    model = build_mobilenet_model()
    model.fit(
        x_train,
        y_train,
        validation_data=(x_val, y_val) if len(x_val) > 0 else None,
        epochs=args.epochs,
        batch_size=args.batch_size,
    )

    args.output.parent.mkdir(parents=True, exist_ok=True)
    model.save(args.output)
    print(f"Model tersimpan di: {args.output}")


if __name__ == "__main__":
    main()
