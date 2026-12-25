from __future__ import annotations

import hmac
import os
import threading
import time
from collections import OrderedDict
from datetime import datetime, timedelta, timezone
from pathlib import Path
from typing import Any

import httpx
from fastapi import BackgroundTasks, Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from delivery_model import (
    DeliveryEtaModel,
    MODEL_SCHEMA_VERSION,
    compute_traffic_index,
    traffic_label,
)
from recommender_model import ProductRecommenderModel

WITA_TZ = timezone(timedelta(hours=8))
WEATHER_TTL_SECONDS = 900  # 15 minutes
WEATHER_CACHE_MAX_SIZE = 256

WEATHER_OVERRIDE_MAP: dict[str, dict[str, Any]] = {
    "clear": {"condition": "clear", "label": "Cerah", "rain_mm": 0.0, "rain_intensity": 0.0, "temperature_c": 30.0},
    "cloudy": {"condition": "cloudy", "label": "Berawan", "rain_mm": 0.0, "rain_intensity": 0.1, "temperature_c": 28.5},
    "light_rain": {"condition": "light_rain", "label": "Hujan Ringan", "rain_mm": 2.4, "rain_intensity": 0.5, "temperature_c": 26.0},
    "heavy_rain": {"condition": "heavy_rain", "label": "Hujan Deras", "rain_mm": 9.8, "rain_intensity": 0.95, "temperature_c": 24.5},
}


def verify_internal_token(x_ml_token: str | None = Header(default=None)) -> None:
    expected = os.getenv("ML_SERVICE_TOKEN", "").strip()
    if expected and (not x_ml_token or not hmac.compare_digest(x_ml_token, expected)):
        raise HTTPException(status_code=401, detail="Invalid ML token")


def verify_train_token(x_ml_token: str | None = Header(default=None)) -> None:
    expected = os.getenv("ML_SERVICE_TOKEN", "").strip()
    env = os.getenv("ML_ENV", "local").strip().lower()
    if env == "production" and not expected:
        raise HTTPException(status_code=503, detail="ML_SERVICE_TOKEN must be configured for training in production")
    verify_internal_token(x_ml_token)


class EtaPredictRequest(BaseModel):
    latitude: float = -3.3194
    longitude: float = 114.5908
    distance_km: float = Field(default=3.0, ge=0.2, le=50.0)
    route_duration_minutes: float | None = Field(default=None, ge=1.0, le=240.0)
    basket_weight_kg: float = Field(default=2.0, ge=0.1, le=200.0)
    store_load_index: float = Field(default=0.2, ge=0.0, le=1.0)
    weather_override: str | None = None
    hour_override: int | None = Field(default=None, ge=0, le=23)


class RecommendationRequest(BaseModel):
    candidate_product_ids: list[int] = Field(default_factory=list)
    cart_product_ids: list[int] = Field(default_factory=list)
    user_history_ids: list[int] = Field(default_factory=list)
    current_product_id: int | None = None
    mode: str = "home"
    limit: int = Field(default=8, ge=1, le=24)


class TrainRequest(BaseModel):
    products: list[dict[str, Any]] = Field(default_factory=list)
    baskets: list[list[int]] = Field(default_factory=list)
    delivery_records: list[dict[str, Any]] = Field(default_factory=list)


def create_app(model_dir: Path | None = None, dataset_dir: Path | None = None) -> FastAPI:
    resolved_dir = model_dir
    if resolved_dir is None:
        env_dir = os.getenv("ML_MODEL_DIR", "").strip()
        resolved_dir = Path(env_dir) if env_dir else None

    application = FastAPI(title="TaniKita ML Inference Service", version=MODEL_SCHEMA_VERSION)
    eta_model = DeliveryEtaModel(model_dir=resolved_dir, dataset_dir=dataset_dir)
    recommender_model = ProductRecommenderModel(model_dir=resolved_dir)
    weather_cache: OrderedDict[str, tuple[float, dict[str, Any]]] = OrderedDict()
    train_lock = threading.Lock()

    application.state.eta_model = eta_model
    application.state.recommender_model = recommender_model

    async def resolve_weather(lat: float, lon: float, override: str | None = None) -> dict[str, Any]:
        if override and override in WEATHER_OVERRIDE_MAP:
            return {**WEATHER_OVERRIDE_MAP[override], "source": "simulation"}

        cache_key = f"{round(lat, 2)},{round(lon, 2)}"
        now_ts = time.monotonic()
        cached = weather_cache.get(cache_key)
        if cached and (now_ts - cached[0]) < WEATHER_TTL_SECONDS:
            weather_cache.move_to_end(cache_key)
            return cached[1]

        try:
            async with httpx.AsyncClient(timeout=1.5) as client:
                resp = await client.get(
                    "https://api.open-meteo.com/v1/forecast",
                    params={
                        "latitude": lat,
                        "longitude": lon,
                        "current": "temperature_2m,rain,weather_code",
                        "timezone": "Asia/Makassar",
                    },
                )
                resp.raise_for_status()
                current = resp.json().get("current", {})
                rain_mm = float(current.get("rain", 0.0) or 0.0)
                temp_c = float(current.get("temperature_2m", 29.0) or 29.0)
                code = int(current.get("weather_code", 0) or 0)

                if rain_mm >= 5.0 or code >= 80:
                    cond, label, intensity = "heavy_rain", "Hujan Deras", min(1.0, 0.75 + rain_mm / 40.0)
                elif rain_mm >= 0.4 or code >= 51:
                    cond, label, intensity = "light_rain", "Hujan Ringan", min(0.65, 0.35 + rain_mm / 12.0)
                elif code >= 2:
                    cond, label, intensity = "cloudy", "Berawan", 0.1
                else:
                    cond, label, intensity = "clear", "Cerah", 0.0

                payload = {
                    "condition": cond,
                    "label": label,
                    "rain_mm": round(rain_mm, 1),
                    "rain_intensity": round(intensity, 2),
                    "temperature_c": round(temp_c, 1),
                    "source": "open-meteo",
                }
                weather_cache[cache_key] = (now_ts, payload)
                weather_cache.move_to_end(cache_key)
                while len(weather_cache) > WEATHER_CACHE_MAX_SIZE:
                    weather_cache.popitem(last=False)
                return payload
        except Exception:
            return {**WEATHER_OVERRIDE_MAP["clear"], "source": "fallback"}

    def _run_background_training(payload: TrainRequest) -> None:
        with train_lock:
            if payload.products:
                recommender_model.train(payload.products, payload.baskets)
            eta_model.train(payload.delivery_records)

    @application.get("/health")
    async def health() -> dict[str, Any]:
        return {
            "status": "ok",
            "version": MODEL_SCHEMA_VERSION,
            "delivery_model": eta_model.metadata(),
            "recommender_model": recommender_model.metadata(),
        }

    @application.post("/v1/eta/predict", dependencies=[Depends(verify_internal_token)])
    async def predict_eta(req: EtaPredictRequest) -> dict[str, Any]:
        weather = await resolve_weather(req.latitude, req.longitude, req.weather_override)
        now_wita = datetime.now(WITA_TZ)
        hour_wita = req.hour_override if req.hour_override is not None else now_wita.hour
        traffic_idx = compute_traffic_index(hour_wita, now_wita.weekday(), weather["rain_intensity"])

        prediction = eta_model.predict_eta(
            distance_km=req.distance_km,
            rain_intensity=weather["rain_intensity"],
            traffic_index=traffic_idx,
            order_load_index=req.store_load_index,
            basket_weight_kg=req.basket_weight_kg,
            route_duration_minutes=req.route_duration_minutes,
        )

        return {
            "source": "ml-service",
            "model_version": MODEL_SCHEMA_VERSION,
            "algorithm": eta_model.ALGORITHM_NAME,
            "prediction": prediction,
            "context": {
                "distance_km": round(req.distance_km, 2),
                "route_duration_minutes": req.route_duration_minutes,
                "weather": weather["condition"],
                "weather_label": weather["label"],
                "rain_mm": weather["rain_mm"],
                "rain_intensity": weather["rain_intensity"],
                "temperature_c": weather["temperature_c"],
                "weather_source": weather["source"],
                "traffic_index": traffic_idx,
                "traffic_label": traffic_label(traffic_idx),
                "hour_wita": hour_wita,
                "basket_weight_kg": round(req.basket_weight_kg, 2),
                "store_load_index": round(req.store_load_index, 2),
            },
        }

    @application.post("/v1/recommendations", dependencies=[Depends(verify_internal_token)])
    async def recommend_products(req: RecommendationRequest) -> dict[str, Any]:
        items = recommender_model.recommend(
            candidate_product_ids=req.candidate_product_ids,
            cart_product_ids=req.cart_product_ids,
            user_history_ids=req.user_history_ids,
            current_product_id=req.current_product_id,
            mode=req.mode,
            limit=req.limit,
        )
        return {
            "source": "ml-service",
            "model_version": MODEL_SCHEMA_VERSION,
            "items": items,
        }

    @application.post("/v1/train", status_code=202, dependencies=[Depends(verify_train_token)])
    async def train_models(req: TrainRequest, background_tasks: BackgroundTasks) -> dict[str, Any]:
        background_tasks.add_task(_run_background_training, req)
        return {
            "status": "accepted",
            "queued_products": len(req.products),
            "queued_baskets": len(req.baskets),
            "queued_delivery_records": len(req.delivery_records),
        }

    return application


app = create_app()
