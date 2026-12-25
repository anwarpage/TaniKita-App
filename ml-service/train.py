"""
Offline training entrypoint for TaniKita ML models.

Usage:
    python ml-service/train.py
    python ml-service/train.py --local-export path/to/export.json

Trains:
1. DeliveryEtaModel (Monotonic HistGradientBoostingRegressor) on cold-start public delivery datasets
   plus optional verified local ground-truth orders (`actual_delivery_minutes`).
2. ProductRecommenderModel (Hybrid TF-IDF + Smoothed Co-Occurrence) when local catalog/baskets are provided.

Writes versioned `.joblib` artifacts and `models/evaluation_report.json`.
"""

from __future__ import annotations

import argparse
import json
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

from delivery_model import DEFAULT_MODEL_DIR, DeliveryEtaModel
from recommender_model import ProductRecommenderModel


def main() -> None:
    parser = argparse.ArgumentParser(description="Train and evaluate TaniKita ML models offline.")
    parser.add_argument(
        "--local-export",
        type=Path,
        default=None,
        help="Optional JSON file with {products, baskets, delivery_records} exported from Laravel.",
    )
    parser.add_argument(
        "--model-dir",
        type=Path,
        default=DEFAULT_MODEL_DIR,
        help="Output directory for serialized models and evaluation_report.json.",
    )
    args = parser.parse_args()

    local_payload: dict[str, Any] = {}
    if args.local_export is not None and args.local_export.exists():
        local_payload = json.loads(args.local_export.read_text(encoding="utf-8"))

    eta_model = DeliveryEtaModel(model_dir=args.model_dir, auto_bootstrap=False)
    eta_report = eta_model.train(local_payload.get("delivery_records"))

    rec_model = ProductRecommenderModel(model_dir=args.model_dir)
    rec_report: dict[str, Any]
    if local_payload.get("products"):
        rec_report = rec_model.train(local_payload["products"], local_payload.get("baskets", []))
    else:
        rec_report = rec_model.metadata()

    report = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "delivery_eta_model": eta_report,
        "recommender_model": rec_report,
    }
    args.model_dir.mkdir(parents=True, exist_ok=True)
    report_path = args.model_dir / "evaluation_report.json"
    report_path.write_text(json.dumps(report, indent=2), encoding="utf-8")

    m = eta_report["metrics"]
    print("=== TaniKita Offline Training Summary ===")
    print(f"Algorithm        : {eta_report['algorithm']} (v{eta_report['schema_version']})")
    print(f"Samples          : {eta_report['samples']:,} (External: {eta_report['kaggle_samples']:,} | Local Actual: {eta_report['local_samples']:,})")
    print(f"Datasets         : {', '.join(eta_report['dataset_files'])}")
    print(f"Linear (1-feat)  : MAE={m['baseline_mae_min']} min | RMSE={m['baseline_rmse_min']} min | R2={m['baseline_r2']}")
    print(f"Linear (4-feat)  : MAE={m['baseline_4f_mae_min']} min | RMSE={m['baseline_4f_rmse_min']} min | R2={m['baseline_4f_r2']}")
    print(
        f"Monotonic GBDT   : MAE={m['eta_mae_min']} min | RMSE={m['eta_rmse_min']} min | R2={m['eta_r2']} "
        f"({m['mae_improvement_vs_4f_pct']:+.2f}% vs 4-feat linear, {m['mae_improvement_pct']:+.2f}% vs 1-feat distance)"
    )
    print(
        f"P90 Abs Error    : {m['p90_abs_error_min']} min | "
        f"Empirical P10-P90 Coverage: {m['p10_p90_empirical_coverage'] * 100:.1f}%"
    )
    if rec_report.get("products", 0) > 0:
        rm = rec_report.get("metrics", {})
        print(
            f"Recommender      : {rec_report['products']} SKUs, {rec_report['baskets']} baskets | "
            f"HitRate@5={rm.get('hit_rate_at_5', 0):.4f} (Baseline={rm.get('baseline_hit_rate_at_5', 0):.4f}) | "
            f"NDCG@5={rm.get('ndcg_at_5', 0):.4f} | Coverage={rm.get('catalog_coverage', 0):.4f}"
        )
    print(f"Report saved to  : {report_path}")


if __name__ == "__main__":
    main()
