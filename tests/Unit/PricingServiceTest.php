<?php

namespace Tests\Unit;

use App\Models\Court;
use App\Models\PriceRule;
use App\Models\Setting;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Court $court;

    protected PriceRule $globalRule;

    protected PriceRule $primeRule;

    protected PriceRule $mondayRule;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::firstOrCreate(['key' => 'default_price_per_hour_centavos'], ['value' => '30000']);
        Setting::firstOrCreate(['key' => 'slot_minutes'], ['value' => '30']);

        $this->court = Court::factory()->create(['name' => 'Court A', 'type' => 'indoor']);

        $this->globalRule = PriceRule::factory()->create(['name' => 'Global Base', 'court_id' => null, 'day_of_week' => null, 'start_time' => '00:00', 'end_time' => '23:59', 'price_per_hour_centavos' => 30000, 'priority' => 0]);

        $this->primeRule = PriceRule::factory()->create(['name' => 'Prime Evening', 'court_id' => null, 'day_of_week' => null, 'start_time' => '17:00', 'end_time' => '22:00', 'price_per_hour_centavos' => 40000, 'priority' => 1]);

        $this->mondayRule = PriceRule::factory()->create(['name' => 'Monday Special', 'court_id' => null, 'day_of_week' => 1, 'start_time' => '00:00', 'end_time' => '23:59', 'price_per_hour_centavos' => 35000, 'priority' => 1]);
    }

    public function test_fallback_rate_returns_default_when_no_price_rule_matches(): void
    {
        PriceRule::query()->delete();

        $service = app(PricingService::class);
        $rate = $service->hourlyRateFor($this->court, CarbonImmutable::parse('2026-01-14 04:00:00', 'UTC'));
        self::assertIsInt($rate);
        self::assertSame(30000, $rate);
    }

    public function test_slot_price_returns_integer_never_float(): void
    {
        PriceRule::query()->delete();

        $service = app(PricingService::class);
        $price = $service->slotPriceCentavos($this->court, CarbonImmutable::parse('2026-01-14 04:00:00', 'UTC'));
        self::assertIsInt($price);
        self::assertSame(15000, $price);
    }

    public function test_utc_to_manila_timezone_matches_prime_rule(): void
    {
        $service = app(PricingService::class);
        $manilaTime = CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC')->setTimezone('Asia/Manila');
        self::assertSame('18:00', $manilaTime->format('H:i'));
        self::assertSame(40000, $service->hourlyRateFor($this->court, CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC')));
    }

    public function test_utc_to_manila_midnight_cross_match_monday_not_sunday(): void
    {
        $service = app(PricingService::class);
        $dt = CarbonImmutable::parse('2026-01-11 16:00:00', 'UTC')->setTimezone('Asia/Manila');
        self::assertSame('00:00', $dt->format('H:i'));
        self::assertSame(1, $dt->dayOfWeek);
        self::assertSame(35000, $service->hourlyRateFor($this->court, CarbonImmutable::parse('2026-01-11 16:00:00', 'UTC')));
    }

    public function test_priority_higher_wins(): void
    {
        $service = app(PricingService::class);
        self::assertSame(40000, $service->hourlyRateFor($this->court, CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC')));
    }

    public function test_court_specific_rule_wins_when_priorities_tie(): void
    {
        PriceRule::factory()->create(['name' => 'Court A VIP', 'court_id' => $this->court->id, 'day_of_week' => null, 'start_time' => '00:00', 'end_time' => '23:59', 'price_per_hour_centavos' => 50000, 'priority' => 1]);

        $service = app(PricingService::class);
        self::assertSame(50000, $service->hourlyRateFor($this->court, CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC')));
    }

    public function test_quote_range_centavos_sums_across_boundary_transitions(): void
    {
        $service = app(PricingService::class);
        $total = $service->quoteRangeCentavos($this->court, CarbonImmutable::parse('2026-01-13 08:30:00', 'UTC'), 60);
        self::assertIsInt($total);
        self::assertSame(35000, $total);
    }

    public function test_quote_range_centavos_within_single_slot(): void
    {
        $service = app(PricingService::class);
        $total = $service->quoteRangeCentavos($this->court, CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'), 30);
        self::assertIsInt($total);
        self::assertSame(15000, $total);
    }
}
