<?php

namespace App\Livewire\Customer;

use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Exceptions\OpenPlayRuleException;
use App\Models\OpenPlaySession;
use App\Services\OpenPlayService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class OpenPlayBoard extends Component
{
    public string $boardError = '';

    public string $boardMessage = '';

    public function joinSession(int $sessionId, OpenPlayService $service): void
    {
        $this->boardError = '';
        $this->boardMessage = '';

        $user = auth()->user();
        if ($user === null) {
            $this->redirectRoute('login', navigate: false);

            return;
        }

        $session = OpenPlaySession::query()->findOrFail($sessionId);

        try {
            $service->join($session, $user);
            $this->boardMessage = 'You are in! See you at '.$session->title.'.';
        } catch (OpenPlayRuleException $e) {
            $this->boardError = $e->getMessage();
        }
    }

    public function leaveSession(int $sessionId, OpenPlayService $service): void
    {
        $this->boardError = '';
        $this->boardMessage = '';

        $user = auth()->user();
        if ($user === null) {
            return;
        }

        $session = OpenPlaySession::query()->findOrFail($sessionId);

        try {
            $service->leave($session, $user);
            $this->boardMessage = 'You have left '.$session->title.'.';
        } catch (OpenPlayRuleException $e) {
            $this->boardError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $sessions = OpenPlaySession::query()
            ->with(['court', 'signups'])
            ->where('status', OpenPlaySessionStatus::Scheduled)
            ->where('end_at', '>', now('UTC'))
            ->orderBy('start_at')
            ->get();

        $userId = auth()->id();

        $cards = $sessions->map(function (OpenPlaySession $session) use ($userId): array {
            $mySignup = $userId !== null
                ? $session->signups->first(fn ($s): bool => $s->user_id === $userId && $s->status === OpenPlaySignupStatus::Joined)
                : null;

            $taken = $session->signups->filter(fn ($s): bool => $s->status->occupiesSpot())->count();

            return [
                'session' => $session,
                'spotsLeft' => max(0, $session->max_players - $taken),
                'hasJoined' => $mySignup !== null,
            ];
        });

        return view('livewire.customer.open-play-board', [
            'cards' => $cards,
        ]);
    }
}
