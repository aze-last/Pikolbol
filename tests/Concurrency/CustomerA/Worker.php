<?php

declare(strict_types=1);

/**
 * Customer-A concurrency race worker (QA-only harness, not part of the app).
 *
 * Contract:
 *   php Worker.php '<plan-json>'          (plan may also be piped on STDIN)
 *
 * The worker:
 *  1. Boots the FULL Laravel application with the DB env vars provided by the
 *     parent process (real env vars win over .env), so every worker talks to
 *     database `pikolbol_qa_a`.
 *  2. Freezes "now" to the shared fixture time (mirrors the parent test's
 *     travelTo) so Online bookings against fixture dates are not rejected as
 *     "in the past".
 *  3. Busy-waits on the shared epoch so every worker in a batch fires within a
 *     few milliseconds of each other (sub-50ms simultaneity goal).
 *  4. Executes exactly ONE action inside try/catch (Throwable) and prints
 *     EXACTLY ONE JSON result line on stdout (nothing else may precede it).
 *
 * Actions:
 *   createBooking -> app(BookingService::class)->createBooking(params, actor)
 *   extend        -> app(BookingService::class)->extend(booking, minutes, actor, overrideMax)
 *   cancel        -> app(BookingService::class)->cancel(booking, actor, reason)
 *   http_hold     -> POST plan['payload'] as JSON to plan['url'], capture code + body
 */

use App\Enums\BookingSource;
use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Testing\Fakes\MailFake;

require __DIR__.'/../../../vendor/autoload.php';

/**
 * @return array<string, mixed>
 */
function qaDescribeBooking(Booking $booking): array
{
    return [
        'id' => (int) $booking->id,
        'status' => $booking->status->value,
        'end_at' => $booking->end_at?->toIso8601String(),
        'total_centavos' => (int) $booking->total_centavos,
        'slots_count' => (int) $booking->slots()->count(),
        'court_id' => (int) $booking->court_id,
    ];
}

/**
 * @param  array<string, mixed>  $plan
 * @param  array<string, mixed>  $params
 * @return array<string, mixed>
 */
function qaRunCreateBooking(array $plan, array $params): array
{
    $actor = null;
    if (! empty($plan['actor_id'])) {
        $actor = User::query()->findOrFail((int) $plan['actor_id']);
    }

    if (isset($params['source']) && is_string($params['source'])) {
        $params['source'] = BookingSource::from($params['source']);
    }

    $booking = app(BookingService::class)->createBooking($params, $actor);

    return qaDescribeBooking($booking);
}

/**
 * @param  array<string, mixed>  $plan
 * @return array<string, mixed>
 */
function qaRunExtend(array $plan): array
{
    $booking = Booking::query()->findOrFail((int) $plan['booking_id']);
    $actor = User::query()->findOrFail((int) $plan['actor_id']);
    $minutes = (int) $plan['minutes'];
    $overrideMax = (bool) ($plan['override_max'] ?? false);

    $updated = app(BookingService::class)->extend($booking, $minutes, $actor, $overrideMax);

    return qaDescribeBooking($updated);
}

/**
 * @param  array<string, mixed>  $plan
 * @return array<string, mixed>
 */
function qaRunCancel(array $plan): array
{
    $booking = Booking::query()->findOrFail((int) $plan['booking_id']);
    $actor = User::query()->findOrFail((int) $plan['actor_id']);
    $reason = isset($plan['reason']) ? (string) $plan['reason'] : null;

    $cancelled = app(BookingService::class)->cancel($booking, $actor, $reason);

    return qaDescribeBooking($cancelled);
}

/**
 * POST JSON over the real HTTP surface and capture status code + body.
 *
 * @param  array<string, mixed>  $plan
 * @return array{code: int, body: ?string, error: ?string}
 */
function qaRunHttpHold(array $plan): array
{
    $url = (string) $plan['url'];
    $payload = (array) ($plan['payload'] ?? []);
    $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($body === false) {
        return ['code' => 0, 'body' => null, 'error' => 'payload json_encode failed'];
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'content' => $body,
            'ignore_errors' => true,
            'timeout' => 45,
        ],
    ]);

    $error = null;
    set_error_handler(function (int $severity, string $message) use (&$error): bool {
        $error = $message;

        return true;
    });

    try {
        $response = file_get_contents($url, false, $context);
    } finally {
        restore_error_handler();
    }

    $statusCode = 0;
    foreach (($http_response_header ?? []) as $header) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $header, $matches) === 1) {
            $statusCode = (int) $matches[1];
        }
    }

    return [
        'code' => $statusCode,
        'body' => $response === false ? null : $response,
        'error' => $response === false ? ($error ?? 'request failed') : null,
    ];
}

/**
 * Collect the mailables recorded by the faked Mail layer into class names.
 *
 * This Laravel version's MailFake only exposes filtered sent()/queued()
 * accessors (concrete class required), so the recorded mailable arrays are
 * read via reflection. Direct Queue facade pushes are counted separately.
 *
 * @return array{types: list<string>, queue_count: int}
 */
function qaCollectMailTypes(): array
{
    $types = [];
    $fake = Mail::getFacadeRoot();

    if ($fake instanceof MailFake) {
        $reflection = new ReflectionClass($fake);

        foreach (['mailables', 'queuedMailables'] as $property) {
            $prop = $reflection->getProperty($property);

            foreach ($prop->getValue($fake) as $mailable) {
                $types[] = get_class($mailable);
            }
        }
    }

    $queueCount = 0;

    try {
        $queueCount = Queue::pushedRaw()->count();
    } catch (Throwable) {
        // Queue fake introspection is best-effort only.
    }

    return ['types' => array_values(array_unique($types)), 'queue_count' => $queueCount];
}

// ---------------------------------------------------------------------------
// Main
// ---------------------------------------------------------------------------

$rawPlan = $argv[1] ?? '';

if ($rawPlan === '') {
    $streamed = stream_get_contents(STDIN);
    $rawPlan = is_string($streamed) ? $streamed : '';
}

$plan = json_decode(trim($rawPlan), true);

if (! is_array($plan)) {
    fwrite(STDERR, "Worker could not parse plan JSON.\n");
    exit(2);
}

// Discard anything printed while the framework boots; only the final result
// line may reach stdout.
ob_start();

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

$testNow = (string) ($plan['test_now'] ?? '2026-01-12 00:00:00');
Carbon::setTestNow(CarbonImmutable::parse($testNow, 'UTC'));

Mail::fake();
Queue::fake();

// Barrier: burn CPU until the shared absolute epoch so all workers in the
// batch begin their action at (approximately) the same instant.
$epoch = (float) ($plan['epoch'] ?? 0);
while (microtime(true) < $epoch) {
    // intentional busy-wait: cross-process time barrier
}

$result = [
    'worker' => $plan['worker'] ?? null,
    'action' => (string) ($plan['action'] ?? ''),
    'ok' => false,
    'exception_class' => null,
    'exception_message' => null,
    'exception_sql_state' => null,
    'exception_driver_code' => null,
    'booking' => null,
    'mail' => [],
    'http' => null,
    't_start' => microtime(true),
    't_end' => null,
];

try {
    $action = (string) ($plan['action'] ?? '');
    $params = (array) ($plan['params'] ?? []);

    $result['booking'] = match ($action) {
        'createBooking' => qaRunCreateBooking($plan, $params),
        'extend' => qaRunExtend($plan),
        'cancel' => qaRunCancel($plan),
        'http_hold' => null,
        default => throw new RuntimeException("Unknown worker action: {$action}"),
    };

    if ($action === 'http_hold') {
        $result['http'] = qaRunHttpHold($plan);
    }

    $result['ok'] = $action !== 'http_hold' || (($result['http']['code'] ?? 0) > 0);
} catch (Throwable $e) {
    $result['exception_class'] = get_class($e);
    $result['exception_message'] = $e->getMessage();

    if ($e instanceof QueryException) {
        $result['exception_sql_state'] = (string) $e->getCode();
        $result['exception_driver_code'] = (int) ($e->errorInfo[1] ?? 0);
    }
} finally {
    $result['t_end'] = microtime(true);
    $mail = qaCollectMailTypes();
    $result['mail'] = $mail['types'];
    $result['queue_count'] = $mail['queue_count'];
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

fwrite(STDOUT, json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL);

exit(0);
