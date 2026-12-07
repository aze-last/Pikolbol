<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentProofAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_proof_route_allows_owner_and_active_staff_admin_and_blocks_others_with_403_or_404(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $otherPlayer = User::factory()->create();
        $staff = User::factory()->staff()->create(['is_active' => true]);
        $inactiveStaff = User::factory()->staff()->create(['is_active' => false]);
        $admin = User::factory()->admin()->create(['is_active' => true]);

        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $storedPath = UploadedFile::fake()->image('proof.png', 200, 200)->store("payment-proofs/{$booking->id}", 'local');

        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'method' => PaymentMethod::Gcash,
            'proof_path' => $storedPath,
        ]);

        $this->get(route('payments.proof', $payment))->assertRedirect('/login');

        $this->actingAs($otherPlayer)
            ->get(route('payments.proof', $payment))
            ->assertStatus(403);

        $this->actingAs($inactiveStaff)
            ->get(route('payments.proof', $payment))
            ->assertStatus(403);

        $this->actingAs($owner)
            ->get(route('payments.proof', $payment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($staff)
            ->get(route('payments.proof', $payment))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($admin)
            ->get(route('payments.proof', $payment))
            ->assertOk();

        $noFilePayment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'proof_path' => null,
        ]);

        $this->actingAs($staff)
            ->get(route('payments.proof', $noFilePayment))
            ->assertNotFound();

        $missingDiskPayment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'proof_path' => 'payment-proofs/missing.png',
        ]);

        $this->actingAs($owner)
            ->get(route('payments.proof', $missingDiskPayment))
            ->assertNotFound();
    }

    public function test_payment_policy_gates_staff_actions(): void
    {
        $owner = User::factory()->create();
        $otherPlayer = User::factory()->create();
        $staff = User::factory()->staff()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id]);
        $payment = Payment::factory()->create(['booking_id' => $booking->id]);

        $this->assertTrue(Gate::forUser($owner)->allows('viewProof', $payment));
        $this->assertFalse(Gate::forUser($otherPlayer)->allows('viewProof', $payment));
        $this->assertFalse(Gate::forUser($owner)->allows('verify', $payment));
        $this->assertFalse(Gate::forUser($owner)->allows('reject', $payment));
        $this->assertFalse(Gate::forUser($owner)->allows('refund', $payment));

        $this->assertTrue(Gate::forUser($staff)->allows('viewAny', Payment::class));
        $this->assertTrue(Gate::forUser($staff)->allows('verify', $payment));
        $this->assertTrue(Gate::forUser($staff)->allows('reject', $payment));
        $this->assertTrue(Gate::forUser($staff)->allows('record', Payment::class));
        $this->assertTrue(Gate::forUser($staff)->allows('refund', $payment));
    }
}
