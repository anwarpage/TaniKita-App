<?php

namespace App\Http\Controllers;

use App\Models\B2bProfile;
use App\Models\B2bQuote;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreProductStock;
use App\Services\FulfillmentService;
use App\Services\MidtransService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class B2bController extends Controller
{
    public function __construct(
        private FulfillmentService $fulfillmentService,
        private MidtransService $midtransService,
        private StockService $stockService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = ($user && $user->isCustomer())
            ? B2bProfile::query()->with('preferredStore')->where('user_id', $user->id)->first()
            : null;

        $stores = Store::query()->where('is_active', true)->orderBy('id')->get();
        $sampleProducts = Product::query()
            ->with('category')
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->limit(6)
            ->get();

        $userQuotes = ($user && $user->isCustomer())
            ? B2bQuote::query()
                ->with('responder')
                ->where('user_id', $user->id)
                ->latest()
                ->limit(10)
                ->get()
            : collect();

        return view('b2b.index', compact('profile', 'stores', 'sampleProducts', 'userQuotes'));
    }

    public function apply(Request $request): RedirectResponse
    {
        $user = $request->user();

        $existing = B2bProfile::query()->where('user_id', $user->id)->first();
        if ($existing && in_array($existing->status, ['pending', 'approved', 'suspended'], true)) {
            return redirect()->route('b2b.portal')
                ->with('error', 'Akun Anda sudah memiliki pengajuan atau profil Mitra B2B aktif.');
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'business_type' => ['required', 'in:cafe,restaurant,catering,warung,hotel,reseller'],
            'preferred_store_id' => ['required', 'integer', Rule::exists('stores', 'id')->where('is_active', true)],
            'pic_name' => ['required', 'string', 'max:120'],
            'pic_phone' => ['required', 'string', 'max:30'],
            'tax_id' => ['nullable', 'string', 'max:60'],
            'business_address' => ['required', 'string', 'max:500'],
            'estimated_monthly_spend' => ['required', 'integer', 'min:500000', 'max:500000000'],
        ]);

        B2bProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                ...$validated,
                'status' => 'pending',
                'rejection_reason' => null,
            ]
        );

        return redirect()->route('b2b.portal')
            ->with('success', 'Pengajuan Mitra B2B berhasil dikirim! Tim B2B TaniKita akan memverifikasi usaha Anda dan menentukan tier diskon serta termin pembayaran.');
    }

    public function storeQuote(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:160'],
            'contact_name' => ['required', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'items_summary' => ['required', 'string', 'max:1500'],
            'requested_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $profileId = B2bProfile::query()->where('user_id', $user->id)->value('id');
        $quoteNumber = 'RFQ-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));

        $quote = B2bQuote::query()->create([
            ...$validated,
            'quote_number' => $quoteNumber,
            'user_id' => $user->id,
            'b2b_profile_id' => $profileId,
            'contact_email' => $user->email,
            'status' => 'new',
        ]);

        return redirect()
            ->to(route('b2b.index').'#riwayat-rfq')
            ->with('success', "Permintaan penawaran ({$quote->quote_number}) berhasil tercatat atas akun {$user->name}. Pantau balasan Tim B2B langsung di bawah.");
    }

    public function portal(Request $request): View
    {
        $user = $request->user();
        $profile = B2bProfile::query()
            ->with('preferredStore')
            ->where('user_id', $user->id)
            ->first();

        $stores = Store::query()->where('is_active', true)->orderBy('id')->get();
        $store = $profile?->preferredStore ?? $stores->first();

        $products = collect();
        $b2bOrders = collect();
        $b2bSlots = [];
        $onlinePaymentMethods = MidtransService::onlinePaymentMethods();
        $usedCredit = 0;
        $availableCredit = 0;

        if ($profile && $profile->isApproved() && $store) {
            $products = Product::query()
                ->with(['category', 'storeStocks' => fn ($q) => $q->where('store_id', $store->id)])
                ->where('is_active', true)
                ->orderBy('category_id')
                ->orderBy('name')
                ->get();

            $b2bOrders = Order::query()
                ->with(['store', 'items'])
                ->where('b2b_profile_id', $profile->id)
                ->latest()
                ->limit(25)
                ->get();

            $b2bSlots = $this->fulfillmentService->availableSlotsByService()['b2b_morning'];
            $usedCredit = $profile->usedCredit();
            $availableCredit = $profile->availableCredit();
        }

        $quotes = B2bQuote::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('b2b.portal', compact(
            'profile',
            'store',
            'stores',
            'products',
            'b2bOrders',
            'b2bSlots',
            'onlinePaymentMethods',
            'usedCredit',
            'availableCredit',
            'quotes'
        ));
    }

    public function storePurchaseOrder(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = B2bProfile::query()
            ->with('preferredStore')
            ->where('user_id', $user->id)
            ->first();

        if (! $profile || ! $profile->isApproved()) {
            return redirect()->route('b2b.portal')
                ->with('error', 'Akun Mitra B2B Anda belum aktif untuk membuat Purchase Order.');
        }

        $store = $profile->preferredStore;
        if (! $store || ! $store->is_active) {
            return back()->with('error', 'Cabang pasokan B2B sedang tidak aktif.');
        }

        $validOnlineMethods = array_keys(MidtransService::onlinePaymentMethods());
        $allowedPaymentChoices = $profile->payment_term_days > 0
            ? array_merge(['b2b_invoice'], $validOnlineMethods)
            : $validOnlineMethods;

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:500'],
            'delivery_slot' => ['required', 'string', 'max:60'],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'payment_method' => ['required', 'in:'.implode(',', $allowedPaymentChoices)],
            'po_reference' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $selectedQtyByProduct = [];
        foreach ($validated['items'] as $productId => $qty) {
            $qtyInt = (int) $qty;
            if ($qtyInt > 0) {
                $selectedQtyByProduct[(int) $productId] = $qtyInt;
            }
        }

        if (empty($selectedQtyByProduct)) {
            return back()->with('error', 'Pilih minimal 1 produk grosir sesuai MOQ untuk membuat Purchase Order.');
        }

        $isPickup = str_contains(strtolower($validated['delivery_slot']), 'ambil');
        $isNetInvoice = $validated['payment_method'] === 'b2b_invoice';

        ksort($selectedQtyByProduct);

        $order = DB::transaction(function () use ($user, $profile, $store, $selectedQtyByProduct, $validated, $isPickup, $isNetInvoice): Order {
            $lockedProfile = B2bProfile::query()->whereKey($profile->id)->lockForUpdate()->firstOrFail();

            if (! $lockedProfile->isApproved()) {
                throw ValidationException::withMessages([
                    'items' => 'Status akun Mitra B2B Anda sudah tidak aktif.',
                ]);
            }

            if ($isNetInvoice && $lockedProfile->payment_term_days <= 0) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Termin pembayaran NET tidak tersedia untuk akun Anda.',
                ]);
            }

            $products = Product::query()
                ->whereIn('id', array_keys($selectedQtyByProduct))
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            $orderLines = [];
            $subtotal = 0;
            $retailBaseline = 0;
            $lockedStocks = [];

            foreach ($selectedQtyByProduct as $productId => $qty) {
                /** @var ?Product $product */
                $product = $products->get($productId);
                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'Salah satu produk tidak ditemukan atau nonaktif.']);
                }

                if ($qty < $product->b2b_min_qty) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->name} memiliki MOQ minimal {$product->b2b_min_qty} unit untuk pemesanan B2B.",
                    ]);
                }

                $stockRow = StoreProductStock::query()
                    ->where('store_id', $store->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                $available = ($stockRow && $stockRow->is_available) ? $stockRow->stock : 0;
                if ($available < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} di {$store->name} tidak mencukupi (tersisa {$available}).",
                    ]);
                }

                $unitPrice = $product->b2bUnitPrice($lockedProfile);
                $lineTotal = $unitPrice * $qty;
                $subtotal += $lineTotal;
                $retailBaseline += $product->price * $qty;

                $orderLines[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineTotal,
                ];
                $lockedStocks[$product->id] = $stockRow;
            }

            // B2B gratis ongkir mulai Rp 500.000, selain itu Rp 25.000 (Pick up Rp 0)
            $deliveryFee = ($isPickup || $subtotal >= 500000) ? 0 : 25000;
            $totalAmount = $subtotal + $deliveryFee;

            if ($isNetInvoice) {
                $availableCredit = $lockedProfile->availableCredit();
                if ($totalAmount > $availableCredit) {
                    throw ValidationException::withMessages([
                        'payment_method' => 'Total PO (Rp '.number_format($totalAmount, 0, ',', '.').') melebihi sisa limit kredit Anda (Rp '.number_format($availableCredit, 0, ',', '.').'). Pilih pembayaran langsung via Midtrans atau lunasi faktur berjalan.',
                    ]);
                }
            }

            $orderNumber = 'TK-B2B-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            $invoiceNumber = 'INV-B2B-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
            $poNumber = trim((string) ($validated['po_reference'] ?? '')) ?: ('PO-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)));

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'invoice_number' => $invoiceNumber,
                'po_number' => $poNumber,
                'user_id' => $user->id,
                'b2b_profile_id' => $lockedProfile->id,
                'store_id' => $store->id,
                'order_channel' => 'b2b',
                'customer_name' => $lockedProfile->company_name.' (PIC: '.$lockedProfile->pic_name.')',
                'customer_email' => $user->email,
                'customer_phone' => $lockedProfile->pic_phone,
                'fulfillment_type' => $isPickup ? 'pickup' : 'delivery',
                'delivery_service' => $isPickup ? 'pickup' : 'b2b_morning',
                'delivery_slot' => $validated['delivery_slot'],
                'delivery_date' => $validated['delivery_date'],
                'pickup_code' => $isPickup ? $this->fulfillmentService->generatePickupCode() : null,
                'shipping_address' => $isPickup
                    ? "Ambil Gudang {$store->name} ({$store->address})"
                    : $lockedProfile->business_address,
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => max(0, $retailBaseline - $subtotal),
                'delivery_fee' => $deliveryFee,
                'total_amount' => $totalAmount,
                'payment_method' => $validated['payment_method'],
                'payment_term_days' => $isNetInvoice ? $lockedProfile->payment_term_days : 0,
                'payment_due_at' => $isNetInvoice ? now()->addDays($lockedProfile->payment_term_days) : null,
                'payment_status' => 'unpaid',
                'order_status' => $isNetInvoice ? 'confirmed' : 'pending',
                'invoice_issued_at' => now(),
            ]);

            foreach ($orderLines as $line) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit' => $line['product']->unit,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);

                $this->stockService->recordDelta(
                    $lockedStocks[$line['product']->id],
                    -$line['quantity'],
                    'sale',
                    $user->id,
                    $order->order_number,
                    "Penjualan PO B2B ({$lockedProfile->company_name})"
                );
            }

            return $order;
        });

        if (! $isNetInvoice) {
            $snapToken = $this->midtransService->createSnapToken($order, $order->payment_method);
            if ($snapToken) {
                $order->update(['snap_token' => $snapToken]);
            }
        }

        return redirect()
            ->route('orders.show', $order->order_number)
            ->with(
                'success',
                $isNetInvoice
                    ? "Purchase Order {$order->po_number} berhasil dikonfirmasi dengan Faktur Tempo NET {$order->payment_term_days} Hari!"
                    : "Purchase Order {$order->po_number} berhasil dibuat. Selesaikan pembayaran untuk memproses pengiriman."
            );
    }
}
