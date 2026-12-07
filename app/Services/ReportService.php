<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Payment;
use Carbon\CarbonImmutable;

class ReportService
{
    public function __construct(public SettingService $settings) {}

    /**
     * @return array{
     *     total_bookings: int,
     *     no_show_count: int,
     *     cancelled_count: int,
     *     no_show_rate: float,
     *     cancellation_rate: float,
     *     collected_revenue_centavos: int,
     *     rental_revenue_centavos: int,
     *     revenue_by_day: list<array{date: string, amount_centavos: int}>,
     *     revenue_by_court: list<array{court_name: string, bookings_count: int, amount_centavos: int}>,
     *     revenue_by_method: list<array{method: string, label: string, count: int, amount_centavos: int}>,
     *     occupancy_by_hour: list<array{hour: string, label: string, occupied_slots: int, capacity_slots: int, percent: float}>,
     * }
     */
    public function summarize(CarbonImmutable $fromManila, CarbonImmutable $toManila): array
    {
        $startManila = $fromManila->startOfDay();
        $endManila = $toManila->endOfDay();

        if ($endManila->lt($startManila)) {
            $endManila = $startManila->endOfDay();
        }

        $startUtc = $startManila->utc();
        $endUtc = $endManila->utc();

        $bookings = Booking::query()
            ->with('court')
            ->whereBetween('start_at', [$startUtc, $endUtc])
            ->get();

        $totalBookings = $bookings->count();
        $noShowCount = $bookings->where('status', BookingStatus::NoShow)->count();
        $cancelledCount = $bookings->where('status', BookingStatus::Cancelled)->count();

        $noShowRate = $totalBookings > 0 ? round(($noShowCount / $totalBookings) * 100, 1) : 0.0;
        $cancellationRate = $totalBookings > 0 ? round(($cancelledCount / $totalBookings) * 100, 1) : 0.0;

        $verifiedPayments = Payment::query()
            ->with('booking.court')
            ->where('status', PaymentStatus::Verified)
            ->whereBetween('verified_at', [$startUtc, $endUtc])
            ->get();

        $collectedRevenueCentavos = (int) $verifiedPayments->sum('amount_centavos');

        $rentalRevenueCentavos = (int) BookingRental::query()
            ->whereBetween('created_at', [$startUtc, $endUtc])
            ->get()
            ->sum(fn (BookingRental $rental): int => $rental->price_centavos + $rental->late_fee_centavos + ($rental->charge_centavos ?? 0));

        $dayTotals = [];
        $cursor = $startManila;
        while ($cursor->lte($endManila)) {
            $dayTotals[$cursor->toDateString()] = 0;
            $cursor = $cursor->addDay();
        }

        foreach ($verifiedPayments as $payment) {
            $manilaDay = ($payment->verified_at ?? $payment->created_at)?->setTimezone('Asia/Manila')->toDateString();
            if ($manilaDay !== null && array_key_exists($manilaDay, $dayTotals)) {
                $dayTotals[$manilaDay] += $payment->amount_centavos;
            }
        }

        $revenueByDay = [];
        foreach ($dayTotals as $date => $amount) {
            $revenueByDay[] = [
                'date' => $date,
                'amount_centavos' => $amount,
            ];
        }

        $courts = Court::query()->orderBy('sort_order')->orderBy('id')->get();
        $courtBuckets = [];
        foreach ($courts as $court) {
            $courtBuckets[$court->id] = [
                'court_name' => $court->name,
                'bookings_count' => 0,
                'amount_centavos' => 0,
            ];
        }

        foreach ($bookings as $booking) {
            if (isset($courtBuckets[$booking->court_id])) {
                $courtBuckets[$booking->court_id]['bookings_count']++;
            }
        }

        foreach ($verifiedPayments as $payment) {
            $courtId = $payment->booking?->court_id;
            if ($courtId !== null && isset($courtBuckets[$courtId])) {
                $courtBuckets[$courtId]['amount_centavos'] += $payment->amount_centavos;
            }
        }

        $methodBuckets = [];
        foreach (PaymentMethod::cases() as $method) {
            $methodBuckets[$method->value] = [
                'method' => $method->value,
                'label' => $method->label(),
                'count' => 0,
                'amount_centavos' => 0,
            ];
        }

        foreach ($verifiedPayments as $payment) {
            $key = $payment->method->value;
            if (isset($methodBuckets[$key])) {
                $methodBuckets[$key]['count']++;
                $methodBuckets[$key]['amount_centavos'] += $payment->amount_centavos;
            }
        }

        $slotMinutes = max(15, $this->settings->getInt('slot_minutes', 30));
        $slotsPerHour = max(1, (int) (60 / $slotMinutes));
        $activeCourtsCount = max(1, Court::query()->where('is_active', true)->count());
        $daysCount = max(1, count($dayTotals));
        $hourlyCapacity = $activeCourtsCount * $daysCount * $slotsPerHour;

        $hourCounts = [];
        for ($hour = 6; $hour <= 21; $hour++) {
            $hourKey = str_pad((string) $hour, 2, '0', STR_PAD_LEFT).':00';
            $hourCounts[$hourKey] = 0;
        }

        $slots = BookingSlot::query()
            ->whereBetween('slot_start', [$startUtc, $endUtc])
            ->get(['slot_start']);

        foreach ($slots as $slot) {
            $hourKey = $slot->slot_start->setTimezone('Asia/Manila')->format('H').':00';
            if (array_key_exists($hourKey, $hourCounts)) {
                $hourCounts[$hourKey]++;
            }
        }

        $occupancyByHour = [];
        foreach ($hourCounts as $hourKey => $occupied) {
            $occupancyByHour[] = [
                'hour' => $hourKey,
                'label' => CarbonImmutable::parse($startManila->toDateString().' '.$hourKey, 'Asia/Manila')->format('g A'),
                'occupied_slots' => $occupied,
                'capacity_slots' => $hourlyCapacity,
                'percent' => $hourlyCapacity > 0 ? round(($occupied / $hourlyCapacity) * 100, 1) : 0.0,
            ];
        }

        return [
            'total_bookings' => $totalBookings,
            'no_show_count' => $noShowCount,
            'cancelled_count' => $cancelledCount,
            'no_show_rate' => $noShowRate,
            'cancellation_rate' => $cancellationRate,
            'collected_revenue_centavos' => $collectedRevenueCentavos,
            'rental_revenue_centavos' => $rentalRevenueCentavos,
            'revenue_by_day' => $revenueByDay,
            'revenue_by_court' => array_values($courtBuckets),
            'revenue_by_method' => array_values($methodBuckets),
            'occupancy_by_hour' => $occupancyByHour,
        ];
    }

    public function sanitizeCsvCell(string|int|float $value): string
    {
        $string = (string) $value;
        if ($string !== '' && preg_match('/^[=+\-@\t\r]/', $string) === 1) {
            return "'".$string;
        }

        return $string;
    }
}
