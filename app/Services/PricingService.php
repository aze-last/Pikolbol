<?php

namespace App\Services;

use App\Models\Court;
use App\Models\PriceRule;
use Carbon\CarbonInterface;

class PricingService
{
    public function __construct(public SettingService $settings) {}

    public function hourlyRateFor(Court $court, CarbonInterface $slotStartUtc): int
    {
        $manila = $slotStartUtc->toImmutable()->setTimezone('Asia/Manila');
        $dayOfWeek = $manila->dayOfWeek;
        $time = $manila->format('H:i');

        $rule = PriceRule::query()->where(fn ($q) => $q->whereNull('court_id')->orWhere('court_id', $court->id))
            ->where(fn ($q) => $q->whereNull('day_of_week')->orWhere('day_of_week', $dayOfWeek))
            ->where('start_time', '<=', $time)
            ->where('end_time', '>', $time)
            ->orderByDesc('priority')
            ->orderByRaw('CASE WHEN court_id IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('id')
            ->first();

        return $rule !== null ? (int) $rule->price_per_hour_centavos : $this->settings->getInt('default_price_per_hour_centavos', 30000);
    }

    public function slotPriceCentavos(Court $court, CarbonInterface $slotStartUtc, ?int $slotMinutes = null): int
    {
        $minutes = $slotMinutes ?? $this->settings->getInt('slot_minutes', 30);

        return intdiv($this->hourlyRateFor($court, $slotStartUtc) * $minutes, 60);
    }

    public function quoteRangeCentavos(Court $court, CarbonInterface $startUtc, int $durationMinutes): int
    {
        $step = max(1, $this->settings->getInt('slot_minutes', 30));
        $cursor = $startUtc->toImmutable();
        $total = 0;

        for ($elapsed = 0; $elapsed < $durationMinutes; $elapsed += $step) {
            $total += $this->slotPriceCentavos($court, $cursor->addMinutes($elapsed), min($step, $durationMinutes - $elapsed));
        }

        return $total;
    }
}
