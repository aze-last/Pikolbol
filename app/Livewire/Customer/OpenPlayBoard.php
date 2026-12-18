<?php

namespace App\Livewire\Customer;

use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Exceptions\OpenPlayRuleException;
use App\Models\OpenPlaySession;
use App\Models\OpenPlaySignup;
use App\Services\OpenPlayService;
use App\Services\SiteSettingService;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.customer')]
class OpenPlayBoard extends Component
{
    public string $boardError = '';

    public string $boardMessage = '';

    public ?int $joiningSessionId = null;

    public string $guestName = '';

    public string $guestPhone = '';

    public string $guestSkillLevel = '';

    public function openGuestJoin(int $sessionId): void
    {
        $this->boardError = '';
        $this->boardMessage = '';
        $this->joiningSessionId = $sessionId;
    }

    public function closeGuestJoin(): void
    {
        $this->joiningSessionId = null;
        $this->resetValidation();
    }

    public function submitGuestJoin(OpenPlayService $service): void
    {
        $this->boardError = '';
        $this->boardMessage = '';

        if ($this->joiningSessionId === null) {
            return;
        }

        $session = OpenPlaySession::query()->findOrFail($this->joiningSessionId);

        $rules = [
            'guestName' => ['required', 'string', 'max:120'],
            'guestPhone' => ['required', 'string', 'max:30'],
            'guestSkillLevel' => [$session->min_skill !== null || $session->max_skill !== null ? 'required' : 'nullable', 'numeric', 'min:1', 'max:6'],
        ];

        $validated = $this->validate($rules, [
            'guestName.required' => 'Please enter your name.',
            'guestPhone.required' => 'Please enter your mobile number.',
            'guestSkillLevel.required' => 'Please enter your skill level ('.$session->skillRangeLabel().').',
        ]);

        try {
            $skill = ($validated['guestSkillLevel'] ?? '') !== '' ? (float) $validated['guestSkillLevel'] : null;
            $signup = $service->joinGuest(
                $session,
                $validated['guestName'],
                $validated['guestPhone'],
                $skill
            );

            $guestIds = (array) session('open_play_guest_signups', []);
            $guestIds[$session->id] = $signup->id;
            session(['open_play_guest_signups' => $guestIds]);

            $this->joiningSessionId = null;
            $this->boardMessage = 'You are in! See you at '.$session->title.'.';
        } catch (OpenPlayRuleException $e) {
            $this->boardError = $e->getMessage();
        }
    }

    public function joinSession(int $sessionId, OpenPlayService $service): void
    {
        $this->boardError = '';
        $this->boardMessage = '';

        $user = auth()->user();
        if ($user === null) {
            $this->openGuestJoin($sessionId);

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
            $guestSignups = (array) session('open_play_guest_signups', []);
            if (isset($guestSignups[$sessionId])) {
                OpenPlaySignup::query()
                    ->whereKey((int) $guestSignups[$sessionId])
                    ->where('session_id', $sessionId)
                    ->whereNull('user_id')
                    ->update(['status' => OpenPlaySignupStatus::Cancelled->value]);
                unset($guestSignups[$sessionId]);
                session(['open_play_guest_signups' => $guestSignups]);
                $this->boardMessage = 'You have left the session.';
            }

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
        $guestSignups = (array) session('open_play_guest_signups', []);

        $cards = $sessions->map(function (OpenPlaySession $session) use ($userId, $guestSignups): array {
            $mySignup = $userId !== null
                ? $session->signups->first(fn ($s): bool => $s->user_id === $userId && $s->status === OpenPlaySignupStatus::Joined)
                : (isset($guestSignups[$session->id])
                    ? $session->signups->first(fn ($s): bool => $s->id === (int) $guestSignups[$session->id] && $s->status === OpenPlaySignupStatus::Joined)
                    : null);

            $taken = $session->signups->filter(fn ($s): bool => $s->status->occupiesSpot())->count();

            return [
                'session' => $session,
                'spotsLeft' => max(0, $session->max_players - $taken),
                'hasJoined' => $mySignup !== null,
                'publicNames' => $session->signups
                    ->filter(fn ($s): bool => $s->status->occupiesSpot() && (bool) $s->show_name_in_open_play)
                    ->map(function ($s): string {
                        $raw = trim((string) ($s->guest_name ?: $s->user?->name ?: ''));
                        $parts = preg_split('/\s+/', $raw) ?: [];
                        if ($parts === [] || $parts[0] === '') {
                            return '';
                        }

                        return isset($parts[1]) && $parts[1] !== ''
                            ? $parts[0].' '.mb_strtoupper(mb_substr($parts[1], 0, 1)).'.'
                            : $parts[0];
                    })
                    ->filter()
                    ->values()
                    ->all(),
            ];
        });

        return view('livewire.customer.open-play-board', [
            'cards' => $cards,
        ])->title(app(SiteSettingService::class)->pageTitle('Open Play Mixers'));
    }
}
