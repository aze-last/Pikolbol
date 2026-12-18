<?php

namespace Tests\Feature\FrontDesk;

use App\Enums\BookingStatus;
use App\Livewire\FrontDesk\CustomersIndex;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CustomersIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_staff_and_admin_can_access_customers_directory(): void
    {
        $player = User::factory()->player()->create(['name' => 'Visible Player', 'phone' => '+639171112233']);
        $staff = User::factory()->staff()->create();
        $inactiveStaff = User::factory()->staff()->inactive()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('front-desk.customers'))->assertRedirect('/staff/login');
        $this->actingAs($player)->get(route('front-desk.customers'))->assertStatus(403);
        $this->actingAs($inactiveStaff)->get(route('front-desk.customers'))->assertStatus(403);

        $this->actingAs($staff)
            ->get(route('front-desk.customers'))
            ->assertOk()
            ->assertSeeLivewire(CustomersIndex::class)
            ->assertSee(route('front-desk.customers'), false)
            ->assertSee('Visible Player')
            ->assertSee('min-h-11', false)
            ->assertSee('text-base', false)
            ->assertSee('tabular-nums', false)
            ->assertSee('md:hidden', false)
            ->assertSee('hidden md:block', false);

        $this->actingAs($admin)
            ->get(route('front-desk.customers'))
            ->assertOk();
    }

    public function test_staff_can_search_view_history_and_save_notes_but_cannot_block_or_anonymize(): void
    {
        $customer = User::factory()->player()->create([
            'name' => 'Miguel Torres',
            'phone' => '+639178889900',
        ]);
        $other = User::factory()->player()->create([
            'name' => 'Other User',
            'phone' => '+639170001122',
        ]);
        $staff = User::factory()->staff()->create();

        Booking::factory()->confirmed()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
        ]);
        Booking::factory()->create([
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'status' => BookingStatus::NoShow,
        ]);

        Livewire::actingAs($staff)->test(CustomersIndex::class)
            ->set('search', 'Miguel')
            ->assertSee('Miguel Torres')
            ->assertDontSee('Other User')
            ->call('selectCustomer', $customer->id)
            ->assertSee('100dvh', false)
            ->set('staffNotes', 'Prefers indoor court')
            ->call('saveNotes')
            ->assertHasNoErrors();

        $this->assertSame('Prefers indoor court', $customer->fresh()->staff_notes);
        $this->assertTrue(
            AuditLog::where('subject_type', User::class)
                ->where('subject_id', $customer->id)
                ->where('action', 'customer.notes_updated')
                ->exists()
        );

        Livewire::actingAs($staff)->test(CustomersIndex::class)
            ->call('selectCustomer', $customer->id)
            ->set('blockReason', 'No show')
            ->call('blockCustomer')
            ->assertForbidden();

        Livewire::actingAs($staff)->test(CustomersIndex::class)
            ->call('selectCustomer', $customer->id)
            ->call('anonymizeCustomer')
            ->assertForbidden();

        $this->assertTrue($customer->fresh()->is_active);
    }

    public function test_admin_can_block_unblock_and_anonymize_customer_scrubbing_pii_and_proofs(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $customer = User::factory()->player()->create([
            'name' => 'Liza Mendoza',
            'phone' => '+639174445566',
            'email' => 'liza@example.com',
            'staff_notes' => 'VIP regular',
        ]);

        $booking = Booking::factory()->confirmed()->create([
            'user_id' => $customer->id,
            'customer_name' => 'Liza Mendoza',
            'customer_phone' => '+639174445566',
            'total_centavos' => 35000,
        ]);

        $proofPath = UploadedFile::fake()->image('id.png', 200, 200)->store("payment-proofs/{$booking->id}", 'local');
        Payment::factory()->verified($admin)->create([
            'booking_id' => $booking->id,
            'proof_path' => $proofPath,
        ]);

        Livewire::actingAs($admin)->test(CustomersIndex::class)
            ->call('selectCustomer', $customer->id)
            ->set('blockReason', '')
            ->call('blockCustomer')
            ->assertHasErrors(['blockReason'])
            ->set('blockReason', 'Abusive behavior')
            ->call('blockCustomer')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertFalse($customer->is_active);
        $this->assertNotNull($customer->blocked_at);
        $this->assertSame('Abusive behavior', $customer->blocked_reason);

        Livewire::actingAs($admin)->test(CustomersIndex::class)
            ->call('selectCustomer', $customer->id)
            ->call('unblockCustomer')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertTrue($customer->is_active);
        $this->assertNull($customer->blocked_at);

        Livewire::actingAs($admin)->test(CustomersIndex::class)
            ->call('selectCustomer', $customer->id)
            ->call('anonymizeCustomer')
            ->assertHasNoErrors();

        $customer->refresh();
        $booking->refresh();

        $this->assertFalse($customer->is_active);
        $this->assertNull($customer->email);
        $this->assertNull($customer->staff_notes);
        $this->assertStringStartsWith('Anonymized Customer', $customer->name);
        $this->assertNotSame('+639174445566', $customer->phone);
        $this->assertSame('Anonymized Customer', $booking->customer_name);
        $this->assertSame('ANONYMIZED', $booking->customer_phone);
        $this->assertSame(35000, $booking->total_centavos);
        Storage::disk('local')->assertMissing($proofPath);
        $this->assertTrue(
            AuditLog::where('subject_type', User::class)
                ->where('subject_id', $customer->id)
                ->where('action', 'customer.anonymized')
                ->exists()
        );
    }
}
