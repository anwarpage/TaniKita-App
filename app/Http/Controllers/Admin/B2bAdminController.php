<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\B2bProfile;
use App\Models\B2bQuote;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class B2bAdminController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'all');
        $viewTab = (string) $request->query('view', 'profiles');

        $profiles = B2bProfile::query()
            ->with(['user', 'preferredStore'])
            ->withCount('orders')
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $quotes = B2bQuote::query()
            ->with(['user', 'b2bProfile', 'responder'])
            ->latest()
            ->paginate(15, ['*'], 'rfq_page')
            ->withQueryString();

        $summary = [
            'pending' => B2bProfile::query()->where('status', 'pending')->count(),
            'approved' => B2bProfile::query()->where('status', 'approved')->count(),
            'new_quotes' => B2bQuote::query()->where('status', 'new')->count(),
            'outstanding_net' => (int) Order::query()
                ->where('order_channel', 'b2b')
                ->where('payment_term_days', '>', 0)
                ->where('payment_status', 'unpaid')
                ->where('order_status', '!=', 'cancelled')
                ->sum('total_amount'),
        ];

        return view('admin.b2b.index', compact('profiles', 'quotes', 'summary', 'statusFilter', 'viewTab'));
    }

    public function updateProfile(Request $request, B2bProfile $b2bProfile): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected,suspended'],
            'discount_percent' => ['required', 'integer', 'min:0', 'max:40'],
            'payment_term_days' => ['required', 'in:0,7,14,30'],
            'credit_limit' => ['required', 'integer', 'min:0', 'max:500000000'],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $data = [
            'status' => $validated['status'],
            'discount_percent' => (int) $validated['discount_percent'],
            'payment_term_days' => (int) $validated['payment_term_days'],
            'credit_limit' => (int) $validated['credit_limit'],
            'rejection_reason' => $validated['status'] === 'rejected' ? (($validated['rejection_reason'] ?? null) ?: 'Data usaha belum memenuhi syarat.') : null,
        ];

        if ($validated['status'] === 'approved' && ! $b2bProfile->approved_at) {
            $data['approved_by'] = $request->user()?->id;
            $data['approved_at'] = now();
        }

        $b2bProfile->update($data);

        return back()->with('success', "Profil Mitra B2B \"{$b2bProfile->company_name}\" diperbarui ({$b2bProfile->statusLabel()}).");
    }

    public function updateQuote(Request $request, B2bQuote $quote): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,reviewed,quoted,closed,rejected'],
            'quoted_total' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $quote->update([
            'status' => $validated['status'],
            'quoted_total' => array_key_exists('quoted_total', $validated) && $validated['quoted_total'] !== '' && $validated['quoted_total'] !== null
                ? (int) $validated['quoted_total']
                : $quote->quoted_total,
            'admin_notes' => $validated['admin_notes'] ?? $quote->admin_notes,
            'responded_by' => $request->user()?->id,
            'responded_at' => now(),
        ]);

        return back()->with('success', "Status RFQ {$quote->quote_number} ({$quote->company_name}) diperbarui menjadi {$quote->statusLabel()}.");
    }
}
