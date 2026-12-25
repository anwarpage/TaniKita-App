<?php

namespace App\Http\Controllers;

use App\Models\PromoCampaign;
use App\Models\Voucher;
use App\Services\StoreContext;
use Illuminate\View\View;

class PromoController extends Controller
{
    public function __construct(
        private StoreContext $storeContext,
    ) {}

    public function show(string $slug): View
    {
        $store = $this->storeContext->current();
        $stockScope = fn ($q) => $store ? $q->where('store_id', $store->id) : $q->whereRaw('1 = 0');

        $campaign = PromoCampaign::query()
            ->where('slug', $slug)
            ->with([
                'products' => fn ($q) => $q->where('is_active', true)
                    ->with(['category', 'variants', 'promoCampaigns' => fn ($cq) => $cq->live(), 'storeStocks' => $stockScope]),
            ])
            ->firstOrFail();

        $otherCampaigns = PromoCampaign::query()
            ->live()
            ->where('id', '!=', $campaign->id)
            ->limit(4)
            ->get();

        $voucher = $campaign->voucher_code
            ? Voucher::query()->where('code', $campaign->voucher_code)->where('is_active', true)->first()
            : null;

        return view('promo.show', compact('store', 'campaign', 'otherCampaigns', 'voucher'));
    }
}
