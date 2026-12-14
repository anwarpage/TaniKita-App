<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $summary = [
            'total_orders' => Order::query()->where('user_id', $user->id)->count(),
            'unpaid_orders' => Order::query()->where('user_id', $user->id)->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled')->count(),
            'in_progress_orders' => Order::query()->where('user_id', $user->id)->whereIn('order_status', ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery'])->count(),
            'completed_orders' => Order::query()->where('user_id', $user->id)->where('order_status', 'completed')->count(),
            'active_subscriptions' => Subscription::query()->where('user_id', $user->id)->where('status', 'active')->count(),
        ];

        $recentOrders = Order::query()
            ->with(['store', 'items'])
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('account.index', compact('user', 'summary', 'recentOrders'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $user->update($validated);

        return redirect()->route('account.index')->with('success', 'Profil dan alamat pengiriman berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('account.index')->with('success', 'Kata sandi akun berhasil diubah.');
    }

    public function orders(Request $request): View
    {
        $user = $request->user();
        $tab = (string) $request->query('tab', 'all');
        $paymentFilter = (string) $request->query('payment', '');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Order::query()->where('user_id', $user->id);

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'unpaid' => (clone $baseQuery)->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled')->count(),
            'shipping' => (clone $baseQuery)->whereIn('order_status', ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery'])->count(),
            'completed' => (clone $baseQuery)->where('order_status', 'completed')->count(),
            'cancelled' => (clone $baseQuery)->where('order_status', 'cancelled')->count(),
        ];

        $query = Order::query()
            ->with(['store', 'items'])
            ->where('user_id', $user->id);

        if ($tab === 'unpaid') {
            $query->where('payment_status', 'unpaid')->where('order_status', '!=', 'cancelled');
        } elseif ($tab === 'shipping') {
            $query->whereIn('order_status', ['confirmed', 'preparing', 'ready_for_pickup', 'out_for_delivery']);
        } elseif ($tab === 'completed') {
            $query->where('order_status', 'completed');
        } elseif ($tab === 'cancelled') {
            $query->where('order_status', 'cancelled');
        }

        if ($paymentFilter !== '' && in_array($paymentFilter, ['unpaid', 'paid', 'expired', 'failed', 'refunded'], true)) {
            $query->where('payment_status', $paymentFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->whereLike('order_number', "%{$search}%")
                    ->orWhereHas('items', fn ($iq) => $iq->whereLike('product_name', "%{$search}%"));
            });
        }

        $orders = $query->latest()->paginate(10)->withQueryString();

        return view('orders-index', compact('orders', 'counts', 'tab', 'paymentFilter', 'search'));
    }

    public function subscriptions(Request $request): View
    {
        $subscriptions = Subscription::query()
            ->with(['store', 'deliveries'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('account.subscriptions', compact('subscriptions'));
    }

    public function updateSubscriptionStatus(Request $request, Subscription $subscription): RedirectResponse
    {
        abort_unless($subscription->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:active,paused,cancelled'],
        ]);

        if ($validated['status'] === 'active' && ($subscription->status !== 'paused' || ! $subscription->isPaid())) {
            return back()->with('error', 'Langganan TaniBox harus dibayar lunas terlebih dahulu sebelum aktif.');
        }

        if ($validated['status'] === 'paused' && $subscription->status !== 'active') {
            return back()->with('error', 'Hanya langganan TaniBox aktif yang dapat dijeda.');
        }

        $subscription->update(['status' => $validated['status']]);

        return back()->with('success', 'Status langganan TaniBox berhasil diperbarui.');
    }
}
