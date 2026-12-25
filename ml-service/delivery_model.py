from __future__ import annotations

import csv
import math
import os
from dataclasses import dataclass, field
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

import joblib
import numpy as np
from sklearn.ensemble import HistGradientBoostingRegressor
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error, mean_squared_error, r2_score
from sklearn.model_selection import train_test_split

DEFAULT_MODEL_DIR = Path(__file__).parent / "models"
DATASET_DIR = Path(__file__).parent / "datasets"

MODEL_SCHEMA_VERSION = "2.4.0"
ALGORITHM_NAME = "Monotonic HistGradientBoostingRegressor"

# Clear non-peak counterfactual reference point for delay_multiplier calibration
CLEAR_REF_RAIN = 0.0
CLEAR_REF_TRAFFIC = 0.30
CLEAR_REF_LOAD = 0.20


@dataclass(frozen=True)
class _EtaModelState:
    eta_model: HistGradientBoostingRegressor
    residual_p10_min: float = -6.0
    residual_p90_min: float = 8.0
    local_bias_offset_min: float = 0.0
    trained_at: str = ""
    sample_count: int = 0
    kaggle_samples: int = 0
    local_samples: int = 0
    dataset_files: tuple[str, ...] = ()
    metrics: dict[str, float] = field(default_factory=dict)
    promoted: bool = True
    gate_reason: str = "promoted"


def atomic_joblib_dump(payload: dict[str, Any], target_path: Path) -> None:
    """Persist joblib artifact atomically to prevent partial reads during concurrent serving."""
    target_path.parent.mkdir(parents=True, exist_ok=True)
    tmp_path = target_path.with_suffix(target_path.suffix + ".tmp")
    joblib.dump(payload, tmp_path)
    os.replace(tmp_path, target_path)


def compute_traffic_index(hour_wita: int, weekday: int, rain_intensity: float) -> float:
    """Calibrated congestion index (0.15 - 0.98) for Banjarbakula urban corridors."""
    is_weekend = weekday >= 5
    if 7 <= hour_wita <= 9:
        base = 0.58 if is_weekend else 0.78
    elif 12 <= hour_wita <= 13:
        base = 0.55
    elif 16 <= hour_wita <= 19:
        base = 0.68 if is_weekend else 0.85
    elif 10 <= hour_wita <= 15:
        base = 0.38
    else:
        base = 0.22

    rain_boost = 0.16 * rain_intensity * (1.15 if base >= 0.65 else 0.85)
    return round(float(min(0.98, max(0.15, base + rain_boost))), 3)


def traffic_label(index: float) -> str:
    if index >= 0.75:
        return "Padat / Macet"
    if index >= 0.48:
        return "Ramai Lancar"
    return "Lancar"


def _haversine_km(lat1: float, lon1: float, lat2: float, lon2: float) -> float:
    r = 6371.0
    d_lat = math.radians(lat2 - lat1)
    d_lon = math.radians(lon2 - lon1)
    a = (
        math.sin(d_lat / 2) ** 2
        + math.cos(math.radians(lat1)) * math.cos(math.radians(lat2)) * math.sin(d_lon / 2) ** 2
    )
    return 2.0 * r * math.asin(min(1.0, math.sqrt(max(0.0, a))))


def _map_weather_to_rain(raw: str) -> float:
    """Map categorical weather descriptions to a [0.0, 1.0] precipitation/weather-drag proxy."""
    val = str(raw or "").strip().lower()
    if any(k in val for k in ("storm", "heavy", "snow", "thunder")) and "sand" not in val:
        return 0.88
    if "rain" in val:
        return 0.60
    if any(k in val for k in ("cloud", "fog", "wind", "mist", "sand")):
        return 0.18
    return 0.0


def _map_traffic_to_index(raw: str) -> float:
    val = str(raw or "").strip().lower()
    if "jam" in val:
        return 0.94
    if "high" in val:
        return 0.78
    if "med" in val:
        return 0.55
    return 0.25


def _parse_numeric_minutes(raw: Any) -> float | None:
    text = str(raw or "").strip()
    if not text:
        return None
    parts = text.split()
    try:
        return float(parts[-1])
    except ValueError:
        return None


def _passes_monotonicity_gate(model: HistGradientBoostingRegressor) -> bool:
    """Verify candidate regressor is strictly non-decreasing along distance, rain, and traffic axes."""
    dist_grid = np.array([[d, 0.0, 0.35, 0.20] for d in [0.5, 2.0, 5.0, 10.0, 15.0, 20.0]], dtype=np.float32)
    if np.any(np.diff(model.predict(dist_grid)) < -1e-5):
        return False

    rain_grid = np.array([[6.0, r, 0.50, 0.25] for r in [0.0, 0.25, 0.5, 0.75, 1.0]], dtype=np.float32)
    if np.any(np.diff(model.predict(rain_grid)) < -1e-5):
        return False

    traffic_grid = np.array([[6.0, 0.0, t, 0.25] for t in [0.2, 0.4, 0.6, 0.8, 0.95]], dtype=np.float32)
    if np.any(np.diff(model.predict(traffic_grid)) < -1e-5):
        return False

    return True


class DeliveryEtaModel:
    """
    Pure ML Delivery ETA & Congestion Delay Model.

    Production-oriented properties:
    - Immutable `_EtaModelState` swapped atomically in memory (zero torn reads during retraining).
    - Champion-Challenger Promotion Gate: refuses to overwrite an active model if the candidate
      fails monotonicity checks, fails to beat the Linear Distance Baseline, or regresses MAE > 5%.
    - Reports separate local-slice validation MAE alongside external benchmark validation MAE.
    """

    ALGORITHM_NAME = ALGORITHM_NAME
    FEATURE_NAMES = ["distance_km", "rain_intensity", "traffic_index", "order_load_index"]

    def __init__(
        self,
        model_dir: Path | None = None,
        auto_bootstrap: bool = True,
        dataset_dir: Path | None = None,
    ) -> None:
        self.model_dir = Path(model_dir) if model_dir is not None else DEFAULT_MODEL_DIR
        self.dataset_dir = Path(dataset_dir) if dataset_dir is not None else DATASET_DIR
        self.model_path = self.model_dir / "delivery_model.joblib"
        self._state = _EtaModelState(eta_model=self._make_eta_regressor())
        if auto_bootstrap:
            self._load_or_bootstrap()

    @property
    def metrics(self) -> dict[str, float]:
        return dict(self._state.metrics)

    @property
    def sample_count(self) -> int:
        return self._state.sample_count

    @property
    def trained_at(self) -> str:
        return self._state.trained_at

    def _make_eta_regressor(self) -> HistGradientBoostingRegressor:
        return HistGradientBoostingRegressor(
            max_iter=150,
            max_depth=6,
            learning_rate=0.06,
            min_samples_leaf=20,
            l2_regularization=0.8,
            monotonic_cst=[1, 1, 1, 1],
            random_state=42,
        )

    def _features(
        self,
        distance_km: float,
        rain_intensity: float,
        traffic_index: float,
        order_load_index: float,
    ) -> list[float]:
        return [
            float(distance_km),
            float(rain_intensity),
            float(traffic_index),
            float(order_load_index),
        ]

    def _load_external_csv_datasets(self) -> tuple[list[list[float]], list[float], list[str]]:
        if not self.dataset_dir.exists():
            return [], [], []

        x_rows: list[list[float]] = []
        y_rows: list[float] = []
        loaded_files: list[str] = []

        for csv_path in sorted(self.dataset_dir.glob("*.csv")):
            file_rows = 0
            try:
                with csv_path.open("r", encoding="utf-8", errors="ignore", newline="") as f:
                    reader = csv.DictReader(f)
                    if not reader.fieldnames:
                        continue
                    headers_ci = {h.strip().lower(): h for h in reader.fieldnames if h}

                    if "distance_km" in headers_ci and "delivery_time_min" in headers_ci:
                        dist_col = headers_ci["distance_km"]
                        eta_col = headers_ci["delivery_time_min"]
                        weather_col = headers_ci.get("weather")
                        traffic_col = headers_ci.get("traffic_level")
                        prep_col = headers_ci.get("preparation_time_min")

                        for row in reader:
                            try:
                                dist = float(row.get(dist_col, "") or 0)
                                eta = _parse_numeric_minutes(row.get(eta_col))
                            except ValueError:
                                continue
                            if eta is None or not (0.5 <= dist <= 25.0) or not (8.0 <= eta <= 150.0):
                                continue
                            rain = _map_weather_to_rain(row.get(weather_col, "") if weather_col else "")
                            traffic = _map_traffic_to_index(row.get(traffic_col, "") if traffic_col else "")
                            try:
                                prep = float(row.get(prep_col, 12) or 12) if prep_col else 12.0
                            except ValueError:
                                prep = 12.0
                            load = round(min(1.0, max(0.1, prep / 30.0)), 3)

                            x_rows.append(self._features(dist, rain, traffic, load))
                            y_rows.append(eta)
                            file_rows += 1

                    elif (
                        "time_taken (min)" in headers_ci or "time_taken(min)" in headers_ci
                    ) and "road_traffic_density" in headers_ci:
                        eta_col = headers_ci.get("time_taken (min)") or headers_ci["time_taken(min)"]
                        weather_col = headers_ci.get("weather_conditions") or headers_ci.get("weatherconditions")
                        dist_col = headers_ci.get("distance_km") or headers_ci.get("distance")
                        traffic_col = headers_ci["road_traffic_density"]
                        mult_col = headers_ci.get("multiple_deliveries")
                        fest_col = headers_ci.get("festival")

                        for row in reader:
                            eta = _parse_numeric_minutes(row.get(eta_col))
                            if eta is None or not (8.0 <= eta <= 120.0):
                                continue

                            dist: float | None = None
                            if dist_col and row.get(dist_col):
                                try:
                                    dist = float(row[dist_col])
                                except ValueError:
                                    dist = None
                            elif (
                                "restaurant_latitude" in headers_ci
                                and "delivery_location_latitude" in headers_ci
                            ):
                                try:
                                    dist = _haversine_km(
                                        float(row[headers_ci["restaurant_latitude"]]),
                                        float(row[headers_ci["restaurant_longitude"]]),
                                        float(row[headers_ci["delivery_location_latitude"]]),
                                        float(row[headers_ci["delivery_location_longitude"]]),
                                    )
                                except (ValueError, TypeError):
                                    dist = None

                            if dist is None or not (0.5 <= dist <= 25.0):
                                continue

                            rain = _map_weather_to_rain(row.get(weather_col, "") if weather_col else "")
                            traffic = _map_traffic_to_index(row.get(traffic_col, ""))
                            try:
                                mult_del = float(row.get(mult_col, 1.0) or 1.0) if mult_col else 1.0
                            except ValueError:
                                mult_del = 1.0
                            fest = (
                                str(row.get(fest_col, "No")).strip().lower() == "yes"
                                if fest_col
                                else False
                            )
                            load = round(min(1.0, max(0.1, (mult_del / 3.0) + (0.15 if fest else 0.0))), 3)

                            x_rows.append(self._features(dist, rain, traffic, load))
                            y_rows.append(eta)
                            file_rows += 1
            except Exception:
                continue

            if file_rows > 0:
                loaded_files.append(f"{csv_path.name} ({file_rows:,})")

        return x_rows, y_rows, loaded_files

    def _bootstrap_dataset(self) -> tuple[np.ndarray, np.ndarray]:
        rng = np.random.default_rng(42)
        n = 800
        distances = rng.uniform(0.5, 20.0, size=n)
        rains = rng.choice([0.0, 0.0, 0.2, 0.5, 0.85, 1.0], size=n)
        traffics = rng.uniform(0.18, 0.95, size=n)
        loads = rng.uniform(0.1, 1.0, size=n)

        xe = np.array(
            [self._features(d, r, t, l) for d, r, t, l in zip(distances, rains, traffics, loads)],
            dtype=np.float32,
        )
        # Non-linear urban congestion regimes (storm + jam thresholds) matching real delivery dynamics
        storm_jam = np.where((rains >= 0.5) & (traffics >= 0.65), 11.0 * rains * traffics, 0.0)
        load_surge = np.where(loads >= 0.65, 14.0 * (loads - 0.5), 4.0 * loads)
        delay_mult = np.clip(1.0 + 0.35 * (rains ** 1.5) + 0.40 * (traffics ** 2), 0.95, 2.2)
        noise = rng.normal(0.0, 2.0, size=n)
        ye = np.clip(12.0 + 2.2 * distances * delay_mult + storm_jam + load_surge + noise, 12.0, 145.0).astype(
            np.float32
        )
        return xe, ye

    def train(self, historical_orders: list[dict[str, Any]] | None = None) -> dict[str, Any]:
        ke, yke, loaded_files = self._load_external_csv_datasets()

        if ke:
            x_ext = np.array(ke, dtype=np.float32)
            y_ext = np.array(yke, dtype=np.float32)
            kaggle_samples = len(ke)
            dataset_files = tuple(loaded_files)
        else:
            ml_env = os.getenv("ML_ENV", "local").strip().lower()
            allow_synth = os.getenv("ML_ALLOW_SYNTHETIC_BOOTSTRAP", "false").strip().lower() in ("1", "true", "yes")
            if ml_env == "production" and not allow_synth:
                raise RuntimeError(
                    "No benchmark CSV datasets found in ml-service/datasets/ under ML_ENV=production. "
                    "Run `python ml-service/fetch_kaggle_dataset.py` before starting production, or set "
                    "ML_ALLOW_SYNTHETIC_BOOTSTRAP=true explicitly for synthetic demo mode."
                )
            x_ext, y_ext = self._bootstrap_dataset()
            kaggle_samples = 0
            dataset_files = ("bootstrap_synthetic (500)",)

        # Parse verified local ground-truth deliveries separately for domain-sliced evaluation
        local_x_list: list[list[float]] = []
        local_y_list: list[float] = []
        if historical_orders:
            for row in historical_orders:
                raw_actual = row.get("actual_delivery_minutes")
                if raw_actual is None:
                    continue
                try:
                    dist = float(row.get("distance_km", 0.0))
                    rain = float(row.get("rain_intensity", 0.0))
                    traf = float(row.get("traffic_index", 0.35))
                    load = float(row.get("store_load_index", row.get("order_load_index", 0.25)))
                    actual_min = float(raw_actual)
                except (TypeError, ValueError):
                    continue

                if 0.3 <= dist <= 30.0 and 10.0 <= actual_min <= 180.0:
                    local_x_list.append(self._features(dist, rain, traf, load))
                    local_y_list.append(actual_min)

        local_count = len(local_x_list)

        # Stratified domain split: evaluate external benchmark AND local Banjarmasin slice independently
        ext_tr, ext_te = train_test_split(np.arange(len(x_ext)), test_size=0.2, random_state=42)
        x_train_parts = [x_ext[ext_tr]]
        y_train_parts = [y_ext[ext_tr]]
        w_train_parts = [np.ones(len(ext_tr), dtype=np.float32)]

        x_local_te: np.ndarray | None = None
        y_local_te: np.ndarray | None = None
        if local_count > 0:
            x_loc = np.array(local_x_list, dtype=np.float32)
            y_loc = np.array(local_y_list, dtype=np.float32)
            if local_count >= 10:
                loc_tr, loc_te = train_test_split(np.arange(local_count), test_size=0.25, random_state=42)
                x_train_parts.append(x_loc[loc_tr])
                y_train_parts.append(y_loc[loc_tr])
                w_train_parts.append(np.full(len(loc_tr), 3.0, dtype=np.float32))
                x_local_te = x_loc[loc_te]
                y_local_te = y_loc[loc_te]
            else:
                x_train_parts.append(x_loc)
                y_train_parts.append(y_loc)
                w_train_parts.append(np.full(local_count, 3.0, dtype=np.float32))

        x_tr = np.vstack(x_train_parts)
        y_tr = np.concatenate(y_train_parts)
        w_tr = np.concatenate(w_train_parts)

        x_te = x_ext[ext_te]
        y_te = y_ext[ext_te]

        # Baseline 1: linear regression on distance_km alone (naive)
        baseline_model = LinearRegression().fit(x_tr[:, :1], y_tr, sample_weight=w_tr)
        baseline_pred = baseline_model.predict(x_te[:, :1])
        baseline_mae = float(mean_absolute_error(y_te, baseline_pred))
        baseline_rmse = float(math.sqrt(mean_squared_error(y_te, baseline_pred)))
        baseline_r2 = float(r2_score(y_te, baseline_pred))

        # Baseline 2: linear regression on all 4 features (fair feature-matched baseline)
        baseline_4f_model = LinearRegression().fit(x_tr, y_tr, sample_weight=w_tr)
        baseline_4f_pred = baseline_4f_model.predict(x_te)
        baseline_4f_mae = float(mean_absolute_error(y_te, baseline_4f_pred))
        baseline_4f_rmse = float(math.sqrt(mean_squared_error(y_te, baseline_4f_pred)))
        baseline_4f_r2 = float(r2_score(y_te, baseline_4f_pred))

        # Candidate: Monotonic HistGradientBoostingRegressor fit strictly on training split (x_te remains untouched)
        candidate_model = self._make_eta_regressor().fit(x_tr, y_tr, sample_weight=w_tr)
        pred_eta = candidate_model.predict(x_te)
        eta_mae = float(mean_absolute_error(y_te, pred_eta))
        eta_rmse = float(math.sqrt(mean_squared_error(y_te, pred_eta)))
        eta_r2 = float(r2_score(y_te, pred_eta))

        residuals = y_te - pred_eta
        residual_p10 = round(float(np.percentile(residuals, 10)), 2)
        residual_p90 = round(float(np.percentile(residuals, 90)), 2)
        p90_abs_error = float(np.percentile(np.abs(residuals), 90))
        in_interval = (y_te >= (pred_eta + residual_p10)) & (y_te <= (pred_eta + residual_p90))
        empirical_coverage = float(np.mean(in_interval))
        mae_improvement_pct = ((baseline_mae - eta_mae) / max(baseline_mae, 1e-6)) * 100.0
        mae_improvement_vs_4f_pct = ((baseline_4f_mae - eta_mae) / max(baseline_4f_mae, 1e-6)) * 100.0

        metrics: dict[str, float] = {
            "baseline_mae_min": round(baseline_mae, 2),
            "baseline_rmse_min": round(baseline_rmse, 2),
            "baseline_r2": round(baseline_r2, 4),
            "baseline_4f_mae_min": round(baseline_4f_mae, 2),
            "baseline_4f_rmse_min": round(baseline_4f_rmse, 2),
            "baseline_4f_r2": round(baseline_4f_r2, 4),
            "eta_mae_min": round(eta_mae, 2),
            "eta_rmse_min": round(eta_rmse, 2),
            "eta_r2": round(eta_r2, 4),
            "p90_abs_error_min": round(p90_abs_error, 2),
            "p10_p90_empirical_coverage": round(empirical_coverage, 4),
            "mae_improvement_pct": round(mae_improvement_pct, 2),
            "mae_improvement_vs_4f_pct": round(mae_improvement_vs_4f_pct, 2),
        }

        local_bias_offset = 0.0
        if x_local_te is not None and y_local_te is not None and len(y_local_te) > 0:
            # Simple shrunk mean-residual offset estimated on local train split (out-of-sample for x_local_te)
            x_loc_tr_only = x_train_parts[-1]
            y_loc_tr_only = y_train_parts[-1]
            raw_bias = float(np.mean(y_loc_tr_only - candidate_model.predict(x_loc_tr_only)))
            shrinkage = len(y_loc_tr_only) / (len(y_loc_tr_only) + 10.0)
            local_bias_offset = round(float(np.clip(shrinkage * raw_bias, -15.0, 45.0)), 2)

            loc_pred = candidate_model.predict(x_local_te) + local_bias_offset
            loc_base = baseline_4f_model.predict(x_local_te)
            loc_residuals = y_local_te - loc_pred
            metrics["local_val_samples"] = float(len(y_local_te))
            metrics["local_bias_offset_min"] = local_bias_offset
            metrics["local_val_mae_min"] = round(float(mean_absolute_error(y_local_te, loc_pred)), 2)
            metrics["local_baseline_mae_min"] = round(float(mean_absolute_error(y_local_te, loc_base)), 2)
            # Switch empirical residual quantiles to local slice once >= 10 held-out local orders exist
            if len(y_local_te) >= 10:
                residual_p10 = round(float(np.percentile(loc_residuals, 10)), 2)
                residual_p90 = round(float(np.percentile(loc_residuals, 90)), 2)
                loc_cov = float(np.mean((y_local_te >= (loc_pred + residual_p10)) & (y_local_te <= (loc_pred + residual_p90))))
                metrics["p10_p90_empirical_coverage"] = round(loc_cov, 4)

        # Champion-Challenger Promotion Gate: both champion and challenger evaluated strictly OUT-OF-SAMPLE
        # on the exact same untouched holdout split (x_te, y_te and local slice).
        current_state = self._state
        has_champion = current_state.sample_count > 0 and "eta_mae_min" in current_state.metrics
        gate_reason = "promoted"
        promoted = True

        if not _passes_monotonicity_gate(candidate_model):
            promoted = False
            gate_reason = "rejected: monotonicity gate failed"
        elif eta_mae >= baseline_4f_mae:
            promoted = False
            gate_reason = f"rejected: candidate MAE ({eta_mae:.2f}) did not beat 4-feature linear baseline ({baseline_4f_mae:.2f})"
        elif has_champion:
            champ_global_mae = float(mean_absolute_error(y_te, current_state.eta_model.predict(x_te)))
            if eta_mae > champ_global_mae * 1.05:
                promoted = False
                gate_reason = (
                    f"rejected: candidate MAE ({eta_mae:.2f}) regressed >5% vs champion "
                    f"({champ_global_mae:.2f}) on same holdout"
                )
            elif x_local_te is not None and y_local_te is not None and len(y_local_te) >= 10:
                champ_loc_pred = current_state.eta_model.predict(x_local_te) + current_state.local_bias_offset_min
                champ_loc_mae = float(mean_absolute_error(y_local_te, champ_loc_pred))
                if metrics["local_val_mae_min"] > champ_loc_mae * 1.05:
                    promoted = False
                    gate_reason = (
                        f"rejected: local slice MAE ({metrics['local_val_mae_min']:.2f}) regressed >5% vs champion "
                        f"({champ_loc_mae:.2f}) on same holdout"
                    )

        if not promoted and has_champion:
            # Retain champion in memory & on disk
            return {
                **self.metadata(),
                "promoted": False,
                "gate_reason": gate_reason,
                "candidate_metrics": metrics,
            }

        trained_at = datetime.now(timezone.utc).isoformat()
        new_state = _EtaModelState(
            eta_model=candidate_model,
            residual_p10_min=residual_p10,
            residual_p90_min=residual_p90,
            local_bias_offset_min=local_bias_offset,
            trained_at=trained_at,
            sample_count=int(len(x_ext) + local_count),
            kaggle_samples=kaggle_samples,
            local_samples=local_count,
            dataset_files=dataset_files,
            metrics=metrics,
            promoted=promoted,
            gate_reason=gate_reason,
        )

        # Atomic disk write first, then atomic in-memory reference swap
        atomic_joblib_dump(
            {
                "schema_version": MODEL_SCHEMA_VERSION,
                "algorithm": self.ALGORITHM_NAME,
                "feature_names": self.FEATURE_NAMES,
                "eta_model": new_state.eta_model,
                "residual_p10_min": new_state.residual_p10_min,
                "residual_p90_min": new_state.residual_p90_min,
                "local_bias_offset_min": new_state.local_bias_offset_min,
                "trained_at": new_state.trained_at,
                "sample_count": new_state.sample_count,
                "kaggle_samples": new_state.kaggle_samples,
                "local_samples": new_state.local_samples,
                "dataset_files": list(new_state.dataset_files),
                "metrics": new_state.metrics,
            },
            self.model_path,
        )
        self._state = new_state

        return self.metadata()

    def metadata(self) -> dict[str, Any]:
        s = self._state
        return {
            "schema_version": MODEL_SCHEMA_VERSION,
            "algorithm": self.ALGORITHM_NAME,
            "features": self.FEATURE_NAMES,
            "samples": s.sample_count,
            "kaggle_samples": s.kaggle_samples,
            "local_samples": s.local_samples,
            "dataset_files": list(s.dataset_files),
            "metrics": dict(s.metrics),
            "promoted": s.promoted,
            "gate_reason": s.gate_reason,
            "trained_at": s.trained_at,
        }

    def _load_or_bootstrap(self) -> None:
        if self.model_path.exists():
            try:
                saved = joblib.load(self.model_path)
                if saved.get("schema_version") == MODEL_SCHEMA_VERSION:
                    self._state = _EtaModelState(
                        eta_model=saved["eta_model"],
                        residual_p10_min=float(saved.get("residual_p10_min", -6.0)),
                        residual_p90_min=float(saved.get("residual_p90_min", 8.0)),
                        local_bias_offset_min=float(saved.get("local_bias_offset_min", 0.0)),
                        trained_at=str(saved.get("trained_at", "")),
                        sample_count=int(saved.get("sample_count", 0)),
                        kaggle_samples=int(saved.get("kaggle_samples", 0)),
                        local_samples=int(saved.get("local_samples", 0)),
                        dataset_files=tuple(saved.get("dataset_files", [])),
                        metrics=dict(saved.get("metrics", {})),
                        promoted=True,
                        gate_reason="loaded_from_artifact",
                    )
                    return
            except Exception:
                pass
        self.train()

    def predict_eta(
        self,
        *,
        distance_km: float,
        rain_intensity: float,
        traffic_index: float,
        order_load_index: float,
        basket_weight_kg: float = 2.0,
        route_duration_minutes: float | None = None,
    ) -> dict[str, Any]:
        """
        Pure ML inference reading a single immutable state snapshot (thread-safe).
        """
        state = self._state
        dist = max(0.2, float(distance_km))
        rain = min(1.0, max(0.0, float(rain_intensity)))
        traffic = min(1.0, max(0.0, float(traffic_index)))
        load = min(1.0, max(0.0, float(order_load_index)))

        clamped_dist = min(20.0, dist)
        x_cond = np.array([self._features(clamped_dist, rain, traffic, load)], dtype=np.float32)
        x_clear = np.array(
            [self._features(clamped_dist, CLEAR_REF_RAIN, CLEAR_REF_TRAFFIC, CLEAR_REF_LOAD)],
            dtype=np.float32,
        )

        ml_eta_cond = float(state.eta_model.predict(x_cond)[0])
        ml_eta_clear = float(state.eta_model.predict(x_clear)[0])

        delay_multiplier = float(np.clip(ml_eta_cond / max(10.0, ml_eta_clear), 1.0, 1.65))

        picking_minutes = 10.0 + min(12.0, max(0.0, float(basket_weight_kg)) * 0.55) + (load * 10.0)
        if route_duration_minutes is not None and route_duration_minutes > 0:
            local_calibration = float(np.clip(state.local_bias_offset_min * 0.35, -5.0, 10.0))
            eta_p50 = picking_minutes + (float(route_duration_minutes) * delay_multiplier) + local_calibration
            eta_source = "hybrid_osrm_ml"
        else:
            extra_km_eta = max(0.0, dist - 20.0) * 2.2 * delay_multiplier
            eta_p50 = ml_eta_cond + state.local_bias_offset_min + extra_km_eta
            eta_source = "ml_regression"

        eta_p50 = float(max(14.0, min(180.0, eta_p50)))
        spread_low = max(3.0, min(25.0, abs(state.residual_p10_min)))
        spread_high = max(4.0, min(30.0, max(0.0, state.residual_p90_min)))
        eta_p10 = float(max(12.0, eta_p50 - spread_low))
        eta_p90 = float(min(195.0, eta_p50 + spread_high))

        return {
            "eta_minutes": int(round(eta_p50)),
            "eta_p10_minutes": int(round(eta_p10)),
            "eta_p50_minutes": int(round(eta_p50)),
            "eta_p90_minutes": int(round(eta_p90)),
            "baseline_eta_minutes": int(round(ml_eta_clear)),
            "delay_multiplier": round(delay_multiplier, 4),
            "eta_source": eta_source,
        }
