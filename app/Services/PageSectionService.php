<?php

namespace App\Services;

use App\Models\PageSection;
use App\Models\PageSectionVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PageSectionService
{
    /**
     * @var list<string>
     */
    public const SECTION_KEYS = [
        'hero',
        'features',
        'why_choose',
        'stories',
        'open_play',
        'gallery',
        'faq',
        'rules',
        'cta',
    ];

    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @return array<string, mixed>
     */
    public static function defaults(string $key): array
    {
        return match ($key) {
            'hero' => [
                'headline' => 'Play Pickleball on Dedicated Indoor Courts',
                'subtitle' => 'Book a court in 2 taps with zero account walls, or drop into nightly Open Play mixers with players at your level.',
                'announcement' => '',
                'image_variants' => [],
                'image_alt' => 'Players rallying on pickleball courts',
                'focal_point' => '50% 50%',
                'mobile_image_variants' => [],
                'mobile_image_alt' => '',
                'mobile_focal_point' => '50% 50%',
            ],
            'features' => [
                'heading' => 'Built for every rally',
                'subtitle' => 'Covered all-weather courts, social lounge, and pro-grade gear.',
                'items' => [
                    [
                        'title' => 'Covered Indoor Courts',
                        'body' => 'Cushioned tournament acrylic with glare-free LED lighting — play rain or shine.',
                    ],
                    [
                        'title' => 'Open-Air Courts',
                        'body' => 'Breezy golden-hour courts with perimeter seating and courtside hydration.',
                    ],
                    [
                        'title' => 'Carbon Paddle Bar',
                        'body' => 'Demo T700 carbon paddles and fresh tournament balls right at the counter.',
                    ],
                    [
                        'title' => 'Social Lounge & Showers',
                        'body' => 'Cool down with cold drinks, fast Wi-Fi, private showers, and locker amenities.',
                    ],
                ],
            ],
            'why_choose' => [
                'heading' => '',
                'subtitle' => 'Designed to get you on court faster with transparent peso pricing.',
                'items' => [
                    [
                        'title' => '2-Tap Court Hold',
                        'body' => 'Pick a time, enter name and phone, and hold your court.',
                    ],
                    [
                        'title' => 'Instant QR Pass',
                        'body' => 'Flash your digital pass at Front Desk — no paper receipts needed.',
                    ],
                    [
                        'title' => 'Skill-Matched Open Play',
                        'body' => 'Join Beginner, Intermediate, or Open mixers solo or with friends.',
                    ],
                ],
            ],
            'stories' => [
                'heading' => 'Player stories',
                'items' => [
                    [
                        'quote' => 'Booked a 7 PM indoor court in 20 seconds on my phone. No app download, just GCash and play.',
                        'author' => 'Alan Rivera',
                        'meta' => '3.5 DUPR',
                    ],
                    [
                        'quote' => 'The Evening Social Mixer is the friendliest Open Play in the metro. Great court lighting too.',
                        'author' => 'Bea Soriano',
                        'meta' => 'Beginner • BGC',
                    ],
                    [
                        'quote' => 'Zero surprise fees and free 2-hour parking makes after-work games effortless.',
                        'author' => 'Nico Tan',
                        'meta' => '4.0 DUPR • Salcedo',
                    ],
                ],
            ],
            'open_play' => [
                'heading' => 'Skill-Matched Open Play',
                'subtitle' => 'Join Beginner, Intermediate, or Open mixers solo or with friends.',
            ],
            'gallery' => [
                'heading' => 'Clubhouse & Courts',
                'image_variants' => [],
                'image_alt' => 'Evening social lounge and courtside crowd',
                'focal_point' => '50% 50%',
            ],
            'faq' => [
                'heading' => 'Frequently asked questions',
                'items' => [
                    [
                        'question' => 'Do I need an account to book?',
                        'answer' => 'No! Just pick a time block, enter your name and mobile number, and hold your court.',
                    ],
                    [
                        'question' => 'How do I pay for my court?',
                        'answer' => 'Transfer via GCash or Maya within the hold window and upload your receipt screenshot.',
                    ],
                ],
            ],
            'rules' => [
                'heading' => 'House rules',
                'items' => [
                    [
                        'title' => 'Court shoes',
                        'body' => 'Please wear clean non-marking court shoes on all playing surfaces.',
                    ],
                    [
                        'title' => 'Check-in window',
                        'body' => 'Arrive 10 minutes before your slot and present your QR pass at Front Desk.',
                    ],
                ],
            ],
            'cta' => [
                'heading' => 'Ready to hit the court?',
                'subtitle' => "Grab today's open slots before evening prime time fills up, or unwind at the social lounge after your match.",
                'button_label' => 'Book your session',
            ],
            default => [],
        };
    }

    public function getOrCreate(string $key): PageSection
    {
        $section = PageSection::query()->where('section_key', $key)->first();
        if ($section !== null) {
            return $section;
        }

        $defaults = self::defaults($key);

        return PageSection::query()->create([
            'section_key' => $key,
            'draft_payload' => $defaults,
            'published_payload' => $defaults,
            'status' => 'published',
            'published_at' => now('UTC'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveDraft(string $key, array $payload, User $actor): PageSection
    {
        $section = $this->getOrCreate($key);
        $before = $section->draft_payload;

        $section->draft_payload = $payload;
        $section->status = 'draft';
        $section->updated_by = $actor->id;
        $section->save();

        $this->auditLogger->log($actor, 'page_section.draft_saved', $section, $before, $payload);

        return $section->fresh();
    }

    public function publish(string $key, User $actor): PageSection
    {
        return DB::transaction(function () use ($key, $actor): PageSection {
            $section = $this->getOrCreate($key);
            $before = $section->published_payload;

            $section->published_payload = $section->draft_payload;
            $section->status = 'published';
            $section->published_at = now('UTC');
            $section->updated_by = $actor->id;
            $section->save();

            PageSectionVersion::query()->create([
                'page_section_id' => $section->id,
                'payload' => $section->published_payload,
                'created_by' => $actor->id,
                'created_at' => now('UTC'),
            ]);

            $keepIds = PageSectionVersion::query()
                ->where('page_section_id', $section->id)
                ->latest('id')
                ->limit(5)
                ->pluck('id');

            if ($keepIds->isNotEmpty()) {
                PageSectionVersion::query()
                    ->where('page_section_id', $section->id)
                    ->whereNotIn('id', $keepIds)
                    ->delete();
            }

            $this->auditLogger->log($actor, 'page_section.published', $section, $before, $section->published_payload);

            return $section->fresh();
        });
    }

    public function restoreVersion(string $key, int $versionId, User $actor): PageSection
    {
        $section = $this->getOrCreate($key);
        $version = PageSectionVersion::query()
            ->where('page_section_id', $section->id)
            ->findOrFail($versionId);

        $before = $section->draft_payload;
        $section->draft_payload = $version->payload;
        $section->status = 'draft';
        $section->updated_by = $actor->id;
        $section->save();

        $this->auditLogger->log($actor, 'page_section.version_restored', $section, $before, [
            'restored_version_id' => $version->id,
        ]);

        return $section->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function published(string $key): array
    {
        $defaults = self::defaults($key);

        if (! Schema::hasTable('page_sections')) {
            return $defaults;
        }

        $section = PageSection::query()->where('section_key', $key)->first();
        if ($section === null) {
            return $defaults;
        }

        $payload = $section->published_payload ?? $section->draft_payload ?? [];

        return array_merge($defaults, is_array($payload) ? $payload : []);
    }
}
