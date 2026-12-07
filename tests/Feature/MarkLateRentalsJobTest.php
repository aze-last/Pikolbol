<?php

namespace Tests\Feature;

use App\Enums\BookingRentalStatus;
use App\Jobs\MarkLateRentalsJob;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\RentalItem;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarkLateRentalsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_marks_overdue_rentals_late_and_accrues_fees_after_grace(): void
    {
        Setting::updateOrCreate(['key' => 'rental_grace_minutes'], ['value' => '5']);

        $this->travelTo(CarbonImmutable::parse('2026-01-13 03:10:00', 'UTC'));

        $item = RentalItem::factory()->create([
            'price_per_block_centavos' => 5000,
            'block_minutes' => 60,
            'late_fee_per_block_centavos' => 2500,
        ]);

        $booking = Booking::factory()->create();

        $overdue = BookingRental::factory()->out()->create([
            'booking_id' => $booking->id,
            'rental_item_id' => $item->id,
            'qty' => 2,
            'due_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'late_fee_centavos' => 0,
            'fee_waived' => false,
        ]);

        $withinGrace = BookingRental::factory()->out()->create([
            'booking_id' => $booking->id,
            'rental_item_id' => $item->id,
            'qty' => 1,
            'due_at' => CarbonImmutable::parse('2026-01-13 03:07:00', 'UTC'),
            'late_fee_centavos' => 0,
            'fee_waived' => false,
        ]);

        $reserved = BookingRental::factory()->create([
            'booking_id' => $booking->id,
            'rental_item_id' => $item->id,
            'qty' => 1,
            'due_at' => CarbonImmutable::parse('2026-01-13 02:30:00', 'UTC'),
            'status' => BookingRentalStatus::Reserved,
        ]);

        MarkLateRentalsJob::dispatchSync();

        $overdue->refresh();
        $this->assertSame(BookingRentalStatus::Late, $overdue->status);
        $this->assertSame(5000, $overdue->late_fee_centavos);
        $this->assertTrue(
            AuditLog::where('subject_type', BookingRental::class)
                ->where('subject_id', $overdue->id)
                ->where('action', 'rental.marked_late')
                ->exists()
        );

        $this->assertSame(BookingRentalStatus::Out, $withinGrace->fresh()->status);
        $this->assertSame(BookingRentalStatus::Reserved, $reserved->fresh()->status);
    }

    public function test_console_schedule_registers_mark_late_rentals_job_every_five_minutes(): void
    {
        $schedule = app(Schedule::class);

        $event = collect($schedule->events())->first(
            fn ($item): bool => str_contains((string) ($item->description ?? $item->command ?? ''), 'MarkLateRentalsJob')
        );

        $this->assertNotNull($event, 'Expected a schedule event for MarkLateRentalsJob');
        $this->assertSame('*/5 * * * *', $event->expression);
    }
}
