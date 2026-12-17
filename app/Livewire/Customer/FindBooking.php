<?php

namespace App\Livewire\Customer;

use App\Models\Booking;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.customer')]
#[Title('Find My Booking — Pikolbol')]
class FindBooking extends Component
{
    public string $phone = '';

    public string $reference = '';

    public bool $searched = false;

    public string $lookupError = '';

    /** @var list<int> */
    public array $matchedBookingIds = [];

    public function lookup(): void
    {
        $this->lookupError = '';
        $this->matchedBookingIds = [];

        $validated = $this->validate([
            'phone' => ['required', 'string', 'max:30'],
            'reference' => ['required', 'string', 'min:6', 'max:64'],
        ], [
            'phone.required' => 'Please enter your mobile number.',
            'reference.required' => 'Please enter your booking pass reference.',
        ]);

        $key = 'find-booking|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->lookupError = 'Too many lookup attempts. Please wait a minute.';

            return;
        }
        RateLimiter::hit($key, 60);

        try {
            $normalizedPhone = (new PhoneNormalizer)->normalize($validated['phone']);
        } catch (\InvalidArgumentException) {
            $this->searched = true;

            return;
        }

        $refUpper = strtoupper(trim($validated['reference']));
        $candidates = Booking::query()
            ->where('customer_phone', $normalizedPhone)
            ->orderByDesc('start_at')
            ->limit(25)
            ->get();

        $matched = $candidates->filter(function (Booking $booking) use ($refUpper): bool {
            $tokenUpper = strtoupper($booking->public_token);

            return $tokenUpper === $refUpper || str_ends_with($tokenUpper, $refUpper);
        });

        $this->matchedBookingIds = $matched->pluck('id')->all();
        $this->searched = true;
    }

    public function render(): View
    {
        $nowUtc = now('UTC');

        $bookings = new Collection;
        if ($this->matchedBookingIds !== []) {
            $bookings = Booking::query()
                ->with('court')
                ->whereIn('id', $this->matchedBookingIds)
                ->orderByDesc('start_at')
                ->get();
        } elseif (auth()->check()) {
            $bookings = Booking::query()
                ->with('court')
                ->where('user_id', auth()->id())
                ->orderByDesc('start_at')
                ->limit(25)
                ->get();
        }

        $upcoming = $bookings->filter(fn (Booking $b): bool => $b->end_at->gte($nowUtc) && $b->status->holdsSlots())->values();
        $past = $bookings->reject(fn (Booking $b): bool => $b->end_at->gte($nowUtc) && $b->status->holdsSlots())->values();

        return view('livewire.customer.find-booking', [
            'upcoming' => $upcoming,
            'past' => $past,
        ]);
    }
}
