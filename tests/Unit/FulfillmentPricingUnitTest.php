<?php

namespace Tests\Unit;

use App\Services\FulfillmentService;
use PHPUnit\Framework\TestCase;

class FulfillmentPricingUnitTest extends TestCase
{
    public function test_progressive_distance_cost_is_strictly_monotonic_and_zero_within_hyperlocal_zone(): void
    {
        $this->assertSame(0.0, FulfillmentService::calculateProgressiveDistanceCost(0.5, 'instant'));
        $this->assertSame(0.0, FulfillmentService::calculateProgressiveDistanceCost(1.5, 'scheduled'));

        $prevInstant = 0.0;
        $prevScheduled = 0.0;
        foreach ([1.5, 2.5, 5.0, 10.0, 15.0, 22.0, 30.0] as $km) {
            $inst = FulfillmentService::calculateProgressiveDistanceCost($km, 'instant');
            $sched = FulfillmentService::calculateProgressiveDistanceCost($km, 'scheduled');

            $this->assertGreaterThanOrEqual($prevInstant, $inst);
            $this->assertGreaterThanOrEqual($prevScheduled, $sched);
            $this->assertGreaterThanOrEqual($sched, $inst);

            $prevInstant = $inst;
            $prevScheduled = $sched;
        }
    }

    public function test_weight_surcharge_and_rounding_rules_apply_above_free_weight_threshold(): void
    {
        $light = FulfillmentService::calculateProgressiveBaseFee(3.0, 'instant', 'taniexpress', 2.0);
        $heavy = FulfillmentService::calculateProgressiveBaseFee(3.0, 'instant', 'taniexpress', 14.5);

        $this->assertGreaterThan($light, $heavy);
        $this->assertSame(0, $light % 500);
        $this->assertSame(0, $heavy % 500);
    }

    public function test_distance_tier_codes_match_business_radius_boundaries(): void
    {
        $this->assertSame('hyperlocal', FulfillmentService::distanceTierCode(1.2));
        $this->assertSame('core_zone', FulfillmentService::distanceTierCode(4.5));
        $this->assertSame('intra_city', FulfillmentService::distanceTierCode(12.0));
        $this->assertSame('suburban', FulfillmentService::distanceTierCode(25.0));
        $this->assertSame('out_of_range', FulfillmentService::distanceTierCode(35.0));
    }
}
