<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class BookingIcsController extends Controller
{
    public function __invoke(Request $request, string $token, SettingService $settings): Response
    {
        $booking = Booking::query()
            ->with('court')
            ->where('public_token', $token)
            ->firstOrFail();

        $user = $request->user();
        if ($user !== null && ! $user->isStaffOrAdmin() && $booking->user_id !== $user->id) {
            abort(403);
        }

        $venueNameRaw = app(SiteSettingService::class)->venueName();
        $venueName = $this->escapeIcsText($venueNameRaw);
        $venueSlug = Str::slug($venueNameRaw) ?: 'venue';
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
        $venueAddress = $this->escapeIcsText((string) $settings->get('venue_address', ''));
        $courtLabel = $this->escapeIcsText($booking->court?->name ?? 'Assigned Court');

        $dtStamp = now('UTC')->format('Ymd\THis\Z');
        $dtStart = $booking->start_at->toImmutable()->utc()->format('Ymd\THis\Z');
        $dtEnd = $booking->end_at->toImmutable()->utc()->format('Ymd\THis\Z');
        $passUrl = $this->escapeIcsText(route('customer.pass', ['token' => $booking->public_token]));

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.$venueName.'//Court Booking//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:{$venueSlug}-{$booking->public_token}@{$appHost}",
            "DTSTAMP:{$dtStamp}",
            "DTSTART:{$dtStart}",
            "DTEND:{$dtEnd}",
            "SUMMARY:{$venueName} ({$courtLabel})",
            "LOCATION:{$venueAddress}",
            "DESCRIPTION:Pickleball court booking pass ({$courtLabel}). Manage booking: {$passUrl}",
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $ics = implode("\r\n", $lines)."\r\n";

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$venueSlug.'-booking.ics"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function escapeIcsText(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $value
        );
    }
}
