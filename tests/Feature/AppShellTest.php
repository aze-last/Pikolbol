<?php

namespace Tests\Feature;

use App\Livewire\Admin\Overview;
use App\Livewire\FrontDesk\Today;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    private User $admin;

    private User $staff;

    private User $player;

    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->staff = User::factory()->create(['role' => 'staff']);
        $this->player = User::factory()->create(['role' => 'player']);
    }

    public function test_front_desk_as_staff_or_admin(): void
    {
        $this->actingAs($this->admin)
            ->get('/front-desk')
            ->assertSeeLivewire(Today::class)
            ->assertSee('Front Desk');

        $this->actingAs($this->staff)
            ->get('/front-desk')
            ->assertSeeLivewire(Today::class)
            ->assertSee('Front Desk');
    }

    public function test_front_desk_as_player(): void
    {
        $this->actingAs($this->player)
            ->get('/front-desk')
            ->assertStatus(403);
    }

    public function test_front_desk_as_guest(): void
    {
        $this->get('/front-desk')
            ->assertRedirect('/staff/login');
    }

    public function test_admin_as_admin(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin')
            ->assertSeeLivewire(Overview::class)
            ->assertSee('Admin');
    }

    public function test_admin_as_staff_or_player(): void
    {
        $this->actingAs($this->staff)
            ->get('/admin')
            ->assertStatus(403);

        $this->actingAs($this->player)
            ->get('/admin')
            ->assertStatus(403);
    }

    public function test_admin_responsive_shell(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin');

        // workspace toggle labels
        $response->assertSee('Front Desk');
        $response->assertSee('Admin');

        // 100dvh and safe-area-inset for mobile drawer
        $response->assertSee('h-[100dvh]', false);
        $response->assertSee('min-h-[100dvh]');
        $response->assertSee('safe-area-inset');

        // aria-expanded on mobile menu toggle button
        $response->assertSee('aria-expanded');

        // overflow-x-clip / min-w-0 guards
        $response->assertSee('overflow-x-clip');
        $response->assertSee('min-w-0');

        // admin overview hides front-desk day-nav and customer search
        $response->assertSee('New booking');
        $response->assertDontSee('Search customer, phone, ref...');

        // front-desk shell includes day-nav and customer search
        $fd = $this->actingAs($this->admin)->get('/front-desk');
        $fd->assertSee('text-base');
        $fd->assertSee('New booking');
        $fd->assertSee('Search');
        $fd->assertSee('Today');
        $fd->assertSee('Previous day');
        $fd->assertSee('Next day');

        // toast container with role="status" / aria-live="polite" and 'Undo' button
        $response->assertSee('role="status"', false);
        $response->assertSee('aria-live="polite"', false);
        $response->assertSee('Undo', false);
    }
}
