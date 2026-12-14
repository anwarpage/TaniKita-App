<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function __construct(
        private MidtransService $midtransService,
    ) {}

    public function index(): View
    {
        $midtransInfo = [
            'configured' => $this->midtransService->isConfigured(),
            'is_production' => (bool) config('midtrans.is_production'),
            'webhook_url' => route('midtrans.webhook'),
            'client_key_preview' => config('midtrans.client_key')
                ? Str::mask((string) config('midtrans.client_key'), '*', 6, -4)
                : 'Belum diset',
        ];

        $paymentMethodBreakdown = Order::query()
            ->select(
                'payment_method',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw("SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) as paid_total")
            )
            ->groupBy('payment_method')
            ->orderByDesc('total_orders')
            ->get();

        return view('admin.settings.payments', compact('midtransInfo', 'paymentMethodBreakdown'));
    }
}
