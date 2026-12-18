<?php

namespace Tests\Feature\Admin;

use App\Enums\BookingRentalStatus;
use App\Enums\BookingStatus;
use App\Enums\CourtType;
use App\Enums\PaymentMethod;
use App\Livewire\Admin\ReportsIndex;
use App\Models\Booking;
use App\Models\BookingRental;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Payment;
use App\Models\RentalItem;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admins_can_access_reports_and_see_metrics_and_csv_export(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-13 05:00:00', 'UTC'));

        Setting::updateOrCreate(['key' => 'slot_minutes'], ['value' => '30']);

        $player = User::factory()->player()->create();
        $staff = User::factory()->staff()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.reports'))->assertRedirect('/admin/login');
        $this->actingAs($player)->get(route('admin.reports'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.reports'))->assertStatus(403);

        $court1 = Court::factory()->create(['name' => '=FormulaCourt', 'type' => CourtType::Indoor, 'sort_order' => 1]);
        $court2 = Court::factory()->create(['name' => 'Court Bravo', 'type' => CourtType::Outdoor, 'sort_order' => 2]);

        $confirmed = Booking::factory()->confirmed()->create([
            'court_id' => $court1->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'total_centavos' => 30000,
            'paid_centavos' => 30000,
        ]);
        BookingSlot::create(['booking_id' => $confirmed->id, 'court_id' => $court1->id, 'slot_start' => '2026-01-13 02:00:00']);
        BookingSlot::create(['booking_id' => $confirmed->id, 'court_id' => $court1->id, 'slot_start' => '2026-01-13 02:30:00']);

        Payment::factory()->verified($admin)->create([
            'booking_id' => $confirmed->id,
            'method' => PaymentMethod::Gcash,
            'amount_centavos' => 30000,
            'verified_at' => CarbonImmutable::parse('2026-01-13 02:05:00', 'UTC'),
        ]);

        Booking::factory()->create([
            'court_id' => $court2->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 05:00:00', 'UTC'),
            'status' => BookingStatus::NoShow,
            'paid_centavos' => 0,
        ]);

        Booking::factory()->cancelled()->create([
            'court_id' => $court2->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 06:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 07:00:00', 'UTC'),
            'paid_centavos' => 0,
        ]);

        $paddle = RentalItem::factory()->create(['name' => 'Paddle']);
        BookingRental::factory()->create([
            'booking_id' => $confirmed->id,
            'rental_item_id' => $paddle->id,
            'qty' => 2,
            'price_centavos' => 10000,
            'late_fee_centavos' => 2500,
            'status' => BookingRentalStatus::Returned,
            'created_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports'))
            ->assertOk()
            ->assertSeeLivewire(ReportsIndex::class)
            ->assertSee('300.00')
            ->assertSee('125.00')
            ->assertSee('GCash')
            ->assertSee('=FormulaCourt')
            ->assertSee('33.3%')
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false)
            ->assertSee('tabular-nums', false);

        $component = Livewire::actingAs($admin)
            ->test(ReportsIndex::class)
            ->set('fromDate', '2026-01-13')
            ->set('toDate', '2026-01-13')
            ->call('exportCsv');

        $component->assertFileDownloaded('pikolbol-club-report-2026-01-13-to-2026-01-13.csv');
    }
}
