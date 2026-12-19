<?php

namespace App\Livewire\Customer;

use App\Models\Closure;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Services\PageSectionService;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class VenueInfo extends Component
{
    public function render(SettingService $settings, SiteSettingService $siteSettings): View
    {
        $branding = $siteSettings->all();
        $venueName = $siteSettings->venueName();
        $venueAddress = (string) (($branding['address'] ?? '') !== '' ? $branding['address'] : $settings->get('venue_address', ''));
        $rawLat = trim((string) $settings->get('venue_latitude', ''));
        $rawLng = trim((string) $settings->get('venue_longitude', ''));

        $latitude = null;
        $longitude = null;
        if (is_numeric($rawLat) && is_numeric($rawLng)) {
            $latFloat = (float) $rawLat;
            $lngFloat = (float) $rawLng;
            if ($latFloat >= -90.0 && $latFloat <= 90.0 && $lngFloat >= -180.0 && $lngFloat <= 180.0) {
                $latitude = $latFloat;
                $longitude = $lngFloat;
            }
        }

        $hasCoordinates = $latitude !== null && $longitude !== null;
        $mapEmbedUrl = null;
        $mapProvider = null;

        if ($hasCoordinates) {
            $deltaLat = 0.006;
            $deltaLng = 0.008;
            $west = $longitude - $deltaLng;
            $south = $latitude - $deltaLat;
            $east = $longitude + $deltaLng;
            $north = $latitude + $deltaLat;
            $mapEmbedUrl = sprintf(
                'https://www.openstreetmap.org/export/embed.html?bbox=%.6F%%2C%.6F%%2C%.6F%%2C%.6F&layer=mapnik&marker=%.6F%%2C%.6F',
                $west,
                $south,
                $east,
                $north,
                $latitude,
                $longitude
            );
            $mapProvider = 'openstreetmap';
            $directionsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode(sprintf('%.6F,%.6F', $latitude, $longitude));
        } else {
            $searchQuery = trim($venueName.' '.$venueAddress);
            $directionsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode($searchQuery);
            if ($searchQuery !== '') {
                $mapEmbedUrl = 'https://maps.google.com/maps?q='.urlencode($searchQuery).'&t=&z=15&ie=UTF8&iwloc=&output=embed';
                $mapProvider = 'address_fallback';
            }
        }

        $hours = OperatingHour::query()
            ->orderBy('day_of_week')
            ->get();

        $todayManila = CarbonImmutable::now('Asia/Manila')->format('Y-m-d');
        $closures = Closure::query()
            ->whereNull('court_id')
            ->whereDate('date', '>=', $todayManila)
            ->orderBy('date')
            ->limit(10)
            ->get();

        $rentals = RentalItem::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        $pageSvc = app(PageSectionService::class);
        $rulesSec = $pageSvc->published('rules');
        $faqSec = $pageSvc->published('faq');
        $houseRulesText = (string) (($branding['house_rules'] ?? '') !== ''
            ? $branding['house_rules']
            : collect($rulesSec['items'] ?? [])->map(fn (array $i): string => trim(($i['title'] ?? '').': '.($i['body'] ?? '')))->implode("\n"));
        $faqTextVal = (string) (($branding['faq_text'] ?? '') !== ''
            ? $branding['faq_text']
            : collect($faqSec['items'] ?? [])->map(fn (array $i): string => trim(($i['question'] ?? '').' '.($i['answer'] ?? '')))->implode("\n"));

        return view('livewire.customer.venue-info', [
            'venueName' => $venueName,
            'venueAddress' => $venueAddress,
            'venueContact' => (string) $settings->get('venue_contact', ''),
            'directionsUrl' => $directionsUrl,
            'mapEmbedUrl' => $mapEmbedUrl,
            'mapProvider' => $mapProvider,
            'hasCoordinates' => $hasCoordinates,
            'paymentInstructions' => (string) $settings->get('payment_instructions', ''),
            'cancellationPolicy' => (string) $settings->get('cancellation_policy_text', ''),
            'houseRules' => $houseRulesText,
            'faqText' => $faqTextVal,
            'hours' => $hours,
            'closures' => $closures,
            'rentals' => $rentals,
            'dayNames' => $dayNames,
        ])->title($siteSettings->pageTitle('Venue Info & Hours'));
    }
}
