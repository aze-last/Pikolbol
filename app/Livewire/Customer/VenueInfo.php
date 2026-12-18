<?php

namespace App\Livewire\Customer;

use App\Models\Closure;
use App\Models\OperatingHour;
use App\Models\RentalItem;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.customer')]
#[Title('Venue Info & Hours — Pikolbol')]
class VenueInfo extends Component
{
    public function render(SettingService $settings, SiteSettingService $siteSettings): View
    {
        $branding = $siteSettings->all();
        $venueName = $branding['venue_name'] !== ''
            ? $branding['venue_name']
            : (string) $settings->get('venue_name', 'Pikolbol Club');
        $venueAddress = (string) $settings->get('venue_address', 'Metro Manila');
        $directionsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode(trim($venueName.' '.$venueAddress));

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

        $pageSvc = app(\App\Services\PageSectionService::class);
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
            'paymentInstructions' => (string) $settings->get('payment_instructions', ''),
            'cancellationPolicy' => (string) $settings->get('cancellation_policy_text', ''),
            'houseRules' => $houseRulesText,
            'faqText' => $faqTextVal,
            'hours' => $hours,
            'closures' => $closures,
            'rentals' => $rentals,
            'dayNames' => $dayNames,
        ]);
    }
}
