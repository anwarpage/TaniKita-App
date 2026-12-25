# TaniKita Delivery ETA — Offline Experiment Log

Generated reproducibly via `python ml-service/experiments.py` on `2026-12-25 07:41 UTC`.
Interactive executed notebook: [`ml-service/notebooks/delivery_eta_training_and_analysis.ipynb`](notebooks/delivery_eta_training_and_analysis.ipynb).

> **Scope note:** All metrics below are measured on the 80/20 holdout of the 2 verified public urban food-delivery benchmark CSVs (`39,963` rows, India/general urban delivery). They validate feature usefulness, monotonic constraints, and cold-start generalization — **not** real Banjarmasin grocery delivery accuracy (which requires accumulating real local completed `instant` orders).

## 1. Dataset Summary (EDA)

- **Files:** kaggle_food_delivery_times.csv (999), kaggle_zomato_delivery.csv (38,964)
- **Samples:** `39,963` rows (Train: `31,970` / Holdout: `7,993`)
- **Target (`delivery_time_min`):** min `8.0`, median `26.0`, mean `27.33`, P90 `41.0`, max `141.0` min

| Feature | Min | Median | Mean | P90 | Max | Pearson $r$ with ETA |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| `distance_km` | 0.59 | 9.22 | 9.77 | 19.09 | 20.97 | `+0.312` |
| `rain_intensity` | 0.00 | 0.18 | 0.27 | 0.88 | 0.88 | `+0.028` |
| `traffic_index` | 0.25 | 0.55 | 0.59 | 0.94 | 0.94 | `+0.333` |
| `order_load_index` | 0.10 | 0.33 | 0.29 | 0.33 | 1.00 | `+0.478` |

## 2. Model Comparison (Identical 80/20 Holdout)

| Model | MAE (min) | RMSE (min) | $R^2$ | Monotonic Gate |
| :--- | :---: | :---: | :---: | :---: |
| Linear (distance only) | `7.863` | `10.366` | `0.0992` | PASS |
| Linear (4 features) | `6.546` | `8.843` | `0.3444` | PASS |
| Ridge (4 features, a=1.0) | `6.546` | `8.843` | `0.3444` | PASS |
| HGB (unconstrained) | `5.414` | `7.049` | `0.5835` | FAIL |
| HGB (monotonic [1,1,1,1]) | `5.887` | `7.767` | `0.4943` | PASS |

- **vs. 4-feature Linear Baseline:** `+10.07%` MAE reduction (`6.546` → `5.887` min)
- **vs. 1-feature Distance Baseline:** `+25.13%` MAE reduction (`7.863` → `5.887` min)
- **Cost of enforcing monotonicity vs unconstrained HGB:** `+0.473` min MAE (negligible cost while guaranteeing ETA never drops when distance/rain/traffic rises).

## 3. Feature Ablation (Monotonic HGB)

| Dropped Feature | MAE (min) | $\Delta$ MAE vs Full | $R^2$ |
| :--- | :---: | :---: | :---: |
| `- distance_km` | `6.194` | `+0.307` | `0.4299` |
| `- rain_intensity` | `6.218` | `+0.331` | `0.4450` |
| `- traffic_index` | `6.495` | `+0.608` | `0.4142` |
| `- order_load_index` | `6.789` | `+0.902` | `0.2407` |

## 4. Segmented Error Analysis & Empirical Interval Coverage

Empirical holdout residual quantiles: **P10 = `-8.97` min**, **P90 = `+9.17` min** → Overall measured coverage: **`80.0%`** (target nominal 80%).

| Distance Bucket | Holdout N | MAE (min) | P90 Abs Error (min) | Empirical P10–P90 Coverage |
| :--- | :---: | :---: | :---: | :---: |
| < 3 km | 833 | `4.70` | `9.08` | `90.0%` |
| 3 – 7 km | 1,968 | `5.06` | `10.36` | `85.6%` |
| 7 – 15 km | 3,605 | `6.01` | `12.02` | `78.8%` |
| > 15 km | 1,587 | `7.25` | `14.92` | `70.5%` |

| Weather Regime | Holdout N | MAE (min) | P90 Abs Error (min) | Empirical P10–P90 Coverage |
| :--- | :---: | :---: | :---: | :---: |
| Clear (`0.0`) | 1,361 | `6.27` | `12.20` | `78.8%` |
| Cloudy / Fog / Wind (`0.18`) | 5,236 | `5.61` | `11.35` | `81.4%` |
| Rain / Storm (`>= 0.60`) | 1,396 | `6.56` | `13.08` | `75.7%` |
