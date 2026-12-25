# TaniKita ML Model Card

## 1. Architecture & Responsibility Split

TaniKita splits **ML inference** from **commerce rules and UI copy**:

- **`ml-service/` (Python FastAPI + scikit-learn, schema `v2.4.0`)** owns dataset ingestion, feature transforms, offline evaluation, and stateless HTTP inference:
  - `POST /v1/eta/predict`: returns ETA estimates (`eta_p10_minutes`, `eta_p50_minutes`, `eta_p90_minutes`), counterfactual `delay_multiplier`, and weather/traffic context.
  - `POST /v1/recommendations`: returns ranked `product_id`, heuristic `score`, and structured `signal` code (no UI copy).
  - `POST /v1/train`: asynchronous retraining guarded by an in-process lock, same-holdout Champion-Challenger gate, and atomic `.joblib` replacement (`os.replace`).
- **Laravel (`FulfillmentService`, `MlServiceClient`)** owns courier catalogs, progressive distance tariffs, hyperlocal surge caps, free-delivery subsidy caps (`Rp 15.000`), cold-chain radius limits (`20 km` Instant / `30 km` Scheduled), and all Indonesian UI copy.

If `ml-service` is disabled, offline, or slower than the `1.5s` timeout, Laravel falls back to deterministic local rules without blocking checkout.

---

## 2. Model A — Delivery ETA & Congestion Delay (`DeliveryEtaModel`)

- **Algorithm:** `HistGradientBoostingRegressor` with positive monotonicity constraints (`monotonic_cst=[1, 1, 1, 1]`).
- **Inputs:**
  1. `distance_km` — road distance between store and customer pinpoint (OSRM / Google Directions).
  2. `rain_intensity` — precipitation/weather-drag proxy in `[0.0, 1.0]` (from Open-Meteo during serving; mapped from categorical weather strings during benchmark training).
  3. `traffic_index` — congestion index in `[0.15, 0.98]` (from WITA hour/weekday/rain heuristic during serving; mapped from 4 traffic density levels during benchmark training).
  4. `order_load_index` — store load proxy in `[0.0, 1.0]` (`active_orders / 20` during serving; `prep_time / 30` or `multiple_deliveries / 3` during benchmark training).
- **Counterfactual Delay Multiplier:**
  Derived from the same monotonic regressor against a clear off-peak reference point:
  $$\text{delay\_multiplier} = \text{clip}\left(\frac{\hat{y}(d, r, t, l)}{\hat{y}(d, 0.0, 0.30, 0.20)},\ 1.0,\ 1.65\right)$$
- **Offline Benchmark Results (80/20 holdout on 39,963 public urban food-delivery rows):**
  Full EDA, feature ablation, hyperparameter sensitivity, and error slice analysis are in [`EXPERIMENTS.md`](EXPERIMENTS.md) and [`notebooks/delivery_eta_training_and_analysis.ipynb`](notebooks/delivery_eta_training_and_analysis.ipynb).

  | Model | MAE (min) | RMSE (min) | $R^2$ | Monotonic Gate |
  | :--- | :---: | :---: | :---: | :---: |
  | Linear Regression (`distance_km` only) | `7.863` | `10.366` | `0.0992` | PASS |
  | Linear Regression (all 4 features) | `6.546` | `8.843` | `0.3444` | PASS |
  | `HistGradientBoostingRegressor` (unconstrained) | `5.414` | `7.049` | `0.5835` | **FAIL** |
  | **`HistGradientBoostingRegressor` (`monotonic_cst=[1,1,1,1]`)** | **`5.887`** | **`7.767`** | **`0.4943`** | **PASS** |

  - Enforcing monotonicity costs `+0.473 min` MAE relative to unconstrained HGB, while still reducing MAE by **`+10.07%`** vs the 4-feature Linear baseline (`+25.13%` vs distance-only).
- **Empirical Uncertainty Intervals (`P10 / P90`):**
  Computed from held-out empirical residual quantiles (`P10 = -8.97 min`, `P90 = +9.17 min`). Measured overall coverage on the holdout set is **`80.0%`**, with heteroscedasticity across distance (`90.0%` for `<3 km` vs `70.5%` for `>15 km`).
- **Ground-Truth Feedback Loop:**
  - `Order::deliveryMilestoneAttributes()` records `actual_delivery_minutes` **strictly for `delivery_service = instant`** using a single consistent span (`dispatched_at → delivered_at`, bounded 10–180 min) across all payment methods, excluding `scheduled` orders so customer slot wait time does not pollute training labels.
  - `SyncMlModelsJob` never feeds `estimated_eta_minutes` back into training.
  - When local completed orders accumulate ($\ge 10$ local validation samples), a simple shrunk mean-residual offset (`n / (n + 10)`) adjusts city-level bias out-of-sample, and empirical `P10 / P90` quantiles switch to the local holdout slice.
- **Champion-Challenger Gate:**
  Evaluates the active champion and the new candidate on the **exact same holdout split** (`x_te, y_te` and local slice when $\ge 10$ samples), rejecting candidates that violate monotonicity, fail to beat the 4-feature linear baseline, or regress MAE by `> 5%`.

### Known Limitations (Read Honestly)
1. **Cold-start benchmark vs. Banjarmasin reality:** The 39,963 training rows come from public urban food-delivery datasets (primarily India), not real Banjarmasin grocery deliveries. Offline MAE (`5.89 min`) measures cold-start benchmark performance only; real local accuracy can only be validated once live completed orders accumulate.
2. **Train/serve feature proxy skew:** During cold-start, `traffic_index` and `order_load_index` come from discrete dataset proxies (traffic levels, prep time / multi-drop batching), whereas serving computes them from WITA rush-hour curves and live active branch orders. This skew narrows only as real local `ml_pricing_snapshot` records replace benchmark priors.
3. **Two serving paths (OSRM Hybrid vs. Pure Regression):** When Checkout supplies live OSRM road duration (`route_duration_minutes`), `predict_eta()` computes `picking_minutes + route_duration * delay_multiplier + damped_local_offset` so road-network routing drives travel time and the ML model contributes congestion scaling. The benchmark `5.89 min` MAE applies to the pure regression path, not the OSRM hybrid formula.
4. **Heteroscedastic residuals:** Fixed global residual quantiles slightly over-cover short trips (`<3 km`) and under-cover long trips (`>15 km`). Distance-binned or quantile-loss GBDT models are the natural next step once real local data is collected.
5. **Production startup safety:** Under `ML_ENV=production`, `DeliveryEtaModel` refuses to silently fall back to synthetic 500-row data if benchmark CSVs are missing (unless `ML_ALLOW_SYNTHETIC_BOOTSTRAP=true` is explicitly set). Datasets are downloaded and verified by SHA-256 checksum via `fetch_kaggle_dataset.py`.

---

## 3. Model B — Heuristic Hybrid Product Ranker (`ProductRecommenderModel`)

- **What it actually is:** A **heuristic hybrid ranker** (not a learned collaborative-filtering model) combining:
  1. **TF-IDF Cosine Similarity** (`ngram_range=(1, 2)`, sublinear TF) over category, layer, price tier, product name, and origin tokens.
  2. **Smoothed Item Co-Occurrence:** Shrinkage-smoothed lift & confidence ($k = 3.0$, minimum support threshold) over historical baskets.
  3. **Manual Cross-Category Grocery Affinity & New-SKU Fallback:** Domain-defined category pairing table for sparse baskets plus `new_arrival` cold-start scoring so newly added SKUs are not silently dropped between retrains.
  4. **Hand-tuned mode weights** for `home`, `pdp_bundle`, `pdp_similar`, and `cart`.
- **Evaluation Honesty:**
  `SyncMlModelsJob` sends baskets in chronological order (oldest → newest) for an 80/20 leave-one-out holdout check (`HitRate@5`, `NDCG@5`, `Catalog Coverage` vs Popularity Baseline). In a freshly seeded database, those 37 baskets are hand-authored fixtures in `DatabaseSeeder` — so offline ranker metrics on seed data are **smoke tests only**, not evidence of real-world conversion lift.

---

## 4. Reproducible Offline Commands

```bash
# 1. Fetch & SHA-256 verify public benchmark CSVs
python ml-service/fetch_kaggle_dataset.py

# 2. Run full EDA, 5-model comparison, ablation, error slices & execute notebook
python ml-service/experiments.py

# 3. Train serialized artifacts & run monotonicity/baseline audit
python ml-service/train.py
python ml-service/evaluate.py

# 4. Run isolated unit tests (temp dirs — never mutates production .joblib)
python -m unittest discover -s ml-service -p "test_*.py" -v
```
