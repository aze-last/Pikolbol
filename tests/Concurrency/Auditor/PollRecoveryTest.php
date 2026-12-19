<?php

namespace Tests\Concurrency\Auditor;

use App\Enums\BookingSource;
use App\Livewire\Customer\Book;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * GAP 6A (P1): when a wire:poll.30s render removes the selected slot while the
 * confirm sheet is open, the sheet must stay open, show the exact friendly
 * conflict copy, disable the hold submit, and populate nearestAlternatives.
 */
final class PollRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private Court $courtIndoor;

    private Court $courtOutdoor;

    protected function setUp(): void
    {
        parent::setUp();

        QaSupport::seedCoreVenueData();

        $this->courtIndoor = Court::query()->where('name', 'Court Alpha')->firstOrFail();
        $this->courtOutdoor = Court::query()->where('name', 'Court Bravo')->firstOrFail();

        // 2026-01-12 00:00 UTC = 08:00 Manila on 2026-01-12 (Monday).
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_p1_poll_removing_selected_slot_keeps_sheet_open_with_friendly_message_and_alternatives(): void
    {
        $startUtc = CarbonImmutable::parse('2026-01-13 00:00:00', 'UTC'); // 08:00 Manila Tue
        $startIso = $startUtc->toIso8601String();
        $expectedCopy = 'That time is no longer available — pick a nearby time below.';

        $component = Livewire::actingAs(User::factory()->player()->create())->test(Book::class)
            ->set('selectedDate', '2026-01-13')
            ->call('selectTime', $startIso)
            ->call('openConfirmSheet');

        $this->assertTrue($component->get('showConfirmSheet'), 'Confirm sheet must be open before the simulated poll.');
        $this->assertSame($startIso, $component->get('selectedStartAt'));

        // Evidence that a real page render ships wire:snapshot attributes
        // (the in-process testable HTML strips root attributes; the served
        // page does not — this is what wire:poll.30s round-trips).
        $page = $this->get(route('customer.book'));
        $page->assertOk();
        $pageSnapshots = QaSupport::extractSnapshots((string) $page->getContent());
        $this->assertNotEmpty($pageSnapshots, 'Served /book page must contain wire:snapshot payload(s).');

        // Steal the slot exactly like a concurrent racer would: both courts
        // become occupied for the selected window via BookingService.
        $service = app(BookingService::class);
        $racerA = $service->createBooking([
            'customer_name' => 'Racer Alpha',
            'customer_phone' => '09170001111',
            'court_id' => $this->courtIndoor->id,
            'start_at' => $startUtc,
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);
        $racerB = $service->createBooking([
            'customer_name' => 'Racer Bravo',
            'customer_phone' => '09170002222',
            'court_id' => $this->courtOutdoor->id,
            'start_at' => $startUtc,
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);
        $this->assertNotNull($racerA->id);
        $this->assertNotNull($racerB->id);

        // Trigger the wire:poll.30s re-render path.
        $component->call('$refresh');

        // --- Component state assertions ---
        $component
            ->assertSet('showConfirmSheet', true)
            ->assertSet('conflictError', $expectedCopy)
            ->assertSet('selectedStartAt', $startIso)
            ->assertSee($expectedCopy)
            ->assertSee('Pick an available time above');

        $alternatives = $component->get('nearestAlternatives');
        $this->assertNotEmpty($alternatives, 'GAP 6A must populate nearestAlternatives on the poll path (Book.php:659-676).');

        // Post-poll wire:snapshot data as the client would receive it
        // (Testable::getData untupleifies the snapshot payload).
        $snapshotData = $component->getData();
        $this->assertTrue(($snapshotData['showConfirmSheet'] ?? null) === true, 'Post-poll snapshot must persist showConfirmSheet=true.');
        $this->assertSame($expectedCopy, $snapshotData['conflictError'] ?? '', 'Post-poll snapshot must carry the GAP 6A conflictError copy.');
        $this->assertNotEmpty($snapshotData['nearestAlternatives'] ?? [], 'Post-poll snapshot must carry nearestAlternatives to the client.');

        foreach ($alternatives as $alt) {
            $this->assertSame(
                ['start_at', 'start_at_manila', 'end_at_manila', 'label', 'price_centavos', 'available_courts_count'],
                array_keys($alt),
                'nearestAlternatives entries must match CustomerAvailabilityService slot shape.'
            );
        }

        // --- Rendered HTML assertions ---
        $html = $component->html();

        // Confirm sheet still rendered (dialog present).
        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('Hold your court', $html);

        // Exact friendly copy from app/Livewire/Customer/Book.php:665.
        $this->assertStringContainsString('That time is no longer available — pick a nearby time below.', $html);

        // The hold submit button must be disabled when selectedSlot is null
        // (resources/views/livewire/customer/book.blade.php:615 @disabled($selectedSlot === null)
        //  compiles to a bare `disabled` attribute) and its label swaps to
        // "Pick an available time above" (:620-621).
        $this->assertMatchesRegularExpression(
            '/<button[^>]*type="submit"[^>]*\sdisabled[^>]*>/',
            $html,
            'Hold submit button must carry the disabled attribute when selectedSlot is null (blade line 615).'
        );
        $this->assertStringContainsString('Pick an available time above', $html);

        // Nearest-alternative chips render with real slot labels + prices.
        $firstAlt = $alternatives[0];
        $altLabel = $firstAlt['label'];
        $this->assertStringContainsString($altLabel, $html);

        // The rendered alternative chip must carry its own start_at as a
        // pickNearestAlternative wire action (client-visible recovery path).
        $this->assertStringContainsString(
            'pickNearestAlternative',
            $html,
            'Rendered alternatives must wire pickNearestAlternative actions (blade line 471).'
        );

        // --- Evidence: exact strings asserted this run ---
        fwrite(STDERR, "\n[P1] asserted copy: {$expectedCopy}\n");
        fwrite(STDERR, '[P1] nearestAlternatives labels: '
            .implode(' | ', array_map(static fn (array $a): string => (string) $a['label'], $alternatives))."\n");

        // Cleanup guard: nothing we assert above should have mutated bookings.
        $this->assertSame(2, Booking::query()->count());
    }
}
