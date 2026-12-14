<?php

namespace App\Services;

use App\Models\Store;
use App\Models\StoreDeliveryZone;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class FulfillmentService
{
    public const COD_MAX_AMOUNT = 500000;

    public const INSTANT_FREE_SURCHARGE = 50000;

    public const TIMEZONE = 'Asia/Makassar';

    /**
     * @return Collection<int, StoreDeliveryZone>
     */
    public function zonesForStore(Store $store): Collection
    {
        return $store->activeDeliveryZones()->get();
    }

    public function isStoreOpen(?CarbonInterface $now = null): bool
    {
        $wita = $now ? $now->copy()->setTimezone(self::TIMEZONE) : Carbon::now(self::TIMEZONE);
        $minutes = ($wita->hour * 60) + $wita->minute;

        return $minutes >= (7 * 60) && $minutes <= (20 * 60 + 30);
    }

    public function isInstantAvailable(?CarbonInterface $now = null): bool
    {
        $wita = $now ? $now->copy()->setTimezone(self::TIMEZONE) : Carbon::now(self::TIMEZONE);
        $minutes = ($wita->hour * 60) + $wita->minute;

        return $minutes >= (7 * 60) && $minutes <= (19 * 60 + 30);
    }

    /**
     * Menghasilkan daftar slot dinamis berdasarkan waktu WITA saat ini (Alfagift & Fore style).
     *
     * @return array<string, list<array{value: string, label: string, date: string, badge: string}>>
     */
    public function availableSlotsByService(?CarbonInterface $now = null): array
    {
        $wita = $now ? $now->copy()->setTimezone(self::TIMEZONE) : Carbon::now(self::TIMEZONE);
        $today = $wita->toDateString();
        $tomorrow = $wita->copy()->addDay()->toDateString();
        $currentMinutes = ($wita->hour * 60) + $wita->minute;

        // 1. Instant Delivery (60-90 menit)
        $instantSlots = [];
        if ($this->isInstantAvailable($wita)) {
            $instantSlots[] = [
                'value' => 'Instan Hari Ini (Estimasi 60–90 menit)',
                'label' => 'Kirim Sekarang · Estimasi 60–90 menit',
                'date' => $today,
                'badge' => 'Tercepat',
            ];
        } else {
            $instantSlots[] = [
                'value' => 'Instan Besok Pagi (Mulai 07:30 WITA)',
                'label' => 'Gerai tutup saat ini · Dikirim Besok 07:30 WITA',
                'date' => $tomorrow,
                'badge' => 'Besok Pagi',
            ];
        }

        // 2. Scheduled Delivery (Cut-off 1 jam sebelum jendela kirim)
        $scheduledSlots = [];
        $windows = [
            ['cutoff' => 7 * 60, 'label' => 'Pagi (08:00 - 11:00 WITA)'],
            ['cutoff' => 12 * 60, 'label' => 'Siang (13:00 - 16:00 WITA)'],
            ['cutoff' => 16 * 60, 'label' => 'Sore (17:00 - 20:00 WITA)'],
        ];

        foreach ($windows as $window) {
            if ($currentMinutes < $window['cutoff']) {
                $scheduledSlots[] = [
                    'value' => 'Hari Ini · '.$window['label'],
                    'label' => 'Hari Ini · '.$window['label'],
                    'date' => $today,
                    'badge' => 'Same-Day',
                ];
            }
        }

        $scheduledSlots[] = [
            'value' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'label' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'date' => $tomorrow,
            'badge' => 'Terjadwal',
        ];
        $scheduledSlots[] = [
            'value' => 'Besok · Siang (13:00 - 16:00 WITA)',
            'label' => 'Besok · Siang (13:00 - 16:00 WITA)',
            'date' => $tomorrow,
            'badge' => 'Terjadwal',
        ];

        // 3. Pickup (Fore Coffee style: Ready in 15-30 min or Scheduled Pickup)
        $pickupSlots = [];
        if ($this->isStoreOpen($wita)) {
            $pickupSlots[] = [
                'value' => 'Ambil Sekarang (Siap dalam 15–30 menit)',
                'label' => 'Ambil Sekarang · Siap dalam 15–30 menit',
                'date' => $today,
                'badge' => 'Siap Cepat',
            ];
        }
        foreach ($windows as $window) {
            if ($currentMinutes < $window['cutoff'] + 60) {
                $pickupSlots[] = [
                    'value' => 'Ambil Hari Ini · '.$window['label'],
                    'label' => 'Hari Ini · '.$window['label'],
                    'date' => $today,
                    'badge' => 'Hari Ini',
                ];
            }
        }
        $pickupSlots[] = [
            'value' => 'Ambil Besok · Pagi (08:00 - 11:00 WITA)',
            'label' => 'Besok · Pagi (08:00 - 11:00 WITA)',
            'date' => $tomorrow,
            'badge' => 'Besok',
        ];

        // 4. B2B Morning Supply (Indogrosir / HORECA Dawn Slot)
        $b2bSlots = [
            [
                'value' => 'Subuh B2B · 05:30 - 07:30 WITA',
                'label' => 'Pengiriman Subuh HORECA (05:30 – 07:30 WITA)',
                'date' => $tomorrow,
                'badge' => 'Prioritas Dapur',
            ],
            [
                'value' => 'Pagi B2B · 08:00 - 10:30 WITA',
                'label' => 'Pengiriman Pagi Usaha (08:00 – 10:30 WITA)',
                'date' => $tomorrow,
                'badge' => 'Reguler B2B',
            ],
            [
                'value' => 'Ambil Gudang · 07:00 - 16:00 WITA',
                'label' => 'Ambil Sendiri di Gudang Cabang (Rp 0)',
                'date' => $tomorrow,
                'badge' => 'Pick Up',
            ],
        ];

        return [
            'instant' => $instantSlots,
            'scheduled' => $scheduledSlots,
            'pickup' => $pickupSlots,
            'b2b_morning' => $b2bSlots,
        ];
    }

    /**
     * Menghitung ongkir dinamis berdasarkan mode fulfillment, jenis layanan, dan zona jarak.
     *
     * @return array{delivery_fee: int, base_fee: int, is_free: bool, free_min: int, remaining_for_free: int}
     */
    public function calculateFee(
        Store $store,
        string $fulfillmentType,
        string $deliveryService,
        ?StoreDeliveryZone $zone,
        int $subtotal
    ): array {
        if ($fulfillmentType === 'pickup') {
            return [
                'delivery_fee' => 0,
                'base_fee' => 0,
                'is_free' => true,
                'free_min' => 0,
                'remaining_for_free' => 0,
            ];
        }

        $zoneBaseFee = $zone?->delivery_fee ?? $store->delivery_fee ?? 10000;
        $instantExtra = $deliveryService === 'instant' ? ($zone?->instant_extra_fee ?? 5000) : 0;
        $baseFee = $zoneBaseFee + $instantExtra;

        $freeMin = $store->free_delivery_min ?? 100000;
        if ($deliveryService === 'instant') {
            $freeMin += self::INSTANT_FREE_SURCHARGE;
        }

        $isFree = $subtotal >= $freeMin;

        return [
            'delivery_fee' => $isFree ? 0 : $baseFee,
            'base_fee' => $baseFee,
            'is_free' => $isFree,
            'free_min' => $freeMin,
            'remaining_for_free' => max(0, $freeMin - $subtotal),
        ];
    }

    public function generatePickupCode(): string
    {
        return 'PK-'.str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function isCodAllowed(int $totalAmount, string $channel = 'retail'): bool
    {
        if ($channel !== 'retail') {
            return false;
        }

        return $totalAmount <= self::COD_MAX_AMOUNT;
    }

    public function resolveDeliveryDateFromSlot(string $slot, ?CarbonInterface $now = null): string
    {
        $wita = $now ? $now->copy()->setTimezone(self::TIMEZONE) : Carbon::now(self::TIMEZONE);

        if (str_contains(strtolower($slot), 'besok') || str_contains(strtolower($slot), 'b2b')) {
            return $wita->copy()->addDay()->toDateString();
        }

        return $wita->toDateString();
    }
}
