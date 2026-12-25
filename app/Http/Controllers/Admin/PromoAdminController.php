<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SyncMlModelsJob;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoCampaign;
use App\Models\Voucher;
use App\Services\FulfillmentService;
use App\Services\MlServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromoAdminController extends Controller
{
    public function __construct(
        private MlServiceClient $mlClient,
    ) {}

    public function index(): View
    {
        $campaigns = PromoCampaign::query()
            ->withCount('products')
            ->with('products:id,name,sku')
            ->orderBy('priority')
            ->get();

        $vouchers = Voucher::query()
            ->withCount('usages')
            ->latest()
            ->get();

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'price']);

        $mlHealth = $this->mlClient->health();
        $localEtaTelemetry = Order::localEtaTelemetry();

        return view('admin.promos.index', compact('campaigns', 'vouchers', 'products', 'mlHealth', 'localEtaTelemetry'));
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:24'],
            'title' => ['required', 'string', 'max:140'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'badge_text' => ['nullable', 'string', 'max:80'],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'theme_gradient' => ['nullable', 'string', 'max:120'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:99'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ]);

        $slug = Str::slug($validated['code'].'-'.$validated['title']);
        if (PromoCampaign::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.strtolower(Str::random(4));
        }

        $campaign = PromoCampaign::query()->create([
            'slug' => $slug,
            'code' => strtoupper(trim($validated['code'])),
            'title' => $validated['title'],
            'subtitle' => $validated['subtitle'] ?? null,
            'badge_text' => ($validated['badge_text'] ?? null) ?: 'EVENT '.strtoupper($validated['code']),
            'theme_gradient' => ($validated['theme_gradient'] ?? null) ?: 'from-[#135031] via-[#1B6B42] to-[#237E4F]',
            'voucher_code' => ! empty($validated['voucher_code']) ? strtoupper(trim($validated['voucher_code'])) : null,
            'starts_at' => $validated['starts_at'] ?? now(),
            'ends_at' => $validated['ends_at'] ?? now()->addDays(14),
            'is_active' => true,
            'priority' => (int) ($validated['priority'] ?? 10),
        ]);

        if (! empty($validated['product_ids'])) {
            $sync = [];
            foreach (array_values(array_unique($validated['product_ids'])) as $i => $pid) {
                $sync[(int) $pid] = ['sort_order' => $i + 1];
            }
            $campaign->products()->sync($sync);
        }

        return back()->with('success', "Event promo {$campaign->title} berhasil dibuat.");
    }

    public function updateCampaign(Request $request, PromoCampaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $campaign->update(['is_active' => (bool) $validated['is_active']]);

        return back()->with('success', "Status event {$campaign->title} diperbarui.");
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_num', 'unique:vouchers,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'in:percent,fixed,shipping'],
            'value' => ['required', 'integer', 'min:1'],
            'max_discount' => ['nullable', 'integer', 'min:0'],
            'min_subtotal' => ['nullable', 'integer', 'min:0'],
            'courier_restriction' => ['nullable', 'string', Rule::in(FulfillmentService::courierProviders())],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'ends_at' => ['nullable', 'date'],
        ]);

        $voucher = Voucher::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'type' => $validated['type'],
            'value' => (int) $validated['value'],
            'max_discount' => ($validated['max_discount'] ?? null) ?: null,
            'min_subtotal' => (int) ($validated['min_subtotal'] ?? 0),
            'courier_restriction' => ($validated['courier_restriction'] ?? null) ?: null,
            'usage_limit' => ($validated['usage_limit'] ?? null) ?: null,
            'per_user_limit' => (int) ($validated['per_user_limit'] ?? 1),
            'starts_at' => now(),
            'ends_at' => $validated['ends_at'] ?? now()->addDays(30),
            'is_active' => true,
            'is_public' => true,
        ]);

        return back()->with('success', "Kode diskon {$voucher->code} berhasil ditambahkan.");
    }

    public function updateVoucher(Request $request, Voucher $voucher): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $voucher->update(['is_active' => (bool) $validated['is_active']]);

        return back()->with('success', "Status kode {$voucher->code} diperbarui.");
    }

    public function destroyVoucher(Voucher $voucher): RedirectResponse
    {
        $code = $voucher->code;
        $voucher->delete();

        return back()->with('success', "Kode diskon {$code} dihapus.");
    }

    public function syncMl(): RedirectResponse
    {
        $dataset = SyncMlModelsJob::buildDataset();
        $report = $this->mlClient->dispatchTrainingWithReport($dataset);

        if (! $report['ok']) {
            return back()->with('error', $report['message']);
        }

        return back()->with(
            'success',
            sprintf(
                'Model ML dilatih ulang secara asinkron (%d SKU, %d keranjang, %d record ongkir).',
                count($dataset['products']),
                count($dataset['baskets']),
                count($dataset['delivery_records'])
            )
        );
    }
}
