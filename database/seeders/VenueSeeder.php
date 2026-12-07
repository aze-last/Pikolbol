<?php

namespace Database\Seeders;

use App\Enums\CourtType;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\PriceRule;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Services\SiteSettingService;
use Illuminate\Database\Seeder;

class VenueSeeder extends Seeder
{
    /**
     * Seed the application's venue data.
     */
    public function run(): void
    {
        // 4 Courts - idempotent on name
        Court::firstOrCreate(['name' => 'Court 1'], [
            'type' => CourtType::Indoor,
            'surface' => 'Acrylic',
            'sort_order' => 1,
        ]);

        Court::firstOrCreate(['name' => 'Court 2'], [
            'type' => CourtType::Indoor,
            'surface' => 'Acrylic',
            'sort_order' => 2,
        ]);

        Court::firstOrCreate(['name' => 'Court 3'], [
            'type' => CourtType::Outdoor,
            'surface' => 'Concrete',
            'sort_order' => 3,
        ]);

        Court::firstOrCreate(['name' => 'Court 4'], [
            'type' => CourtType::Outdoor,
            'surface' => 'Concrete',
            'sort_order' => 4,
        ]);

        // 7 OperatingHour rows - idempotent on day_of_week
        for ($day = 0; $day <= 6; $day++) {
            OperatingHour::firstOrCreate(
                ['day_of_week' => $day],
                [
                    'open_time' => '06:00',
                    'close_time' => '22:00',
                    'is_closed' => false,
                ]
            );
        }

        // 2 PriceRule rows - idempotent on name
        PriceRule::firstOrCreate(['name' => 'Off-Peak Morning'], [
            'start_time' => '06:00',
            'end_time' => '11:00',
            'price_per_hour_centavos' => 25000,
            'priority' => 5,
        ]);

        PriceRule::firstOrCreate(['name' => 'Prime Evening'], [
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour_centavos' => 40000,
            'priority' => 10,
        ]);

        // 2 RentalItem rows - idempotent on name
        RentalItem::firstOrCreate(['name' => 'Carbon Paddle'], [
            'stock_total' => 12,
            'price_per_block_centavos' => 5000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 2500,
            'deposit_centavos' => 10000,
            'is_active' => true,
        ]);

        RentalItem::firstOrCreate(['name' => '3-Ball Set'], [
            'stock_total' => 20,
            'price_per_block_centavos' => 3000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 1500,
            'deposit_centavos' => null,
            'is_active' => true,
        ]);

        // Default Settings - idempotent on key
        $settings = [
            'default_price_per_hour_centavos' => '30000',
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'buffer_minutes' => '0',
            'payment_hold_minutes' => '30',
            'cancel_cutoff_hours' => '2',
            'checkin_grace_minutes' => '15',
            'extension_allowed' => 'true',
            'overtime_policy' => 'charge',
            'rental_grace_minutes' => '5',
            'venue_name' => 'Pikolbol Club',
            'venue_address' => 'Metro Manila',
            'venue_contact' => '+639170000001',
            'payment_instructions' => 'Send via GCash or Maya and upload your screenshot.',
            'cancellation_policy_text' => 'Free cancellation up to 2 hours before start.',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (SiteSettingService::defaults() as $key => $value) {
            SiteSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
