@php
    $startManila = $booking->start_at->toImmutable()->setTimezone('Asia/Manila');
    $endManila = $booking->end_at->toImmutable()->setTimezone('Asia/Manila');
    $passUrl = route('customer.pass', ['token' => $booking->public_token]);
@endphp
<!DOCTYPE html>
<html lang="en">
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #12211B; background: #FAF7F0; padding: 24px;">
    <div style="max-width: 520px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E6E1D6; border-radius: 16px; padding: 24px;">
        <p style="margin: 0 0 8px; font-size: 12px; font-weight: 700; color: #0E5A44; text-transform: uppercase;">{{ app(\App\Services\SiteSettingService::class)->venueName() }}</p>
        <h1 style="margin: 0 0 12px; font-size: 20px;">{{ $headline }}</h1>
        <p style="margin: 0 0 16px; font-size: 15px; line-height: 1.5;">{{ $messageLine }}</p>

        <div style="background: #FAF7F0; border: 1px solid #E6E1D6; border-radius: 12px; padding: 14px; margin-bottom: 16px; font-size: 14px;">
            <p style="margin: 0 0 6px;"><strong>Date &amp; Time:</strong> {{ $startManila->format('D, M j, Y \a\t g:i A') }} &ndash; {{ $endManila->format('g:i A') }} (Manila)</p>
            <p style="margin: 0 0 6px;"><strong>Court:</strong> {{ $booking->court?->name ?? 'Assigned court' }}</p>
            <p style="margin: 0;"><strong>Total:</strong> &#8369;{{ number_format((int) round($booking->total_centavos / 100)) }}</p>
        </div>

        @if ($detailNote)
            <p style="margin: 0 0 16px; font-size: 14px; color: #55645D;"><strong>Note:</strong> {{ $detailNote }}</p>
        @endif

        <p style="margin: 0;">
            <a href="{{ $passUrl }}" style="display: inline-block; padding: 12px 20px; background: #0E5A44; color: #FFFFFF; text-decoration: none; border-radius: 999px; font-weight: 700; font-size: 14px;">
                Open booking pass
            </a>
        </p>
    </div>
</body>
</html>
