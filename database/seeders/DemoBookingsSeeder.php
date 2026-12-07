<?php

namespace Database\Seeders;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Enums\OpenPlaySessionStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\Payment;
use App\Models\RentalItem;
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

        $paddle = RentalItem::firstOrCreate(['name' => 'Carbon Paddle'], [
            'stock_total' => 12,
            'price_per_block_centavos' => 5000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 2500,
            'deposit_centavos' => 10000,
            'is_active' => true,
        ]);

        $ballSet = RentalItem::firstOrCreate(['name' => '3-Ball Set'], [
            'stock_total' => 20,
            'price_per_block_centavos' => 3000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 1500,
            'deposit_centavos' => null,
            'is_active' => true,
        ]);

        $walkInBooking = Booking::where('public_token', 'demo-walk-in-001')->first();
        if ($walkInBooking !== null) {
            BookingRental::firstOrCreate(
                ['booking_id' => $walkInBooking->id, 'rental_item_id' => $paddle->id],
                [
                    'customer_name' => $walkInBooking->customer_name,
                    'customer_phone' => $walkInBooking->customer_phone,
                    'qty' => 2,
                    'price_centavos' => 10000,
                    'deposit_centavos' => 20000,
                    'start_at' => $walkInBooking->start_at,
                    'due_at' => $walkInBooking->end_at,
                    'status' => BookingRentalStatus::Out,
                    'issued_at' => $walkInBooking->start_at,
                    'late_fee_centavos' => 0,
                    'fee_waived' => false,
                ]
            );
        }

        $court2Booking = Booking::where('public_token', 'demo-court-2-002')->first();
        if ($court2Booking !== null) {
            BookingRental::firstOrCreate(
                ['booking_id' => $court2Booking->id, 'rental_item_id' => $ballSet->id],
                [
                    'customer_name' => $court2Booking->customer_name,
                    'customer_phone' => $court2Booking->customer_phone,
                    'qty' => 1,
                    'price_centavos' => 3000,
                    'deposit_centavos' => 0,
                    'start_at' => $court2Booking->start_at,
                    'due_at' => $court2Booking->end_at,
                    'status' => BookingRentalStatus::Reserved,
                    'issued_at' => null,
                    'late_fee_centavos' => 0,
                    'fee_waived' => false,
                ]
            );
        }

        // Demo Open Play session tomorrow evening (18:00-20:00 Manila) blocking Court 2 slots
        $openPlayStartUtc = $nowManila->copy()->addDay()->setTime(18, 0, 0)->tz('UTC');
        $openPlayEndUtc = $openPlayStartUtc->copy()->addHours(2);
        $openPlayBooking = Booking::firstOrCreate(
            ['public_token' => 'demo-open-play-004'],
            [
                'user_id' => null,
                'customer_name' => 'Open Play: Club Night Mixer',
                'customer_phone' => '+639170000001',
                'court_id' => $court2->id,
                'start_at' => $openPlayStartUtc,
                'end_at' => $openPlayEndUtc,
                'status' => BookingStatus::Confirmed,
                'source' => BookingSource::Staff,
                'total_centavos' => 0,
                'paid_centavos' => 0,
            ]
        );

        for ($offset = 0; $offset < 120; $offset += 30) {
            BookingSlot::firstOrCreate(
                ['court_id' => $court2->id, 'slot_start' => $openPlayStartUtc->copy()->addMinutes($offset)],
                ['booking_id' => $openPlayBooking->id]
            );
        }

        OpenPlaySession::firstOrCreate(
            ['booking_id' => $openPlayBooking->id],
            [
                'title' => 'Club Night Mixer',
                'court_id' => $court2->id,
                'start_at' => $openPlayStartUtc,
                'end_at' => $openPlayEndUtc,
                'max_players' => 8,
                'min_skill' => 2.5,
                'max_skill' => 4.0,
                'price_per_player_centavos' => 25000,
                'status' => OpenPlaySessionStatus::Scheduled,
                'notes' => 'Rotational doubles mixer — balls provided.',
            ]
        );
    }
}
