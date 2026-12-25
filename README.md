<p align="center">
  <img src="public/images/brand/favicon.png" alt="TaniKita Logo" width="72" height="72" />
</p>

<h1 align="center">TaniKita</h1>

<p align="center">
  <strong>Open-source hyperlocal e-grocery platform, multi-branch OMS, and applied ML delivery-ETA engine.</strong>
</p>

<p align="center">
  <a href="https://github.com/anwarpage/TaniKita-App/actions/workflows/ci.yml"><img src="https://github.com/anwarpage/TaniKita-App/actions/workflows/ci.yml/badge.svg" alt="CI" /></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white" alt="Laravel 13" /></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP 8.4" /></a>
  <a href="https://fastapi.tiangolo.com"><img src="https://img.shields.io/badge/FastAPI-ML%20Service-009688?style=flat-square&logo=fastapi&logoColor=white" alt="FastAPI" /></a>
  <a href="https://scikit-learn.org"><img src="https://img.shields.io/badge/scikit--learn-1.7-F7931E?style=flat-square&logo=scikitlearn&logoColor=white" alt="scikit-learn" /></a>
  <a href="https://www.postgresql.org"><img src="https://img.shields.io/badge/PostgreSQL-16-4169E1?style=flat-square&logo=postgresql&logoColor=white" alt="PostgreSQL 16" /></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-1B6B42?style=flat-square" alt="MIT License" /></a>
</p>

<p align="center">
  <a href="#the-problem">The Problem</a> ·
  <a href="#architecture">Architecture</a> ·
  <a href="#applied-ml--experiments">Applied ML</a> ·
  <a href="#features">Features</a> ·
  <a href="#design-decisions--trade-offs">Trade-offs</a> ·
  <a href="#getting-started">Getting Started</a> ·
  <a href="#contributing">Contributing</a>
</p>

---

## The Problem

Fresh-grocery delivery in tropical Indonesian cities (modeled here on **Banjarbakula, South Kalimantan**) breaks down on three practical engineering details: **stock varies per neighborhood branch**, **heavy rain and rush-hour congestion distort delivery promises**, and **uncapped free-shipping promos destroy unit economics on long-distance orders**.

**TaniKita** is an open-source reference platform built with **Laravel 13 + PostgreSQL + MapLibre GL + FastAPI** that solves this core operational loop end-to-end — backed by multi-branch retail commerce, prepaid weekly boxes (**TaniBox**), wholesale HORECA ordering (**TaniB2B**), and a role-scoped Admin OMS.

---

## Architecture

TaniKita enforces a strict **Single Source of Truth (SSOT)** split between commerce business rules and ML inference:

```mermaid
flowchart LR
    UI["Storefront, Checkout & OMS<br/>(Blade + Alpine.js + MapLibre GL)"] --> APP["Laravel 13 Backend<br/>(FulfillmentService = Pricing & Copy SSOT)"]
    APP -->|"POST /v1/eta/predict"| ML["FastAPI ML Service<br/>(Stateless Inference + Open-Meteo)"]
    ML -->|"eta_p10 / p50 / p90,<br/>delay_multiplier"| APP
    APP -->|"POST /v1/recommendations"| ML
    ML -->|"ranked product_id,<br/>score, signal"| APP
    APP -.->|"Deterministic Fallback<br/>(OSRM + heuristic signals)"| APP
    DB[("PostgreSQL 16<br/>instant actual_delivery_minutes<br/>chronological baskets")] -->|"Queue Worker + Weekly Schedule<br/>(Verified completed instant orders only)"| ML
```

- **Laravel (`app/Services/`)** owns pricing tariffs, courier catalogs, Rp 15.000 free-delivery subsidy caps, cold-chain radius guardrails (`20 km` Instant / `30 km` Scheduled), payment verification, and all Indonesian UI copy.
- **FastAPI (`ml-service/`)** owns strictly stateless inference, offline training/evaluation, and atomic `.joblib` persistence.
- **Graceful Degradation:** If `ml-service` is disabled, offline, or slower than the `1.5s` timeout budget, checkout and recommendations degrade transparently to local deterministic fallbacks without blocking orders.

---

## Applied ML & Experiments

All experiments, EDA, feature ablation, error slices, and known limitations are reproducible and documented openly:
- **Executed Jupyter Notebook:** [`ml-service/notebooks/delivery_eta_training_and_analysis.ipynb`](ml-service/notebooks/delivery_eta_training_and_analysis.ipynb)
- **Offline Experiment Report:** [`ml-service/EXPERIMENTS.md`](ml-service/EXPERIMENTS.md)
- **Model Card & Limitations:** [`ml-service/MODEL_CARD.md`](ml-service/MODEL_CARD.md)

### 1. Delivery ETA & Congestion Delay (`DeliveryEtaModel`, `v2.4.0`)
Trained on **39,963 verified public urban food-delivery benchmark rows** (SHA-256 verified in [`fetch_kaggle_dataset.py`](ml-service/fetch_kaggle_dataset.py)) as a cold-start prior, with a feedback loop that ingests **only completed `instant` deliveries** measured consistently from `dispatched_at → delivered_at`.

| Model (Identical 80/20 Public Benchmark Holdout) | MAE (min) | RMSE (min) | $R^2$ | Monotonic Gate |
| :--- | :---: | :---: | :---: | :---: |
| Linear Regression (`distance_km` only) | `7.863` | `10.366` | `0.0992` | PASS |
| Linear Regression (all 4 features) | `6.546` | `8.843` | `0.3444` | PASS |
| `HistGradientBoostingRegressor` (unconstrained) | `5.414` | `7.049` | `0.5835` | **FAIL** |
| **`HistGradientBoostingRegressor` (`monotonic_cst=[1,1,1,1]`)** | **`5.887`** | **`7.767`** | **`0.4943`** | **PASS** |

- **Fair lift vs. 4-feature Linear Baseline:** **`+10.07%` MAE** (`+25.13%` vs distance-only).
- **Empirical `P10–P90` interval coverage:** **`80.0%`** overall on holdout (`90.0%` under 3 km, `70.5%` above 15 km — heteroscedasticity documented in `EXPERIMENTS.md`).
- **Honest scope:** Offline metrics validate cold-start generalization on public urban delivery benchmarks (primarily India), **not** real Banjarmasin grocery deliveries yet. On the map-pinpoint Checkout path, live OSRM road duration drives transit time while the ML model supplies the counterfactual `delay_multiplier`.

### 2. Heuristic Hybrid Product Ranker (`ProductRecommenderModel`, `v2.4.0`)
Combines sublinear TF-IDF cosine similarity, shrinkage-smoothed co-occurrence ($k = 3.0$), hand-tuned cross-category grocery pairings, and `new_arrival` cold-start scoring so newly added SKUs appear immediately. We intentionally label this a **heuristic hybrid ranker** (not a learned collaborative-filtering model) and treat its seeded 37-basket holdout check strictly as an offline smoke test.

---

## Features

### Storefront, Routing & Checkout
- **15-Branch Multi-Store Catalog:** Branch-scoped stock, branch price & flash-sale overrides, multi-unit variants (`250g`, `500g`, `1kg`, `pack`), dynamic category thumbnails, and nearest-branch fallback suggestions on out-of-stock items.
- **MapLibre GL Pinpoint & Turn-by-Turn Routing:** Address autocomplete (Google Places or zero-key Photon/Nominatim), draggable map pin, OSRM/Google Directions road polyline, automatic zone matching, and nearest-store hints.
- **Progressive Shipping & Interactive Simulator (`/taniexpress`):** TaniExpress cold-chain default with hyperlocal surge shield, capped `Rp 15.000` free-delivery subsidy, Click & Collect (`PK-XXXX`), and multi-courier comparison.
  > *Disclaimer: Third-party courier options shown in the checkout and `/taniexpress` simulator (GoSend, GrabExpress, Paxel, Lalamove) use simulated comparison tariffs for demonstration and are not affiliated with those providers.*
- **Atomic Vouchers & Midtrans Payments:** Percent/fixed/shipping vouchers with locked per-user & global quotas, automatic quota release on customer/admin/webhook cancellation, balanced Midtrans Snap & Invoicing voucher line-items, SHA-512 webhook verification, and Rp 500.000 COD cap.

### Subscriptions, B2B & Admin OMS
- **TaniBox Prepaid Subscriptions:** Monthly 4-delivery produce boxes with automatic weekly schedule generation, pause/resume, and renewal.
- **TaniB2B HORECA Portal:** Partner applications, tiered wholesale pricing, MOQ checks, tracked RFQ quotes, credit limit enforcement, and NET 7 / 14 / 30 invoices.
- **Role-Scoped Admin OMS (`/admin`):** Invite-only internal staff accounts across 4 roles (`Super Admin`, `Store Manager`, `Warehouse Staff`, `B2B Manager`) with strict branch isolation, deadlock-safe `lockForUpdate()` stock ledger, CSV export with formula-injection protection, and ML health telemetry.

---

## Design Decisions & Trade-offs

- **Paying `+0.47 min` MAE for strict monotonicity:** Unconstrained HGB achieved `5.41 min` MAE on holdout, but failed monotonicity checks (occasionally predicting shorter ETAs for longer distances or heavier rain). In checkout pricing, non-monotonic behavior breaks customer trust, so we enforce `monotonic_cst=[1, 1, 1, 1]` and gate every retrain on monotonicity.
- **Heuristic ranker instead of Matrix Factorization at 40 SKUs:** With a 40-SKU grocery catalog and sparse early baskets, neural/ALS recommenders overfit noise. TF-IDF + shrinkage-smoothed co-occurrence + explicit grocery pairings is transparent, debuggable, and fast (~2 ms inference).
- **Commerce pricing SSOT in Laravel, not Python:** Keeping tariffs, surge shields, and Indonesian UI copy exclusively in Laravel means Python outages never corrupt pricing math or produce mismatched fallback copy.
- **Database queues & single-worker FastAPI over Kafka/Airflow:** At single-region scale, PostgreSQL-backed queues + Laravel scheduler + Docker `worker` keep local setup and debugging trivial while keeping `ml-service/train.py` decoupled for batch scaling later.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend & OMS** | PHP 8.4 (8.3+ compatible), Laravel 13, Eloquent ORM, Database Queues & Scheduler |
| **Frontend** | Blade, Tailwind CSS 4, Alpine.js 3, Vite 8, Lucide Icons |
| **Maps & Routing** | MapLibre GL, OpenFreeMap, OSRM / Google Directions, Photon & Nominatim / Google Places |
| **Payments** | Midtrans Snap & Invoicing API (with optional sandbox simulation under `APP_DEMO_MODE=true`) |
| **ML Microservice** | Python 3.11, FastAPI, scikit-learn 1.7, NumPy, Joblib, httpx, Open-Meteo |
| **Database & Infra** | PostgreSQL 16, Docker Compose (`db`, `ml-service`, `app`, `worker`), GitHub Actions CI |

---

## Getting Started

### Option 1: Docker Compose (4 Services: `db`, `ml-service`, `app`, `worker`)

```bash
git clone https://github.com/anwarpage/TaniKita-App.git
cd TaniKita-App

cp .env.example .env
php artisan key:generate
# Set a strong random ML_SERVICE_TOKEN in .env before starting

# Download & SHA-256 verify public cold-start benchmark CSVs (39,963 rows)
python ml-service/fetch_kaggle_dataset.py

docker compose up --build -d
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan ml:sync --sync
```

Open `http://localhost:8000`.

### Option 2: Local Development

**Prerequisites:** PHP 8.3+ (8.4 recommended), Composer, Node.js 20+, PostgreSQL 16, Python 3.10+.

```bash
# 1. Install dependencies & build assets
composer install
npm install && npm run build
pip install -r ml-service/requirements.txt

# 2. Configure environment & storage link
cp .env.example .env
php artisan key:generate
php artisan storage:link

# 3. Create PostgreSQL databases (`tanikita` and `tanikita_test`) and seed
php artisan migrate:fresh --seed

# 4. Download benchmark CSVs, train & audit offline ML artifacts
python ml-service/fetch_kaggle_dataset.py
python ml-service/train.py
python ml-service/evaluate.py

# 5. Start both services (two terminals)
php artisan ml:serve        # Terminal 1: FastAPI ML service (:8001)
php artisan serve           # Terminal 2: Laravel storefront & OMS (:8000)

# 6. Sync catalog & verify ML telemetry
php artisan ml:sync --sync
php artisan ml:status
```

### Key Environment Variables

| Variable | Default | Purpose |
| :--- | :--- | :--- |
| `APP_DEMO_MODE` | `false` | Enables 1-click demo login on `/masuk`, offline payment simulation (when Midtrans keys are unset), and locks team/role mutations in production demo deployments. |
| `ML_SERVICE_ENABLED` | `true` | Set `false` to run solely on Laravel's deterministic fallback without Python. |
| `ML_SERVICE_TOKEN` | *(empty)* | Shared `X-ML-Token` required for ML endpoints in production. |
| `MIDTRANS_SERVER_KEY` / `MIDTRANS_CLIENT_KEY` | *(empty)* | Enables live Midtrans Sandbox/Production Snap checkout. |
| `GOOGLE_MAPS_API_KEY` | *(empty)* | Optional. Uses free OpenFreeMap + Photon/Nominatim + OSRM when empty. |

---

## Demo Accounts (Seeded)

All seeded accounts use password `password`:

| Role | Email | Capabilities |
| :--- | :--- | :--- |
| Super Admin (OMS) | `admin@tanikita.id` | Full OMS, master data, promos, ML sync (team edits locked in public `APP_DEMO_MODE`) |
| Store Manager | `manager@tanikita.id` | Orders, branch inventory, promos, master data, TaniBox |
| Warehouse Staff | `gudang@tanikita.id` | Order fulfillment & branch stock adjustments |
| B2B Manager | `b2b@tanikita.id` | B2B onboarding, credit limits & RFQ quotes |
| Retail + TaniBox Customer | `nadia123@gmail.com` | Checkout, vouchers, MapLibre pinpoint, active TaniBox |
| Approved B2B Partner | `kafe@tanikita.id` | Wholesale portal, NET 7 credit line & RFQ tracking |

---

## Project Structure

```text
TaniKita-App/
├── .github/workflows/ci.yml    # Automated CI (PHPUnit + PostgreSQL + Pint + Vite + Python ML audit)
├── app/
│   ├── Console/Commands/       # ml:serve, ml:sync, ml:status
│   ├── Enums/                  # UserRole RBAC permissions
│   ├── Http/Controllers/       # Storefront, Checkout, Geo, TaniBox, B2B & Admin/* OMS
│   ├── Jobs/                   # SyncMlModelsJob (chronological baskets + instant ground-truth ETA)
│   ├── Models/                 # Eloquent domain models & branch scopes
│   └── Services/               # FulfillmentService (SSOT), GeoRouting, Midtrans, MlServiceClient, Stock, Voucher
├── database/                   # PostgreSQL migrations & 15-branch Banjarbakula seeder
├── ml-service/
│   ├── notebooks/              # Executed Jupyter notebook (EDA, ablation, error slices)
│   ├── EXPERIMENTS.md          # Reproducible offline experiment log
│   ├── MODEL_CARD.md           # Architecture, metrics, train/serve skew & limitations
│   ├── app.py                  # FastAPI endpoints (/health, /v1/eta/predict, /v1/recommendations, /v1/train)
│   ├── delivery_model.py       # Monotonic HGB + same-holdout Champion-Challenger gate
│   ├── recommender_model.py    # Heuristic hybrid ranker + chronological LOO smoke evaluator
│   ├── experiments.py          # Reproducible experiment & notebook runner
│   ├── train.py / evaluate.py  # Offline training & monotonicity/baseline audit
│   ├── fetch_kaggle_dataset.py # SHA-256 verified benchmark dataset downloader
│   └── test_app.py             # Isolated Python unit tests
├── resources/views/            # Blade templates (storefront, checkout, ecosystem, admin OMS)
├── tests/                      # PHPUnit Feature & Unit test suites
├── Dockerfile                  # Multi-stage Vite + PHP 8.4 Apache image
└── docker-compose.yml          # 4-service stack (db, ml-service, app, worker)
```

---

## Testing & Verification

```bash
php artisan test --compact                                    # Laravel Feature & Unit tests (PHPUnit)
python -m unittest discover -s ml-service -p "test_*.py" -v   # Isolated Python ML unit tests
python ml-service/experiments.py                              # Re-run full ML experiment suite & notebook
python ml-service/evaluate.py                                 # Offline monotonicity & 4-feat baseline audit
vendor/bin/pint --dirty --format agent                        # PHP code style check/fix
```

---

## Scaling Path

- **App & Sessions/Queues:** Switch `SESSION_DRIVER`, `CACHE_STORE`, and `QUEUE_CONNECTION` from `database` to `redis` and horizontally scale stateless `app` containers behind a load balancer.
- **ML Training vs. Serving:** Run `ml-service/train.py` in a scheduled batch container writing versioned artifacts (or ONNX) to S3/GCS while multi-worker serving pods (`uvicorn --workers N`) serve read-only inference without CPU contention.
- **Routing & Geocoding:** Self-host OSRM with regional Indonesia OSM extracts or drop in `GOOGLE_MAPS_API_KEY` with zero code changes.
- **Regional Expansion:** Inventory, pricing, delivery zones, and staff permissions are already scoped by `store_id`.

---

## Contributing

Contributions, bug reports, and ideas are welcome.

1. Fork the repository and create a branch from `main` (`git checkout -b feat/your-feature`).
2. Keep changes focused and respect the SSOT boundary between Laravel and `ml-service/`.
3. Add or update tests for behavior changes, and verify locally before opening a PR:
   ```bash
   vendor/bin/pint --dirty --format agent
   php artisan test --compact
   python -m unittest discover -s ml-service -p "test_*.py" -v
   python ml-service/evaluate.py
   ```
4. Open a Pull Request explaining **what changed**, **why**, and **how you verified it**.

Found a bug or have an idea? Open an issue on [GitHub Issues](https://github.com/anwarpage/TaniKita-App/issues).

---

## License

Released under the [MIT License](LICENSE). Built by **M. Kaspul Anwar**.
