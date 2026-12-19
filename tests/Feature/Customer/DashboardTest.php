<?php

namespace Tests\Feature\Customer;

use App\Livewire\Auth\Login;
use App\Models\Booking;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-01-12 00:00:00', 'UTC'));

        foreach (range(0, 6) as $day) {
            OperatingHour::query()->create([
                'day_of_week' => $day,
                'open_time' => '06:00:00',
                'close_time' => '22:00:00',
                'is_closed' => false,
            ]);
        }

        Court::factory()->indoor()->create(['is_active' => true]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('customer.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_player_login_redirects_to_dashboard(): void
    {
        $player = User::factory()->player()->create([
            'phone' => '+639171234567',
            'password' => Hash::make('secret123'),
        ]);

        Livewire::test(Login::class)
            ->set('identifier', '09171234567')
            ->set('password', 'secret123')
            ->call('authenticate')
            ->assertRedirect(route('customer.dashboard', absolute: false));

        $this->assertAuthenticatedAs($player);
    }

    public function test_dashboard_renders_own_pending_hold_and_hides_other_players_bookings(): void
    {
        $court = Court::query()->firstOrFail();
        $mia = User::factory()->player()->create(['name' => 'Mia Santos', 'skill_level' => '3.5']);
        $other = User::factory()->player()->create(['name' => 'Other Player']);

        Booking::factory()->pendingPayment()->online()->create([
            'user_id' => $mia->id,
            'court_id' => $court->id,
            'customer_name' => 'Mia Santos',
            'customer_phone' => $mia->phone,
            'start_at' => CarbonImmutable::parse('2026-01-12 08:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-12 09:00:00', 'UTC'),
            'hold_expires_at' => CarbonImmutable::parse('2026-01-12 00:30:00', 'UTC'),
            'total_centavos' => 45000,
        ]);

        Booking::factory()->confirmed()->create([
            'user_id' => $other->id,
            'court_id' => $court->id,
            'customer_name' => 'Secret Rival',
            'customer_phone' => $other->phone,
            'start_at' => CarbonImmutable::parse('2026-01-12 10:00:00', 'UTC'),
            'end_at' => CarbonImmutable::parse('2026-01-12 11:00:00', 'UTC'),
            'total_centavos' => 50000,
        ]);

        $this->actingAs($mia)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertSee('Welcome back, Mia')
            ->assertSee('Payment Needed')
            ->assertSee('Upload Proof')
            ->assertSee('Your Club Card')
            ->assertSee('3.5')
            ->assertDontSee('Secret Rival');
    }
}
