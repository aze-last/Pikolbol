<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\HoursIndex;
use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HoursIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_hours_page(): void
    {
        // Guest cannot access
        $this->get('/admin/hours')->assertRedirect('/admin/login');

        // Player cannot access
        $player = User::factory()->create();
        $this->actingAs($player)->get('/admin/hours')->assertStatus(403);

        // Staff cannot access
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get('/admin/hours')->assertStatus(403);

        // Admin can access
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/hours')->assertOk();
    }

    public function test_admin_can_view_7_day_operating_hours_and_closures_with_mobile_markup(): void
    {
        $admin = User::factory()->admin()->create();

        // Create operating hours for all 7 days
        for ($i = 0; $i < 7; $i++) {
            OperatingHour::factory()->create([
                'day_of_week' => $i,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        $response = $this->actingAs($admin)->get('/admin/hours');

        $response->assertSee('Sunday');
        $response->assertSee('Saturday');
        $response->assertSee('min-h-11');
        $response->assertSee('text-base');
    }

    public function test_admin_can_update_operating_hours_and_writes_audit_log(): void
    {
        $admin = User::factory()->admin()->create();

        // Create an operating hour
        $hour = OperatingHour::factory()->create([
            'day_of_week' => 0,
            'open_time' => '06:00',
            'close_time' => '22:00',
            'is_closed' => false,
        ]);

        Livewire::actingAs($admin)->test(HoursIndex::class)
            ->set('hours.0.open_time', '07:00')
            ->set('hours.0.close_time', '21:00')
            ->set('hours.1.is_closed', true)
            ->call('saveHours')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('operating_hours', [
            'day_of_week' => 0,
            'open_time' => '07:00',
            'close_time' => '21:00',
        ]);

        $this->assertDatabaseHas('operating_hours', [
            'day_of_week' => 1,
            'is_closed' => true,
        ]);

        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_operating_hours_rejects_close_before_open_when_open(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(HoursIndex::class)
            ->set('hours.0.is_closed', false)
            ->set('hours.0.open_time', '10:00')
            ->set('hours.0.close_time', '08:00')
            ->call('saveHours')
            ->assertHasErrors();
    }

    public function test_admin_can_create_and_delete_closure_for_all_or_specific_court(): void
    {
        $admin = User::factory()->admin()->create();
        $court = Court::factory()->create();

        // Create closure for all courts (court_id = null)
        Livewire::actingAs($admin)->test(HoursIndex::class)
            ->set('closureDate', '2026-12-25')
            ->set('closureReason', 'Christmas Day')
            ->set('closureCourtId', null)
            ->call('addClosure')
            ->assertHasNoErrors();

        self::assertTrue(Closure::query()->whereDate('date', '2026-12-25')->where('reason', 'Christmas Day')->whereNull('court_id')->exists());

        $this->assertDatabaseCount('audit_logs', 1);

        // Create closure for specific court
        Livewire::actingAs($admin)->test(HoursIndex::class)
            ->set('closureDate', '2026-12-25')
            ->set('closureReason', 'Court Closure')
            ->set('closureCourtId', $court->id)
            ->call('addClosure')
            ->assertHasNoErrors();

        self::assertTrue(Closure::query()->whereDate('date', '2026-12-25')->where('reason', 'Court Closure')->where('court_id', $court->id)->exists());

        // Delete the court-specific closure
        $closure = Closure::where('court_id', $court->id)->first();
        Livewire::actingAs($admin)->test(HoursIndex::class)
            ->call('deleteClosure', $closure->id)
            ->assertOk();

        $this->assertDatabaseMissing('closures', [
            'id' => $closure->id,
        ]);

        $this->assertDatabaseCount('audit_logs', 3);
    }

    public function test_non_admin_cannot_mutate_hours_or_closures(): void
    {
        $staff = User::factory()->staff()->create();

        Livewire::actingAs($staff)->test(HoursIndex::class)
            ->assertForbidden();
    }
}
