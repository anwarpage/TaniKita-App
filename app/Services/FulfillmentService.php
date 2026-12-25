<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Store;
use App\Models\StoreDeliveryZone;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class FulfillmentService
{
    public const COD_MAX_AMOUNT = 500000;

    public const INSTANT_FREE_SURCHARGE = 50000;

    public const FREE_DELIVERY_SUBSIDY_CAP = 15000;

    public const INSTANT_MAX_RADIUS_KM = 20.0;

    public const SCHEDULED_MAX_RADIUS_KM = 30.0;

    public const HYPERLOCAL_RADIUS_KM = 1.5;

    public const TIMEZONE = 'Asia/Makassar';

    public const DEFAULT_COURIER = 'taniexpress';

    /**
     * Single Source of Truth (SSOT) for TaniKita multi-courier catalog and tariffs,
     * with TaniExpress cold-chain fleet as default.
     *
     * @var array<string, array<string, mixed>>
     */
    public const COURIERS = [
        'taniexpress' => [
            'name' => 'TaniExpress',
            'tagline' => 'Armada Rantai Dingin 4°C Milik TaniKita',
            'is_own_fleet' => true,
            'cold_chain' => true,
            'per_km_mult' => 1.00,
            'eta_ratio' => 0.94,
            'base_freshness' => 97,
            'free_weight_kg' => 10.0,
            'weight_rate_per_kg' => 500,
            'services' => [
                'instant' => ['label' => 'TaniExpress Instan', 'base_hyperlocal' => 6500, 'eta_offset' => -3, 'max_radius_km' => 20.0],
                'scheduled' => ['label' => 'TaniExpress Reguler Terjadwal', 'base_hyperlocal' => 4500, 'eta_offset' => 15, 'max_radius_km' => 30.0],
            ],
        ],
        'gosend' => [
            'name' => 'GoSend',
            'tagline' => 'Pengiriman Instan & SameDay Mitra',
            'is_own_fleet' => false,
            'cold_chain' => false,
            'per_km_mult' => 1.25,
            'eta_ratio' => 0.96,
            'base_freshness' => 84,
            'free_weight_kg' => 10.0,
            'weight_rate_per_kg' => 600,
            'services' => [
                'instant' => ['label' => 'GoSend Instant', 'base_hyperlocal' => 9500, 'eta_offset' => -2, 'max_radius_km' => 20.0],
                'scheduled' => ['label' => 'GoSend SameDay', 'base_hyperlocal' => 7000, 'eta_offset' => 20, 'max_radius_km' => 25.0],
            ],
        ],
        'grabexpress' => [
            'name' => 'GrabExpress',
            'tagline' => 'Kurir Cepat Multi-Titik',
            'is_own_fleet' => false,
            'cold_chain' => false,
            'per_km_mult' => 1.28,
            'eta_ratio' => 0.98,
            'base_freshness' => 83,
            'free_weight_kg' => 10.0,
            'weight_rate_per_kg' => 600,
            'services' => [
                'instant' => ['label' => 'GrabExpress Instant', 'base_hyperlocal' => 10000, 'eta_offset' => 0, 'max_radius_km' => 20.0],
                'scheduled' => ['label' => 'GrabExpress SameDay', 'base_hyperlocal' => 7500, 'eta_offset' => 22, 'max_radius_km' => 25.0],
            ],
        ],
        'paxel' => [
            'name' => 'Paxel Cold-Chain',
            'tagline' => 'Pengiriman Box Berpendingin SameDay',
            'is_own_fleet' => false,
            'cold_chain' => true,
            'per_km_mult' => 1.15,
            'eta_ratio' => 1.15,
            'base_freshness' => 94,
            'free_weight_kg' => 12.0,
            'weight_rate_per_kg' => 500,
            'services' => [
                'instant' => ['label' => 'Paxel SameDay Prioritas', 'base_hyperlocal' => 12000, 'eta_offset' => 15, 'max_radius_km' => 25.0],
                'scheduled' => ['label' => 'Paxel SameDay Frozen/Fresh', 'base_hyperlocal' => 9000, 'eta_offset' => 28, 'max_radius_km' => 30.0],
            ],
        ],
        'lalamove' => [
            'name' => 'Lalamove',
            'tagline' => 'Armada Muatan Besar & Grosir',
            'is_own_fleet' => false,
            'cold_chain' => false,
            'per_km_mult' => 1.22,
            'eta_ratio' => 1.05,
            'base_freshness' => 86,
            'free_weight_kg' => 30.0,
            'weight_rate_per_kg' => 300,
            'services' => [
                'instant' => ['label' => 'Lalamove Instan (Muatan Besar)', 'base_hyperlocal' => 16000, 'eta_offset' => 5, 'max_radius_km' => 30.0],
                'scheduled' => ['label' => 'Lalamove Terjadwal', 'base_hyperlocal' => 13000, 'eta_offset' => 25, 'max_radius_km' => 30.0],
            ],
        ],
    ];

    public function __construct(
        private MlServiceClient $mlClient,
    ) {}

    /**
     * @return list<string>
     */
    public static function courierProviders(): array
    {
        return array_keys(self::COURIERS);
    }

    public static function courierName(string $provider): string
    {
        return (string) (self::COURIERS[$provider]['name'] ?? 'TaniExpress');
    }

    public static function roundTo500(float $amount): int
    {
        return (int) (round(max(0.0, $amount) / 500.0) * 500);
    }

    /**
     * Piecewise linear, strictly monotonic distance cost above the 1.5 km hyperlocal zone.
     */
    public static function calculateProgressiveDistanceCost(float $distanceKm, string $service): float
    {
        $d = max(0.0, $distanceKm);
        if ($d <= self::HYPERLOCAL_RADIUS_KM) {
            return 0.0;
        }

        if ($service === 'instant') {
            [$r1, $r2, $r3] = [2000.0, 2500.0, 3200.0];
        } else {
            [$r1, $r2, $r3] = [1500.0, 1800.0, 2500.0];
        }

        $tier1 = max(0.0, min($d, 5.0) - self::HYPERLOCAL_RADIUS_KM) * $r1;
        $tier2 = max(0.0, min($d, 15.0) - 5.0) * $r2;
        $tier3 = max(0.0, $d - 15.0) * $r3;

        return $tier1 + $tier2 + $tier3;
    }

    public static function calculateProgressiveBaseFee(
        float $distanceKm,
        string $service = 'scheduled',
        string $provider = self::DEFAULT_COURIER,
        float $basketWeightKg = 2.0
    ): int {
        $resolvedProvider = array_key_exists($provider, self::COURIERS) ? $provider : self::DEFAULT_COURIER;
        $svc = $service === 'instant' ? 'instant' : 'scheduled';
        $spec = self::COURIERS[$resolvedProvider];
        $svcSpec = $spec['services'][$svc];

        $distCost = self::calculateProgressiveDistanceCost($distanceKm, $svc);
        $baseDistanceFee = self::roundTo500(((float) $svcSpec['base_hyperlocal']) + ($distCost * (float) $spec['per_km_mult']));
        $excessWeight = max(0.0, $basketWeightKg - (float) $spec['free_weight_kg']);
        $weightSurcharge = $excessWeight > 0
            ? self::roundTo500(ceil($excessWeight) * (float) $spec['weight_rate_per_kg'])
            : 0;

        return $baseDistanceFee + $weightSurcharge;
    }

    public static function distanceTierCode(float $distanceKm): string
    {
        if ($distanceKm <= self::HYPERLOCAL_RADIUS_KM) {
            return 'hyperlocal';
        }
        if ($distanceKm <= 5.0) {
            return 'core_zone';
        }
        if ($distanceKm <= 15.0) {
            return 'intra_city';
        }
        if ($distanceKm <= self::SCHEDULED_MAX_RADIUS_KM) {
            return 'suburban';
        }

        return 'out_of_range';
    }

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
     * Menghasilkan daftar slot dinamis berdasarkan waktu WITA saat ini.
     *
     * @return array<string, list<array{value: string, label: string, date: string, badge: string}>>
     */
    public function availableSlotsByService(?CarbonInterface $now = null): array
    {
        $wita = $now ? $now->copy()->setTimezone(self::TIMEZONE) : Carbon::now(self::TIMEZONE);
        $today = $wita->toDateString();
        $tomorrow = $wita->copy()->addDay()->toDateString();
        $currentMinutes = ($wita->hour * 60) + $wita->minute;

        $instantSlots = [];
        if ($this->isInstantAvailable($wita)) {
            $instantSlots[] = [
                'value' => 'Instan Hari Ini (Estimasi 60–90 menit)',
                'label' => 'Kirim Sekarang · Estimasi 45–90 menit',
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
     * Quotes all couriers (TaniExpress default + 3PL) using pure ML ETA & congestion signals
     * combined with Laravel's deterministic unit-economics pricing rules (SSOT).
     *
     * @param  array<string, mixed>  $cartSummary
     * @return array{source: string, context: array<string, mixed>, serviceability: array<string, mixed>, couriers: list<array<string, mixed>>}
     */
    public function quoteCouriersWithMl(
        Store $store,
        ?StoreDeliveryZone $zone,
        array $cartSummary,
        string $deliveryService = 'instant',
        ?string $weatherOverride = null,
        ?int $hourOverride = null,
        ?float $distanceOverride = null,
        ?float $routeDurationMinutes = null
    ): array {
        $metrics = $this->estimateBasketMetrics($cartSummary);
        $distanceKm = max(0.2, (float) ($distanceOverride ?? ($zone ? max(1.0, ($zone->min_distance_km + $zone->max_distance_km) / 2.0) : 3.5)));
        $activeOrders = Order::query()
            ->where('store_id', $store->id)
            ->whereIn('order_status', ['confirmed', 'preparing', 'out_for_delivery'])
            ->count();

        $storeLoadIndex = round(min(1.0, $activeOrders / 20.0), 2);
        $service = $deliveryService === 'instant' ? 'instant' : 'scheduled';

        $signalPayload = [
            'latitude' => (float) ($store->latitude ?? -3.3194),
            'longitude' => (float) ($store->longitude ?? 114.5908),
            'distance_km' => round($distanceKm, 2),
            'basket_weight_kg' => $metrics['weight_kg'],
            'store_load_index' => $storeLoadIndex,
        ];

        if ($routeDurationMinutes !== null && $routeDurationMinutes > 0) {
            $signalPayload['route_duration_minutes'] = round($routeDurationMinutes, 1);
        }
        if ($weatherOverride !== null && $weatherOverride !== '') {
            $signalPayload['weather_override'] = $weatherOverride;
        }
        if ($hourOverride !== null) {
            $signalPayload['hour_override'] = $hourOverride;
        }

        $signals = $this->mlClient->predictDeliverySignals(
            $signalPayload,
            $weatherOverride !== null || $hourOverride !== null
        );

        return $this->buildCourierQuotes(
            signals: $signals,
            distanceKm: $distanceKm,
            service: $service,
            subtotal: (int) ($cartSummary['subtotal'] ?? 0),
            freeDeliveryMin: (int) ($store->free_delivery_min ?? 100000),
            basketWeightKg: $metrics['weight_kg'],
            perishableRatio: $metrics['perishable_ratio'],
            storeLoadIndex: $storeLoadIndex,
        );
    }

    /**
     * Single Source of Truth pricing & courier ranking engine.
     * Applies progressive unit-economics tariffs, hyperlocal surge shield, capped free-delivery
     * subsidy, and cold-chain radius guardrails on top of ML/fallback ETA & congestion signals.
     *
     * @param  array{source: string, model_version: string, algorithm: string, prediction: array<string, mixed>, context: array<string, mixed>}  $signals
     * @return array{source: string, context: array<string, mixed>, serviceability: array<string, mixed>, couriers: list<array<string, mixed>>}
     */
    public function buildCourierQuotes(
        array $signals,
        float $distanceKm,
        string $service,
        int $subtotal,
        int $freeDeliveryMin,
        float $basketWeightKg,
        float $perishableRatio,
        float $storeLoadIndex
    ): array {
        $svc = $service === 'instant' ? 'instant' : 'scheduled';
        $dist = max(0.2, $distanceKm);
        $prediction = (array) ($signals['prediction'] ?? []);
        $ctx = (array) ($signals['context'] ?? []);

        $rainIntensity = (float) ($ctx['rain_intensity'] ?? 0.0);
        $trafficIdx = (float) ($ctx['traffic_index'] ?? 0.35);
        $delayMultiplier = max(1.0, min(1.65, (float) ($prediction['delay_multiplier'] ?? 1.0)));
        $hybridBaseEta = (float) ($prediction['eta_p50_minutes'] ?? $prediction['eta_minutes'] ?? 35);
        $etaP90Spread = max(6, (int) (($prediction['eta_p90_minutes'] ?? ($hybridBaseEta + 8)) - $hybridBaseEta));

        // Only apply dynamic surge under genuine adverse weather, peak traffic, or high store load
        $isSurgeCondition = $rainIntensity >= 0.25 || $trafficIdx >= 0.72 || $storeLoadIndex >= 0.65;
        $rawSurge = $isSurgeCondition ? min(1.50, $delayMultiplier) : 1.0;

        $isHyperlocal = $dist <= self::HYPERLOCAL_RADIUS_KM;
        $tier = self::distanceTierCode($dist);
        $distanceComponent = self::calculateProgressiveDistanceCost($dist, $svc);

        $couriers = [];
        $thirdPartyFees = [];

        foreach (self::COURIERS as $provider => $spec) {
            $svcSpec = $spec['services'][$svc];
            $isOwn = (bool) $spec['is_own_fleet'];
            $maxRadius = (float) $svcSpec['max_radius_km'];
            $serviceable = $dist <= $maxRadius;

            // Layer 1: Deterministic progressive unit-economics tariff
            $baseDistanceFee = self::roundTo500(((float) $svcSpec['base_hyperlocal']) + ($distanceComponent * (float) $spec['per_km_mult']));
            $excessWeight = max(0.0, $basketWeightKg - (float) $spec['free_weight_kg']);
            $weightSurcharge = $excessWeight > 0
                ? self::roundTo500(ceil($excessWeight) * (float) $spec['weight_rate_per_kg'])
                : 0;
            $baselineFee = $baseDistanceFee + $weightSurcharge;

            // Layer 2: Trust-first surge guardrails + hyperlocal surge shield
            if ($isOwn) {
                $effectiveMult = $isHyperlocal
                    ? min(1.06, 1.0 + (($rawSurge - 1.0) * 0.18))
                    : min(1.25, 1.0 + (($rawSurge - 1.0) * 0.48));
            } else {
                $effectiveMult = $isHyperlocal
                    ? min(1.20, 1.0 + (($rawSurge - 1.0) * 0.55))
                    : min(1.50, $rawSurge);
            }

            $rawFee = self::roundTo500($baselineFee * $effectiveMult);
            $surgeFee = max(0, $rawFee - $baselineFee);

            // Layer 3: Capped free-delivery subsidy (Rp 15.000 max) on own fleet
            $freeDeliverySubsidy = 0;
            if ($isOwn) {
                $effectiveFreeMin = $freeDeliveryMin + ($svc === 'instant' ? self::INSTANT_FREE_SURCHARGE : 0);
                if ($subtotal >= $effectiveFreeMin && $serviceable) {
                    $freeDeliverySubsidy = min($rawFee, self::FREE_DELIVERY_SUBSIDY_CAP);
                }
                $finalFee = max(0, $rawFee - $freeDeliverySubsidy);
                $isFree = $finalFee === 0;
            } else {
                $effectiveFreeMin = 0;
                $isFree = false;
                $finalFee = $rawFee;
                if ($serviceable) {
                    $thirdPartyFees[] = $finalFee;
                }
            }

            $eta = (int) max($isHyperlocal ? 18 : 22, min(180, round($hybridBaseEta * (float) $spec['eta_ratio'] + (int) $svcSpec['eta_offset'])));
            $etaLow = max(14, $eta - ($eta < 30 ? 5 : 7));
            $etaHigh = min(195, $eta + min(12, max(6, (int) round($etaP90Spread * 0.85))));

            $freshnessPenalty = ((! $spec['cold_chain'] && $perishableRatio >= 0.4) ? 12 : 0)
                + (int) ($rainIntensity * 6)
                + (($dist > 15.0 && ! $spec['cold_chain']) ? 8 : 0);
            $freshness = (int) max(60, min(99, (int) $spec['base_freshness'] - $freshnessPenalty));

            $costComponent = max(0.0, 100.0 - ($finalFee / 550.0));
            $etaComponent = max(0.0, 100.0 - ($eta * 0.65));
            $ownBonus = $isOwn ? 12.0 : 0.0;
            $heavyBonus = ($provider === 'lalamove' && $basketWeightKg >= 15.0) ? 16.0 : 0.0;
            $rankScore = $serviceable
                ? round(0.45 * $costComponent + 0.30 * $etaComponent + 0.25 * $freshness + $ownBonus + $heavyBonus, 2)
                : -1.0;

            $unserviceableReason = null;
            if (! $serviceable) {
                $unserviceableReason = ($svc === 'instant' && $dist <= self::SCHEDULED_MAX_RADIUS_KM)
                    ? 'Layanan Instan maksimal '.((int) $maxRadius).' km untuk menjaga kualitas 4°C. Gunakan Reguler Terjadwal atau ganti gerai terdekat.'
                    : 'Jarak '.number_format($dist, 1, ',', '.').' km melebihi batas layanan '.$spec['name'].' ('.((int) $maxRadius).' km). Pilih gerai TaniKita terdekat atau Ambil di Gerai.';
            }

            $summaryParts = ['Tarif jarak '.number_format($dist, 1, ',', '.').' km: Rp '.number_format($baseDistanceFee, 0, ',', '.')];
            if ($weightSurcharge > 0) {
                $summaryParts[] = 'Beban berat: +Rp '.number_format($weightSurcharge, 0, ',', '.');
            }
            if ($surgeFee > 0) {
                $summaryParts[] = ($isHyperlocal && $isOwn ? 'Penyesuaian ringan jam sibuk: +Rp ' : 'Penyesuaian cuaca & jam sibuk: +Rp ')
                    .number_format($surgeFee, 0, ',', '.');
            } else {
                $summaryParts[] = 'Tanpa biaya lonjakan';
            }
            if ($freeDeliverySubsidy > 0) {
                $summaryParts[] = 'Subsidi gratis ongkir: −Rp '.number_format($freeDeliverySubsidy, 0, ',', '.');
            }

            $couriers[] = [
                'provider' => $provider,
                'name' => $spec['name'],
                'service_name' => $svcSpec['label'],
                'tagline' => $spec['tagline'],
                'is_own_fleet' => $isOwn,
                'cold_chain' => (bool) $spec['cold_chain'],
                'serviceable' => $serviceable,
                'max_radius_km' => $maxRadius,
                'unserviceable_reason' => $unserviceableReason,
                'baseline_fee' => $baselineFee,
                'optimized_fee' => $finalFee,
                'raw_ml_fee' => $rawFee,
                'is_free' => $isFree,
                'free_min' => $effectiveFreeMin,
                'free_delivery_subsidy' => $freeDeliverySubsidy,
                'free_delivery_subsidy_cap' => $isOwn ? self::FREE_DELIVERY_SUBSIDY_CAP : 0,
                'eta_minutes' => $eta,
                'eta_label' => $etaLow.'–'.$etaHigh.' mnt',
                'freshness_score' => $freshness,
                'ml_score' => $rankScore,
                'recommended' => false,
                'ml_saving' => 0,
                'reason' => '',
                'fee_breakdown' => [
                    'distance_tier' => $tier,
                    'base_distance_fee' => $baseDistanceFee,
                    'weight_surcharge' => $weightSurcharge,
                    'ml_surge_fee' => $surgeFee,
                    'surge_multiplier' => round($effectiveMult, 3),
                    'surge_shield_applied' => $isHyperlocal && $isSurgeCondition,
                    'free_delivery_subsidy' => $freeDeliverySubsidy,
                    'subsidy_cap' => $isOwn ? self::FREE_DELIVERY_SUBSIDY_CAP : 0,
                    'summary' => implode(' · ', $summaryParts),
                ],
            ];
        }

        $min3pl = ! empty($thirdPartyFees) ? min($thirdPartyFees) : 0;
        $serviceableList = array_values(array_filter($couriers, fn (array $c): bool => (bool) $c['serviceable']));
        $bestProvider = null;
        if (! empty($serviceableList)) {
            usort($serviceableList, fn (array $a, array $b): int => $b['ml_score'] <=> $a['ml_score']);
            $bestProvider = $serviceableList[0]['provider'];
        }

        foreach ($couriers as &$item) {
            $item['recommended'] = $bestProvider !== null && $item['provider'] === $bestProvider;
            if ($item['is_own_fleet'] && $item['serviceable'] && $min3pl > $item['optimized_fee']) {
                $item['ml_saving'] = $min3pl - $item['optimized_fee'];
            }

            if (! $item['serviceable']) {
                $item['reason'] = $item['unserviceable_reason'] ?? 'Di luar jangkauan layanan kurir ini';
            } elseif ($item['is_own_fleet']) {
                $item['reason'] = $item['is_free']
                    ? 'Gratis ongkir + rantai dingin 4°C terjaga'
                    : ($item['free_delivery_subsidy'] > 0
                        ? 'Subsidi ongkir Rp '.number_format($item['free_delivery_subsidy'], 0, ',', '.').' aktif · Rantai dingin 4°C'
                        : ($item['ml_saving'] > 0
                            ? 'Hemat Rp '.number_format($item['ml_saving'], 0, ',', '.').' dibanding kurir 3PL · Rantai dingin 4°C'
                            : 'Armada internal dengan kontrol suhu 4°C'));
            } elseif ($item['provider'] === 'paxel') {
                $item['reason'] = 'Opsi box berpendingin untuk produk beku & segar';
            } elseif ($item['provider'] === 'lalamove') {
                $item['reason'] = 'Ideal untuk belanja berat / partai besar (> 15 kg)';
            } else {
                $item['reason'] = 'Kurir mitra on-demand alternatif';
            }
        }
        unset($item);

        usort($couriers, function (array $a, array $b): int {
            $sDiff = ($a['serviceable'] ? 0 : 1) <=> ($b['serviceable'] ? 0 : 1);
            if ($sDiff !== 0) {
                return $sDiff;
            }
            $ownDiff = ($a['is_own_fleet'] ? 0 : 1) <=> ($b['is_own_fleet'] ? 0 : 1);
            if ($ownDiff !== 0) {
                return $ownDiff;
            }

            return $b['ml_score'] <=> $a['ml_score'];
        });

        $instantAvailable = $dist <= self::INSTANT_MAX_RADIUS_KM;
        $scheduledAvailable = $dist <= self::SCHEDULED_MAX_RADIUS_KM;
        $isServiceable = $svc === 'instant' ? $instantAvailable : $scheduledAvailable;
        $serviceabilityReason = null;
        if (! $scheduledAvailable) {
            $serviceabilityReason = 'Jarak '.number_format($dist, 1, ',', '.').' km melebihi batas pengantaran retail ('.((int) self::SCHEDULED_MAX_RADIUS_KM).' km). Silakan pindah ke gerai TaniKita terdekat atau pilih Ambil di Gerai.';
        } elseif ($svc === 'instant' && ! $instantAvailable) {
            $serviceabilityReason = 'Pengiriman Instan tersedia hingga '.((int) self::INSTANT_MAX_RADIUS_KM).' km untuk menjaga kesegaran 4°C. Gunakan Reguler Terjadwal atau pindah ke gerai terdekat.';
        }

        return [
            'source' => (string) ($signals['source'] ?? 'fallback'),
            'context' => array_merge($ctx, [
                'distance_km' => round($dist, 2),
                'perishable_ratio' => round($perishableRatio, 2),
                'free_delivery_subsidy_cap' => self::FREE_DELIVERY_SUBSIDY_CAP,
                'delay_multiplier' => $delayMultiplier,
                'eta_p50_minutes' => (int) ($prediction['eta_p50_minutes'] ?? round($hybridBaseEta)),
                'eta_p90_minutes' => (int) ($prediction['eta_p90_minutes'] ?? round($hybridBaseEta + 8)),
                'model_version' => (string) ($signals['model_version'] ?? 'deterministic-fallback'),
                'algorithm' => (string) ($signals['algorithm'] ?? 'Deterministic Heuristic Fallback'),
            ]),
            'serviceability' => [
                'is_serviceable' => $isServiceable,
                'instant_available' => $instantAvailable,
                'scheduled_available' => $scheduledAvailable,
                'max_instant_km' => self::INSTANT_MAX_RADIUS_KM,
                'max_scheduled_km' => self::SCHEDULED_MAX_RADIUS_KM,
                'reason' => $serviceabilityReason,
            ],
            'couriers' => $couriers,
        ];
    }

    /**
     * Calculates final delivery fee for a selected courier & service, with full backward compatibility.
     *
     * @param  ?array<string, mixed>  $mlQuote
     * @return array{delivery_fee: int, base_fee: int, is_free: bool, free_min: int, free_delivery_subsidy: int, remaining_for_free: int, courier_provider: string, courier_service_name: string, eta_minutes: int, serviceable: bool, unserviceable_reason: ?string, ml_context: ?array<string, mixed>}
     */
    public function calculateFee(
        Store $store,
        string $fulfillmentType,
        string $deliveryService,
        ?StoreDeliveryZone $zone,
        int $subtotal,
        string $courierProvider = self::DEFAULT_COURIER,
        ?array $mlQuote = null
    ): array {
        if ($fulfillmentType === 'pickup') {
            return [
                'delivery_fee' => 0,
                'base_fee' => 0,
                'is_free' => true,
                'free_min' => 0,
                'free_delivery_subsidy' => 0,
                'remaining_for_free' => 0,
                'courier_provider' => 'pickup',
                'courier_service_name' => 'Ambil di Gerai (Click & Collect)',
                'eta_minutes' => 30,
                'serviceable' => true,
                'unserviceable_reason' => null,
                'ml_context' => null,
            ];
        }

        $provider = array_key_exists($courierProvider, self::COURIERS) ? $courierProvider : self::DEFAULT_COURIER;
        $svc = $deliveryService === 'instant' ? 'instant' : 'scheduled';

        if ($mlQuote !== null && ! empty($mlQuote['couriers'])) {
            $matched = collect($mlQuote['couriers'])->firstWhere('provider', $provider)
                ?? $mlQuote['couriers'][0];

            $freeMin = (int) ($matched['free_min'] ?? 0);

            return [
                'delivery_fee' => (int) $matched['optimized_fee'],
                'base_fee' => (int) $matched['baseline_fee'],
                'is_free' => (bool) $matched['is_free'],
                'free_min' => $freeMin,
                'free_delivery_subsidy' => (int) ($matched['free_delivery_subsidy'] ?? 0),
                'remaining_for_free' => $freeMin > 0 ? max(0, $freeMin - $subtotal) : 0,
                'courier_provider' => (string) $matched['provider'],
                'courier_service_name' => (string) $matched['service_name'],
                'eta_minutes' => (int) ($matched['eta_minutes'] ?? ($zone?->estimated_minutes ?? 60)),
                'serviceable' => (bool) ($matched['serviceable'] ?? true),
                'unserviceable_reason' => isset($matched['unserviceable_reason']) ? (string) $matched['unserviceable_reason'] : null,
                'ml_context' => $mlQuote['context'] ?? null,
            ];
        }

        $spec = self::COURIERS[$provider];
        $svcSpec = $spec['services'][$svc];
        $distanceKm = $zone ? max(1.0, ($zone->min_distance_km + $zone->max_distance_km) / 2.0) : 3.5;
        $serviceable = $distanceKm <= (float) $svcSpec['max_radius_km'];
        $baseFee = self::calculateProgressiveBaseFee($distanceKm, $svc, $provider);

        $freeDeliverySubsidy = 0;
        if ($spec['is_own_fleet']) {
            $freeMin = ($store->free_delivery_min ?? 100000) + ($svc === 'instant' ? self::INSTANT_FREE_SURCHARGE : 0);
            if ($subtotal >= $freeMin && $serviceable) {
                $freeDeliverySubsidy = min($baseFee, self::FREE_DELIVERY_SUBSIDY_CAP);
            }
            $deliveryFee = max(0, $baseFee - $freeDeliverySubsidy);
            $isFree = $deliveryFee === 0;
        } else {
            $freeMin = 0;
            $isFree = false;
            $deliveryFee = $baseFee;
        }

        return [
            'delivery_fee' => $deliveryFee,
            'base_fee' => $baseFee,
            'is_free' => $isFree,
            'free_min' => $freeMin,
            'free_delivery_subsidy' => $freeDeliverySubsidy,
            'remaining_for_free' => $freeMin > 0 ? max(0, $freeMin - $subtotal) : 0,
            'courier_provider' => $provider,
            'courier_service_name' => (string) $svcSpec['label'],
            'eta_minutes' => (int) ($zone?->estimated_minutes ?? 60),
            'serviceable' => $serviceable,
            'unserviceable_reason' => $serviceable ? null : 'Lokasi melebihi batas jarak layanan kurir ini.',
            'ml_context' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $cartSummary
     * @return array{weight_kg: float, perishable_ratio: float}
     */
    public function estimateBasketMetrics(array $cartSummary): array
    {
        $items = $cartSummary['items'] ?? [];
        if (empty($items)) {
            return ['weight_kg' => 2.0, 'perishable_ratio' => 0.5];
        }

        $totalWeightKg = 0.0;
        $totalQty = 0;
        $perishableQty = 0;

        foreach ($items as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $totalQty += $qty;

            $variant = $item['variant'] ?? null;
            $unitType = $variant?->unit_type ?? 'pack';
            $unitValue = (float) ($variant?->unit_value ?? 1);

            $itemWeightKg = match ($unitType) {
                'gram', 'ml' => ($unitValue / 1000.0) * $qty,
                'kg', 'liter' => $unitValue * $qty,
                default => 0.5 * $qty,
            };
            $totalWeightKg += max(0.25, $itemWeightKg);

            $layer = $item['product']?->category?->layer ?? 'fresh';
            if (in_array($layer, ['fresh', 'value_added'], true)) {
                $perishableQty += $qty;
            }
        }

        return [
            'weight_kg' => round(min(150.0, max(0.5, $totalWeightKg)), 2),
            'perishable_ratio' => round($totalQty > 0 ? ($perishableQty / $totalQty) : 0.5, 2),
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
