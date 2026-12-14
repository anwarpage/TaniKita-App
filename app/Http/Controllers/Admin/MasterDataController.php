<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Models\StoreDeliveryZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function categories(): View
    {
        $categories = Category::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'layer' => ['required', 'in:fresh,daily_needs,value_added'],
            'description' => ['nullable', 'string', 'max:180'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Category::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.strtolower(Str::random(3)),
            'layer' => $validated['layer'],
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 10),
        ]);

        return back()->with('success', "Kategori \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'layer' => ['required', 'in:fresh,daily_needs,value_added'],
            'description' => ['nullable', 'string', 'max:180'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'layer' => $validated['layer'],
            'description' => $validated['description'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? $category->sort_order),
        ]);

        return back()->with('success', "Kategori \"{$category->name}\" diperbarui.");
    }

    public function destroyCategory(Request $request, Category $category): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori masih memiliki produk. Pindahkan atau hapus produknya terlebih dahulu.');
        }

        $name = $category->name;
        $category->delete();

        return back()->with('success', "Kategori \"{$name}\" dihapus.");
    }

    public function stores(Request $request): View
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        $stores = Store::query()
            ->when($scopedStoreId, fn ($q) => $q->whereKey($scopedStoreId))
            ->with('deliveryZones')
            ->withCount('orders')
            ->orderBy('id')
            ->get();

        return view('admin.stores.index', compact('stores'));
    }

    public function storeBranch(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:80'],
            'region' => ['nullable', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:300'],
            'phone' => ['required', 'string', 'max:30'],
            'opening_hours' => ['required', 'string', 'max:60'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'coverage_radius_km' => ['nullable', 'integer', 'min:1', 'max:100'],
            'delivery_fee' => ['required', 'integer', 'min:0'],
            'free_delivery_min' => ['required', 'integer', 'min:0'],
        ]);

        $store = Store::query()->create([
            ...$validated,
            'region' => ($validated['region'] ?? null) ?: $validated['city'],
            'coverage_radius_km' => (int) (($validated['coverage_radius_km'] ?? null) ?: 15),
            'slug' => Str::slug($validated['city'].'-'.$validated['name']).'-'.strtolower(Str::random(3)),
            'is_active' => true,
        ]);

        // Default 3 distance zones (Indogrosir style)
        $zones = [
            ['name' => 'Zona 1 (Dekat Gerai)', 'coverage_areas' => "Area sekitar {$store->name}", 'min_distance_km' => 0, 'max_distance_km' => 3, 'delivery_fee' => max(5000, $store->delivery_fee - 2000), 'instant_extra_fee' => 4000, 'estimated_minutes' => 45],
            ['name' => 'Zona 2 (Dalam Kota)', 'coverage_areas' => "Wilayah kota {$store->city}", 'min_distance_km' => 3, 'max_distance_km' => 7, 'delivery_fee' => $store->delivery_fee, 'instant_extra_fee' => 5000, 'estimated_minutes' => 60],
            ['name' => 'Zona 3 (Pinggiran Kota)', 'coverage_areas' => "Pinggiran {$store->city}", 'min_distance_km' => 7, 'max_distance_km' => 15, 'delivery_fee' => $store->delivery_fee + 6000, 'instant_extra_fee' => 7000, 'estimated_minutes' => 90],
        ];
        foreach ($zones as $z) {
            $store->deliveryZones()->create($z);
        }

        return back()->with('success', "Cabang \"{$store->name}\" beserta 3 zona pengiriman berhasil dibuat. Pilih produk untuk cabang ini melalui menu Produk & Stok Cabang.");
    }

    public function updateBranch(Request $request, Store $store): RedirectResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $store->id !== $scopedStoreId, 403);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:300'],
            'phone' => ['required', 'string', 'max:30'],
            'opening_hours' => ['required', 'string', 'max:60'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'coverage_radius_km' => ['nullable', 'integer', 'min:1', 'max:100'],
            'delivery_fee' => ['required', 'integer', 'min:0'],
            'free_delivery_min' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $willBeActive = (bool) ($validated['is_active'] ?? false);
        if (! $willBeActive && $store->is_active && Store::query()->where('is_active', true)->count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 cabang TaniKita yang aktif.');
        }

        $store->update([
            'name' => $validated['name'],
            'region' => ($validated['region'] ?? null) ?: $store->region,
            'address' => $validated['address'],
            'phone' => $validated['phone'],
            'opening_hours' => $validated['opening_hours'],
            'latitude' => $validated['latitude'] ?? $store->latitude,
            'longitude' => $validated['longitude'] ?? $store->longitude,
            'coverage_radius_km' => (int) (($validated['coverage_radius_km'] ?? null) ?: $store->coverage_radius_km),
            'delivery_fee' => (int) $validated['delivery_fee'],
            'free_delivery_min' => (int) $validated['free_delivery_min'],
            'is_active' => $willBeActive,
        ]);

        return back()->with('success', "Pengaturan cabang \"{$store->name}\" disimpan.");
    }

    public function storeZone(Request $request, Store $store): RedirectResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $store->id !== $scopedStoreId, 403);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'coverage_areas' => ['nullable', 'string', 'max:255'],
            'min_distance_km' => ['required', 'integer', 'min:0', 'max:100'],
            'max_distance_km' => ['required', 'integer', 'gt:min_distance_km', 'max:100'],
            'delivery_fee' => ['required', 'integer', 'min:0'],
            'instant_extra_fee' => ['required', 'integer', 'min:0'],
            'estimated_minutes' => ['required', 'integer', 'min:15', 'max:240'],
        ]);

        $store->deliveryZones()->create([
            ...$validated,
            'is_active' => true,
        ]);

        return back()->with('success', "Zona kirim \"{$validated['name']}\" ditambahkan ke {$store->name}.");
    }

    public function destroyZone(Request $request, StoreDeliveryZone $zone): RedirectResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $zone->store_id !== $scopedStoreId, 403);
        $name = $zone->name;
        $zone->delete();

        return back()->with('success', "Zona \"{$name}\" dihapus.");
    }
}
