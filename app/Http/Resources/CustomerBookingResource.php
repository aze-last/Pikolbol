<?php

namespace App\Http\Resources;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Services\SettingService;
use App\Services\SiteSettingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin Booking */
class CustomerBookingResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $booking = $this->resource;
        $booking->loadMissing(['court', 'rentals.rentalItem']);

        $settings = app(SettingService::class);
        $cancelCutoffHours = $settings->getInt('cancel_cutoff_hours', 2);

        $startUtc = $booking->start_at->toImmutable()->utc();
        $endUtc = $booking->end_at->toImmutable()->utc();
        $cancelCutoffAt = $startUtc->subHours($cancelCutoffHours);

        $rentalsTotal = (int) $booking->rentals->sum('price_centavos');
        $courtCentavos = max(0, $booking->total_centavos - $rentalsTotal);

        $canCancel = $booking->status->holdsSlots() && now('UTC')->lte($cancelCutoffAt);

        return [
            'public_token' => $booking->public_token,
            'status' => $booking->status->value,
            'status_label' => $this->statusLabel($booking->status),
            'customer_name' => $booking->customer_name,
            'customer_phone' => $booking->customer_phone,
            'court' => [
                'name' => $booking->court?->name,
                'type' => $booking->court?->type?->value,
            ],
            'start_at' => $startUtc->toIso8601String(),
            'end_at' => $endUtc->toIso8601String(),
            'start_at_manila' => $startUtc->setTimezone('Asia/Manila')->toIso8601String(),
            'end_at_manila' => $endUtc->setTimezone('Asia/Manila')->toIso8601String(),
            'hold_expires_at' => $booking->hold_expires_at?->toImmutable()->utc()->toIso8601String(),
            'breakdown' => [
                'court_centavos' => $courtCentavos,
                'rentals_centavos' => $rentalsTotal,
                'total_centavos' => $booking->total_centavos,
                'paid_centavos' => $booking->paid_centavos,
                'balance_centavos' => max(0, $booking->total_centavos - $booking->paid_centavos),
            ],
            'rentals' => $booking->rentals->map(fn ($rental): array => [
                'code' => $rental->rentalItem?->code,
                'name' => $rental->rentalItem?->name,
                'qty' => $rental->qty,
                'total_centavos' => $rental->price_centavos,
                'deposit_centavos' => $rental->deposit_centavos,
                'status' => $rental->status->value,
            ])->values()->all(),
            'qr_payload' => Str::slug(app(SiteSettingService::class)->venueName()).":booking:{$booking->public_token}",
            'can_cancel' => $canCancel,
            'cancel_cutoff_at' => $cancelCutoffAt->toIso8601String(),
        ];
    }

    private function statusLabel(BookingStatus $status): string
    {
        return match ($status) {
            BookingStatus::PendingPayment => 'Awaiting payment',
            BookingStatus::PendingVerification => 'Verifying payment',
            BookingStatus::Confirmed => 'Confirmed',
            BookingStatus::CheckedIn => 'Checked in',
            BookingStatus::Cancelled => 'Cancelled',
            BookingStatus::Expired => 'Expired',
            BookingStatus::NoShow => 'No show',
        };
    }
}
