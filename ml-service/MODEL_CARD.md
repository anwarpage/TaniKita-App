# TaniKita ML Model Card

## 1. Architecture & Separation of Concerns

TaniKita separates **ML inference** from **commerce pricing & UI copy**:

- **`ml-service/` (Python FastAPI + scikit-learn, schema `v2.3.0`)** owns only data ingestion, feature transforms, offline evaluation, and stateless inference:
  - `POST /v1/eta/predict`: returns delivery ETA percentiles (`eta_p10_minutes`, `eta_p50_minutes`, `eta_p90_minutes`), counterfactual `delay_multiplier`, and weather/traffic context.
  - `POST /v1/recommendations`: returns ranked `product_id`, `score`, and structured `signal` code (no UI copy).
  - `POST /v1/train`: asynchronous model retraining protected by an in-process lock, Champion-Challenger gate, and atomic artifact replacement (`os.replace`).
- **Laravel (`FulfillmentService`, `MlServiceClient`)** is the **Single Source of Truth (SSOT)** for courier catalog, progressive distance tariffs, hyperlocal surge shield, Rp 15.000 free-delivery subsidy cap, 20 km / 30 km cold-chain radius guardrails, and all user-facing Indonesian copy.

If the ML microservice is unreachable or exceeds its 1.5s latency budget, Laravel falls back cleanly to deterministic signals (`delay_multiplier` derived from OSRM driving duration + weather/peak heuristics) without duplicating pricing formulas.

---

## 2. Model A — Delivery ETA & Congestion Delay (`DeliveryEtaModel`)

- **Algorithm:** `HistGradientBoostingRegressor` with strict positive monotonicity constraints (`monotonic_cst=[1, 1, 1, 1]`).
- **Target Definition:** Door-to-door delivery duration in minutes (store picking/packing + courier road transit), matching both public delivery benchmarks and completed local orders (`paid_at → delivered_at`, falling back to `dispatched_at → delivered_at` when payment timestamp is unavailable).
- **Features:**
  1. `distance_km` — road distance from store to customer pinpoint (OSRM / Google Directions).
  2. `rain_intensity` — normalized rainfall intensity `[0.0, 1.0]` from Open-Meteo live forecast.
  3. `traffic_index` — calibrated corridor congestion index `[0.15, 0.98]` by WITA hour, weekday, and rain.
  4. `order_load_index` — active order pressure `[0.0, 1.0]` at the fulfilling store.
- **Counterfactual Delay Multiplier:**
  Instead of training a separate regressor on a fabricated target, congestion multiplier is computed directly from the same monotonic ETA model:
  $$\text{delay\_multiplier} = \text{clip}\left(\frac{\hat{y}(d, r, t, l)}{\hat{y}(d, 0.0, 0.30, 0.20)},\ 1.0,\ 1.65\right)$$
- **Uncertainty Interval:** Conformal residual percentiles (`P10`, `P90`) calibrated on the held-out validation split, automatically switching to local held-out residuals once $\ge 10$ local validation deliveries are available.
- **Ground-Truth Feedback Loop (Zero Self-Feedback Leakage):**
  - During cold-start, the model initializes from public urban last-mile delivery benchmarks (`kaggle_zomato_delivery.csv` & `kaggle_food_delivery_times.csv`, 39,963 rows).
  - Once local TaniKita orders complete, `Order` records verified `actual_delivery_minutes` (bounded 10–180 min). `SyncMlModelsJob` **exclusively** ingests completed orders with verified `actual_delivery_minutes` (weighted `3.0x`) and never trains on past predicted `estimated_eta_minutes`.
- **Known Limitations:**
  - Public benchmark datasets originate from urban food delivery outside South Kalimantan, so their `order_load_index` proxies (prep time / multi-drop batching) are cold-start priors rather than exact Banjarmasin store picking times.
  - Initial seeded local orders (`TK-MLHIST-*` in `DatabaseSeeder`) are reproducible smoke fixtures for local/portfolio environments; in production, real completed order timestamps replace them via weekly retraining.
  - Beyond 20 km, tree predictions are extrapolated linearly using road speed (`2.2 min/km * delay_multiplier`) or blended with live OSRM driving duration when available.

---

## 3. Model B — Hybrid Product Recommender (`ProductRecommenderModel`)

- **Algorithm:** Hybrid scoring combining:
  1. **Content-Based Similarity:** Sublinear TF-IDF (`ngram_range=(1, 2)`) cosine similarity over structured category, product layer, price tier, name, and origin tokens.
  2. **Bayesian-Smoothed Co-Occurrence:** Lift + confidence with shrinkage prior ($k = 3.0$) and minimum support threshold so rare 1-off co-purchases cannot saturate to `1.0`.
  3. **Cold-Start Category Affinity & New-SKU Fallback:** Explicit domain pairing table for cross-category grocery complements when empirical co-occurrence is sparse, plus a `new_arrival` score for newly added SKUs not yet present in the latest trained vocabulary.
- **Chronological Offline Evaluation:** `SyncMlModelsJob` sequences baskets chronologically (oldest → newest). The evaluator trains co-occurrence/popularity on the earliest 80% of baskets and runs unbiased all-items leave-one-out evaluation on the latest 20% holdout baskets comparing a **Popularity Baseline** vs **Hybrid Recommender** on `HitRate@5`, `Recall@5`, `NDCG@5`, and `Catalog Coverage`.

---

## 4. Production Safety Gates & Scaling Trade-offs

- **Atomic In-Memory State Swap & Disk Persistence:** Both models hold immutable state snapshots (`_EtaModelState`, `_RecommenderState`) swapped atomically only after `os.replace()` finishes persisting the `.joblib` artifact — preventing torn reads during concurrent requests.
- **Champion-Challenger Promotion Gate:** Retraining verifies strict monotonicity across distance/rain/traffic grids, beats the Linear Distance Baseline, blocks regressions `> 5%` global MAE vs the active champion, and blocks regressions `> 5%` on the local held-out slice once $\ge 10$ local validation samples exist.
- **Domain-Sliced & Online Telemetry:** Offline evaluation tracks external benchmark validation and local Banjarmasin held-out validation separately, while Laravel tracks live online MAE (`actual_delivery_minutes` vs `estimated_eta_minutes`) across completed local orders.
- **Deliberate Pragmatism (No Over-Engineering):** At current scale (single regional city cluster), weekly scheduled retraining (`routes/console.php`) + Docker `worker` (`queue:work` + `schedule:work`) + FastAPI single-worker `BackgroundTasks` avoids operational bloat from Airflow/Kubeflow/MLflow/Feature Stores. When scaling past ~5,000 daily orders or running multi-worker `uvicorn --workers N`, `ml-service/train.py` is already decoupled to run as an independent batch container writing versioned artifacts to shared object storage while stateless serving pods hot-reload read-only artifacts.

---

## 5. Reproducible Offline Commands

```bash
# Train and write models/evaluation_report.json
python ml-service/train.py

# Verify baseline improvement & strict monotonicity invariants
python ml-service/evaluate.py

# Run isolated API & model unit tests (never mutates production .joblib files)
python -m unittest discover -s ml-service -p "test_*.py" -v
```
