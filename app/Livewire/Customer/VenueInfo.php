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

        return view('livewire.customer.venue-info', [
            'venueName' => $venueName,
            'venueAddress' => $venueAddress,
            'venueContact' => (string) $settings->get('venue_contact', ''),
            'directionsUrl' => $directionsUrl,
            'paymentInstructions' => (string) $settings->get('payment_instructions', ''),
            'cancellationPolicy' => (string) $settings->get('cancellation_policy_text', ''),
            'houseRules' => $branding['house_rules'],
            'faqText' => $branding['faq_text'],
            'hours' => $hours,
            'closures' => $closures,
            'rentals' => $rentals,
            'dayNames' => $dayNames,
        ]);
    }
}
