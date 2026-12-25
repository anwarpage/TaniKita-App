<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\GeoRoutingService;
use App\Services\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GeoController extends Controller
{
    public function __construct(
        private GeoRoutingService $geoService,
        private StoreContext $storeContext,
    ) {}

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $store = $this->storeContext->current();
        $items = $this->geoService->searchAddress($validated['q'], $store);

        return response()->json([
            'ok' => true,
            'items' => $items,
        ]);
    }

    public function reverse(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->geoService->reverseGeocode(
            (float) $validated['lat'],
            (float) $validated['lng']
        );

        return response()->json([
            'ok' => true,
            ...$result,
        ]);
    }

    public function route(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
        ]);

        $store = ! empty($validated['store_id'])
            ? Store::query()->where('is_active', true)->find($validated['store_id'])
            : $this->storeContext->current();

        if (! $store) {
            return response()->json(['ok' => false, 'message' => 'Cabang tidak ditemukan.'], 404);
        }

        $route = $this->geoService->estimateRoute(
            $store,
            (float) $validated['lat'],
            (float) $validated['lng']
        );

        return response()->json([
            'ok' => true,
            ...$route,
        ]);
    }
}
