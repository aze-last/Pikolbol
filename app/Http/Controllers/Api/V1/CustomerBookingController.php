<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\PaymentGateway;
use App\Enums\PaymentMethod;
use App\Exceptions\BookingRuleException;
use App\Exceptions\PaymentRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CancelPublicBookingRequest;
use App\Http\Requests\Api\SubmitPublicPaymentRequest;
use App\Http\Resources\CustomerBookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerBookingController extends Controller
{
    /**
     * Public token flows are capability-based (the signed token itself), not
     * policy-based: guests without accounts must be able to view, pay for, and
     * cancel their bookings. Authenticated non-staff users must own the booking.
     * Do not replace this with Gate::authorize() — BookingPolicy denies
     * unauthenticated users, which would break guest token access.
     */
    private function findAuthorizedByToken(Request $request, string $token): Booking
    {
        $booking = Booking::query()
            ->with(['court', 'rentals.rentalItem'])
            ->where('public_token', $token)
            ->firstOrFail();

        $user = $request->user();

        if ($user !== null && ! $user->isStaffOrAdmin() && $booking->user_id !== $user->id) {
            abort(403);
        }

        return $booking;
    }

    public function show(Request $request, string $token): CustomerBookingResource
    {
        $booking = $this->findAuthorizedByToken($request, $token);

        return new CustomerBookingResource($booking);
    }

    public function submitPayment(
        SubmitPublicPaymentRequest $request,
        string $token,
        PaymentGateway $gateway
    ): JsonResponse {
        $booking = $this->findAuthorizedByToken($request, $token);
        $validated = $request->validated();

        $balanceCentavos = max(0, $booking->total_centavos - $booking->paid_centavos);
        $amountCentavos = (int) ($validated['amount_centavos'] ?? $balanceCentavos);

        if ($amountCentavos > $balanceCentavos) {
            return response()->json([
                'message' => 'Amount exceeds the outstanding balance.',
                'balance_centavos' => $balanceCentavos,
            ], 422);
        }

        try {
            $payment = $gateway->submitProof(
                booking: $booking,
                method: PaymentMethod::from($validated['method']),
                amountCentavos: $amountCentavos,
                referenceNo: $validated['reference'] ?? null,
                proofFile: $request->file('proof'),
                actor: $request->user(),
            );
        } catch (PaymentRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $freshBooking = $booking->fresh(['court', 'rentals.rentalItem']);

        return response()->json([
            'booking_status' => $freshBooking->status->value,
            'payment_status' => 'pending_verification',
            'gateway_status' => $payment->status->value,
            'amount_centavos' => $payment->amount_centavos,
            'method' => $payment->method->value,
            'booking' => (new CustomerBookingResource($freshBooking))->resolve($request),
        ], 201);
    }

    public function cancel(
        CancelPublicBookingRequest $request,
        string $token,
        BookingService $bookingService
    ): JsonResponse {
        $booking = $this->findAuthorizedByToken($request, $token);
        $validated = $request->validated();

        try {
            $cancelled = $bookingService->cancel(
                booking: $booking,
                actor: $request->user(),
                reason: $validated['reason'] ?? 'Cancelled by customer',
                viaPublicToken: true,
            );
        } catch (BookingRuleException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new CustomerBookingResource($cancelled->fresh(['court', 'rentals.rentalItem'])))
            ->response()
            ->setStatusCode(200);
    }
}
