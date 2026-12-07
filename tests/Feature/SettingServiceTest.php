<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SettingServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ensure settings table has defaults seeded
        $this->seedSettingDefaults();
    }

    protected function seedSettingDefaults(): void
    {
        $defaults = [
            ['key' => 'default_price_per_hour_centavos', 'value' => '30000'],
            ['key' => 'slot_minutes', 'value' => '30'],
            ['key' => 'min_booking_minutes', 'value' => '60'],
            ['key' => 'max_booking_minutes', 'value' => '120'],
            ['key' => 'max_active_bookings_per_player', 'value' => '3'],
            ['key' => 'max_advance_days', 'value' => '7'],
            ['key' => 'buffer_minutes', 'value' => '0'],
            ['key' => 'payment_hold_minutes', 'value' => '30'],
            ['key' => 'cancel_cutoff_hours', 'value' => '2'],
            ['key' => 'checkin_grace_minutes', 'value' => '15'],
            ['key' => 'extension_allowed', 'value' => 'true'],
            ['key' => 'overtime_policy', 'value' => 'charge'],
            ['key' => 'rental_grace_minutes', 'value' => '5'],
            ['key' => 'venue_name', 'value' => 'Pickleball Venue'],
            ['key' => 'venue_address', 'value' => '123 Court Street'],
            ['key' => 'venue_contact', 'value' => '+639171234567'],
            ['key' => 'payment_instructions', 'value' => 'Pay via GCash or Maya QR'],
            ['key' => 'cancellation_policy_text', 'value' => 'Cancellations within 2 hours of start are non-refundable.'],
        ];

        foreach ($defaults as $default) {
            Setting::firstOrCreate($default);
        }
    }

    public function test_defaults_returns_all_spec_keys(): void
    {
        $service = app(SettingService::class);
        $defaults = $service->defaults();

        $expectedKeys = [
            'default_price_per_hour_centavos',
            'slot_minutes',
            'min_booking_minutes',
            'max_booking_minutes',
            'max_active_bookings_per_player',
            'max_advance_days',
            'buffer_minutes',
            'payment_hold_minutes',
            'cancel_cutoff_hours',
            'checkin_grace_minutes',
            'extension_allowed',
            'overtime_policy',
            'rental_grace_minutes',
            'venue_name',
            'venue_address',
            'venue_contact',
            'payment_instructions',
            'cancellation_policy_text',
        ];

        foreach ($expectedKeys as $key) {
            self::assertArrayHasKey($key, $defaults, "Missing key: {$key}");
        }

        // Verify specific default values from spec.md §7.1
        self::assertEquals('30000', $defaults['default_price_per_hour_centavos']);
        self::assertEquals('30', $defaults['slot_minutes']);
        self::assertEquals('60', $defaults['min_booking_minutes']);
        self::assertEquals('120', $defaults['max_booking_minutes']);
        self::assertEquals('3', $defaults['max_active_bookings_per_player']);
        self::assertEquals('7', $defaults['max_advance_days']);
        self::assertEquals('0', $defaults['buffer_minutes']);
        self::assertEquals('30', $defaults['payment_hold_minutes']);
        self::assertEquals('2', $defaults['cancel_cutoff_hours']);
        self::assertEquals('15', $defaults['checkin_grace_minutes']);
        self::assertEquals('true', $defaults['extension_allowed']);
        self::assertEquals('charge', $defaults['overtime_policy']);
        self::assertEquals('5', $defaults['rental_grace_minutes']);
    }

    public function test_get_falls_back_to_defaults_then_default_parameter(): void
    {
        $service = app(SettingService::class);

        // Get existing setting
        $value = $service->get('default_price_per_hour_centavos');
        self::assertEquals('30000', $value);

        // Get non-existent key with default
        $value = $service->get('nonexistent_key', 'fallback_value');
        self::assertEquals('fallback_value', $value);
    }

    public function test_get_int_returns_integer(): void
    {
        $service = app(SettingService::class);

        $value = $service->getInt('default_price_per_hour_centavos');
        self::assertIsInt($value);
        self::assertEquals(30000, $value);

        $value = $service->getInt('slot_minutes');
        self::assertIsInt($value);
        self::assertEquals(30, $value);

        $value = $service->getInt('nonexistent_key', 999);
        self::assertEquals(999, $value);
    }

    public function test_get_bool_parses_true_false_zero(): void
    {
        $service = app(SettingService::class);

        // Seed required Setting rows for bool parsing test
        Setting::firstOrCreate(['key' => 'any_key_with_1', 'value' => '1']);
        Setting::firstOrCreate(['key' => 'any_key_with_false', 'value' => 'false']);
        Setting::firstOrCreate(['key' => 'any_key_with_0', 'value' => '0']);

        // 'true' and '1' should be true
        self::assertTrue($service->getBool('extension_allowed'));
        self::assertTrue($service->getBool('any_key_with_1'));

        // 'false' and '0' should be false
        self::assertFalse($service->getBool('any_key_with_false'));
        self::assertFalse($service->getBool('any_key_with_0'));
    }

    public function test_set_persists_and_records_audit_log(): void
    {
        $service = app(SettingService::class);

        $admin = User::factory()->admin()->create();

        // Set a new setting value
        $service->set('test_setting', 'test_value', $admin);

        // Verify the setting is persisted in DB
        $this->assertEquals('test_value', Setting::where('key', 'test_setting')->value('value'));

        // Verify audit log entry was created
        $this->assertCount(1, AuditLog::all());

        $audit = AuditLog::first();
        self::assertEquals($admin->id, $audit->user_id);
        self::assertEquals('App\Models\Setting', $audit->subject_type);
        // AuditLog casts before_json and after_json to 'array', so assert accordingly
        self::assertNull($audit->before_json);
        self::assertEquals(['key' => 'test_setting', 'value' => 'test_value'], $audit->after_json);

        Setting::where('key', 'default_price_per_hour_centavos')->delete();
        self::assertEquals('30000', $service->get('default_price_per_hour_centavos'));
    }

    public function test_set_overrides_seeded_value_on_subsequent_get(): void
    {
        $service = app(SettingService::class);

        $admin = User::factory()->admin()->create();

        // Override a seeded setting
        $service->set('default_price_per_hour_centavos', '99999', $admin);

        // Subsequent getInt should return the overridden value
        self::assertEquals(99999, $service->getInt('default_price_per_hour_centavos'));

        // Subsequent get should return the overridden string value
        self::assertEquals('99999', $service->get('default_price_per_hour_centavos'));
    }
}
