<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\TaniBoxDelivery;
use App\Services\TaniBoxService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaniBoxAdminController extends Controller
{
    public function __construct(
        private TaniBoxService $taniBoxService,
    ) {}

    public function index(Request $request): View
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        $statusFilter = (string) $request->query('status', 'all');

        $subscriptions = Subscription::query()
            ->with(['store', 'user', 'deliveries'])
            ->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId))
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summaryBase = Subscription::query()->when($scopedStoreId, fn ($q) => $q->where('store_id', $scopedStoreId));
        $summary = [
            'active' => (clone $summaryBase)->where('status', 'active')->count(),
            'awaiting_payment' => (clone $summaryBase)->whereIn('status', ['awaiting_payment', 'pending'])->count(),
            'paused' => (clone $summaryBase)->where('status', 'paused')->count(),
            'monthly_revenue' => (int) (clone $summaryBase)->where('payment_status', 'paid')->sum('price_per_month'),
        ];

        return view('admin.tanibox.index', compact('subscriptions', 'summary', 'statusFilter'));
    }

    public function updateStatus(Request $request, Subscription $subscription): RedirectResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        abort_if($scopedStoreId && $subscription->store_id !== $scopedStoreId, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:awaiting_payment,active,paused,expired,cancelled'],
        ]);

        if ($validated['status'] === 'active' && $subscription->payment_status !== 'paid') {
            return back()->with('error', 'Langganan yang belum lunas tidak dapat diaktifkan secara manual.');
        }

        $subscription->update(['status' => $validated['status']]);

        return back()->with('success', "Status TaniBox {$subscription->subscription_code} diperbarui menjadi {$subscription->statusLabel()}.");
    }

    public function updateDelivery(Request $request, TaniBoxDelivery $delivery): RedirectResponse
    {
        $scopedStoreId = $request->user()?->scopedStoreId();
        $delivery->loadMissing('subscription');
        abort_if($scopedStoreId && $delivery->subscription?->store_id !== $scopedStoreId, 403);
        $validated = $request->validate([
            'status' => ['required', 'in:scheduled,preparing,out_for_delivery,delivered,skipped'],
            'notes' => ['nullable', 'string', 'max:200'],
        ]);

        $this->taniBoxService->updateDeliveryStatus($delivery, $validated['status'], $validated['notes'] ?? null);

        return back()->with('success', "Status pengiriman TaniBox #{$delivery->sequence_number} diperbarui.");
    }
}
