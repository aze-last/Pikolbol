<?php

/**
 * QA concurrency worker (Customer-B harness).
 *
 * Usage: php Worker.php '<json plan>'
 *
 * The parent test spawns this process via proc_open() with a plan JSON as the
 * single argv element. The worker boots a fully isolated Laravel application
 * against the pikolbol_qa_b database, busy-waits on a microsecond barrier so
 * all sibling workers begin their action in the same instant, executes exactly
 * one service action, and prints a single JSON result line as the FINAL line
 * of stdout. QA-only: this file never mutates application code.
 */

require __DIR__.'/../../../vendor/autoload.php';

use App\Enums\BookingSource;
use App\Mail\BookingNotificationMail;
use App\Models\Booking;
use App\Models\RentalItem;
use App\Models\User;
use App\Services\BookingService;
use App\Services\RentalService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

/** @var array<string, mixed> $plan */
$plan = json_decode($argv[1] ?? '', true);

if (! is_array($plan)) {
    fwrite(STDERR, 'Worker received no valid plan JSON on argv[1].');
    exit(2);
}

/**
 * Emit the result envelope as one single final stdout line.
 */
function emitResult(array $payload): void
{
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
}

$worker = (int) ($plan['worker'] ?? 0);

try {
    Mail::fake();
    Queue::fake();

    // Freeze application time so Online validation ("not in the past",
    // "max_advance_days") behaves deterministically across workers. Must use
    // Carbon\Carbon::setTestNow (like Laravel's travelTo) so the propagation
    // reaches the now() helper and CarbonImmutable alike.
    $frozenNow = isset($plan['frozen_now'])
        ? CarbonImmutable::parse((string) $plan['frozen_now'], 'UTC')
        : CarbonImmutable::now('UTC');
    Carbon::setTestNow($frozenNow);

    // Busy-wait barrier: spin until the shared epoch instant.
    $epoch = (float) ($plan['epoch'] ?? microtime(true));
    while (microtime(true) < $epoch) {
        // intentional spin; keeps every worker perfectly aligned
    }

    $tStart = microtime(true);

    $result = [
        'ok' => true,
        'exception_class' => null,
        'exception_message' => null,
        'booking' => null,
        'rental' => null,
        'mail' => [],
        'worker' => $worker,
        't_start' => $tStart,
        't_end' => null,
    ];

    try {
        $actor = isset($plan['actor_id'])
            ? User::query()->findOrFail((int) $plan['actor_id'])
            : null;

        $action = (string) ($plan['action'] ?? '');

        switch ($action) {
            case 'createBooking':
                $data = $plan['data'];
                $data['start_at'] = CarbonImmutable::parse((string) $data['start_at'], 'UTC');
                if (($data['source'] ?? null) !== null) {
                    $data['source'] = BookingSource::from((string) $data['source']);
                }

                $booking = app(BookingService::class)->createBooking($data, $actor);

                $result['booking'] = [
                    'id' => $booking->id,
                    'status' => $booking->status->value,
                    'end_at' => optional($booking->end_at)->toIso8601String(),
                    'total_centavos' => (int) $booking->total_centavos,
                    'slots_count' => $booking->slots()->count(),
                    'court_id' => $booking->court_id,
                    'start_at' => optional($booking->start_at)->toIso8601String(),
                ];
                break;

            case 'attachLateAddon':
                $item = RentalItem::query()->findOrFail((int) $plan['rental_item_id']);
                $booking = Booking::query()->findOrFail((int) $plan['booking_id']);
                $now = isset($plan['now'])
                    ? CarbonImmutable::parse((string) $plan['now'], 'UTC')
                    : CarbonImmutable::now('UTC');

                $rental = app(RentalService::class)->attachLateAddon($item, $booking, (int) $plan['qty'], $actor, $now);

                $result['rental'] = [
                    'id' => $rental->id,
                    'price_centavos' => (int) $rental->price_centavos,
                    'due_at' => optional($rental->due_at)->format('Y-m-d H:i:s'),
                    'start_at' => optional($rental->start_at)->format('Y-m-d H:i:s'),
                    'qty' => (int) $rental->qty,
                ];

                $freshBooking = $booking->fresh();
                $result['booking'] = [
                    'id' => $freshBooking->id,
                    'status' => $freshBooking->status->value,
                    'end_at' => optional($freshBooking->end_at)->toIso8601String(),
                    'total_centavos' => (int) $freshBooking->total_centavos,
                    'slots_count' => $freshBooking->slots()->count(),
                    'court_id' => $freshBooking->court_id,
                    'start_at' => optional($freshBooking->start_at)->toIso8601String(),
                ];
                break;

            case 'attachToBooking':
                $item = RentalItem::query()->findOrFail((int) $plan['rental_item_id']);
                $booking = Booking::query()->findOrFail((int) $plan['booking_id']);
                $dueAt = isset($plan['due_at'])
                    ? CarbonImmutable::parse((string) $plan['due_at'], 'UTC')
                    : null;

                $rental = app(RentalService::class)->attachToBooking($item, $booking, (int) $plan['qty'], $actor, $dueAt);

                $result['rental'] = [
                    'id' => $rental->id,
                    'price_centavos' => (int) $rental->price_centavos,
                    'due_at' => optional($rental->due_at)->format('Y-m-d H:i:s'),
                    'start_at' => optional($rental->start_at)->format('Y-m-d H:i:s'),
                    'qty' => (int) $rental->qty,
                ];
                break;

            case 'extend':
                $booking = Booking::query()->findOrFail((int) $plan['booking_id']);

                $extended = app(BookingService::class)->extend(
                    $booking,
                    (int) $plan['minutes'],
                    $actor,
                    (bool) ($plan['override_max'] ?? false)
                );

                $result['booking'] = [
                    'id' => $extended->id,
                    'status' => $extended->status->value,
                    'end_at' => optional($extended->end_at)->toIso8601String(),
                    'total_centavos' => (int) $extended->total_centavos,
                    'slots_count' => $extended->slots()->count(),
                    'court_id' => $extended->court_id,
                    'start_at' => optional($extended->start_at)->toIso8601String(),
                ];
                break;

            default:
                throw new RuntimeException("Unknown worker action [{$action}].");
        }
    } catch (Throwable $e) {
        $result['ok'] = false;
        $result['exception_class'] = get_class($e);
        $result['exception_message'] = $e->getMessage();
    }

    // Record faked queued mailables by type (bookingCreated -> BookingNotificationMail).
    try {
        $queued = Mail::queued(BookingNotificationMail::class);
        if ($queued->isNotEmpty()) {
            $result['mail'][] = [
                'type' => BookingNotificationMail::class,
                'count' => $queued->count(),
                'event' => 'booking_created',
            ];
        }
    } catch (Throwable) {
        // Mail faking introspection must never mask the action result.
    }

    $result['t_end'] = microtime(true);

    emitResult($result);
} catch (Throwable $fatal) {
    emitResult([
        'ok' => false,
        'exception_class' => get_class($fatal),
        'exception_message' => $fatal->getMessage(),
        'booking' => null,
        'rental' => null,
        'mail' => [],
        'worker' => $worker,
        't_start' => microtime(true),
        't_end' => microtime(true),
    ]);
    exit(1);
}
