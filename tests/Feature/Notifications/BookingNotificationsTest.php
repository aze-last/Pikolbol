<?php

namespace Tests\Feature\Notifications;

use App\Contracts\Notifier;
use App\Contracts\PaymentGateway;
use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Enums\PaymentMethod;
use App\Jobs\SendBookingNotificationsJob;
use App\Mail\BookingNotificationMail;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\User;
use App\Services\BookingService;
use App\Services\EmailNotifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

    private Court $court2;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'default_price_per_hour_centavos' => '30000',
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'buffer_minutes' => '0',
            'payment_hold_minutes' => '30',
            'cancel_cutoff_hours' => '2',
            'venue_name' => 'Pikolbol Club',
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (range(0, 6) as $day) {
            OperatingHour::create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        $this->court = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $this->court2 = Court::create(['name' => 'Court 2', 'type' => CourtType::Outdoor, 'sort_order' => 2, 'is_active' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_notifier_queues_lifecycle_emails_for_players_with_email_only(): void
    {
        Mail::fake();
        Storage::fake('local');

        $this->assertInstanceOf(EmailNotifier::class, app(Notifier::class));

        $playerWithEmail = User::factory()->player()->create(['email' => 'player@example.com']);
        $guestWithoutEmail = User::factory()->player()->create(['email' => null]);
        $staff = User::factory()->staff()->create();

        $bookingService = app(BookingService::class);
        $gateway = app(PaymentGateway::class);

        // Guest without email -> nothing queued
        $bookingService->createBooking([
            'customer_name' => $guestWithoutEmail->name,
            'customer_phone' => '09171112222',
            'start_at' => CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $guestWithoutEmail);

        Mail::assertNothingQueued();

        // Player with email -> booking_created queued
        $booking = $bookingService->createBooking([
            'customer_name' => $playerWithEmail->name,
            'customer_phone' => '09173334444',
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $playerWithEmail);

        Mail::assertQueued(BookingNotificationMail::class, fn (BookingNotificationMail $mail): bool => $mail->hasTo('player@example.com') && $mail->eventType === 'booking_created');

        // Reject proof -> payment_rejected queued
        $proof1 = UploadedFile::fake()->image('p1.png')->size(100);
        $payment1 = $gateway->submitProof($booking, PaymentMethod::Gcash, 30000, 'REF-1', $proof1, $playerWithEmail);
        $gateway->reject($payment1, $staff, 'Blurry image');

        Mail::assertQueued(BookingNotificationMail::class, fn (BookingNotificationMail $mail): bool => $mail->eventType === 'payment_rejected');

        // Verify proof -> payment_verified queued
        $proof2 = UploadedFile::fake()->image('p2.png')->size(100);
        $payment2 = $gateway->submitProof($booking->fresh(), PaymentMethod::Gcash, 30000, 'REF-2', $proof2, $playerWithEmail);
        $gateway->verify($payment2, $staff);

        Mail::assertQueued(BookingNotificationMail::class, fn (BookingNotificationMail $mail): bool => $mail->eventType === 'payment_verified');

        // Move -> booking_moved queued
        $bookingService->move($booking->fresh(), $this->court2, CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'), $staff);
        Mail::assertQueued(BookingNotificationMail::class, fn (BookingNotificationMail $mail): bool => $mail->eventType === 'booking_moved');

        // Cancel -> booking_cancelled queued
        $bookingService->cancel($booking->fresh(), $staff, 'Weather');
        Mail::assertQueued(BookingNotificationMail::class, fn (BookingNotificationMail $mail): bool => $mail->eventType === 'booking_cancelled');
    }

    public function test_scheduled_job_sends_hold_expiring_and_two_hour_reminders_without_duplicates(): void
    {
        Mail::fake();

        $player = User::factory()->player()->create(['email' => 'remind@example.com']);
        $staff = User::factory()->staff()->create();
        $bookingService = app(BookingService::class);

        // Online booking expiring in 30m (at 00:30 UTC)
        $hold = $bookingService->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09175550001',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ], $player);

        // Confirmed booking starting in 90m (at 01:30 UTC)
        $confirmed = $bookingService->createBooking([
            'customer_name' => $player->name,
            'customer_phone' => '09175550001',
            'court_id' => $this->court2->id,
            'start_at' => CarbonImmutable::parse('2026-01-12 01:30:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
            'user_id' => $player->id,
        ], $staff);

        // Clear initial queued creation mail assertions by advancing to 00:22 UTC (8m before hold expiry, 68m before confirmed start)
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:22:00', 'UTC'));

        SendBookingNotificationsJob::dispatchSync();
        SendBookingNotificationsJob::dispatchSync(); // second run must deduplicate!

        Mail::assertQueued(BookingNotificationMail::class, function (BookingNotificationMail $mail): bool {
            return $mail->eventType === 'hold_expiring';
        });

        Mail::assertQueued(BookingNotificationMail::class, function (BookingNotificationMail $mail): bool {
            return $mail->eventType === 'reminder_2h';
        });

        $holdReminderCount = Mail::queued(BookingNotificationMail::class, fn ($m): bool => $m->eventType === 'hold_expiring')->count();
        $startReminderCount = Mail::queued(BookingNotificationMail::class, fn ($m): bool => $m->eventType === 'reminder_2h')->count();

        $this->assertSame(1, $holdReminderCount);
        $this->assertSame(1, $startReminderCount);
        $this->assertNotNull($hold->fresh()->hold_reminder_sent_at);
        $this->assertNotNull($confirmed->fresh()->reminder_sent_at);
    }
}
