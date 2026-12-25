from __future__ import annotations

import os
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch

from fastapi.testclient import TestClient

from app import create_app
from delivery_model import ALGORITHM_NAME, DeliveryEtaModel, MODEL_SCHEMA_VERSION


class MlMicroserviceTest(unittest.TestCase):
    def setUp(self) -> None:
        # Isolate every test run in a temporary model & empty dataset dir so tests run in <2s
        # and never mutate production .joblib artifacts.
        self.tmp_dir = tempfile.TemporaryDirectory()
        self.model_dir = Path(self.tmp_dir.name) / "models"
        self.empty_dataset_dir = Path(self.tmp_dir.name) / "datasets"
        self.empty_dataset_dir.mkdir(parents=True, exist_ok=True)
        self.app = create_app(model_dir=self.model_dir, dataset_dir=self.empty_dataset_dir)
        self.client = TestClient(self.app)

    def tearDown(self) -> None:
        self.tmp_dir.cleanup()

    def test_health_endpoint_exposes_version_and_baseline_comparison(self) -> None:
        res = self.client.get("/health")
        self.assertEqual(res.status_code, 200)
        body = res.json()
        self.assertEqual(body["status"], "ok")
        self.assertEqual(body["version"], MODEL_SCHEMA_VERSION)
        self.assertEqual(body["delivery_model"]["algorithm"], ALGORITHM_NAME)
        self.assertGreater(body["delivery_model"]["samples"], 0)
        metrics = body["delivery_model"]["metrics"]
        self.assertIn("eta_mae_min", metrics)
        self.assertIn("baseline_mae_min", metrics)
        self.assertIn("baseline_4f_mae_min", metrics)
        self.assertIn("p10_p90_empirical_coverage", metrics)
        self.assertLess(metrics["eta_mae_min"], metrics["baseline_4f_mae_min"])
        self.assertGreaterEqual(metrics["p10_p90_empirical_coverage"], 0.65)

    def test_eta_prediction_is_monotonic_with_distance_weather_and_traffic(self) -> None:
        prev_eta = 0
        for dist in [1.0, 4.0, 10.0, 18.0, 26.0]:
            res = self.client.post(
                "/v1/eta/predict",
                json={
                    "distance_km": dist,
                    "weather_override": "clear",
                    "hour_override": 10,
                    "store_load_index": 0.2,
                },
            )
            self.assertEqual(res.status_code, 200)
            pred = res.json()["prediction"]
            self.assertGreaterEqual(pred["eta_p50_minutes"], prev_eta)
            self.assertLessEqual(pred["eta_p10_minutes"], pred["eta_p50_minutes"])
            self.assertLessEqual(pred["eta_p50_minutes"], pred["eta_p90_minutes"])
            self.assertGreaterEqual(pred["delay_multiplier"], 1.0)
            prev_eta = pred["eta_p50_minutes"]

        clear_res = self.client.post(
            "/v1/eta/predict",
            json={
                "distance_km": 6.0,
                "weather_override": "clear",
                "hour_override": 10,
                "store_load_index": 0.2,
            },
        )
        storm_res = self.client.post(
            "/v1/eta/predict",
            json={
                "distance_km": 6.0,
                "weather_override": "heavy_rain",
                "hour_override": 17,
                "store_load_index": 0.8,
            },
        )
        self.assertEqual(clear_res.status_code, 200)
        self.assertEqual(storm_res.status_code, 200)
        clear_pred = clear_res.json()["prediction"]
        storm_pred = storm_res.json()["prediction"]
        self.assertGreater(storm_pred["eta_p50_minutes"], clear_pred["eta_p50_minutes"])
        self.assertGreater(storm_pred["delay_multiplier"], clear_pred["delay_multiplier"])

    def test_async_training_and_hybrid_recommendations_with_cold_start_new_sku(self) -> None:
        train_res = self.client.post(
            "/v1/train",
            json={
                "products": [
                    {"id": 1, "name": "Tomat Merah Segar", "category_slug": "sayuran", "layer": "fresh", "price": 14500, "origin": "Pelaihari"},
                    {"id": 2, "name": "Wortel Brastagi", "category_slug": "sayuran", "layer": "fresh", "price": 13500, "origin": "Brastagi"},
                    {"id": 3, "name": "Daging Sapi Tenderloin", "category_slug": "daging-unggas", "layer": "fresh", "price": 76000, "origin": "Chilled"},
                    {"id": 4, "name": "Ultra Milk Full Cream", "category_slug": "susu-olahan", "layer": "daily_needs", "price": 21000, "origin": "Ultrajaya"},
                    {"id": 5, "name": "Bawang Merah Brebes", "category_slug": "bumbu-rempah", "layer": "fresh", "price": 18000, "origin": "Brebes"},
                ],
                "baskets": [
                    [1, 2, 3],
                    [1, 2, 5],
                    [1, 2, 3],
                    [4, 2],
                    [1, 2, 5],
                    [1, 3, 5],
                ],
                "delivery_records": [
                    # Record without actual_delivery_minutes must be ignored (no self-feedback loop)
                    {"distance_km": 4.0, "rain_intensity": 0.0, "traffic_index": 0.35, "store_load_index": 0.2, "eta_minutes": 35},
                    # Record with verified actual_delivery_minutes is ingested
                    {"distance_km": 4.0, "rain_intensity": 0.0, "traffic_index": 0.35, "store_load_index": 0.2, "actual_delivery_minutes": 32},
                ],
            },
        )
        self.assertEqual(train_res.status_code, 202)

        health = self.client.get("/health").json()
        self.assertEqual(health["delivery_model"]["local_samples"], 1)
        self.assertTrue(health["delivery_model"]["promoted"])
        rec_metrics = health["recommender_model"]["metrics"]
        self.assertIn("hit_rate_at_5", rec_metrics)
        self.assertIn("ndcg_at_5", rec_metrics)
        self.assertIn("catalog_coverage", rec_metrics)
        self.assertGreaterEqual(rec_metrics["eval_queries"], rec_metrics["eval_baskets"] * 2)

        # Include an unseen newly-created SKU (id=999) to verify cold-start inclusion & pure-signal output
        rec_res = self.client.post(
            "/v1/recommendations",
            json={
                "candidate_product_ids": [1, 2, 3, 4, 5, 999],
                "cart_product_ids": [1],
                "user_history_ids": [1],
                "current_product_id": 1,
                "mode": "pdp_bundle",
                "limit": 6,
            },
        )
        self.assertEqual(rec_res.status_code, 200)
        items = rec_res.json()["items"]
        ids = [item["product_id"] for item in items]
        self.assertNotIn(1, ids)
        self.assertEqual(ids[0], 2)
        self.assertIn(999, ids)
        new_sku = next(item for item in items if item["product_id"] == 999)
        self.assertEqual(new_sku["signal"], "new_arrival")
        # Pure ML contract: no Indonesian UI copy leaked from Python
        self.assertNotIn("reason", items[0])

    def test_champion_challenger_gate_rejects_local_slice_regression(self) -> None:
        model = DeliveryEtaModel(model_dir=self.model_dir / "gate", dataset_dir=self.empty_dataset_dir)

        # 1. Establish a clean local champion with 44 consistent local orders (11 held-out local val samples)
        clean_local = [
            {
                "distance_km": round(1.5 + (i % 10) * 1.1, 2),
                "rain_intensity": 0.0 if i % 2 == 0 else 0.5,
                "traffic_index": 0.35 if i % 2 == 0 else 0.7,
                "store_load_index": 0.25,
                "actual_delivery_minutes": round(15.0 + (1.5 + (i % 10) * 1.1) * 2.5 + (4.0 if i % 2 else 0.0)),
            }
            for i in range(44)
        ]
        champ_report = model.train(clean_local)
        self.assertTrue(champ_report["promoted"])
        self.assertGreaterEqual(champ_report["metrics"]["local_val_samples"], 10.0)
        champ_local_mae = champ_report["metrics"]["local_val_mae_min"]

        # 2. Challenger trained on wildly corrupted local labels must be rejected by the local-slice gate
        corrupted_local = [
            {
                **row,
                "actual_delivery_minutes": 175 if idx % 2 == 0 else 12,
            }
            for idx, row in enumerate(clean_local)
        ]
        challenger_report = model.train(corrupted_local)
        self.assertFalse(challenger_report["promoted"])
        self.assertIn("rejected", challenger_report["gate_reason"])
        # Active champion metrics remain intact
        self.assertEqual(model.metrics["local_val_mae_min"], champ_local_mae)

    def test_production_refuses_silent_synthetic_bootstrap_without_datasets(self) -> None:
        with patch.dict(os.environ, {"ML_ENV": "production", "ML_ALLOW_SYNTHETIC_BOOTSTRAP": "false"}):
            with self.assertRaises(RuntimeError):
                DeliveryEtaModel(model_dir=self.model_dir / "prod_fail", dataset_dir=self.empty_dataset_dir)

    def test_internal_token_enforcement(self) -> None:
        with patch.dict(os.environ, {"ML_SERVICE_TOKEN": "super-secret-token", "ML_ENV": "production"}):
            unauth = self.client.post("/v1/eta/predict", json={"distance_km": 3.0})
            self.assertEqual(unauth.status_code, 401)

            auth = self.client.post(
                "/v1/eta/predict",
                headers={"X-ML-Token": "super-secret-token"},
                json={"distance_km": 3.0, "weather_override": "clear", "hour_override": 10},
            )
            self.assertEqual(auth.status_code, 200)


if __name__ == "__main__":
    unittest.main()
