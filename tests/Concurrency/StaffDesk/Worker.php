<?php

/**
 * StaffDesk concurrency QA worker.
 *
 * Usage: php Worker.php '<json-plan>'
 *
 * The parent PHPUnit process spawns this file via proc_open with a plan that
 * contains a barrier epoch; every worker busy-waits until the epoch so all
 * actions race against each other in genuinely parallel OS processes against
 * the dedicated `pikolbol_qa_staff` MySQL database.
 *
 * Output contract: exactly ONE final JSON line on stdout.
 */

declare(strict_types=1);

use App\Enums\BookingSource;
use App\Enums\CourtType;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$plan = json_decode($argv[1] ?? '{}', true) ?: [];

$result = [
    'ok' => false,
    'exception_class' => null,
    'exception_message' => null,
    'booking' => null,
    'mail' => [],
    'worker' => $plan['worker'] ?? 'W?',
    'action' => $plan['action'] ?? null,
    't_start' => null,
    't_end' => null,
];

try {
    // Deterministic clock shared with the parent test process.
    if (isset($plan['now'])) {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($plan['now'], 'UTC'));
    }

    Mail::fake();
    Queue::fake();

    // Bound lock waits so a pathological race cannot hang the harness.
    DB::statement('SET SESSION innodb_lock_wait_timeout = 8');

    // Busy-wait barrier: every worker starts its action at the same instant.
    $epoch = (float) ($plan['epoch'] ?? 0);
    while (microtime(true) < $epoch) {
    }

    $result['t_start'] = microtime(true);

    $service = app(BookingService::class);

    $data = $plan['data'] ?? [];
    if (isset($data['source']) && is_string($data['source'])) {
        $data['source'] = BookingSource::from($data['source']);
    }
    foreach (['court_preference', 'court_type'] as $enumKey) {
        if (isset($data[$enumKey]) && is_string($data[$enumKey])) {
            $data[$enumKey] = CourtType::from($data[$enumKey]);
        }
    }

    $booking = match ($plan['action'] ?? '') {
        'createBooking' => $service->createBooking(
            $data,
            isset($plan['actor_id']) && $plan['actor_id'] !== null
                ? User::query()->findOrFail($plan['actor_id'])
                : null
        ),
        'checkIn' => $service->checkIn(
            Booking::query()->findOrFail($plan['booking_id']),
            User::query()->findOrFail($plan['actor_id'])
        ),
        'cancel' => $service->cancel(
            Booking::query()->findOrFail($plan['booking_id']),
            User::query()->findOrFail($plan['actor_id']),
            $plan['reason'] ?? null
        ),
        'markNoShow' => $service->markNoShow(
            Booking::query()->findOrFail($plan['booking_id']),
            User::query()->findOrFail($plan['actor_id'])
        ),
        'expireHold' => $service->expireHold(
            Booking::query()->findOrFail($plan['booking_id'])
        ),
        'extend' => $service->extend(
            Booking::query()->findOrFail($plan['booking_id']),
            (int) $plan['minutes'],
            User::query()->findOrFail($plan['actor_id'])
        ),
        'rollback_hold' => (function () use ($service, $plan, $data): Booking {
            $actor = User::query()->findOrFail($plan['actor_id']);

            return DB::transaction(function () use ($service, $data, $actor): Booking {
                $service->createBooking($data, $actor);

                throw new RuntimeException('Simulated rental attach failure');
            });
        })(),
        'noop' => null,
        default => throw new RuntimeException('Unknown action: '.($plan['action'] ?? 'null')),
    };

    $result['ok'] = $booking !== null;
    if ($booking !== null) {
        $result['booking'] = [
            'id' => $booking->getKey(),
            'status' => $booking->status?->value,
            'end_at' => $booking->end_at?->toIso8601String(),
            'total_centavos' => $booking->total_centavos,
            'slots_count' => $booking->slots()->count(),
        ];
    }
} catch (Throwable $e) {
    $result['ok'] = false;
    $result['exception_class'] = $e::class;
    $result['exception_message'] = $e->getMessage();
} finally {
    $result['t_end'] = microtime(true);

    try {
        $result['mail'] = collect(Mail::queued(Mailable::class))->map(fn ($mailable): array => [
            'class' => $mailable::class,
            'event_type' => $mailable->eventType ?? null,
            'booking_id' => isset($mailable->booking) ? $mailable->booking->getKey() : null,
        ])->all();
    } catch (Throwable $e) {
        $result['mail'] = [];
        fwrite(STDERR, 'mail capture failed: '.$e->getMessage().PHP_EOL);
    }
}

echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
