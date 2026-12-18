<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\AuditLogIndex;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuditLogIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_admins_can_access_and_filter_audit_log(): void
    {
        $player = User::factory()->player()->create();
        $staff = User::factory()->staff()->create(['name' => 'Staff Alice']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Bob']);

        $this->get(route('admin.audit-log'))->assertRedirect('/admin/login');
        $this->actingAs($player)->get(route('admin.audit-log'))->assertStatus(403);
        $this->actingAs($staff)->get(route('admin.audit-log'))->assertStatus(403);

        $log1 = AuditLog::create([
            'user_id' => $staff->id,
            'action' => 'booking.created',
            'subject_type' => Booking::class,
            'subject_id' => 11,
            'after_json' => ['status' => 'confirmed'],
            'created_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC'),
        ]);
        $log1->forceFill(['created_at' => CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC')])->save();

        $log2 = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'payment.verified',
            'subject_type' => Booking::class,
            'subject_id' => 12,
            'after_json' => ['paid' => 30000],
            'created_at' => CarbonImmutable::parse('2026-01-14 02:00:00', 'UTC'),
        ]);
        $log2->forceFill(['created_at' => CarbonImmutable::parse('2026-01-14 02:00:00', 'UTC')])->save();

        $this->actingAs($admin)
            ->get(route('admin.audit-log'))
            ->assertOk()
            ->assertSeeLivewire(AuditLogIndex::class)
            ->assertSee('booking.created')
            ->assertSee('payment.verified')
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false)
            ->assertSee('tabular-nums', false)
            ->assertSee('md:hidden', false)
            ->assertSee('hidden md:block', false);

        Livewire::actingAs($admin)->test(AuditLogIndex::class)
            ->set('actionFilter', 'payment')
            ->assertSee('payment.verified')
            ->assertDontSee('booking.created')
            ->set('actionFilter', '')
            ->set('userFilter', (string) $staff->id)
            ->assertSee('booking.created')
            ->assertDontSee('payment.verified')
            ->set('userFilter', '')
            ->set('dateFilter', '2026-01-14')
            ->assertSee('payment.verified')
            ->assertDontSee('booking.created');
    }
}
