<?php

namespace Tests\Feature\Customer;

use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Livewire\Customer\Book;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Services\BookingService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regression gate for the updated /book half-open slot-span UI.
 *
 * Covers the selection-state machine (start / covered / default), the
 * duration-stepper interaction, and the "click a covered slot" shift
 * semantics — including the guarantee that no DB rows are created and no
 * hold/lock is taken until "Hold my court" is actually tapped.
 */
class BookSlotSpanRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Court $courtIndoor;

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
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (SiteSettingService::defaults() as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (range(0, 6) as $day) {
            OperatingHour::create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        $this->courtIndoor = Court::create(['name' => 'Court Alpha', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);

        // 2026-01-12 08:00 AM Manila = 2026-01-12 00:00:00 UTC
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    /** 4:30 PM Manila on 2026-01-13 = 08:30:00 UTC. */
    private function fourThirtyIso(): string
    {
        return CarbonImmutable::parse('2026-01-13 08:30:00', 'UTC')->toIso8601String();
    }

    /** 5:00 PM Manila on 2026-01-13 = 09:00:00 UTC. */
    private function fivePmIso(): string
    {
        return CarbonImmutable::parse('2026-01-13 09:00:00', 'UTC')->toIso8601String();
    }

    public function test_430pm_with_120min_marks_start_three_covered_and_boundary_default(): void
    {
        $component = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('increaseDuration') // 60 -> 90
            ->call('increaseDuration') // 90 -> 120
            ->call('selectTime', $this->fourThirtyIso());

        $html = $component->html();

        $this->assertMatchesRegularExpression('/data-slot-time="4:30 PM"\s+data-slot-state="start"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="5:00 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="5:30 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="6:00 PM"\s+data-slot-state="covered"/', $html);
        // Half-open span [4:30 PM, 6:30 PM): the boundary slot itself must NOT glow.
        $this->assertMatchesRegularExpression('/data-slot-time="6:30 PM"\s+data-slot-state="default"/', $html);
    }

    public function test_decreasing_duration_120_to_60_immediately_drops_covered_slots_to_default(): void
    {
        $component = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('increaseDuration') // 60 -> 90
            ->call('increaseDuration') // 90 -> 120
            ->call('selectTime', $this->fourThirtyIso());

        // Baseline at 120 minutes: 5:00/5:30/6:00 glow.
        $html = $component->html();
        $this->assertMatchesRegularExpression('/data-slot-time="5:30 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="6:00 PM"\s+data-slot-state="covered"/', $html);

        $component
            ->call('decreaseDuration') // 120 -> 90
            ->call('decreaseDuration'); // 90 -> 60

        $this->assertSame(60, $component->get('durationMinutes'));
        // Selection start is preserved by the stepper; only the span shrinks.
        $this->assertSame($this->fourThirtyIso(), $component->get('selectedStartAt'));

        $html = $component->html();

        // Half-open span is now [4:30 PM, 5:30 PM): 5:00 PM still covered,
        // but 5:30 PM and 6:00 PM immediately fall back to default.
        $this->assertMatchesRegularExpression('/data-slot-time="4:30 PM"\s+data-slot-state="start"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="5:00 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="5:30 PM"\s+data-slot-state="default"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="6:00 PM"\s+data-slot-state="default"/', $html);
    }

    public function test_clicking_covered_slot_shifts_start_with_zero_db_mutation_until_hold(): void
    {
        $component = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('increaseDuration')
            ->call('increaseDuration') // 120
            ->call('selectTime', $this->fourThirtyIso());

        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(0, BookingSlot::query()->count());

        // Click a covered slot (5:00 PM) while 120 min is active.
        $component->call('selectTime', $this->fivePmIso());

        $this->assertSame($this->fivePmIso(), $component->get('selectedStartAt'));
        // No confirm sheet, no hold, no DB rows: selection is pure client state.
        $this->assertFalse($component->get('showConfirmSheet'));
        $this->assertSame(0, Booking::query()->count());
        $this->assertSame(0, BookingSlot::query()->count());

        $html = $component->html();

        // The full 120-minute window from 5:00 PM is free, so the shift is clean:
        // 5:00 PM becomes the glowing start, 5:30/6:00 covered, 7:00 PM boundary default.
        $this->assertMatchesRegularExpression('/data-slot-time="5:00 PM"\s+data-slot-state="start"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="5:30 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="6:00 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="6:30 PM"\s+data-slot-state="covered"/', $html);
        $this->assertMatchesRegularExpression('/data-slot-time="7:00 PM"\s+data-slot-state="default"/', $html);
    }

    public function test_start_cannot_shift_into_a_partially_free_window(): void
    {
        // Someone else holds Court Alpha 6:00-7:00 PM Manila (10:00-11:00 UTC).
        // Availability is computed from booking_slots (the source of truth), so
        // the seed must reserve real slot rows via the service.
        $booking = app(BookingService::class)->createBooking([
            'customer_name' => 'Window Blocker',
            'customer_phone' => '09170003333',
            'court_id' => $this->courtIndoor->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 10:00:00', 'UTC'),
            'duration_minutes' => 60,
            'source' => BookingSource::Staff,
        ]);

        $this->assertSame(2, $booking->slots()->count(), 'Seed must reserve booking_slots rows.');

        $component = Livewire::test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->set('preference', 'indoor')
            ->call('increaseDuration')
            ->call('increaseDuration'); // 120

        $html = $component->html();

        // With a 120-minute duration, neither 4:30 PM (ends 6:30 PM) nor
        // 5:00 PM (ends 7:00 PM) offers a fully free window, so the UI must
        // not offer them as selectable starts at all.
        $this->assertStringNotContainsString('data-slot-time="4:30 PM"', $html);
        $this->assertStringNotContainsString('data-slot-time="5:00 PM"', $html);
        $this->assertSame(1, Booking::query()->count(), 'No booking may be created merely by rendering availability.');

        // Even forcing the selection cannot turn it into a hold-able start:
        // the component cannot resolve it to a listed slot, and the only
        // slots in the DB are the seed booking's own two rows.
        $component->call('selectTime', $this->fourThirtyIso());
        $this->assertSame(2, BookingSlot::query()->count());
        $this->assertSame(1, Booking::query()->count());
    }
}
