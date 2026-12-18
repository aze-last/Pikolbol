<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Closure;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Services\PageSectionService;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class CustomerVenueController extends Controller
{
    public function __invoke(SettingService $settings, SiteSettingService $siteSettings): JsonResponse
    {
        $branding = $siteSettings->all();

        $hours = OperatingHour::query()
            ->orderBy('day_of_week')
            ->get()
            ->map(fn (OperatingHour $hour): array => [
                'day_of_week' => $hour->day_of_week,
                'open_time' => $hour->open_time,
                'close_time' => $hour->close_time,
                'is_closed' => (bool) $hour->is_closed,
            ])->values()->all();

        $todayManila = CarbonImmutable::now('Asia/Manila')->format('Y-m-d');
        $closures = Closure::query()
            ->whereNull('court_id')
            ->whereDate('date', '>=', $todayManila)
            ->orderBy('date')
            ->get()
            ->map(fn (Closure $closure): array => [
                'date' => $closure->date->format('Y-m-d'),
                'reason' => $closure->reason,
            ])->values()->all();

        $rentals = RentalItem::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (RentalItem $item): array => [
                'code' => $item->code,
                'name' => $item->name,
                'price_per_block_centavos' => $item->price_per_block_centavos,
                'block_minutes' => $item->block_minutes,
                'deposit_centavos' => $item->deposit_centavos,
                'stock_total' => $item->stock_total,
            ])->values()->all();

        $logoPath = (string) ($branding['logo_path'] ?? '');
        $heroPath = (string) ($branding['hero_image_path'] ?? '');
        $pageSvc = app(PageSectionService::class);
        $heroSec = $pageSvc->published('hero');
        $faqSec = $pageSvc->published('faq');
        $rulesSec = $pageSvc->published('rules');

        return response()->json([
            'venue' => [
                'name' => $branding['venue_name'] !== '' ? $branding['venue_name'] : (string) $settings->get('venue_name', 'Pikolbol Club'),
                'address' => (string) $settings->get('venue_address', ''),
                'contact' => (string) $settings->get('venue_contact', ''),
                'payment_instructions' => (string) $settings->get('payment_instructions', ''),
                'cancellation_policy_text' => (string) $settings->get('cancellation_policy_text', ''),
                'payment_hold_minutes' => $settings->getInt('payment_hold_minutes', 30),
                'cancel_cutoff_hours' => $settings->getInt('cancel_cutoff_hours', 2),
                'max_advance_days' => $settings->getInt('max_advance_days', 7),
                'min_booking_minutes' => $settings->getInt('min_booking_minutes', 60),
                'max_booking_minutes' => $settings->getInt('max_booking_minutes', 120),
                'slot_minutes' => $settings->getInt('slot_minutes', 30),
            ],
            'branding' => [
                'venue_name' => (string) ($branding['venue_name'] ?? ''),
                'hero_headline' => (string) (($branding['hero_headline'] ?? '') !== '' ? $branding['hero_headline'] : ($heroSec['headline'] ?? '')),
                'announcement_banner' => (string) (array_key_exists('announcement', $heroSec) ? $heroSec['announcement'] : ($branding['announcement_banner'] ?? '')),
                'faq_text' => (string) (($branding['faq_text'] ?? '') !== '' ? $branding['faq_text'] : collect($faqSec['items'] ?? [])->map(fn (array $i): string => trim(($i['question'] ?? '').' '.($i['answer'] ?? '')))->implode("\n")),
                'house_rules' => (string) (($branding['house_rules'] ?? '') !== '' ? $branding['house_rules'] : collect($rulesSec['items'] ?? [])->map(fn (array $i): string => trim(($i['title'] ?? '').': '.($i['body'] ?? '')))->implode("\n")),
                'primary_color' => (string) ($branding['primary_color'] ?? ''),
                'accent_color' => (string) ($branding['accent_color'] ?? ''),
                'logo_url' => $logoPath !== '' ? Storage::disk('public')->url($logoPath) : null,
                'hero_image_url' => $heroPath !== '' ? Storage::disk('public')->url($heroPath) : null,
            ],
            'operating_hours' => $hours,
            'closures' => $closures,
            'rental_items' => $rentals,
        ]);
    }
}
