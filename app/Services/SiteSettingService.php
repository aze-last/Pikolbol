<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SiteSettingService
{
    public function __construct(
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            'venue_name' => 'Pikolbol Club',
            'primary_color' => '#0B192C',
            'accent_color' => '#D6F23A',
            'logo_path' => '',
            'logo_alt' => 'Club logo',
            'favicon_path' => '',
            'phone' => '+63 917 000 0001',
            'address' => 'Metro Manila',
            'social_instagram' => '',
            'social_facebook' => '',
            'social_x' => '',
            'footer_text' => 'Crafted for court & community.',
        ];
    }

    public function get(string $key, string $default = ''): string
    {
        $row = SiteSetting::query()->where('key', $key)->first();

        if ($row !== null && $row->value !== null) {
            return (string) $row->value;
        }

        return self::defaults()[$key] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        $stored = SiteSetting::query()->pluck('value', 'key')->map(fn (?string $v): string => (string) ($v ?? ''))->all();

        return array_merge(self::defaults(), $stored);
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function updateMany(array $values, ?User $actor = null): void
    {
        DB::transaction(function () use ($values, $actor): void {
            $before = [];
            $after = [];

            foreach ($values as $key => $value) {
                $existing = SiteSetting::query()->where('key', $key)->first();
                $before[$key] = $existing?->value;

                SiteSetting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) ($value ?? '')]
                );

                $after[$key] = (string) ($value ?? '');
            }

            $first = SiteSetting::query()->orderBy('id')->first();

            if ($actor !== null && $first !== null) {
                $this->auditLogger->log($actor, 'site_branding.updated', $first, $before, $after);
            }
        });
    }
}
