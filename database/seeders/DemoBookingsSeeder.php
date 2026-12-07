<?php

namespace Database\Seeders;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Payment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class DemoBookingsSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure Courts 1 and 2 exist (assume VenueSeeder ran or run idempotently)
        $court1 = Court::firstOrCreate(
            ['name' => 'Court 1'],
            ['type' => 'indoor', 'surface' => 'Acrylic', 'sort_order' => 1]
        );

        $court2 = Court::firstOrCreate(
            ['name' => 'Court 2'],
            ['type' => 'indoor', 'surface' => 'Acrylic', 'sort_order' => 2]
        );

        // Get today in Asia/Manila, set to 10:00 AM, then convert to UTC
        $nowManila = Carbon::now('Asia/Manila');
        $slotStartManila = $nowManila->copy()->setTime(10, 0, 0);
        $slotStartUtc = $slotStartManila->copy()->tz('UTC');

        // Demo bookings keyed by deterministic public tokens
        $demoBookings = [
            'demo-walk-in-001' => [
                'court_id' => $court1->id,
                'slot_start' => $slotStartUtc,
                'customer_name' => 'Demo Walk-In',
                'customer_phone' => '+639171000001',
            ],
            'demo-court-2-002' => [
                'court_id' => $court2->id,
                'slot_start' => $slotStartUtc->copy()->addHours(1),
                'customer_name' => 'Demo Court 2',
                'customer_phone' => '+639171000002',
            ],
        ];

        foreach ($demoBookings as $token => $data) {
            $booking = Booking::firstOrCreate(
                ['public_token' => $token],
                [
                    'user_id' => null,
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'],
                    'court_id' => $data['court_id'],
                    'start_at' => $data['slot_start'],
                    'end_at' => $data['slot_start']->copy()->addHour(),
                    'status' => BookingStatus::Confirmed,
                    'source' => BookingSource::Staff,
                    'total_centavos' => 30000,
                    'paid_centavos' => 30000,
                    'notes' => null,
                    'hold_expires_at' => null,
                    'checked_in_at' => null,
                    'cancelled_at' => null,
                    'cancel_reason' => null,
                ]
            );

            // Insert 2 BookingSlot rows idempotently — firstOrCreate on [court_id, slot_start]
            BookingSlot::firstOrCreate(
                ['court_id' => $data['court_id'], 'slot_start' => $data['slot_start']],
                ['booking_id' => $booking->id]
            );
            BookingSlot::firstOrCreate(
                ['court_id' => $data['court_id'], 'slot_start' => $data['slot_start']->copy()->addMinutes(30)],
                ['booking_id' => $booking->id]
            );
        }

        $pendingSlotUtc = $slotStartUtc->copy()->addHours(2);
        $pendingBooking = Booking::firstOrCreate(
            ['public_token' => 'demo-pending-verify-003'],
            [
                'user_id' => null,
                'customer_name' => 'Demo GCash Player',
                'customer_phone' => '+639171000003',
                'court_id' => $court1->id,
                'start_at' => $pendingSlotUtc,
                'end_at' => $pendingSlotUtc->copy()->addHour(),
                'status' => BookingStatus::PendingVerification,
                'source' => BookingSource::Online,
                'total_centavos' => 30000,
                'paid_centavos' => 0,
                'notes' => 'Seeded pending manual payment verification',
                'hold_expires_at' => $nowManila->copy()->addMinutes(25)->tz('UTC'),
                'checked_in_at' => null,
                'cancelled_at' => null,
                'cancel_reason' => null,
            ]
        );

        BookingSlot::firstOrCreate(
            ['court_id' => $court1->id, 'slot_start' => $pendingSlotUtc],
            ['booking_id' => $pendingBooking->id]
        );
        BookingSlot::firstOrCreate(
            ['court_id' => $court1->id, 'slot_start' => $pendingSlotUtc->copy()->addMinutes(30)],
            ['booking_id' => $pendingBooking->id]
        );

        $demoProofPath = 'payment-proofs/demo-proof.png';
        if (! Storage::disk('local')->exists($demoProofPath)) {
            Storage::disk('local')->put(
                $demoProofPath,
                (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
            );
        }

        Payment::firstOrCreate(
            ['booking_id' => $pendingBooking->id, 'reference_no' => 'GCASH-DEMO-003'],
            [
                'method' => PaymentMethod::Gcash,
                'amount_centavos' => 30000,
                'proof_path' => $demoProofPath,
                'status' => PaymentStatus::Pending,
                'verified_by' => null,
                'verified_at' => null,
                'note' => null,
            ]
        );
    }
}
