<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Livewire\Admin\RentalsIndex;
use App\Models\AuditLog;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RentalsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_rentals_page(): void
    {
        $this->get('/admin/rentals')->assertRedirect('/admin/login');

        $player = User::factory()->create();
        $this->actingAs($player)->get('/admin/rentals')->assertStatus(403);

        $staff = User::factory()->staff()->create();
        $this->actingAs($staff)->get('/admin/rentals')->assertStatus(403);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/rentals')->assertStatus(200);
    }

    public function test_admin_can_view_rentals_page_with_mobile_markup(): void
    {
        $admin = User::factory()->admin()->create();
        RentalItem::factory()->create(['name' => 'Item 1']);
        RentalItem::factory()->create(['name' => 'Item 2']);

        $response = $this->actingAs($admin)->get('/admin/rentals');
        $response->assertStatus(200);

        $response->assertSee('Item 1');
        $response->assertSee('Item 2');
        $response->assertSee('min-h-11');
        $response->assertSee('text-base');
        $response->assertSee('md:hidden');
        $response->assertSee('md:block');
    }

    public function test_admin_can_create_edit_and_toggle_rental_item_with_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $item = RentalItem::factory()->create();

        // Create
        Livewire::actingAs($admin)
            ->test(RentalsIndex::class)
            ->set('name', 'Pro Paddle')
            ->set('stock_total', 10)
            ->set('pricePesos', '75')
            ->set('block_minutes', 60)
            ->set('lateFeePesos', '30')
            ->set('depositPesos', '150')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('rental_items', [
            'price_per_block_centavos' => 7500,
            'late_fee_per_block_centavos' => 3000,
            'deposit_centavos' => 15000,
        ]);

        $this->assertGreaterThan(0, AuditLog::count());

        // Edit
        Livewire::actingAs($admin)
            ->test(RentalsIndex::class)
            ->call('startEdit', $item->id)
            ->set('stock_total', 15)
            ->set('depositPesos', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('rental_items', [
            'stock_total' => 15,
            'deposit_centavos' => null,
        ]);

        $this->assertGreaterThan(0, AuditLog::count());

        // Toggle active
        Livewire::actingAs($admin)
            ->test(RentalsIndex::class)
            ->call('toggleActive', $item->id);

        $this->assertGreaterThan(0, AuditLog::count());
    }

    public function test_rental_item_validation_rejects_invalid_stock_and_block_minutes(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(RentalsIndex::class)
            ->set('name', '')
            ->set('stock_total', -1)
            ->set('block_minutes', 5)
            ->call('save')
            ->assertHasErrors(['name', 'stock_total', 'block_minutes']);
    }

    public function test_non_admin_cannot_mutate_rentals_via_livewire(): void
    {
        $staff = User::factory()->staff()->create();

        Livewire::actingAs($staff)
            ->test(RentalsIndex::class)
            ->assertForbidden();
    }

    public function test_save_rejects_admin_demoted_to_staff_mid_session(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)->test(RentalsIndex::class);

        // Simulate the admin losing access while the page is open
        $admin->update(['role' => UserRole::Staff]);

        $component->set('name', 'Unauthorized Item')
            ->set('stock_total', 5)
            ->set('block_minutes', 60)
            ->call('save')
            ->assertForbidden();

        $this->assertFalse(RentalItem::where('name', 'Unauthorized Item')->exists());
    }
}
