<p align="center">
  <img src="public/images/brand/favicon.png" alt="TaniKita Logo" width="72" height="72" />
</p>

<h1 align="center">TaniKita</h1>

<p align="center">
  <strong>Open-source omnichannel e-grocery platform, multi-branch OMS, and applied ML logistics engine.</strong>
</p>

<p align="center">
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" /></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3+" /></a>
  <a href="https://fastapi.tiangolo.com"><img src="https://img.shields.io/badge/FastAPI-ML%20Service-009688?style=flat-square&logo=fastapi&logoColor=white" alt="FastAPI" /></a>
  <a href="https://scikit-learn.org"><img src="https://img.shields.io/badge/scikit--learn-1.7-F7931E?style=flat-square&logo=scikitlearn&logoColor=white" alt="scikit-learn" /></a>
  <a href="https://www.postgresql.org"><img src="https://img.shields.io/badge/PostgreSQL-16-4169E1?style=flat-square&logo=postgresql&logoColor=white" alt="PostgreSQL 16" /></a>
  <a href="https://tailwindcss.com"><img src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4" /></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1B6B42?style=flat-square" alt="MIT License" /></a>
</p>

<p align="center">
  <a href="#features">Features</a> ·
  <a href="#architecture">Architecture</a> ·
  <a href="#tech-stack">Tech Stack</a> ·
  <a href="#applied-ml">Applied ML</a> ·
  <a href="#getting-started">Getting Started</a> ·
  <a href="#scaling-path">Scaling Path</a> ·
  <a href="#contributing">Contributing</a>
</p>

---

**TaniKita** is a full-stack reference implementation of a hyperlocal cold-chain e-grocery platform originally modeled for Banjarbakula, South Kalimantan. It brings together a 15-branch retail storefront, prepaid weekly fresh-box subscriptions (**TaniBox**), wholesale HORECA ordering (**TaniB2B**), a role-based Admin OMS, turn-by-turn map pinpoint routing, and an isolated Python ML microservice for delivery ETA prediction and hybrid product recommendations.

Built to stay easy to read, test locally without paid APIs, and extend as order volume grows.

---

## Features

### Storefront & Omnichannel Commerce
- **Multi-Branch Inventory & Pricing:** 15 active Banjarbakula branches with per-branch stock counts, branch-level price and flash-sale overrides, multi-unit product variants (`250g`, `500g`, `1kg`, `pack`), dynamic category thumbnails, and automatic nearest-branch fallback suggestions when an item is out of stock.
- **MapLibre GL Pinpoint & Road Routing:** Address autocomplete (Google Places when configured, or zero-key Photon + Nominatim fallback), draggable map pinpoint, OSRM / Google Directions road polyline, automatic delivery zone matching, and nearest-store recommendations.
- **TaniExpress Cold-Chain & 3PL Courier Engine:** Progressive distance tariffs, hyperlocal surge shield, capped free-delivery subsidy (`Rp 15.000`), cold-chain radius guardrails (`20 km` Instant / `30 km` Scheduled), Click & Collect (`PK-XXXX` pickup code), and an interactive shipping simulator (`/taniexpress`).
- **Promotions & Atomic Vouchers:** Seasonal promo campaigns (`5.5`, `11.11`), percent/fixed/shipping discount codes, courier restrictions, `lockForUpdate()` per-user & global quota enforcement, and automatic quota release on customer, admin, or webhook cancellation.

### Subscriptions & Wholesale (TaniBox + TaniB2B)
- **TaniBox Prepaid Subscriptions:** Monthly fresh-produce boxes with 4 auto-scheduled weekly deliveries, pause/resume/renewal lifecycle, and delivery sequence tracking.
- **TaniB2B HORECA Portal:** Partner onboarding, approval workflow, tiered wholesale discounts, MOQ validation, tracked RFQ quotes, credit limit enforcement, and NET 7 / 14 / 30 invoicing.

### Payments & Operations (Admin OMS)
- **Midtrans Snap & Invoicing:** QRIS, GoPay, ShopeePay, and Virtual Accounts with balanced voucher line-items, SHA-512 webhook verification, late-settlement logging, and Rp 500.000 COD cap.
- **Deadlock-Safe Stock Ledger:** Ordered `lockForUpdate()` inventory deduction/restoration with full audit trail (`stock_movements`).
- **Invite-Only RBAC OMS (`/admin`):** 4 scoped roles (`Super Admin`, `Store Manager`, `Warehouse Staff`, `B2B Manager`) with strict branch isolation across orders, inventory, master data, promos, TaniBox, B2B, customers, team invitations, and payment settings.

---

## Architecture

TaniKita enforces a strict **Single Source of Truth (SSOT)** boundary between commerce business rules and ML inference:

```mermaid
flowchart LR
    UI["Storefront, Checkout & OMS<br/>(Blade + Alpine.js + MapLibre GL)"] --> APP["Laravel 13 Backend<br/>(FulfillmentService = Pricing & Copy SSOT)"]
    APP -->|"POST /v1/eta/predict"| ML["FastAPI ML Service<br/>(Stateless Inference + Open-Meteo)"]
    ML -->|"eta_p10 / p50 / p90,<br/>delay_multiplier"| APP
    APP -->|"POST /v1/recommendations"| ML
    ML -->|"ranked product_id,<br/>score, signal"| APP
    APP -.->|"Deterministic Fallback<br/>(OSRM + heuristic signals)"| APP
    DB[("PostgreSQL 16<br/>actual_delivery_minutes<br/>chronological baskets")] -->|"Queue Worker + Weekly Schedule<br/>(Verified completed orders only)"| ML
```

- **Laravel (`app/Services/`)** owns all pricing rules, courier catalogs, subsidy caps, radius guardrails, payment verification, and user-facing copy.
- **FastAPI (`ml-service/`)** owns strictly data transforms, offline evaluation, atomic `.joblib` persistence, and stateless inference.
- **Graceful Degradation:** If `ml-service` is disabled, offline, or slower than the `1.5s` timeout budget, checkout and recommendations degrade transparently to deterministic local fallback signals without blocking orders.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend & OMS** | PHP 8.3+, Laravel 13, Eloquent ORM, Database Queues & Scheduler |
| **Frontend** | Blade, Tailwind CSS 4, Alpine.js 3, Vite 8, Lucide Icons |
| **Maps & Routing** | MapLibre GL, OpenFreeMap tiles, OSRM / Google Directions, Photon & Nominatim / Google Places |
| **Payments** | Midtrans Snap & Invoicing API (with optional offline sandbox simulation for demos) |
| **ML Microservice** | Python 3.11, FastAPI, scikit-learn 1.7, NumPy, Joblib, httpx, Open-Meteo |
| **Database & Infra** | PostgreSQL 16, Docker & Docker Compose (4 services: `db`, `ml-service`, `app`, `worker`) |
| **Quality & Testing** | PHPUnit 12 (`67` tests / `1,011` assertions), Python `unittest`, offline ML audit, Laravel Pint |

---

## Applied ML

Full model assumptions, safety gates, and known limitations are documented in [`ml-service/MODEL_CARD.md`](ml-service/MODEL_CARD.md).

### 1. Delivery ETA & Congestion Delay (`DeliveryEtaModel`, `v2.3.0`)
- **Model:** `HistGradientBoostingRegressor` with strict positive monotonicity (`monotonic_cst=[1, 1, 1, 1]`) across `[distance_km, rain_intensity, traffic_index, order_load_index]`.
- **Counterfactual Delay Multiplier:** Derived directly from the monotonic ETA model relative to its clear non-peak reference (no synthetic target leakage), paired with conformal `P10 / P50 / P90` intervals and Empirical Bayes local domain-shift calibration.
- **Verified Ground-Truth Loop:** Retraining (`SyncMlModelsJob`) exclusively ingests completed deliveries with verified door-to-door `actual_delivery_minutes` (never past predictions) behind a **Champion-Challenger Promotion Gate** that protects monotonicity, linear-baseline lift, and local-slice accuracy.

| Model (80/20 holdout, 39,963 public benchmark deliveries) | MAE (min) | RMSE (min) | $R^2$ | vs. Baseline |
| :--- | :---: | :---: | :---: | :---: |
| Linear Distance Baseline | `7.86` | `10.37` | `0.0992` | — |
| **Monotonic HistGradientBoosting** | **`5.87`** | **`7.80`** | **`0.4903`** | **`+25.3%` MAE** |

### 2. Hybrid Product Recommender (`ProductRecommenderModel`, `v2.3.0`)
- **Model:** Sublinear TF-IDF cosine similarity + Bayesian-smoothed item co-occurrence ($k = 3.0$ shrinkage) + cross-category grocery affinity + `new_arrival` cold-start scoring for newly added SKUs.
- **Chronological Evaluation:** Baskets are ordered chronologically (oldest → newest) so the 80/20 holdout trains on past orders and evaluates unbiased all-items leave-one-out on future orders (`HitRate@5`, `Recall@5`, `NDCG@5`, `Catalog Coverage`), surfaced via `GET /health`, `php artisan ml:status`, and `/admin/promos`.
- *Transparency note:* Seeded local baskets and delivery rows in `DatabaseSeeder` act as reproducible cold-start smoke fixtures and are superseded as real completed orders accumulate.

---

## Getting Started

### Option 1: Docker Compose (Recommended)

Runs all 4 services (`db`, `ml-service`, `app`, `worker`) with persistent storage and background queue/scheduler processing:

```bash
git clone https://github.com/mkasplanwar/TaniKita-App.git
cd TaniKita-App

cp .env.example .env
php artisan key:generate
# Set a strong random ML_SERVICE_TOKEN in .env before starting

# Recommended: download public benchmark CSVs (39,963 rows) for ML cold-start
python ml-service/fetch_kaggle_dataset.py

docker compose up --build -d
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan ml:sync --sync
```

Visit `http://localhost:8000`.

### Option 2: Local Development

**Prerequisites:** PHP 8.3+, Composer, Node.js 20+, PostgreSQL 16, Python 3.10+.

```bash
# 1. Install dependencies
composer install
npm install && npm run build
pip install -r ml-service/requirements.txt

# 2. Configure environment & storage
cp .env.example .env
php artisan key:generate
php artisan storage:link

# 3. Create PostgreSQL databases (`tanikita` and `tanikita_test`) and seed
php artisan migrate:fresh --seed

# 4. Download benchmark datasets & train initial ML artifacts
python ml-service/fetch_kaggle_dataset.py
python ml-service/train.py
python ml-service/evaluate.py

# 5. Start services (two terminals)
php artisan ml:serve        # Terminal 1: FastAPI ML service (port 8001)
php artisan serve           # Terminal 2: Laravel app (port 8000)

# 6. Sync catalog & order history to the ML service
php artisan ml:sync --sync
php artisan ml:status
```

### Environment Configuration Highlights

| Variable | Default | Purpose |
| :--- | :--- | :--- |
| `APP_DEMO_MODE` | `false` | Enables 1-click demo login cards on `/masuk` and offline payment simulation (when Midtrans keys are unset) for live portfolio showcases even with `APP_ENV=production`. |
| `ML_SERVICE_ENABLED` | `true` | Set `false` to run purely on Laravel's deterministic fallback without Python. |
| `ML_SERVICE_TOKEN` | *(empty)* | Shared bearer token (`X-ML-Token`) required for ML training/inference in production. |
| `MIDTRANS_SERVER_KEY` / `MIDTRANS_CLIENT_KEY` | *(empty)* | Enables live Midtrans Sandbox/Production Snap checkout; leave empty for local/demo mode. |
| `GOOGLE_MAPS_API_KEY` | *(empty)* | Optional. Uses free OpenFreeMap + Photon/Nominatim + OSRM routing when empty. |

---

## Demo Accounts (Seeded)

All seeded accounts share the password `password`:

| Role | Email | Capabilities |
| :--- | :--- | :--- |
| Super Admin (OMS) | `admin@tanikita.id` | Full OMS, RBAC staff invitations, master data, ML sync |
| Store Manager | `manager@tanikita.id` | Orders, branch inventory, promos, master data, TaniBox |
| Warehouse Staff | `gudang@tanikita.id` | Order fulfillment & branch stock updates |
| B2B Manager | `b2b@tanikita.id` | B2B onboarding, credit limits, and RFQ responses |
| Retail + TaniBox Customer | `nadia123@gmail.com` | Storefront checkout, vouchers, active TaniBox subscription |
| Approved B2B Partner | `kafe@tanikita.id` | Wholesale portal, NET 7 credit line, and RFQ history |

---

## Project Structure

```text
TaniKita-App/
├── app/
│   ├── Console/Commands/       # ml:serve, ml:sync, ml:status CLI entrypoints
│   ├── Enums/                  # UserRole RBAC permissions
│   ├── Http/Controllers/       # Storefront, Checkout, Geo, TaniBox, B2B & Admin/* OMS
│   ├── Jobs/                   # SyncMlModelsJob (chronological baskets + ground-truth ETA)
│   ├── Models/                 # Eloquent domain models & scopes
│   └── Services/               # FulfillmentService (SSOT), GeoRouting, Midtrans, MlServiceClient, Stock, Voucher
├── database/
│   ├── migrations/             # PostgreSQL schema migrations
│   └── seeders/                # 15 branches, 40+ SKUs, promos, vouchers, B2B & ML smoke fixtures
├── ml-service/
│   ├── app.py                  # FastAPI endpoints (/health, /v1/eta/predict, /v1/recommendations, /v1/train)
│   ├── delivery_model.py       # Monotonic HGB regressor + Champion-Challenger gate + atomic persistence
│   ├── recommender_model.py    # Hybrid TF-IDF + smoothed co-occurrence + chronological LOO evaluator
│   ├── train.py / evaluate.py  # Reproducible offline training & monotonicity verification CLI
│   ├── test_app.py             # Isolated Python unit tests
│   └── MODEL_CARD.md           # ML architecture, metrics & limitations
├── resources/views/            # Blade templates (storefront, checkout, ecosystem, admin OMS)
├── tests/                      # PHPUnit Feature & Unit test suites
├── Dockerfile                  # Multi-stage Vite + PHP 8.4 Apache image
└── docker-compose.yml          # 4-service stack (db, ml-service, app, worker)
```

---

## Testing & Quality Checks

```bash
# Laravel Feature & Unit Tests (PHPUnit)
php artisan test --compact

# Python ML Unit Tests (isolated temp dirs, never mutates production .joblib)
python -m unittest discover -s ml-service -p "test_*.py" -v

# Offline ML Monotonicity & Baseline Gate Audit
python ml-service/evaluate.py

# PHP Code Formatting (Laravel Pint)
vendor/bin/pint --dirty --format agent
```

---

## Scaling Path

TaniKita intentionally avoids premature operational complexity (Airflow, Kubeflow, Kafka, Redis Cluster) at single-region scale while keeping clean boundaries for growth:

- **Web & Cache/Sessions:** Switch `SESSION_DRIVER`, `CACHE_STORE`, and `QUEUE_CONNECTION` from `database` to `redis` and scale stateless `app` containers behind a load balancer.
- **ML Serving & Training Separation:** `ml-service/train.py` is already decoupled from request serving. Beyond ~5,000 daily orders or multi-worker `uvicorn --workers N`, run `train.py` as a scheduled batch job pushing versioned artifacts (or ONNX) to object storage (S3/GCS) while stateless inference replicas reload read-only artifacts.
- **Routing & Geocoding:** Self-host OSRM with regional Indonesia OSM extracts or plug in `GOOGLE_MAPS_API_KEY` without changing any checkout code.
- **Multi-Tenant / Multi-Region:** Branch scoping (`scopedStoreId()`) and per-store stock/pricing tables are already isolated by `store_id`, making regional expansion a configuration change rather than a schema rewrite.

---

## Contributing

Contributions, bug reports, and ideas are welcome.

1. Fork the repository and create a feature branch from `main` (`git checkout -b feat/your-feature`).
2. Keep changes focused and follow existing conventions (Laravel Pint for PHP, type hints in Python, SSOT boundary between Laravel and `ml-service/`).
3. Add or update tests covering any behavior or logic change.
4. Run all verification suites locally before opening a Pull Request:
   ```bash
   vendor/bin/pint --dirty --format agent
   php artisan test --compact
   python -m unittest discover -s ml-service -p "test_*.py" -v
   python ml-service/evaluate.py
   ```
5. Open a Pull Request describing **what changed**, **why**, and **how you verified it**.

Found a bug or want to propose a feature? Open an issue on [GitHub Issues](https://github.com/mkasplanwar/TaniKita-App/issues).

---

## License

Released under the [MIT License](LICENSE). Built by **M. Kaspul Anwar**.
