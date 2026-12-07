<?php

namespace Tests\Feature\FrontDesk;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontDeskNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_and_admin_see_front_desk_today_and_calendar_links(): void
    {
        $staff = User::factory()->staff()->create();

        $response = $this->actingAs($staff)->get(route('front-desk'));

        $response->assertStatus(200);
        $response->assertSee(route('front-desk'));
        $response->assertSee(route('front-desk.calendar'));
        $response->assertSee('Today');
        $response->assertSee('Calendar');
        $response->assertSee('Open Calendar');

        $admin = User::factory()->admin()->create();

        $calendarResponse = $this->actingAs($admin)->get(route('front-desk.calendar'));

        $calendarResponse->assertStatus(200);
        $calendarResponse->assertSee(route('front-desk'));
        $calendarResponse->assertSee(route('front-desk.calendar'));
        $calendarResponse->assertSee(route('admin.courts'));
    }

    public function test_player_cannot_access_front_desk_routes(): void
    {
        $player = User::factory()->create(['role' => UserRole::Player]);

        $this->actingAs($player)->get(route('front-desk'))->assertStatus(403);
        $this->actingAs($player)->get(route('front-desk.calendar'))->assertStatus(403);
    }
}
