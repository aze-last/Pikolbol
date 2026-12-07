<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_all_m2_sidebar_links_and_overview_quick_cards(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin');

        $response->assertOk();

        $response->assertSee(route('admin.dashboard'));
        $response->assertSee(route('admin.courts'));
        $response->assertSee(route('admin.hours'));
        $response->assertSee(route('admin.pricing'));
        $response->assertSee(route('admin.rentals'));
        $response->assertSee(route('admin.settings'));
        $response->assertSee(route('admin.staff'));

        $response->assertSee('Overview');
        $response->assertSee('Courts');
        $response->assertSee('Hours');
        $response->assertSee('Pricing');
        $response->assertSee('Rental Inventory');
        $response->assertSee('Settings');
        $response->assertSee('Staff');
    }

    public function test_staff_does_not_see_admin_sidebar_links_on_front_desk(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get('/front-desk');

        $response->assertOk()->assertDontSee(route('admin.courts'))->assertDontSee(route('admin.settings'))->assertDontSee(route('admin.staff'));
    }
}
