<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CourtType;
use App\Exceptions\BookingRuleException;
use App\Http\Controllers\Controller;
use App\Services\CustomerAvailabilityService;
use App\Services\SettingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerAvailabilityController extends Controller
{
    public function __invoke(
        Request $request,
        CustomerAvailabilityService $availability,
        SettingService $settings
    ): JsonResponse {
        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'duration' => ['nullable', 'integer', 'min:15', 'max:480'],
            'preference' => ['nullable', 'in:any,indoor,outdoor'],
        ]);

        $date = $validated['date'] ?? CarbonImmutable::now('Asia/Manila')->format('Y-m-d');
        $duration = (int) ($validated['duration'] ?? $settings->getInt('min_booking_minutes', 60));
        $preferenceStr = $validated['preference'] ?? 'any';

        $preference = match ($preferenceStr) {
            'indoor' => CourtType::Indoor,
            'outdoor' => CourtType::Outdoor,
            default => null,
        };

        try {
            $payload = $availability->dayAvailability($date, $duration, $preference);
        } catch (BookingRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($payload);
    }
}
