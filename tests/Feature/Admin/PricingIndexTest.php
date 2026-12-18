<?php

namespace Tests\Feature\Admin;

use App\Enums\CourtType;
use App\Livewire\Admin\PricingIndex;
use App\Models\AuditLog;
use App\Models\Court;
use App\Models\PriceRule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PricingIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_pricing_page(): void
    {
        // Guest redirects to login
        $this->get('/admin/pricing')->assertRedirect('/admin/login');

        // Player gets 403
        $player = User::factory()->create();
        $this->actingAs($player)->get('/admin/pricing')->assertStatus(403);

        // Staff gets 403
        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get('/admin/pricing')->assertStatus(403);

        // Admin gets 200
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/pricing')->assertOk();
    }

    public function test_admin_can_view_pricing_page_with_mobile_markup(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/pricing')->assertSee('min-h-11')->assertSee('text-base')->assertSee('md:hidden')->assertSee('md:block')->assertSee('Live Price Preview');
    }

    public function test_admin_can_update_default_hourly_rate_and_writes_audit_log(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(PricingIndex::class)
            ->set('defaultHourlyPesos', '350')
            ->call('saveDefaultRate')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'default_price_per_hour_centavos',
            'value' => '35000',
        ]);

        $this->assertGreaterThanOrEqual(1, AuditLog::count());
    }

    public function test_admin_can_create_edit_and_delete_price_rule_with_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $court = Court::factory()->create(['name' => 'Test Court', 'type' => CourtType::Indoor]);

        // Create rule
        Livewire::actingAs($admin)->test(PricingIndex::class)
            ->set('courtId', $court->id)
            ->set('name', 'Weekend Prime')
            ->set('dayOfWeek', 6)
            ->set('startTime', '17:00')
            ->set('endTime', '22:00')
            ->set('hourlyPesos', '450')
            ->set('priority', 20)
            ->call('saveRule');

        $this->assertDatabaseHas('price_rules', [
            'name' => 'Weekend Prime',
            'price_per_hour_centavos' => 45000,
        ]);

        $this->assertGreaterThanOrEqual(1, AuditLog::count());

        // Edit rule
        $rule = PriceRule::first();
        Livewire::actingAs($admin)->test(PricingIndex::class)
            ->call('startEditRule', $rule->id)
            ->set('hourlyPesos', '500')
            ->call('saveRule')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('price_rules', [
            'id' => $rule->id,
            'price_per_hour_centavos' => 50000,
        ]);

        $this->assertGreaterThanOrEqual(1, AuditLog::count());

        // Delete rule
        Livewire::actingAs($admin)->test(PricingIndex::class)
            ->call('deleteRule', $rule->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('price_rules', [
            'id' => $rule->id,
        ]);

        $this->assertGreaterThanOrEqual(1, AuditLog::count());
    }

    public function test_price_rule_validation_rejects_end_before_start(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)->test(PricingIndex::class)
            ->set('startTime', '18:00')
            ->set('endTime', '17:00')
            ->call('saveRule')
            ->assertHasErrors(['endTime']);
    }

    public function test_live_price_preview_shows_exact_peso_total_across_rules(): void
    {
        $admin = User::factory()->admin()->create();

        $court = Court::factory()->create(['name' => 'Court 1']);

        Setting::query()->updateOrCreate(['key' => 'slot_minutes'], ['value' => '30']);

        Setting::query()->updateOrCreate(['key' => 'default_price_per_hour_centavos'], ['value' => '30000']);

        PriceRule::factory()->create([
            'start_time' => '17:00',
            'end_time' => '22:00',
            'price_per_hour_centavos' => 40000,
            'priority' => 10,
            'court_id' => null,
            'day_of_week' => null,
        ]);

        Livewire::actingAs($admin)->test(PricingIndex::class)
            ->set('previewCourtId', $court->id)
            ->set('previewDate', '2026-01-13')
            ->set('previewStartTime', '16:30')
            ->set('previewDurationMinutes', 60)
            ->assertSee('350.00');
    }

    public function test_non_admin_cannot_mutate_pricing_via_livewire(): void
    {
        $staff = User::factory()->staff()->create();

        Livewire::actingAs($staff)->test(PricingIndex::class)->assertForbidden();
    }
}
