<?php

namespace Tests\Feature;

use App\Enums\CourtType;
use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Livewire\Customer\OpenPlayBoard;
use App\Livewire\Customer\Profile;
use App\Livewire\FrontDesk\OpenPlayIndex;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\OpenPlayService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OpenPlayPagesTest extends TestCase
{
    use RefreshDatabase;

    private Court $court;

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
            'cancel_cutoff_hours' => '2',
            'venue_name' => 'Pikolbol Club',
            'venue_contact' => '+639170000001',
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

        $this->court = Court::create(['name' => 'Court 1', 'type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]);
        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));
    }

    public function test_front_desk_staff_can_create_manage_roster_and_cancel_open_play(): void
    {
        $player = User::factory()->player()->create(['skill_level' => 3.0]);
        $staff = User::factory()->staff()->create();

        $this->get(route('front-desk.open-play'))->assertRedirect('/staff/login');
        $this->actingAs($player)->get(route('front-desk.open-play'))->assertStatus(403);

        $this->actingAs($staff)
            ->get(route('front-desk.open-play'))
            ->assertOk()
            ->assertSeeLivewire(OpenPlayIndex::class)
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false);

        Livewire::actingAs($staff)->test(OpenPlayIndex::class)
            ->call('openCreateModal')
            ->set('title', 'Friday Night Mixer')
            ->set('courtId', $this->court->id)
            ->set('sessionDate', '2026-01-13')
            ->set('startTime', '18:00')
            ->set('endTime', '20:00')
            ->set('maxPlayers', 8)
            ->set('minSkill', '2.5')
            ->set('maxSkill', '4.0')
            ->set('pricePesos', '250')
            ->call('createSession')
            ->assertHasNoErrors();

        $session = OpenPlaySession::firstOrFail();
        $this->assertSame('Friday Night Mixer', $session->title);
        $this->assertSame(25000, $session->price_per_player_centavos);

        // Join a player, then staff marks paid + attended via roster drawer
        $signup = app(OpenPlayService::class)->join($session, $player);

        Livewire::actingAs($staff)->test(OpenPlayIndex::class)
            ->call('openRoster', $session->id)
            ->call('markPaid', $signup->id)
            ->call('markAttended', $signup->id)
            ->set('cancelReason', 'Flooded court')
            ->call('cancelSelectedSession')
            ->assertHasNoErrors();

        $this->assertSame(25000, $signup->fresh()->paid_centavos);
        $this->assertSame(OpenPlaySignupStatus::Attended, $signup->fresh()->status);
        $this->assertSame(OpenPlaySessionStatus::Cancelled, $session->fresh()->status);
    }

    public function test_customer_open_play_board_and_profile_skill_level(): void
    {
        $staff = User::factory()->staff()->create();
        $session = app(OpenPlayService::class)->createSession([
            'title' => 'Morning Ladder Play',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 01:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 03:00:00', 'UTC'),
            'max_players' => 6,
            'min_skill' => 3.0,
            'max_skill' => 4.0,
            'price_per_player_centavos' => 20000,
        ], $staff);

        $this->get(route('customer.open-play'))
            ->assertOk()
            ->assertSeeLivewire(OpenPlayBoard::class)
            ->assertSee('Morning Ladder Play')
            ->assertSee('6 spots left')
            ->assertSee('3.0 – 4.0')
            ->assertSee('min-h-12', false);

        // Player updates skill level on Profile
        $player = User::factory()->player()->create(['skill_level' => 2.0]);

        Livewire::actingAs($player)->test(OpenPlayBoard::class)
            ->call('joinSession', $session->id)
            ->assertSee('below the session minimum');

        Livewire::actingAs($player)->test(Profile::class)
            ->set('skill_level', '3.5')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $this->assertSame(3.5, (float) $player->fresh()->skill_level);

        Livewire::actingAs($player->fresh())->test(OpenPlayBoard::class)
            ->call('joinSession', $session->id)
            ->assertSee('5 spots left')
            ->assertSee('Leave')
            ->call('leaveSession', $session->id)
            ->assertSee('6 spots left');
    }

    public function test_guest_can_join_and_leave_open_play_without_account(): void
    {
        $staff = User::factory()->staff()->create();
        $session = app(OpenPlayService::class)->createSession([
            'title' => 'Guest Drop-In Mixer',
            'court_id' => $this->court->id,
            'start_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-13 04:00:00', 'UTC'),
            'max_players' => 6,
            'price_per_player_centavos' => 25000,
        ], $staff);

        $this->get(route('customer.open-play'))
            ->assertOk()
            ->assertDontSee('Log in to join')
            ->assertSee('Join session');

        Livewire::test(OpenPlayBoard::class)
            ->call('openGuestJoin', $session->id)
            ->set('guestName', 'Guest Player')
            ->set('guestPhone', '09171234567')
            ->call('submitGuestJoin')
            ->assertHasNoErrors()
            ->assertSee('5 spots left')
            ->assertSee('Leave')
            ->call('leaveSession', $session->id)
            ->assertSee('6 spots left');
    }
}
