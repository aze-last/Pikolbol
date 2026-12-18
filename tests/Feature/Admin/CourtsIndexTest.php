<?php

namespace Tests\Feature\Admin;

use App\Enums\CourtType;
use App\Enums\UserRole;
use App\Livewire\Admin\CourtsIndex;
use App\Models\AuditLog;
use App\Models\Court;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CourtsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_courts_page(): void
    {
        $this->get('/admin/courts')->assertRedirect('/admin/login');

        $player = User::factory()->create();
        $this->actingAs($player)->get('/admin/courts')->assertStatus(403);

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get('/admin/courts')->assertStatus(403);
    }

    public function test_admin_can_view_courts_page_with_mobile_responsive_markup(): void
    {
        Court::factory()->create(['name' => 'Court A', 'type' => CourtType::Indoor, 'surface' => 'Acrylic', 'notes' => null, 'is_active' => true, 'sort_order' => 1]);
        Court::factory()->create(['name' => 'Court B', 'type' => CourtType::Outdoor, 'surface' => 'Clay', 'notes' => null, 'is_active' => true, 'sort_order' => 2]);

        $admin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->get('/admin/courts');
        $response->assertOk();

        $response->assertSee('Court A');
        $response->assertSee('Court B');

        $response->assertSee('min-h-11');
        $response->assertSee('text-base');
        $response->assertSee('md:hidden');
        $response->assertSee('md:block');
    }

    public function test_admin_can_create_court_and_writes_audit_log(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(CourtsIndex::class)
            ->set('name', 'Show Court')
            ->set('type', 'indoor')
            ->set('surface', 'Acrylic')
            ->set('notes', 'Center court')
            ->set('sort_order', 5)
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(Court::where('name', 'Show Court')->exists());

        $this->assertGreaterThanOrEqual(1, AuditLog::query()->where('subject_type', Court::class)->count());
    }

    public function test_court_validation_requires_name_and_valid_type(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(CourtsIndex::class)
            ->set('name', '')
            ->set('type', 'clay')
            ->call('save')
            ->assertHasErrors(['name', 'type']);
    }

    public function test_admin_can_edit_and_toggle_active_and_reorder_court(): void
    {
        $court1 = Court::factory()->create(['name' => 'Court One', 'type' => CourtType::Indoor, 'surface' => 'Acrylic', 'notes' => null, 'is_active' => true, 'sort_order' => 1]);
        $court2 = Court::factory()->create(['name' => 'Court Two', 'type' => CourtType::Outdoor, 'surface' => 'Clay', 'notes' => null, 'is_active' => true, 'sort_order' => 2]);

        $admin = User::factory()->admin()->create();

        // Test startEdit and save
        Livewire::actingAs($admin)->test(CourtsIndex::class)
            ->call('startEdit', $court1->id)
            ->set('name', 'Show Court Updated')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals('Show Court Updated', Court::find($court1->id)->name);

        // Test audit log has before_json and after_json
        $auditLogs = AuditLog::where('subject_type', Court::class)->get();
        $this->assertGreaterThanOrEqual(1, $auditLogs->count());

        $latest = $auditLogs->last();
        $this->assertNotNull($latest->before_json);
        $this->assertNotNull($latest->after_json);

        // Test toggleActive
        Livewire::actingAs($admin)->test(CourtsIndex::class)
            ->call('toggleActive', $court1->id)
            ->assertHasNoErrors();

        $this->assertFalse(Court::find($court1->id)->is_active);

        // Test moveDown swaps sort_order
        Livewire::actingAs($admin)->test(CourtsIndex::class)
            ->call('moveDown', $court1->id)
            ->assertHasNoErrors();

        $court1Refreshed = Court::find($court1->id);
        $court2Refreshed = Court::find($court2->id);

        // After moveDown, court1 should have sort_order 2 and court2 should have sort_order 1
        $this->assertEquals(2, $court1Refreshed->sort_order);
        $this->assertEquals(1, $court2Refreshed->sort_order);
    }

    public function test_non_admin_cannot_mutate_courts_via_livewire(): void
    {
        $staff = User::factory()->staff()->create();

        Livewire::actingAs($staff)->test(CourtsIndex::class)->assertForbidden();
    }

    public function test_save_rejects_admin_demoted_to_staff_mid_session(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)->test(CourtsIndex::class);

        // Simulate the admin losing access while the page is open
        $admin->update(['role' => UserRole::Staff]);

        $component->set('name', 'Unauthorized Court')
            ->set('type', 'indoor')
            ->call('save')
            ->assertForbidden();

        $this->assertFalse(Court::where('name', 'Unauthorized Court')->exists());
    }
}
