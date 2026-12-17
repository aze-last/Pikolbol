<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\OpenPlaySessionStatus;
use App\Enums\OpenPlaySignupStatus;
use App\Exceptions\OpenPlayRuleException;
use App\Models\Court;
use App\Models\OpenPlaySession;
use App\Models\OpenPlaySignup;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OpenPlayService
{
    public function __construct(
        private BookingService $bookingService,
        private SettingService $settings,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array{
     *     title: string,
     *     court_id: int,
     *     start_at: CarbonInterface|string,
     *     end_at: CarbonInterface|string,
     *     max_players: int,
     *     min_skill?: float|null,
     *     max_skill?: float|null,
     *     price_per_player_centavos?: int,
     *     notes?: string|null
     * }  $data
     */
    public function createSession(array $data, User $staff): OpenPlaySession
    {
        $title = trim($data['title']);
        if ($title === '') {
            throw new OpenPlayRuleException('Session title is required.');
        }

        $startUtc = CarbonImmutable::parse($data['start_at'], 'UTC')->utc();
        $endUtc = CarbonImmutable::parse($data['end_at'], 'UTC')->utc();
        $durationMinutes = (int) $startUtc->diffInMinutes($endUtc, false);

        if ($durationMinutes <= 0) {
            throw new OpenPlayRuleException('Session end time must be after start time.');
        }

        $maxPlayers = (int) $data['max_players'];
        if ($maxPlayers < 2) {
            throw new OpenPlayRuleException('Max players must be at least 2.');
        }

        $minSkill = isset($data['min_skill']) && $data['min_skill'] !== '' ? (float) $data['min_skill'] : null;
        $maxSkill = isset($data['max_skill']) && $data['max_skill'] !== '' ? (float) $data['max_skill'] : null;

        if ($minSkill !== null && $maxSkill !== null && $minSkill > $maxSkill) {
            throw new OpenPlayRuleException('Minimum skill cannot exceed maximum skill.');
        }

        $court = Court::query()->where('is_active', true)->find($data['court_id']);
        if ($court === null) {
            throw new OpenPlayRuleException('Selected court is not active.');
        }

        return DB::transaction(function () use ($data, $title, $court, $startUtc, $endUtc, $durationMinutes, $maxPlayers, $minSkill, $maxSkill, $staff): OpenPlaySession {
            $blockingBooking = $this->bookingService->createBooking([
                'customer_name' => 'Open Play: '.$title,
                'customer_phone' => (string) $this->settings->get('venue_contact', '+639170000001'),
                'court_id' => $court->id,
                'start_at' => $startUtc,
                'duration_minutes' => $durationMinutes,
                'source' => BookingSource::Staff,
                'allow_extended_duration' => true,
            ], $staff);

            $blockingBooking->total_centavos = 0;
            $blockingBooking->save();

            $session = OpenPlaySession::create([
                'title' => $title,
                'court_id' => $court->id,
                'booking_id' => $blockingBooking->id,
                'start_at' => $startUtc,
                'end_at' => $endUtc,
                'max_players' => $maxPlayers,
                'min_skill' => $minSkill,
                'max_skill' => $maxSkill,
                'price_per_player_centavos' => max(0, (int) ($data['price_per_player_centavos'] ?? 0)),
                'status' => OpenPlaySessionStatus::Scheduled,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            $this->audit->log($staff, 'open_play.created', $session, null, [
                'title' => $session->title,
                'court_id' => $session->court_id,
                'max_players' => $session->max_players,
            ]);

            return $session->fresh(['court', 'booking']);
        });
    }

    public function cancelSession(OpenPlaySession $session, User $staff, string $reason): OpenPlaySession
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw new OpenPlayRuleException('A cancellation reason is required.');
        }

        if ($session->status !== OpenPlaySessionStatus::Scheduled) {
            throw new OpenPlayRuleException('Only scheduled sessions can be cancelled.');
        }

        return DB::transaction(function () use ($session, $staff, $trimmed): OpenPlaySession {
            $locked = OpenPlaySession::query()->lockForUpdate()->findOrFail($session->id);

            if ($locked->booking !== null && $locked->booking->status->holdsSlots()) {
                $this->bookingService->cancel($locked->booking, $staff, 'Open Play cancelled: '.$trimmed);
            }

            $locked->status = OpenPlaySessionStatus::Cancelled;
            $locked->save();

            $this->audit->log($staff, 'open_play.cancelled', $locked, null, [
                'reason' => $trimmed,
            ]);

            return $locked->fresh(['court', 'booking']);
        });
    }

    public function join(OpenPlaySession $session, User $player): OpenPlaySignup
    {
        if (! $player->is_active) {
            throw new OpenPlayRuleException('Your account is inactive.');
        }

        return DB::transaction(function () use ($session, $player): OpenPlaySignup {
            $lockedSession = OpenPlaySession::query()->lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== OpenPlaySessionStatus::Scheduled) {
                throw new OpenPlayRuleException('This open play session is no longer open.');
            }

            if ($lockedSession->end_at->isPast()) {
                throw new OpenPlayRuleException('This open play session has already ended.');
            }

            if ($lockedSession->min_skill !== null || $lockedSession->max_skill !== null) {
                if ($player->skill_level === null || $player->skill_level === '') {
                    throw new OpenPlayRuleException(
                        'Please set your skill level in your Profile first (session requires '.$lockedSession->skillRangeLabel().').'
                    );
                }

                $skill = (float) $player->skill_level;
                if ($lockedSession->min_skill !== null && $skill < (float) $lockedSession->min_skill) {
                    throw new OpenPlayRuleException('Your skill level is below the session minimum ('.$lockedSession->skillRangeLabel().').');
                }
                if ($lockedSession->max_skill !== null && $skill > (float) $lockedSession->max_skill) {
                    throw new OpenPlayRuleException('Your skill level exceeds the session maximum ('.$lockedSession->skillRangeLabel().').');
                }
            }

            $existing = OpenPlaySignup::query()
                ->where('session_id', $lockedSession->id)
                ->where('user_id', $player->id)
                ->first();

            if ($existing !== null && $existing->status->occupiesSpot()) {
                throw new OpenPlayRuleException('You have already joined this session.');
            }

            if ($lockedSession->spotsLeft() <= 0) {
                throw new OpenPlayRuleException('This open play session is full.');
            }

            if ($existing !== null) {
                $existing->status = OpenPlaySignupStatus::Joined;
                $existing->save();
                $signup = $existing;
            } else {
                $signup = OpenPlaySignup::create([
                    'session_id' => $lockedSession->id,
                    'user_id' => $player->id,
                    'status' => OpenPlaySignupStatus::Joined,
                    'paid_centavos' => 0,
                ]);
            }

            $this->audit->log($player, 'open_play.joined', $signup, null, [
                'session_id' => $lockedSession->id,
            ]);

            return $signup->fresh(['session', 'user']);
        });
    }

    public function joinGuest(
        OpenPlaySession $session,
        string $name,
        string $phone,
        ?float $skillLevel = null
    ): OpenPlaySignup {
        $trimmedName = trim($name);
        if ($trimmedName === '') {
            throw new OpenPlayRuleException('Please enter your name.');
        }

        try {
            $normalizedPhone = (new PhoneNormalizer)->normalize($phone);
        } catch (\InvalidArgumentException) {
            throw new OpenPlayRuleException('Please enter a valid PH mobile number.');
        }

        return DB::transaction(function () use ($session, $trimmedName, $normalizedPhone, $skillLevel): OpenPlaySignup {
            $lockedSession = OpenPlaySession::query()->lockForUpdate()->findOrFail($session->id);

            if ($lockedSession->status !== OpenPlaySessionStatus::Scheduled) {
                throw new OpenPlayRuleException('This open play session is no longer open.');
            }

            if ($lockedSession->end_at->isPast()) {
                throw new OpenPlayRuleException('This open play session has already ended.');
            }

            if ($lockedSession->min_skill !== null || $lockedSession->max_skill !== null) {
                if ($skillLevel === null) {
                    throw new OpenPlayRuleException(
                        'Please enter your skill level (session requires '.$lockedSession->skillRangeLabel().').'
                    );
                }

                if ($lockedSession->min_skill !== null && $skillLevel < (float) $lockedSession->min_skill) {
                    throw new OpenPlayRuleException('Your skill level is below the session minimum ('.$lockedSession->skillRangeLabel().').');
                }
                if ($lockedSession->max_skill !== null && $skillLevel > (float) $lockedSession->max_skill) {
                    throw new OpenPlayRuleException('Your skill level exceeds the session maximum ('.$lockedSession->skillRangeLabel().').');
                }
            }

            $existing = OpenPlaySignup::query()
                ->where('session_id', $lockedSession->id)
                ->where('guest_phone', $normalizedPhone)
                ->first();

            if ($existing !== null && $existing->status->occupiesSpot()) {
                throw new OpenPlayRuleException('This mobile number is already registered for this session.');
            }

            if ($lockedSession->spotsLeft() <= 0) {
                throw new OpenPlayRuleException('This open play session is full.');
            }

            if ($existing !== null) {
                $existing->guest_name = $trimmedName;
                $existing->guest_skill_level = $skillLevel;
                $existing->status = OpenPlaySignupStatus::Joined;
                $existing->save();
                $signup = $existing;
            } else {
                $signup = OpenPlaySignup::create([
                    'session_id' => $lockedSession->id,
                    'user_id' => null,
                    'guest_name' => $trimmedName,
                    'guest_phone' => $normalizedPhone,
                    'guest_skill_level' => $skillLevel,
                    'status' => OpenPlaySignupStatus::Joined,
                    'paid_centavos' => 0,
                ]);
            }

            $this->audit->log(null, 'open_play.guest_joined', $signup, null, [
                'session_id' => $lockedSession->id,
                'guest_phone' => $normalizedPhone,
            ]);

            return $signup->fresh(['session']);
        });
    }

    public function leave(OpenPlaySession $session, User $player): OpenPlaySignup
    {
        return DB::transaction(function () use ($session, $player): OpenPlaySignup {
            $signup = OpenPlaySignup::query()
                ->where('session_id', $session->id)
                ->where('user_id', $player->id)
                ->lockForUpdate()
                ->first();

            if ($signup === null || ! $signup->status->occupiesSpot()) {
                throw new OpenPlayRuleException('You are not signed up for this session.');
            }

            $cutoffHours = $this->settings->getInt('cancel_cutoff_hours', 2);
            if (now('UTC')->gt($session->start_at->copy()->subHours($cutoffHours))) {
                throw new OpenPlayRuleException('Leave cutoff of '.$cutoffHours.' hours before session start has passed.');
            }

            $signup->status = OpenPlaySignupStatus::Cancelled;
            $signup->save();

            $this->audit->log($player, 'open_play.left', $signup, null, [
                'session_id' => $session->id,
            ]);

            return $signup->fresh(['session', 'user']);
        });
    }

    public function markAttendance(OpenPlaySignup $signup, OpenPlaySignupStatus $status, User $staff): OpenPlaySignup
    {
        if (! in_array($status, [OpenPlaySignupStatus::Attended, OpenPlaySignupStatus::NoShow], true)) {
            throw new OpenPlayRuleException('Attendance status must be Attended or No show.');
        }

        $before = ['status' => $signup->status->value];
        $signup->status = $status;
        $signup->save();

        $this->audit->log($staff, 'open_play.attendance_marked', $signup, $before, [
            'status' => $status->value,
        ]);

        return $signup->fresh(['session', 'user']);
    }

    public function markSignupPaid(OpenPlaySignup $signup, User $staff): OpenPlaySignup
    {
        $session = $signup->session;
        $amount = $session?->price_per_player_centavos ?? 0;

        $before = ['paid_centavos' => $signup->paid_centavos];
        $signup->paid_centavos = $amount;
        $signup->save();

        $this->audit->log($staff, 'open_play.signup_paid', $signup, $before, [
            'paid_centavos' => $signup->paid_centavos,
        ]);

        return $signup->fresh(['session', 'user']);
    }
}
