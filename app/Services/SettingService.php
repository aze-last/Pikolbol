<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;

class SettingService
{
    public function __construct(public AuditLogger $auditLogger) {}

    public static function defaults(): array
    {
        return [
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
            'rental_addon_pricing_mode' => 'remaining',
            'venue_name' => 'Pikolbol Club',
            'venue_address' => 'Metro Manila',
            'venue_contact' => '+639170000001',
            'payment_instructions' => 'Send via GCash or Maya and upload your screenshot.',
            'cancellation_policy_text' => 'Free cancellation up to 2 hours before start.',
        ];
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = Setting::query()->where('key', $key)->value('value');

        if ($value !== null) {
            return $value;
        }

        $defaults = static::defaults();

        return $defaults[$key] ?? $default;
    }

    public function getInt(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function getBool(string $key, bool $default = false): bool
    {
        return filter_var($this->get($key, $default), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    public function set(string $key, mixed $value, ?User $actor = null): Setting
    {
        $existing = Setting::query()->where('key', $key)->first();

        $before = $existing !== null ? ['key' => $key, 'value' => $existing->value] : null;

        $stored = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;

        $setting = Setting::query()->updateOrCreate(['key' => $key], ['value' => $stored]);

        $this->auditLogger->log($actor, 'setting.updated', $setting, $before, ['key' => $key, 'value' => $stored]);

        return $setting;
    }
}
