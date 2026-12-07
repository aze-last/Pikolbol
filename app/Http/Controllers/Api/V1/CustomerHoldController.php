<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Exceptions\BookingRuleException;
use App\Exceptions\RentalRuleException;
use App\Exceptions\SlotConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\HoldBookingRequest;
use App\Http\Resources\CustomerBookingResource;
use App\Models\RentalItem;
use App\Services\BookingService;
use App\Services\CustomerAvailabilityService;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CustomerHoldController extends Controller
{
    public function __invoke(
        HoldBookingRequest $request,
        BookingService $bookingService,
        RentalService $rentalService,
        CustomerAvailabilityService $availabilityService
    ): JsonResponse {
        $validated = $request->validated();
        $preferenceStr = $validated['preference'] ?? 'any';
        $preference = match ($preferenceStr) {
            'indoor' => CourtType::Indoor,
            'outdoor' => CourtType::Outdoor,
            default => null,
        };

        $startUtc = CarbonImmutable::parse($validated['start_at'])->utc();
        $durationMinutes = (int) $validated['duration'];

        try {
            $booking = DB::transaction(function () use (
                $validated,
                $preference,
                $startUtc,
                $durationMinutes,
                $bookingService,
                $rentalService,
                $request
            ) {
                $actor = $request->user();

                $created = $bookingService->createBooking([
                    'customer_name' => trim($validated['name']),
                    'customer_phone' => trim($validated['phone']),
                    'start_at' => $startUtc,
                    'duration_minutes' => $durationMinutes,
                    'source' => BookingSource::Online,
                    'court_preference' => $preference,
                    'strict_preference' => $preference !== null,
                ], $actor);

                $rentals = $validated['rentals'] ?? [];
                foreach ($rentals as $entry) {
                    $item = RentalItem::query()
                        ->where('code', $entry['code'])
                        ->where('is_active', true)
                        ->first();

                    if ($item === null) {
                        throw new RentalRuleException('Selected rental item is not available.');
                    }

                    $rentalService->attachToBooking(
                        $item,
                        $created,
                        (int) $entry['qty'],
                        $actor
                    );
                }

                return $created->fresh(['court', 'rentals.rentalItem']);
            });
        } catch (SlotConflictException $e) {
            return response()->json([
                'message' => 'That slot was just taken. Please pick another time.',
                'nearest_times' => $availabilityService->nearestAlternatives($startUtc, $durationMinutes, $preference),
            ], 409);
        } catch (BookingRuleException|RentalRuleException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return (new CustomerBookingResource($booking))
            ->response()
            ->setStatusCode(201);
    }
}
