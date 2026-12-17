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
            'hero_headline' => 'Play Pickleball on Dedicated Indoor Courts',
            'hero_subtitle' => 'Book a court in 2 taps with zero account walls, or drop into nightly Open Play mixers with players at your level.',
            'announcement_banner' => '',
            'faq_text' => 'Book online up to 7 days ahead and upload your GCash or Maya proof within 30 minutes.',
            'house_rules' => 'Please wear clean non-marking court shoes and check in 10 minutes before your slot.',
            'primary_color' => '#1B7F4E',
            'accent_color' => '#DDF227',
            'logo_path' => '',
            'hero_image_path' => '',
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
