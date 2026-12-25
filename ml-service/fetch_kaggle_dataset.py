"""
Download public Kaggle-origin Food Delivery datasets into ml-service/datasets/.

Usage:
    python ml-service/fetch_kaggle_dataset.py

You can also manually drop any Kaggle Food Delivery CSV (e.g. Zomato/Swiggy train.csv)
into ml-service/datasets/ and trigger `php artisan ml:sync --sync`.
"""

from __future__ import annotations

from pathlib import Path

import httpx

DATASET_DIR = Path(__file__).parent / "datasets"

SOURCES: list[tuple[str, str]] = [
    (
        "kaggle_food_delivery_times.csv",
        "https://huggingface.co/datasets/Ebrahimalamre/food-delivery-dataset/resolve/main/Food_Delivery_Times.csv",
    ),
    (
        "kaggle_zomato_delivery.csv",
        "https://huggingface.co/datasets/allenborochin/zomato_delivery_EDA/resolve/main/zomato_cleaned.csv",
    ),
]


def main() -> None:
    DATASET_DIR.mkdir(parents=True, exist_ok=True)
    for filename, url in SOURCES:
        target = DATASET_DIR / filename
        print(f"Downloading {filename} ...")
        with httpx.Client(follow_redirects=True, timeout=30.0) as client:
            resp = client.get(url)
            resp.raise_for_status()
            target.write_bytes(resp.content)
        row_count = max(0, len(target.read_text(encoding="utf-8", errors="ignore").splitlines()) - 1)
        print(f"  Saved {target.name} ({row_count:,} rows, {target.stat().st_size / 1024:.1f} KB)")


if __name__ == "__main__":
    main()
