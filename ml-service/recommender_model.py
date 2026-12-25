from __future__ import annotations

import math
from collections import Counter, defaultdict
from dataclasses import dataclass, field
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

import joblib
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

from delivery_model import atomic_joblib_dump

DEFAULT_MODEL_DIR = Path(__file__).parent / "models"
MODEL_SCHEMA_VERSION = "2.3.0"
ALGORITHM_NAME = "Hybrid TF-IDF + Smoothed Co-Occurrence + Cold-Start Category Affinity"

# Cold-start cross-category affinity table used only when empirical basket co-occurrence is sparse.
COLD_START_CATEGORY_AFFINITY: dict[str, dict[str, float]] = {
    "sayuran": {"daging-unggas": 0.42, "bumbu-rempah": 0.45, "telur-tahu-tempe": 0.40, "ikan-seafood": 0.34},
    "daging-unggas": {"sayuran": 0.42, "bumbu-rempah": 0.46, "beras-biji": 0.30, "sembako-minyak": 0.28},
    "ikan-seafood": {"bumbu-rempah": 0.46, "sayuran": 0.36, "beras-biji": 0.30, "buah-buahan": 0.24},
    "telur-tahu-tempe": {"sayuran": 0.40, "sembako-minyak": 0.38, "beras-biji": 0.36, "bumbu-rempah": 0.32},
    "bumbu-rempah": {"sayuran": 0.45, "daging-unggas": 0.46, "ikan-seafood": 0.44, "sembako-minyak": 0.36},
    "buah-buahan": {"susu-olahan": 0.38, "mi-makanan-kering": 0.34, "minuman-kopi-teh": 0.28, "sayuran": 0.24},
    "beras-biji": {"sembako-minyak": 0.48, "telur-tahu-tempe": 0.38, "daging-unggas": 0.32, "siap-masak-umkm": 0.30},
    "sembako-minyak": {"beras-biji": 0.48, "telur-tahu-tempe": 0.38, "bumbu-rempah": 0.36, "siap-masak-umkm": 0.32},
    "susu-olahan": {"buah-buahan": 0.38, "mi-makanan-kering": 0.44, "minuman-kopi-teh": 0.36, "siap-masak-umkm": 0.26},
    "siap-masak-umkm": {"minuman-kopi-teh": 0.40, "beras-biji": 0.32, "sembako-minyak": 0.32, "susu-olahan": 0.28},
    "mi-makanan-kering": {"susu-olahan": 0.44, "buah-buahan": 0.34, "minuman-kopi-teh": 0.38, "telur-tahu-tempe": 0.30},
    "minuman-kopi-teh": {"siap-masak-umkm": 0.40, "mi-makanan-kering": 0.38, "susu-olahan": 0.36, "buah-buahan": 0.28},
}

COOC_SHRINKAGE_K = 3.0


@dataclass(frozen=True)
class _RecommenderState:
    product_ids: tuple[int, ...] = ()
    id_to_idx: dict[int, int] = field(default_factory=dict)
    product_categories: dict[int, str] = field(default_factory=dict)
    product_layers: dict[int, str] = field(default_factory=dict)
    similarity_matrix: np.ndarray | None = None
    cooccurrence: dict[int, dict[int, float]] = field(default_factory=dict)
    popularity: dict[int, float] = field(default_factory=dict)
    baskets_count: int = 0
    metrics: dict[str, float] = field(default_factory=dict)
    trained_at: str = ""


def _build_cooccurrence_and_popularity(
    product_ids: tuple[int, ...] | list[int],
    id_to_idx: dict[int, int],
    baskets: list[list[int]],
) -> tuple[dict[int, dict[int, float]], dict[int, float]]:
    item_counts: Counter[int] = Counter()
    pair_counts: dict[int, Counter[int]] = defaultdict(Counter)
    valid_baskets = 0

    for basket in baskets:
        unique_items = sorted({int(pid) for pid in basket if int(pid) in id_to_idx})
        if not unique_items:
            continue
        valid_baskets += 1
        for pid in unique_items:
            item_counts[pid] += 1
        for i, a in enumerate(unique_items):
            for b in unique_items[i + 1 :]:
                pair_counts[a][b] += 1
                pair_counts[b][a] += 1

    total_baskets = max(1, valid_baskets)
    max_count = max(item_counts.values()) if item_counts else 1
    popularity = {
        pid: round(0.15 + 0.85 * (item_counts.get(pid, 0) / max_count), 4)
        for pid in product_ids
    }

    min_support = 2 if valid_baskets >= 12 else 1
    cooc: dict[int, dict[int, float]] = {}
    for a, neighbors in pair_counts.items():
        cooc[a] = {}
        for b, pair_c in neighbors.items():
            if pair_c < min_support:
                continue
            raw_lift = (pair_c * total_baskets) / max(1.0, item_counts[a] * item_counts[b])
            shrinkage = pair_c / (pair_c + COOC_SHRINKAGE_K)
            shrunk_lift = shrinkage * min(1.0, raw_lift / 4.0)
            shrunk_conf = pair_c / (item_counts[a] + COOC_SHRINKAGE_K)
            cooc[a][b] = round(0.65 * shrunk_lift + 0.35 * shrunk_conf, 4)

    return cooc, popularity


class ProductRecommenderModel:
    """
    Hybrid Content-Based (TF-IDF Cosine) + Bayesian-Smoothed Item Co-Occurrence
    + Cold-Start Category Affinity Recommender with unbiased all-items leave-one-out evaluation
    and atomic in-memory state swaps.
    """

    ALGORITHM_NAME = ALGORITHM_NAME

    def __init__(self, model_dir: Path | None = None) -> None:
        self.model_dir = Path(model_dir) if model_dir is not None else DEFAULT_MODEL_DIR
        self.model_path = self.model_dir / "recommender_model.joblib"
        self._state = _RecommenderState()
        self._load_if_exists()

    @property
    def product_ids(self) -> list[int]:
        return list(self._state.product_ids)

    @property
    def baskets_count(self) -> int:
        return self._state.baskets_count

    @property
    def metrics(self) -> dict[str, float]:
        return dict(self._state.metrics)

    def _load_if_exists(self) -> None:
        if not self.model_path.exists():
            return
        try:
            saved = joblib.load(self.model_path)
            pids = tuple(int(pid) for pid in saved.get("product_ids", []))
            self._state = _RecommenderState(
                product_ids=pids,
                id_to_idx={pid: idx for idx, pid in enumerate(pids)},
                product_categories={int(k): str(v) for k, v in saved.get("product_categories", {}).items()},
                product_layers={int(k): str(v) for k, v in saved.get("product_layers", {}).items()},
                similarity_matrix=saved.get("similarity_matrix"),
                cooccurrence=saved.get("cooccurrence", {}),
                popularity=saved.get("popularity", {}),
                baskets_count=int(saved.get("baskets_count", 0)),
                metrics=dict(saved.get("metrics", {})),
                trained_at=str(saved.get("trained_at", "")),
            )
        except Exception:
            pass

    def _build_similarity_matrix(self, products: list[dict[str, Any]]) -> np.ndarray:
        docs: list[str] = []
        for p in products:
            price = int(p.get("price", 0))
            price_bucket = "murah" if price < 20000 else ("menengah" if price < 60000 else "premium")
            slug = str(p.get("category_slug", "")).strip()
            layer = str(p.get("layer", "fresh")).strip()
            name = str(p.get("name", "")).strip()
            origin = str(p.get("origin", "")).strip()
            docs.append(f"cat_{slug} layer_{layer} price_{price_bucket} {name} {origin}".lower())

        vectorizer = TfidfVectorizer(min_df=1, ngram_range=(1, 2), sublinear_tf=True)
        matrix = vectorizer.fit_transform(docs)
        return cosine_similarity(matrix).astype(np.float32)

    @staticmethod
    def _category_affinity(categories: dict[int, str], anchor_pid: int, target_pid: int) -> float:
        a_cat = categories.get(anchor_pid, "")
        t_cat = categories.get(target_pid, "")
        if not a_cat or not t_cat:
            return 0.0
        return float(COLD_START_CATEGORY_AFFINITY.get(a_cat, {}).get(t_cat, 0.0))

    def _evaluate_offline(
        self,
        product_ids: tuple[int, ...],
        id_to_idx: dict[int, int],
        categories: dict[int, str],
        sim_matrix: np.ndarray,
        baskets: list[list[int]],
        k: int = 5,
    ) -> dict[str, float]:
        """
        Unbiased all-items leave-one-out holdout evaluation on multi-item baskets.
        Trains co-occurrence/popularity on the first 80% of baskets, then evaluates EVERY item
        in each held-out test basket as a masked target (eliminating ID-order target bias).
        """
        clean_baskets = [
            list(dict.fromkeys(int(pid) for pid in b if int(pid) in id_to_idx))
            for b in baskets
        ]
        clean_baskets = [b for b in clean_baskets if len(b) >= 2]
        if len(clean_baskets) < 2:
            return {
                "eval_baskets": float(len(clean_baskets)),
                "eval_queries": 0.0,
                "baseline_hit_rate_at_5": 0.0,
                "baseline_ndcg_at_5": 0.0,
                "hit_rate_at_5": 0.0,
                "recall_at_5": 0.0,
                "ndcg_at_5": 0.0,
                "catalog_coverage": 0.0,
            }

        split_idx = max(1, int(len(clean_baskets) * 0.8))
        if split_idx >= len(clean_baskets):
            split_idx = len(clean_baskets) - 1

        train_baskets = clean_baskets[:split_idx]
        test_baskets = clean_baskets[split_idx:]

        fold_cooc, fold_pop = _build_cooccurrence_and_popularity(product_ids, id_to_idx, train_baskets)

        total_queries = 0
        hits = 0
        ndcg_sum = 0.0
        base_hits = 0
        base_ndcg_sum = 0.0
        recommended_union: set[int] = set()

        for basket in test_baskets:
            # Evaluate every item in the basket as a masked leave-one-out target
            for target_idx, target in enumerate(basket):
                anchors = [pid for idx_i, pid in enumerate(basket) if idx_i != target_idx]
                candidates = [pid for pid in product_ids if pid not in anchors]
                total_queries += 1

                pop_ranked = sorted(candidates, key=lambda pid: fold_pop.get(pid, 0.0), reverse=True)[:k]
                if target in pop_ranked:
                    base_hits += 1
                    rank = pop_ranked.index(target) + 1
                    base_ndcg_sum += 1.0 / math.log2(rank + 1)

                scored_fold: list[tuple[float, int]] = []
                for pid in candidates:
                    idx = id_to_idx[pid]
                    cooc_vals = []
                    for anchor in anchors:
                        emp = fold_cooc.get(anchor, {}).get(pid, 0.0)
                        aff = self._category_affinity(categories, anchor, pid)
                        cooc_vals.append(max(emp, aff * 0.65) if emp > 0 else aff * 0.55)
                    cooc_s = max(cooc_vals) if cooc_vals else 0.0
                    cos_s = float(np.mean([float(sim_matrix[id_to_idx[a], idx]) for a in anchors]))
                    pop_s = fold_pop.get(pid, 0.15)
                    score = 0.58 * cooc_s + 0.22 * cos_s + 0.20 * pop_s
                    scored_fold.append((score, pid))

                scored_fold.sort(key=lambda pair: pair[0], reverse=True)
                hyb_ranked = [pid for _, pid in scored_fold[:k]]
                recommended_union.update(hyb_ranked)

                if target in hyb_ranked:
                    hits += 1
                    rank = hyb_ranked.index(target) + 1
                    ndcg_sum += 1.0 / math.log2(rank + 1)

        denom = max(1, total_queries)
        hit_rate = hits / denom
        return {
            "eval_baskets": float(len(test_baskets)),
            "eval_queries": float(total_queries),
            "baseline_hit_rate_at_5": round(base_hits / denom, 4),
            "baseline_ndcg_at_5": round(base_ndcg_sum / denom, 4),
            "hit_rate_at_5": round(hit_rate, 4),
            "recall_at_5": round(hit_rate, 4),
            "ndcg_at_5": round(ndcg_sum / denom, 4),
            "catalog_coverage": round(len(recommended_union) / max(1, len(product_ids)), 4),
        }

    def train(self, products: list[dict[str, Any]], baskets: list[list[int]]) -> dict[str, Any]:
        if not products:
            return self.metadata()

        product_ids = tuple(int(p["id"]) for p in products)
        id_to_idx = {pid: idx for idx, pid in enumerate(product_ids)}
        product_categories = {int(p["id"]): str(p.get("category_slug", "")) for p in products}
        product_layers = {int(p["id"]): str(p.get("layer", "fresh")) for p in products}

        similarity_matrix = self._build_similarity_matrix(products)
        metrics = self._evaluate_offline(
            product_ids,
            id_to_idx,
            product_categories,
            similarity_matrix,
            baskets,
            k=5,
        )
        cooccurrence, popularity = _build_cooccurrence_and_popularity(product_ids, id_to_idx, baskets)
        trained_at = datetime.now(timezone.utc).isoformat()

        new_state = _RecommenderState(
            product_ids=product_ids,
            id_to_idx=id_to_idx,
            product_categories=product_categories,
            product_layers=product_layers,
            similarity_matrix=similarity_matrix,
            cooccurrence=cooccurrence,
            popularity=popularity,
            baskets_count=len(baskets),
            metrics=metrics,
            trained_at=trained_at,
        )

        atomic_joblib_dump(
            {
                "schema_version": MODEL_SCHEMA_VERSION,
                "algorithm": self.ALGORITHM_NAME,
                "product_ids": list(new_state.product_ids),
                "product_categories": new_state.product_categories,
                "product_layers": new_state.product_layers,
                "similarity_matrix": new_state.similarity_matrix,
                "cooccurrence": new_state.cooccurrence,
                "popularity": new_state.popularity,
                "baskets_count": new_state.baskets_count,
                "metrics": new_state.metrics,
                "trained_at": new_state.trained_at,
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
            "products": len(s.product_ids),
            "baskets": s.baskets_count,
            "covered_products": len(s.cooccurrence),
            "metrics": dict(s.metrics),
            "trained_at": s.trained_at,
        }

    def recommend(
        self,
        *,
        candidate_product_ids: list[int],
        cart_product_ids: list[int],
        user_history_ids: list[int],
        current_product_id: int | None = None,
        mode: str = "home",
        limit: int = 8,
    ) -> list[dict[str, Any]]:
        state = self._state
        excluded = set(cart_product_ids)
        if current_product_id is not None:
            excluded.add(current_product_id)

        candidates = [pid for pid in candidate_product_ids if pid not in excluded]
        if not candidates:
            return []

        if state.similarity_matrix is None or not state.product_ids:
            return [
                {
                    "product_id": pid,
                    "score": round(1.0 - (idx * 0.01), 4),
                    "signal": "popular_store",
                }
                for idx, pid in enumerate(candidates[:limit])
            ]

        anchor_ids: list[int] = []
        if current_product_id is not None:
            anchor_ids.append(current_product_id)
        anchor_ids.extend(cart_product_ids)

        scored: list[dict[str, Any]] = []
        for pid in candidates:
            idx = state.id_to_idx.get(pid)
            if idx is None:
                scored.append(
                    {
                        "product_id": pid,
                        "score": 0.22,
                        "signal": "new_arrival",
                        "_cat": "",
                    }
                )
                continue

            cooc_scores = []
            for anchor in anchor_ids:
                emp = state.cooccurrence.get(anchor, {}).get(pid, 0.0)
                aff = self._category_affinity(state.product_categories, anchor, pid)
                cooc_scores.append(max(emp, aff * 0.65) if emp > 0 else aff * 0.55)
            cooc_score = max(cooc_scores) if cooc_scores else 0.0

            cos_scores = [
                float(state.similarity_matrix[state.id_to_idx[anchor], idx])
                for anchor in anchor_ids
                if anchor in state.id_to_idx
            ]
            cos_score = float(np.mean(cos_scores)) if cos_scores else 0.0

            hist_scores = []
            for h_pid in user_history_ids:
                if h_pid == pid:
                    hist_scores.append(0.85)
                else:
                    h_cooc = max(
                        state.cooccurrence.get(h_pid, {}).get(pid, 0.0),
                        self._category_affinity(state.product_categories, h_pid, pid) * 0.55,
                    )
                    h_cos = (
                        float(state.similarity_matrix[state.id_to_idx[h_pid], idx])
                        if h_pid in state.id_to_idx
                        else 0.0
                    )
                    hist_scores.append(0.6 * h_cooc + 0.4 * h_cos)
            user_score = float(np.mean(hist_scores)) if hist_scores else 0.0

            pop_score = state.popularity.get(pid, 0.15)
            cooc_degree = min(1.0, len(state.cooccurrence.get(pid, {})) / 10.0)

            if mode == "pdp_bundle":
                final_score = 0.62 * cooc_score + 0.23 * cos_score + 0.15 * pop_score
                signal = "co_purchase" if cooc_score >= 0.22 else "basket_complement"
            elif mode == "cart":
                final_score = 0.58 * cooc_score + 0.22 * user_score + 0.20 * pop_score
                signal = "basket_complement" if cooc_score >= 0.18 else "popular_store"
            elif mode == "pdp_similar":
                final_score = 0.65 * cos_score + 0.20 * cooc_score + 0.15 * pop_score
                signal = "similar_content"
            else:
                if user_score > 0 or cooc_score > 0:
                    final_score = 0.42 * user_score + 0.28 * cooc_score + 0.15 * cos_score + 0.15 * pop_score
                else:
                    final_score = 0.55 * pop_score + 0.45 * cooc_degree
                if pid in user_history_ids:
                    signal = "repeat_purchase"
                elif user_score >= 0.22 or cooc_score >= 0.20:
                    signal = "personalized_match"
                elif cooc_degree >= 0.6:
                    signal = "co_purchase"
                else:
                    signal = "popular_store"

            scored.append(
                {
                    "product_id": pid,
                    "score": round(float(final_score), 4),
                    "signal": signal,
                    "_cat": state.product_categories.get(pid, ""),
                }
            )

        scored.sort(key=lambda item: item["score"], reverse=True)

        if mode == "home" and not anchor_ids and not user_history_ids:
            selected: list[dict[str, Any]] = []
            seen_cats: Counter[str] = Counter()
            for item in scored:
                cat = item["_cat"]
                if seen_cats[cat] < 1 or len(selected) >= limit - 1:
                    selected.append({k: v for k, v in item.items() if k != "_cat"})
                    seen_cats[cat] += 1
                    if len(selected) >= limit:
                        break
            return selected

        return [{k: v for k, v in item.items() if k != "_cat"} for item in scored[:limit]]
