<?php

namespace App\Livewire\FrontDesk;

use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Exceptions\BookingRuleException;
use App\Exceptions\OpenPlayRuleException;
use App\Exceptions\SlotConflictException;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\OpenPlaySignup;
use App\Services\OpenPlayService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class OpenPlayIndex extends Component
{
    public bool $showCreateModal = false;

    public ?int $selectedSessionId = null;

    public string $title = '';

    public int|string $courtId = '';

    public string $sessionDate = '';

    public string $startTime = '18:00';

    public string $endTime = '20:00';

    public int|string $maxPlayers = 8;

    public string $minSkill = '';

    public string $maxSkill = '';

    public string $pricePesos = '250';

    public string $notes = '';

    public string $cancelReason = '';

    public string $formError = '';

    public string $drawerError = '';

    protected function authorizeStaff(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isStaffOrAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeStaff();
        $this->sessionDate = CarbonImmutable::now('Asia/Manila')->format('Y-m-d');
        $firstCourt = Court::query()->where('is_active', true)->orderBy('sort_order')->first();
        if ($firstCourt !== null) {
            $this->courtId = $firstCourt->id;
        }
    }

    public function openCreateModal(): void
    {
        $this->authorizeStaff();
        $this->formError = '';
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
        $this->formError = '';
    }

    public function createSession(OpenPlayService $service): void
    {
        $this->authorizeStaff();
        $this->formError = '';

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'courtId' => ['required', 'integer', 'exists:courts,id'],
            'sessionDate' => ['required', 'date_format:Y-m-d'],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i'],
            'maxPlayers' => ['required', 'integer', 'min:2', 'max:40'],
            'minSkill' => ['nullable', 'numeric', 'min:1', 'max:6'],
            'maxSkill' => ['nullable', 'numeric', 'min:1', 'max:6'],
            'pricePesos' => ['required', 'numeric', 'min:0', 'max:10000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $startUtc = CarbonImmutable::parse($validated['sessionDate'].' '.$validated['startTime'], 'Asia/Manila')->utc();
        $endUtc = CarbonImmutable::parse($validated['sessionDate'].' '.$validated['endTime'], 'Asia/Manila')->utc();

        try {
            $service->createSession([
                'title' => trim($validated['title']),
                'court_id' => (int) $validated['courtId'],
                'start_at' => $startUtc,
                'end_at' => $endUtc,
                'max_players' => (int) $validated['maxPlayers'],
                'min_skill' => $validated['minSkill'] !== '' ? (float) $validated['minSkill'] : null,
                'max_skill' => $validated['maxSkill'] !== '' ? (float) $validated['maxSkill'] : null,
                'price_per_player_centavos' => (int) round(((float) $validated['pricePesos']) * 100),
                'notes' => $validated['notes'] ?? null,
            ], auth()->user());

            $this->showCreateModal = false;
            $this->reset(['title', 'minSkill', 'maxSkill', 'notes']);
            session()->flash('open_play_flash', 'Open Play session scheduled and court slots blocked.');
        } catch (OpenPlayRuleException|BookingRuleException|SlotConflictException $e) {
            $this->formError = $e->getMessage();
        }
    }

    public function openRoster(int $sessionId): void
    {
        $this->authorizeStaff();
        $this->drawerError = '';
        $this->cancelReason = '';
        $this->selectedSessionId = $sessionId;
    }

    public function closeRoster(): void
    {
        $this->selectedSessionId = null;
        $this->drawerError = '';
        $this->cancelReason = '';
    }

    public function markPaid(int $signupId, OpenPlayService $service): void
    {
        $this->authorizeStaff();
        $signup = OpenPlaySignup::query()->with('session')->findOrFail($signupId);
        $service->markSignupPaid($signup, auth()->user());
    }

    public function markAttended(int $signupId, OpenPlayService $service): void
    {
        $this->authorizeStaff();
        $signup = OpenPlaySignup::query()->findOrFail($signupId);
        $service->markAttendance($signup, OpenPlaySignupStatus::Attended, auth()->user());
    }

    public function markNoShow(int $signupId, OpenPlayService $service): void
    {
        $this->authorizeStaff();
        $signup = OpenPlaySignup::query()->findOrFail($signupId);
        $service->markAttendance($signup, OpenPlaySignupStatus::NoShow, auth()->user());
    }

    public function cancelSelectedSession(OpenPlayService $service): void
    {
        $this->authorizeStaff();
        $this->drawerError = '';

        if ($this->selectedSessionId === null) {
            return;
        }

        $session = OpenPlaySession::query()->with('booking')->findOrFail($this->selectedSessionId);

        try {
            $service->cancelSession($session, auth()->user(), trim($this->cancelReason) !== '' ? $this->cancelReason : 'Cancelled by staff');
            $this->selectedSessionId = null;
            $this->cancelReason = '';
            session()->flash('open_play_flash', 'Open Play session cancelled and court slots released.');
        } catch (OpenPlayRuleException|BookingRuleException $e) {
            $this->drawerError = $e->getMessage();
        }
    }

    public function render(): View
    {
        $sessions = OpenPlaySession::query()
            ->with(['court', 'signups'])
            ->orderByDesc('start_at')
            ->limit(30)
            ->get();

        $selectedSession = $this->selectedSessionId !== null
            ? OpenPlaySession::query()->with(['court', 'signups.user'])->find($this->selectedSessionId)
            : null;

        $courts = Court::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('livewire.front-desk.open-play-index', [
            'sessions' => $sessions,
            'selectedSession' => $selectedSession,
            'courts' => $courts,
            'scheduledStatus' => OpenPlaySessionStatus::Scheduled,
        ]);
    }
}
