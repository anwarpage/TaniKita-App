"""
Download and SHA-256 verify public urban food-delivery benchmark CSVs into ml-service/datasets/.

Attribution & Provenance:
- `kaggle_food_delivery_times.csv`: Food Delivery Times dataset (1,000 rows, public Kaggle benchmark
  mirrored on HuggingFace for credential-free reproducible downloads).
- `kaggle_zomato_delivery.csv`: Zomato Delivery Operations dataset (~39k cleaned rows, originally
  published on Kaggle for educational/research use, mirrored on HuggingFace).

Usage:
    python ml-service/fetch_kaggle_dataset.py

You can also place verified CSVs manually into ml-service/datasets/ and run `python ml-service/train.py`.
"""

from __future__ import annotations

import hashlib
from pathlib import Path

import httpx

DATASET_DIR = Path(__file__).parent / "datasets"

SOURCES: list[tuple[str, str, str]] = [
    (
        "kaggle_food_delivery_times.csv",
        "https://huggingface.co/datasets/Ebrahimalamre/food-delivery-dataset/resolve/main/Food_Delivery_Times.csv",
        "9fc2f147a79ee7edec9cc19e70c35d460df713f942b4f1ea9197ba7c2ad6a543",
    ),
    (
        "kaggle_zomato_delivery.csv",
        "https://huggingface.co/datasets/allenborochin/zomato_delivery_EDA/resolve/main/zomato_cleaned.csv",
        "a76ed049cd698b189797b180ffce60dcdad7b45b99729cd171b5562ec585eb0c",
    ),
]


def _sha256_bytes(data: bytes) -> str:
    return hashlib.sha256(data).hexdigest().lower()


def main() -> None:
    DATASET_DIR.mkdir(parents=True, exist_ok=True)
    for filename, url, expected_sha256 in SOURCES:
        target = DATASET_DIR / filename
        if target.exists() and _sha256_bytes(target.read_bytes()) == expected_sha256:
            print(f"Verified existing {target.name} (SHA-256 OK)")
            continue

        print(f"Downloading {filename} ...")
        with httpx.Client(follow_redirects=True, timeout=30.0) as client:
            resp = client.get(url)
            resp.raise_for_status()
            actual_sha256 = _sha256_bytes(resp.content)
            if actual_sha256 != expected_sha256:
                raise RuntimeError(
                    f"SHA-256 mismatch for {filename}: expected {expected_sha256}, got {actual_sha256}"
                )
            target.write_bytes(resp.content)

        row_count = max(0, len(target.read_text(encoding="utf-8", errors="ignore").splitlines()) - 1)
        print(f"  Saved {target.name} ({row_count:,} rows, {target.stat().st_size / 1024:.1f} KB, SHA-256 OK)")


if __name__ == "__main__":
    main()
