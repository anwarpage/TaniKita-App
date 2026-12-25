<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Services\MidtransService;
use App\Services\StoreContext;
use App\Services\TaniBoxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TaniBoxController extends Controller
{
    public function __construct(
        private StoreContext $storeContext,
        private TaniBoxService $taniBoxService,
        private MidtransService $midtransService,
    ) {}

    public function index(): View
    {
        $plans = TaniBoxService::plans();

        return view('tanibox.index', compact('plans'));
    }

    public function checkout(Request $request, string $plan): View
    {
        $plans = TaniBoxService::plans();
        abort_unless(isset($plans[$plan]), 404);

        $selectedPlan = $plans[$plan];
        $deliveryDays = TaniBoxService::deliveryDayOptions();
        $deliverySlots = TaniBoxService::deliverySlotOptions();
        $onlinePaymentMethods = MidtransService::onlinePaymentMethods();

        return view('tanibox.checkout', compact(
            'plans',
            'selectedPlan',
            'deliveryDays',
            'deliverySlots',
            'onlinePaymentMethods'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validOnlineMethods = implode(',', array_keys(MidtransService::onlinePaymentMethods()));
        $validPlans = implode(',', array_keys(TaniBoxService::plans()));

        $validated = $request->validate([
            'plan_slug' => ['required', 'in:'.$validPlans],
            'delivery_day' => ['required', 'string', 'max:30'],
            'delivery_slot' => ['required', 'string', 'max:60'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'payment_method' => ['required', 'in:'.$validOnlineMethods],
        ]);

        $store = $this->storeContext->current();
        if (! $store) {
            return back()->with('error', 'Cabang TaniKita sedang tidak tersedia.');
        }

        $subscription = $this->taniBoxService->createPrepaidSubscription($request->user(), $store, $validated);

        $snapToken = $this->midtransService->createSubscriptionSnapToken($subscription, $subscription->payment_method);
        if ($snapToken) {
            $subscription->update(['snap_token' => $snapToken]);
        }

        return redirect()
            ->route('tanibox.payment', $subscription->subscription_code)
            ->with('success', "Tagihan {$subscription->plan_name} berhasil dibuat. Selesaikan pembayaran di aplikasi untuk mengaktifkan langganan Anda.");
    }

    public function payment(Request $request, string $subscriptionCode): View
    {
        $subscription = Subscription::query()
            ->with(['store', 'deliveries'])
            ->where('subscription_code', $subscriptionCode)
            ->firstOrFail();

        abort_unless($subscription->isOwnedBy($request->user()), 403);

        if ($subscription->payment_status === 'unpaid' && ! $subscription->snap_token && $this->midtransService->isConfigured()) {
            $snapToken = $this->midtransService->createSubscriptionSnapToken($subscription, $subscription->payment_method);
            if ($snapToken) {
                $subscription->update(['snap_token' => $snapToken]);
            }
        }

        $midtransConfigured = $this->midtransService->isConfigured();
        $onlinePaymentMethods = MidtransService::onlinePaymentMethods();

        return view('tanibox.payment', compact('subscription', 'midtransConfigured', 'onlinePaymentMethods'));
    }

    public function syncPayment(Request $request, string $subscriptionCode): RedirectResponse|JsonResponse
    {
        $subscription = Subscription::query()->where('subscription_code', $subscriptionCode)->firstOrFail();
        abort_unless($subscription->isOwnedBy($request->user()), 403);

        $result = $this->midtransService->syncSubscriptionStatus($subscription, $this->taniBoxService);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'message' => $result['message'],
                'status' => $result['subscription']->status,
                'payment_status' => $result['subscription']->payment_status,
            ]);
        }

        return redirect()
            ->route('tanibox.payment', $subscription->subscription_code)
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function simulatePayment(Request $request, string $subscriptionCode): RedirectResponse
    {
        $demoAllowed = ! app()->isProduction() || (bool) config('app.demo_mode');
        if (! $demoAllowed || config('midtrans.is_production') || $this->midtransService->isConfigured()) {
            abort(403, 'Simulasi pembayaran tidak tersedia saat Midtrans aktif atau di mode produksi.');
        }

        $validOnlineMethods = implode(',', array_keys(MidtransService::onlinePaymentMethods()));
        $validated = $request->validate([
            'payment_method' => ['required', 'in:'.$validOnlineMethods],
        ]);

        $subscription = Subscription::query()->where('subscription_code', $subscriptionCode)->firstOrFail();
        abort_unless($subscription->isOwnedBy($request->user()), 403);

        if ($subscription->payment_status === 'paid' || $subscription->status === 'cancelled') {
            return redirect()
                ->route('tanibox.payment', $subscription->subscription_code)
                ->with('error', 'Tagihan langganan ini sudah diproses.');
        }

        $this->taniBoxService->applyPaymentPayload($subscription, [
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => $validated['payment_method'],
            'transaction_id' => 'SIM-TBX-'.strtoupper(Str::random(8)),
            'simulated' => true,
        ]);

        return redirect()
            ->route('tanibox.payment', $subscription->subscription_code)
            ->with('success', 'Pembayaran TaniBox lunas! Langganan bulanan Anda kini AKTIF dan 4 jadwal pengiriman telah dibuat.');
    }

    public function cancelUnpaid(Request $request, string $subscriptionCode): RedirectResponse
    {
        $subscription = Subscription::query()->where('subscription_code', $subscriptionCode)->firstOrFail();
        abort_unless($subscription->isOwnedBy($request->user()), 403);

        $cancelled = DB::transaction(function () use ($subscription): bool {
            $locked = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            if ($locked->payment_status === 'paid' || $locked->status === 'cancelled') {
                return false;
            }

            $locked->update([
                'status' => 'cancelled',
                'payment_status' => 'failed',
            ]);

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', 'Langganan yang sudah dibayar atau dibatalkan tidak dapat dibatalkan lagi.');
        }

        $this->midtransService->cancelTransaction($subscription->subscription_code);

        return redirect()->route('account.subscriptions')->with('success', 'Tagihan langganan TaniBox telah dibatalkan.');
    }

    public function renew(Request $request, Subscription $subscription): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id, 403);

        $store = $subscription->store ?? $this->storeContext->current();
        if (! $store) {
            return back()->with('error', 'Cabang TaniKita tidak tersedia.');
        }

        $plans = TaniBoxService::plans();
        $planSlug = isset($plans[$subscription->plan_slug]) ? $subscription->plan_slug : 'keluarga';

        $renewal = $this->taniBoxService->createPrepaidSubscription($request->user(), $store, [
            'plan_slug' => $planSlug,
            'delivery_day' => $subscription->delivery_day,
            'delivery_slot' => $subscription->delivery_slot ?: 'Pagi (08:00 - 11:00 WITA)',
            'customer_name' => $subscription->customer_name,
            'customer_phone' => $subscription->customer_phone,
            'shipping_address' => $subscription->shipping_address,
            'payment_method' => in_array($subscription->payment_method, array_keys(MidtransService::onlinePaymentMethods()), true)
                ? $subscription->payment_method
                : 'qris',
        ]);

        $snapToken = $this->midtransService->createSubscriptionSnapToken($renewal, $renewal->payment_method);
        if ($snapToken) {
            $renewal->update(['snap_token' => $snapToken]);
        }

        return redirect()
            ->route('tanibox.payment', $renewal->subscription_code)
            ->with('success', 'Tagihan perpanjangan TaniBox untuk bulan berikutnya telah dibuat.');
    }
}
