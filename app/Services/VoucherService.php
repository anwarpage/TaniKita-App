<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class VoucherService
{
    /**
     * Validates a voucher code against checkout context and returns calculated discount.
     *
     * @return array{ok: bool, message: string, voucher: ?Voucher, discount: int}
     */
    public function evaluate(
        string $rawCode,
        ?User $user,
        int $subtotal,
        int $deliveryFee,
        string $fulfillmentType,
        string $courierProvider = 'taniexpress'
    ): array {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return ['ok' => false, 'message' => 'Masukkan kode voucher terlebih dahulu.', 'voucher' => null, 'discount' => 0];
        }

        $voucher = Voucher::query()->where('code', $code)->first();
        if (! $voucher || ! $voucher->is_active) {
            return ['ok' => false, 'message' => "Kode voucher {$code} tidak ditemukan atau tidak aktif.", 'voucher' => null, 'discount' => 0];
        }

        $now = now();
        if ($voucher->starts_at && $voucher->starts_at->isAfter($now)) {
            return ['ok' => false, 'message' => "Voucher {$code} belum memasuki periode aktif.", 'voucher' => null, 'discount' => 0];
        }
        if ($voucher->ends_at && $voucher->ends_at->isBefore($now)) {
            return ['ok' => false, 'message' => "Voucher {$code} sudah kedaluwarsa.", 'voucher' => null, 'discount' => 0];
        }

        if ($voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit) {
            return ['ok' => false, 'message' => "Kuota voucher {$code} sudah habis.", 'voucher' => null, 'discount' => 0];
        }

        if ($user && $voucher->per_user_limit > 0) {
            $usedByUser = VoucherUsage::query()
                ->where('voucher_id', $voucher->id)
                ->where('user_id', $user->id)
                ->count();
            if ($usedByUser >= $voucher->per_user_limit) {
                return ['ok' => false, 'message' => "Anda sudah mencapai batas pemakaian voucher {$code}.", 'voucher' => null, 'discount' => 0];
            }
        }

        if ($subtotal < $voucher->min_subtotal) {
            $diff = $voucher->min_subtotal - $subtotal;

            return [
                'ok' => false,
                'message' => 'Belanja minimal Rp '.number_format($voucher->min_subtotal, 0, ',', '.').' (kurang Rp '.number_format($diff, 0, ',', '.').').',
                'voucher' => null,
                'discount' => 0,
            ];
        }

        if ($voucher->courier_restriction && ($fulfillmentType !== 'delivery' || $courierProvider !== $voucher->courier_restriction)) {
            $restrictedLabel = FulfillmentService::courierName($voucher->courier_restriction);

            return [
                'ok' => false,
                'message' => "Voucher {$code} hanya berlaku untuk pengiriman dengan {$restrictedLabel}.",
                'voucher' => null,
                'discount' => 0,
            ];
        }

        if ($voucher->type === 'shipping' && ($fulfillmentType !== 'delivery' || $deliveryFee <= 0)) {
            return [
                'ok' => false,
                'message' => $fulfillmentType === 'pickup'
                    ? 'Voucher ongkir tidak diperlukan untuk mode Ambil di Gerai (Rp 0).'
                    : 'Pesanan Anda sudah mendapatkan Gratis Ongkir otomatis.',
                'voucher' => null,
                'discount' => 0,
            ];
        }

        $discount = $this->calculateDiscount($voucher, $subtotal, $deliveryFee);

        return [
            'ok' => true,
            'message' => "Voucher {$voucher->code} aktif — hemat Rp ".number_format($discount, 0, ',', '.').'!',
            'voucher' => $voucher,
            'discount' => $discount,
        ];
    }

    public function calculateDiscount(Voucher $voucher, int $subtotal, int $deliveryFee): int
    {
        return match ($voucher->type) {
            'percent' => (int) min(
                $subtotal,
                $voucher->max_discount
                    ? min($voucher->max_discount, (int) round($subtotal * $voucher->value / 100))
                    : (int) round($subtotal * $voucher->value / 100)
            ),
            'shipping' => (int) min($deliveryFee, $voucher->value),
            default => (int) min($subtotal, $voucher->value),
        };
    }

    /**
     * Lists public vouchers with real-time eligibility for checkout drawer.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function availableForCheckout(
        ?User $user,
        int $subtotal,
        int $deliveryFee,
        string $fulfillmentType,
        string $courierProvider = 'taniexpress'
    ): Collection {
        return Voucher::query()
            ->activePublic()
            ->get()
            ->map(function (Voucher $v) use ($user, $subtotal, $deliveryFee, $fulfillmentType, $courierProvider): array {
                $eval = $this->evaluate($v->code, $user, $subtotal, $deliveryFee, $fulfillmentType, $courierProvider);

                return [
                    'id' => $v->id,
                    'code' => $v->code,
                    'name' => $v->name,
                    'description' => $v->description,
                    'type' => $v->type,
                    'value' => $v->value,
                    'type_label' => $v->typeLabel(),
                    'benefit_label' => $v->benefitLabel(),
                    'min_subtotal' => $v->min_subtotal,
                    'courier_restriction' => $v->courier_restriction,
                    'ends_at' => $v->ends_at?->format('d M Y'),
                    'eligible' => $eval['ok'],
                    'reason' => $eval['message'],
                    'estimated_discount' => $eval['discount'],
                ];
            })
            ->values();
    }

    /**
     * Atomically redeems voucher inside an active DB transaction.
     */
    public function redeemLocked(Voucher $voucher, User $user, Order $order, int $discount): void
    {
        $locked = Voucher::query()->whereKey($voucher->id)->lockForUpdate()->firstOrFail();

        if ($locked->usage_limit !== null && $locked->used_count >= $locked->usage_limit) {
            throw ValidationException::withMessages([
                'voucher_code' => "Kuota voucher {$locked->code} baru saja habis.",
            ]);
        }

        if ($locked->per_user_limit > 0) {
            $usedByUser = VoucherUsage::query()
                ->where('voucher_id', $locked->id)
                ->where('user_id', $user->id)
                ->count();
            if ($usedByUser >= $locked->per_user_limit) {
                throw ValidationException::withMessages([
                    'voucher_code' => "Anda sudah mencapai batas pemakaian voucher {$locked->code}.",
                ]);
            }
        }

        $locked->increment('used_count');

        VoucherUsage::query()->create([
            'voucher_id' => $locked->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'discount_amount' => $discount,
        ]);
    }

    /**
     * Releases voucher usage when an order is cancelled.
     */
    public function releaseForOrder(Order $order): void
    {
        if (! $order->voucher_id) {
            return;
        }

        $deleted = VoucherUsage::query()->where('order_id', $order->id)->delete();
        if ($deleted > 0) {
            $voucher = Voucher::query()->whereKey($order->voucher_id)->lockForUpdate()->first();
            if ($voucher && $voucher->used_count > 0) {
                $voucher->decrement('used_count');
            }
        }
    }
}
