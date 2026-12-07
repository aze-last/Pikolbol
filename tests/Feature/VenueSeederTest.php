<?php

namespace Tests\Feature;

use App\Enums\CourtType;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\PriceRule;
use App\Models\RentalItem;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VenueSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent(): void
    {
        // First seed
        $this->seed(DatabaseSeeder::class);

        self::assertEquals(4, Court::query()->count());
        self::assertEquals(2, Court::query()->where('type', CourtType::Indoor)->count());
        self::assertEquals(2, Court::query()->where('type', CourtType::Outdoor)->count());
        self::assertEquals(7, OperatingHour::query()->count());
        self::assertGreaterThanOrEqual(2, PriceRule::query()->count());
        self::assertGreaterThanOrEqual(2, RentalItem::query()->count());
        self::assertEquals('30000', Setting::query()->where('key', 'default_price_per_hour_centavos')->value('value'));
        self::assertEquals('30', Setting::query()->where('key', 'slot_minutes')->value('value'));
        self::assertEquals('5', Setting::query()->where('key', 'rental_grace_minutes')->value('value'));

        // Schema column checks
        self::assertTrue(Schema::hasColumns('courts', ['id', 'name', 'type', 'surface', 'notes', 'is_active', 'sort_order']));
        self::assertTrue(Schema::hasColumns('operating_hours', ['id', 'day_of_week', 'open_time', 'close_time', 'is_closed']));
        self::assertTrue(Schema::hasColumns('closures', ['id', 'date', 'reason', 'court_id']));
        self::assertTrue(Schema::hasColumns('price_rules', ['id', 'name', 'court_id', 'day_of_week', 'start_time', 'end_time', 'price_per_hour_centavos', 'priority']));
        self::assertTrue(Schema::hasColumns('rental_items', ['id', 'name', 'stock_total', 'price_per_block_centavos', 'block_minutes', 'late_fee_per_block_centavos', 'deposit_centavos', 'is_active']));
        self::assertTrue(Schema::hasColumns('settings', ['id', 'key', 'value']));
        self::assertTrue(Schema::hasColumns('audit_logs', ['id', 'user_id', 'action', 'subject_type', 'subject_id', 'before_json', 'after_json']));

        // Second seed to prove idempotency
        $this->seed(DatabaseSeeder::class);

        self::assertEquals(4, Court::query()->count());
        self::assertEquals(2, Court::query()->where('type', CourtType::Indoor)->count());
        self::assertEquals(2, Court::query()->where('type', CourtType::Outdoor)->count());
        self::assertEquals(7, OperatingHour::query()->count());
        self::assertGreaterThanOrEqual(2, PriceRule::query()->count());
        self::assertGreaterThanOrEqual(2, RentalItem::query()->count());
        self::assertEquals('30000', Setting::query()->where('key', 'default_price_per_hour_centavos')->value('value'));
        self::assertEquals('30', Setting::query()->where('key', 'slot_minutes')->value('value'));
        self::assertEquals('5', Setting::query()->where('key', 'rental_grace_minutes')->value('value'));

        // Verify factory creation works for Court, OperatingHour, Closure, PriceRule, and RentalItem
        Court::factory()->create();
        self::assertEquals(5, Court::query()->count());

        OperatingHour::query()->where('day_of_week', 0)->delete();
        OperatingHour::factory()->create(['day_of_week' => 0]);
        self::assertEquals(7, OperatingHour::query()->count());

        Closure::factory()->create();

        PriceRule::factory()->create();
        self::assertGreaterThanOrEqual(3, PriceRule::query()->count());

        RentalItem::factory()->create();
        self::assertGreaterThanOrEqual(3, RentalItem::query()->count());
    }
}
