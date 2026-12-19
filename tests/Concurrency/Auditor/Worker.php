<?php

use App\Enums\BookingSource;
use App\Models\BookingSlot;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;

/**
 * QA Auditor standalone worker.
 *
 * Usage (both supported):
 *   php Worker.php '<json plan>'
 *   <json plan> | php Worker.php
 *
 * Single JSON result line on final stdout. Never touches the `pikolbol` DB:
 * the DB comes from the DB_* env vars of the invoking process (the parent
 * test sets DB_DATABASE=pikolbol_qa_audit).
 */
if (! defined('QA_WORKER')) {
    define('QA_WORKER', true);
}

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

$__qaDir = __DIR__;
require $__qaDir.'/../../../vendor/autoload.php';

/**
 * @param  array<string, mixed>  $plan
 * @return array<string, mixed>
 */
function qa_fail(string $message, ?Throwable $e = null): array
{
    return [
        'ok' => false,
        'error' => $message,
        'exception' => $e === null ? null : $e->getMessage(),
        'exception_class' => $e === null ? null : $e::class,
        'sqlstate' => $e instanceof QueryException ? (string) $e->getCode() : null,
        'driver_code' => ($e instanceof QueryException && is_array($e->errorInfo)) ? (int) ($e->errorInfo[1] ?? 0) : null,
    ];
}

/** Extract every wire:snapshot attribute value (html_entity_decode + json_decode). */
function qa_extract_snapshots(string $html): array
{
    $raw = [];
    if (preg_match_all('/wire:snapshot="([^"]*)"/', $html, $m)) {
        $raw = $m[1];
    }

    $parsed = [];
    foreach ($raw as $encoded) {
        $decoded = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $json = json_decode($decoded, true);
        $parsed[] = is_array($json) ? $json : ['__unparseable' => true, 'raw' => $decoded];
    }

    return $parsed;
}

/** HTTP GET returning [http_code, body] using PHP streams (no external deps). */
function qa_http_get(string $url, int $timeoutSeconds = 25): array
{
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeoutSeconds,
            'ignore_errors' => true,
            'header' => "Accept: text/html,application/json\r\nUser-Agent: qa-auditor-worker\r\n",
        ],
    ]);

    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        return [0, ''];
    }

    $code = 0;
    foreach ($http_response_header ?? [] as $h) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
            $code = (int) $m[1];
        }
    }

    return [$code, (string) $body];
}

try {
    // ---- Read plan (argv[1] or full stdin) ----
    $rawPlan = null;
    if (isset($argv[1]) && trim($argv[1]) !== '') {
        $rawPlan = $argv[1];
    } else {
        $rawPlan = stream_get_contents(STDIN);
    }

    $plan = json_decode((string) $rawPlan, true);
    if (! is_array($plan)) {
        throw new RuntimeException('Worker plan is not valid JSON.');
    }

    $action = (string) ($plan['action'] ?? '');
    $epoch = (float) ($plan['epoch'] ?? 0);

    // ---- Busy-wait barrier until the shared epoch ----
    while (microtime(true) < $epoch) {
        // intentional busy-wait: cross-process race alignment
    }

    if ($action === 'fetch_book_page') {
        $url = (string) ($plan['url'] ?? 'http://127.0.0.1:8804/book');
        [$code, $html] = qa_http_get($url);

        echo json_encode([
            'ok' => $code > 0,
            'action' => 'fetch_book_page',
            'url' => $url,
            'http_code' => $code,
            'html' => $html,
            'snapshots' => qa_extract_snapshots($html),
        ], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL;

        exit(0);
    }

    if ($action === 'create_booking') {
        // Boot the Laravel kernel against the env-provided (QA) database.
        $app = require $__qaDir.'/../../../bootstrap/app.php';
        $app->make(Kernel::class)->bootstrap();

        // Belt-and-braces: force the QA connection name resolution from env.
        config([
            'database.connections.mysql.database' => (string) getenv('DB_DATABASE'),
            'database.connections.mysql.host' => (string) getenv('DB_HOST'),
            'database.connections.mysql.port' => (string) getenv('DB_PORT'),
            'database.connections.mysql.username' => (string) getenv('DB_USERNAME'),
            'database.connections.mysql.password' => (string) getenv('DB_PASSWORD'),
        ]);
        DB::purge('mysql');

        $startAt = (string) ($plan['start_at'] ?? '');
        if ($startAt === '') {
            throw new RuntimeException('create_booking plan missing start_at.');
        }

        try {
            $service = app(BookingService::class);

            $booking = $service->createBooking([
                'customer_name' => (string) ($plan['customer_name'] ?? 'Bee Racer'),
                'customer_phone' => (string) ($plan['customer_phone'] ?? '09181234567'),
                'start_at' => CarbonImmutable::parse($startAt, 'UTC')->utc(),
                'duration_minutes' => (int) ($plan['duration_minutes'] ?? 60),
                'source' => BookingSource::Online,
                'court_preference' => null,
            ]);

            $slots = $booking->slots()->get(['court_id', 'slot_start'])->map(
                fn (BookingSlot $s): array => [
                    'court_id' => (int) $s->court_id,
                    'slot_start' => $s->slot_start instanceof CarbonInterface
                        ? $s->slot_start->utc()->format('Y-m-d H:i:s')
                        : (string) $s->slot_start,
                ]
            )->values()->all();

            echo json_encode([
                'ok' => true,
                'action' => 'create_booking',
                'booking_id' => (int) $booking->id,
                'public_token' => (string) $booking->public_token,
                'customer_name' => (string) $booking->customer_name,
                'customer_phone' => (string) $booking->customer_phone,
                'court_id' => (int) $booking->court_id,
                'start_at' => $booking->start_at->utc()->format('Y-m-d H:i:s'),
                'slots' => $slots,
            ], JSON_UNESCAPED_SLASHES).PHP_EOL;

            exit(0);
        } catch (Throwable $e) {
            echo json_encode(qa_fail('create_booking failed', $e), JSON_UNESCAPED_SLASHES).PHP_EOL;

            exit(1);
        }
    }

    throw new RuntimeException("Unknown worker action: {$action}");
} catch (Throwable $e) {
    echo json_encode(qa_fail('worker crashed', $e), JSON_UNESCAPED_SLASHES).PHP_EOL;

    exit(1);
}
