# TaniKita — Omnichannel E-Grocery, OMS & Applied ML Platform

**TaniKita** is a full-stack omnichannel fresh grocery platform built with **Laravel 13**, **Blade + Tailwind CSS 4 + Alpine.js**, **PostgreSQL**, **Midtrans**, **MapLibre GL + OSRM**, and an isolated **Python FastAPI + scikit-learn** ML inference microservice.

Designed for hyperlocal cold-chain grocery operations across Banjarbakula (South Kalimantan), TaniKita combines multi-branch retail commerce (15 branches), weekly prepaid subscription boxes (**TaniBox**), wholesale HORECA ordering (**TaniB2B**), a role-based Admin OMS, and two end-to-end applied ML pipelines: **Delivery ETA & Congestion Prediction** and **Hybrid Basket Product Recommendations**.

---

## Architecture Overview

TaniKita enforces a strict **Single Source of Truth (SSOT)** boundary between commerce rules and ML inference:

```mermaid
flowchart LR
    UI["Storefront, Checkout & OMS<br/>(Blade + Alpine + MapLibre GL)"] --> APP["Laravel 13 Backend<br/>(FulfillmentService = Pricing & Copy SSOT)"]
    APP -->|"POST /v1/eta/predict"| ML["FastAPI ML Service<br/>(Stateless Inference + Open-Meteo)"]
    ML -->|"eta_p10 / p50 / p90,<br/>delay_multiplier"| APP
    APP -->|"POST /v1/recommendations"| ML
    ML -->|"ranked product_id,<br/>score, signal"| APP
    APP -.->|"Deterministic Fallback<br/>(OSRM + heuristic signals)"| APP
    DB[("PostgreSQL<br/>actual_delivery_minutes<br/>chronological order baskets")] -->|"Queue Worker + Weekly Schedule<br/>(Verified completed orders only)"| ML
```

- **Laravel (`app/Services/FulfillmentService.php`, `app/Services/MlServiceClient.php`)** owns the courier catalog (TaniExpress cold-chain default + 3PL partners), progressive distance tariffs, hyperlocal surge shield, Rp 15.000 free-delivery subsidy cap, 20 km / 30 km cold-chain serviceability guardrails, and all user-facing Indonesian copy.
- **FastAPI (`ml-service/`)** owns strictly stateless ML inference, offline evaluation, and atomic artifact persistence. It never duplicates courier pricing or UI copy.
- **Graceful Degradation:** If the ML service is disabled, unreachable, or exceeds the 1.5s latency budget, checkout and recommendations degrade seamlessly to deterministic local fallback signals without breaking orders.

---

## Core Capabilities

### Omnichannel E-Commerce & Logistics
- **Multi-Branch Storefront & Real-Time Stock:** 15 Banjarbakula branches with per-branch stock, pricing overrides, variant units (`250g`, `500g`, `1kg`, `pack`), dynamic category thumbnails, and nearest alternative branch suggestions when out of stock.
- **MapLibre GL Pinpoint + Turn-by-Turn Routing:** Address autocomplete (Google Places or Photon/Nominatim), draggable delivery pin, OSRM/Google Directions road polyline, automatic zone matching, and nearest-store suggestion.
- **TaniBox & TaniB2B:** Monthly prepaid fresh-box subscriptions (4 scheduled weekly deliveries), plus a B2B HORECA portal with authenticated RFQ tracking, tiered wholesale pricing, credit limits, and NET 7/14/30 invoicing.
- **Payments, Vouchers & Atomic Inventory:** Midtrans Snap (QRIS, GoPay, ShopeePay, Virtual Accounts) with balanced voucher line-items, SHA-512 webhook verification, COD Rp 500.000 cap, deadlock-safe `lockForUpdate()` stock deduction/restoration, and atomic voucher quota locking & release across customer, admin, and webhook cancellations.
- **RBAC Admin OMS (`/admin`):** Invite-only internal staff onboarding with strict branch scoping across 4 roles (`Super Admin`, `Store Manager`, `Warehouse Staff`, `B2B Manager`) covering `orders`, `inventory`, `master_data`, `promos`, `tanibox`, `b2b`, `customers`, `team`, and `settings`.

### End-to-End Applied ML (`ml-service/`)
Full methodology, feature definitions, safety gates, and known limitations are documented in [ml-service/MODEL_CARD.md](ml-service/MODEL_CARD.md).

1. **Delivery ETA & Congestion Model (`DeliveryEtaModel`, v2.3.0)**
   - **Algorithm:** Strictly monotonic `HistGradientBoostingRegressor` (`monotonic_cst=[1, 1, 1, 1]`) over `[distance_km, rain_intensity, traffic_index, order_load_index]`.
   - **Counterfactual Delay Multiplier:** Computed directly from the same monotonic ETA model relative to its clear non-peak counterfactual reference (avoiding synthetic target leakage), paired with conformal `P10 / P50 / P90` intervals and Empirical Bayes local domain-shift calibration.
   - **Verified Ground-Truth Feedback Loop:** `Order` records door-to-door `actual_delivery_minutes` on completion. Retraining (`SyncMlModelsJob`) strictly ingests completed deliveries with verified actual durations (never historical `estimated_eta_minutes`) and enforces a **Champion-Challenger Promotion Gate** protecting monotonicity, linear-baseline lift, and local-slice accuracy.
   - **Offline Evaluation (80/20 holdout on 39,963 public benchmark deliveries):**
     | Model | MAE (min) | RMSE (min) | $R^2$ | Improvement vs Baseline |
     | :--- | :---: | :---: | :---: | :---: |
     | Linear Distance Baseline | `7.86` | `10.37` | `0.0992` | — |
     | **Monotonic HistGradientBoosting** | **`5.87`** | **`7.80`** | **`0.4903`** | **`+25.3%` MAE** |

2. **Hybrid Product Recommender (`ProductRecommenderModel`, v2.3.0)**
   - **Algorithm:** Sublinear TF-IDF cosine similarity + Bayesian-smoothed item co-occurrence ($k = 3.0$ shrinkage + minimum support) + cold-start cross-category grocery affinity + new-SKU cold-start scoring (`new_arrival`).
   - **Chronological Offline Evaluation:** Orders are sequenced chronologically (oldest → newest) so the 80/20 holdout trains on past baskets and evaluates all-items leave-one-out on future baskets (`HitRate@5`, `Recall@5`, `NDCG@5`, `Catalog Coverage`) against a Popularity Baseline. Metrics are surfaced in `GET /health`, `php artisan ml:status`, and Admin OMS (`/admin/promos`).
   - *Note:* Seeded local baskets and local delivery rows in `DatabaseSeeder` serve as reproducible smoke/cold-start fixtures and are replaced naturally as real completed orders accumulate.

---

## Quickstart

### Option 1: Docker Compose (Recommended — 4 Services: `db`, `ml-service`, `app`, `worker`)

```bash
cp .env.example .env
# Generate APP_KEY and set a strong internal ML_SERVICE_TOKEN in .env
php artisan key:generate
# Example: ML_SERVICE_TOKEN=replace-with-a-random-32-char-secret

# Recommended: download public cold-start benchmark CSVs (39,963 rows) before starting
python ml-service/fetch_kaggle_dataset.py

docker compose up --build -d
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan ml:sync --sync
```

Open `http://localhost:8000`.

> **Portfolio / Live Demo Mode:** When deploying as a public portfolio showcase with `APP_ENV=production` and `APP_DEBUG=false`, set `APP_DEMO_MODE=true` (with `MIDTRANS_SERVER_KEY` unset) to enable the 1-click demo login cards on `/masuk` and safe sandbox payment simulation. Leave `APP_DEMO_MODE=false` for real production traffic.

### Option 2: Local Development (PHP 8.3+ · PostgreSQL · Python 3.10+ · Node 20+)

1. **Install dependencies & configure `.env`:**
   ```bash
   composer install
   npm install && npm run build
   pip install -r ml-service/requirements.txt
   cp .env.example .env
   php artisan key:generate
   php artisan storage:link
   ```
2. **Create PostgreSQL databases** (`tanikita` and `tanikita_test` for PHPUnit) and migrate/seed:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. **Train offline ML artifacts & start both services:**
   ```bash
   python ml-service/fetch_kaggle_dataset.py   # cold-start public benchmark CSVs
   python ml-service/train.py
   python ml-service/evaluate.py

   # Terminal 1: FastAPI ML microservice
   php artisan ml:serve

   # Terminal 2: Laravel app + initial catalog/basket sync
   php artisan ml:sync --sync
   php artisan ml:status
   php artisan serve
   ```

---

## Running Tests & Verification

```bash
# Laravel Feature & Unit Tests (PHPUnit)
php artisan test --compact

# Python ML Service Unit Tests (isolated temp dir — never mutates production .joblib)
python -m unittest discover -s ml-service -p "test_*.py" -v

# Offline ML Monotonicity & Baseline Gate Audit
python ml-service/evaluate.py

# PHP Code Style (Laravel Pint)
vendor/bin/pint --dirty --format agent
```

---

## Demo Accounts (Seeded)

All seeded accounts use password `password`:

| Role | Email | Scope |
| :--- | :--- | :--- |
| Super Admin (OMS) | `admin@tanikita.id` | Full OMS, RBAC team invites, master data, ML sync |
| Manajer Cabang | `manager@tanikita.id` | Orders, inventory, promos, master data, TaniBox |
| Staf Gudang | `gudang@tanikita.id` | Fulfillment & branch stock adjustments |
| Manajer B2B | `b2b@tanikita.id` | B2B profiles, credit limits & RFQ quotes |
| Pelanggan Retail + TaniBox | `nadia123@gmail.com` | Storefront checkout, vouchers, active TaniBox |
| Mitra B2B Aktif | `kafe@tanikita.id` | B2B wholesale portal, NET 7 credit & RFQ history |
