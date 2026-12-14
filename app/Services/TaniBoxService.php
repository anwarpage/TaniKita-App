<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Subscription;
use App\Models\TaniBoxDelivery;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TaniBoxService
{
    /**
     * Paket langganan bulanan TaniBox (4x pengiriman per bulan, bayar di muka).
     *
     * @return array<string, array{slug: string, name: string, subtitle: string, serving_size: string, savings_label: string, price: int, per_delivery_price: int, deliveries_per_month: int, badge: string, highlight: bool, thumbs: list<string>, items: list<string>}>
     */
    public static function plans(): array
    {
        return [
            'starter' => [
                'slug' => 'starter',
                'name' => 'TaniBox Starter',
                'subtitle' => 'Pas untuk 1–2 orang · stok masak harian tanpa ribet',
                'serving_size' => '1–2 Orang',
                'savings_label' => 'Hemat 12%',
                'price' => 299000,
                'per_delivery_price' => 74750,
                'deliveries_per_month' => 4,
                'badge' => 'Paling Praktis',
                'highlight' => false,
                'thumbs' => ['images/products/bayam.webp', 'images/products/tomat.webp', 'images/products/pisang.webp'],
                'items' => [
                    '4× pengiriman rutin (1× setiap minggu)',
                    '4 jenis sayur segar panen pagi + 2 jenis buah lokal',
                    '1 paket bumbu dapur & rempah dasar',
                    'Gratis ongkir dari gerai TaniKita terdekat',
                ],
            ],
            'keluarga' => [
                'slug' => 'keluarga',
                'name' => 'TaniBox Keluarga',
                'subtitle' => 'Pilihan utama keluarga 3–5 orang · paling lengkap',
                'serving_size' => '3–5 Orang',
                'savings_label' => 'Hemat 18%',
                'price' => 499000,
                'per_delivery_price' => 124750,
                'deliveries_per_month' => 4,
                'badge' => 'Paling Laris',
                'highlight' => true,
                'thumbs' => ['images/products/brokoli.jpg', 'images/products/apel.webp', 'images/products/telur-omega.jpg'],
                'items' => [
                    '4× pengiriman rutin (1× setiap minggu)',
                    '6 jenis sayur segar + 1 paket Siap Masak',
                    '3 jenis buah Grade A + telur omega-3 10 butir',
                    'Prioritas kirim pagi & Gratis Ongkir sebulan penuh',
                ],
            ],
            'komplit' => [
                'slug' => 'komplit',
                'name' => 'TaniBox Komplit + Beras',
                'subtitle' => 'Kebutuhan segar + stok dapur bulanan sekali beres',
                'serving_size' => '4–6 Orang',
                'savings_label' => 'Hemat 22%',
                'price' => 749000,
                'per_delivery_price' => 187250,
                'deliveries_per_month' => 4,
                'badge' => 'Paling Hemat',
                'highlight' => false,
                'thumbs' => ['images/products/beras-sak.jpg', 'images/products/ayam-japfa.jpg', 'images/products/buah-potong.jpg'],
                'items' => [
                    '4× pengiriman rutin (semua isi TaniBox Keluarga)',
                    'Beras Jasmine Pandan / Siam Unus 5 kg di kirim perdana',
                    '1 box buah potong segar & protein pilihan tiap pekan',
                    'Gratis Ongkir + Garansi Ganti Baru jika layu',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function deliveryDayOptions(): array
    {
        return [
            'Setiap Senin',
            'Setiap Rabu',
            'Setiap Jumat',
            'Setiap Sabtu',
        ];
    }

    /**
     * @return list<string>
     */
    public static function deliverySlotOptions(): array
    {
        return [
            'Pagi (08:00 - 11:00 WITA)',
            'Siang (13:00 - 16:00 WITA)',
            'Sore (17:00 - 20:00 WITA)',
        ];
    }

    public function createPrepaidSubscription(User $user, Store $store, array $validated): Subscription
    {
        $plans = self::plans();
        $plan = $plans[$validated['plan_slug']];

        $code = 'TBX-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));

        return Subscription::query()->create([
            'subscription_code' => $code,
            'user_id' => $user->id,
            'store_id' => $store->id,
            'plan_name' => $plan['name'],
            'plan_slug' => $plan['slug'],
            'billing_cycle' => 'monthly',
            'price_per_week' => $plan['per_delivery_price'],
            'price_per_month' => $plan['price'],
            'delivery_day' => $validated['delivery_day'],
            'delivery_slot' => $validated['delivery_slot'],
            'deliveries_per_month' => $plan['deliveries_per_month'],
            'deliveries_remaining' => $plan['deliveries_per_month'],
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'shipping_address' => $validated['shipping_address'],
            'status' => 'awaiting_payment',
            'payment_status' => 'unpaid',
            'payment_method' => $validated['payment_method'],
        ]);
    }

    public function applyPaymentPayload(Subscription $subscription, array $payload): Subscription
    {
        return DB::transaction(function () use ($subscription, $payload): Subscription {
            $locked = Subscription::query()->whereKey($subscription->id)->lockForUpdate()->firstOrFail();

            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

            if ($locked->payment_status === 'paid' && $transactionStatus !== 'refund') {
                return $locked;
            }

            $paymentType = $payload['payment_type'] ?? $locked->payment_method;
            if ($paymentType === 'bank_transfer' && ! empty($payload['va_numbers'][0]['bank'])) {
                $paymentType = strtolower((string) $payload['va_numbers'][0]['bank']).'_va';
            }

            $isPaid = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if ($locked->status === 'cancelled' && $isPaid) {
                Log::critical('Midtrans late settlement untuk langganan TaniBox yang sudah dibatalkan', [
                    'subscription_code' => $locked->subscription_code,
                    'transaction_id' => $payload['transaction_id'] ?? null,
                ]);

                $locked->update([
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? $locked->midtrans_transaction_id,
                    'midtrans_response' => $payload,
                ]);

                return $locked;
            }

            if ($isPaid) {
                $now = Carbon::now(FulfillmentService::TIMEZONE);
                $firstDate = $this->resolveFirstDeliveryDate($locked->delivery_day, $now);

                $locked->update([
                    'status' => 'active',
                    'payment_status' => 'paid',
                    'payment_method' => $paymentType,
                    'midtrans_transaction_id' => $payload['transaction_id'] ?? $locked->midtrans_transaction_id,
                    'midtrans_response' => $payload,
                    'paid_at' => $locked->paid_at ?? now(),
                    'current_period_start' => $now,
                    'current_period_end' => $now->copy()->addMonth(),
                    'next_delivery_date' => $firstDate->toDateString(),
                    'deliveries_remaining' => $locked->deliveries_per_month,
                ]);

                if ($locked->deliveries()->count() === 0) {
                    for ($i = 0; $i < $locked->deliveries_per_month; $i++) {
                        TaniBoxDelivery::query()->create([
                            'subscription_id' => $locked->id,
                            'sequence_number' => $i + 1,
                            'scheduled_date' => $firstDate->copy()->addWeeks($i)->toDateString(),
                            'status' => 'scheduled',
                        ]);
                    }
                }

                return $locked->fresh('deliveries');
            }

            if ($transactionStatus === 'refund') {
                $locked->update([
                    'status' => 'cancelled',
                    'payment_status' => 'refunded',
                    'midtrans_response' => $payload,
                ]);
            } elseif ($transactionStatus === 'expire') {
                $locked->update([
                    'status' => 'cancelled',
                    'payment_status' => 'expired',
                    'midtrans_response' => $payload,
                ]);
            } elseif (in_array($transactionStatus, ['deny', 'cancel'], true)) {
                $locked->update([
                    'status' => 'cancelled',
                    'payment_status' => 'failed',
                    'midtrans_response' => $payload,
                ]);
            }

            return $locked;
        });
    }

    public function resolveFirstDeliveryDate(string $deliveryDay, ?Carbon $from = null): Carbon
    {
        $base = ($from ?? Carbon::now(FulfillmentService::TIMEZONE))->copy()->startOfDay()->addDay();

        $dayMap = [
            'senin' => Carbon::MONDAY,
            'rabu' => Carbon::WEDNESDAY,
            'jumat' => Carbon::FRIDAY,
            'sabtu' => Carbon::SATURDAY,
        ];

        $lower = strtolower($deliveryDay);
        foreach ($dayMap as $keyword => $isoDay) {
            if (str_contains($lower, $keyword)) {
                if ($base->dayOfWeek === $isoDay) {
                    return $base;
                }

                return $base->next($isoDay);
            }
        }

        return $base->addDay();
    }

    public function updateDeliveryStatus(TaniBoxDelivery $delivery, string $status, ?string $notes = null): TaniBoxDelivery
    {
        return DB::transaction(function () use ($delivery, $status, $notes): TaniBoxDelivery {
            $lockedDelivery = TaniBoxDelivery::query()->whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            $subscription = Subscription::query()->whereKey($lockedDelivery->subscription_id)->lockForUpdate()->firstOrFail();

            $lockedDelivery->update([
                'status' => $status,
                'delivered_at' => $status === 'delivered' ? ($lockedDelivery->delivered_at ?? now()) : $lockedDelivery->delivered_at,
                'notes' => $notes ?? $lockedDelivery->notes,
            ]);

            $remaining = $subscription->deliveries()
                ->whereNotIn('status', ['delivered', 'skipped'])
                ->count();

            $nextDelivery = $subscription->deliveries()
                ->whereNotIn('status', ['delivered', 'skipped'])
                ->orderBy('scheduled_date')
                ->first();

            $subUpdate = [
                'deliveries_remaining' => $remaining,
                'next_delivery_date' => $nextDelivery?->scheduled_date,
            ];

            if ($remaining === 0 && $subscription->status === 'active') {
                $subUpdate['status'] = 'expired';
            }

            $subscription->update($subUpdate);

            return $lockedDelivery;
        });
    }
}
