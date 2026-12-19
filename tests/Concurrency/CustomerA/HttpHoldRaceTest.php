<?php

namespace Tests\Concurrency\CustomerA;

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\Setting;
use DateTimeImmutable;
use DateTimeZone;

/**
 * S1c: the real HTTP surface (POST /api/v1/holds) raced by two worker
 * processes at the same epoch.
 *
 * Windows note: `php artisan serve` runs the PHP built-in web server, which is
 * single-threaded on Windows (PHP_CLI_SERVER_WORKERS is unsupported there).
 * To get TRUE parallel request handling we run TWO independent artisan serve
 * processes on two ports backed by the SAME pikolbol_qa_a database, and each
 * racing worker hits its own port. Both requests still execute concurrently
 * in separate OS processes against committed DB state.
 */
class HttpHoldRaceTest extends QaRaceTestCase
{
    private const PORT_A = 8801;

    private const PORT_B = 8802;

    /** @var array<string, array{process: resource, port: int}> */
    private array $servers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->killStaleListeners(self::PORT_A);
        $this->killStaleListeners(self::PORT_B);

        $this->servers['a'] = $this->startServer(self::PORT_A);
        $this->servers['b'] = $this->startServer(self::PORT_B);

        $this->awaitServerReadiness(self::PORT_A);
        $this->awaitServerReadiness(self::PORT_B);
    }

    protected function tearDown(): void
    {
        foreach ($this->servers as $entry) {
            if (is_resource($entry['process'])) {
                proc_terminate($entry['process']);
                proc_close($entry['process']);
            }
        }

        $this->servers = [];
        $this->killStaleListeners(self::PORT_A);
        $this->killStaleListeners(self::PORT_B);

        parent::tearDown();
    }

    public function test_s1c_parallel_http_holds_return_201_and_409_never_5xx(): void
    {
        $iterations = $this->runIterations(function (int $iteration): void {
            $this->resetScenario(function (): void {
                Setting::query()->updateOrCreate(['key' => 'max_active_bookings_per_player'], ['value' => '3']);
                // Exactly ONE court: both racers must fight for the same slots,
                // otherwise auto-assign legitimately puts them on different courts.
                Court::factory()->indoor()->create(['is_active' => true, 'sort_order' => 1]);
            });

            // The artisan serve processes run on REAL wall-clock time, so the
            // raced slot must be in the real future (not the frozen fixture time).
            $start = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
                ->modify('+2 days')
                ->setTime(2, 0);
            $startStr = $start->format('Y-m-d H:i:s');
            $endStr = $start->modify('+60 minutes')->format('Y-m-d H:i:s');

            $payloadA = [
                'start_at' => $startStr,
                'duration' => 60,
                'preference' => 'any',
                'name' => 'HTTP Racer One',
                'phone' => '09171111111',
            ];
            $payloadB = [
                'start_at' => $startStr,
                'duration' => 60,
                'preference' => 'any',
                'name' => 'HTTP Racer Two',
                'phone' => '09172222222',
            ];

            $workers = $this->spawnWorkers([
                ['action' => 'http_hold', 'url' => 'http://127.0.0.1:'.self::PORT_A.'/api/v1/holds', 'payload' => $payloadA],
                ['action' => 'http_hold', 'url' => 'http://127.0.0.1:'.self::PORT_B.'/api/v1/holds', 'payload' => $payloadB],
            ]);

            $this->assertBarrierWithin100ms($workers);

            foreach ($workers as $worker) {
                $http = $worker['http'] ?? null;
                $this->assertIsArray($http, 'Worker must return an http result.'."\n".$this->workerSummary($workers));
                $this->assertNull($http['error'], 'HTTP request failed: '.($http['error'] ?? '').' '.$this->workerSummary($workers));
                $this->assertLessThan(500, (int) $http['code'], '5xx leaked from /api/v1/holds: '.$this->workerSummary($workers));
            }

            $codes = [(int) $workers[0]['http']['code'], (int) $workers[1]['http']['code']];
            sort($codes);

            $this->assertSame(
                [201, 409],
                $codes,
                'The parallel HTTP hold race must produce exactly {201, 409} in some order.'."\n".$this->workerSummary($workers)
            );

            foreach ($workers as $worker) {
                if ((int) $worker['http']['code'] !== 409) {
                    continue;
                }

                $body = json_decode((string) $worker['http']['body'], true);
                $this->assertIsArray($body, '409 body must be JSON. Got: '.var_export($worker['http']['body'], true));
                $this->assertArrayHasKey('message', $body);
                $this->assertNotEmpty($body['message']);
                $this->assertStringContainsStringIgnoringCase(
                    'taken',
                    (string) $body['message'],
                    '409 message must be the friendly slot-taken copy.'
                );
                $this->assertArrayHasKey('nearest_times', $body);
                $this->assertIsArray($body['nearest_times']);
                $this->assertNotEmpty($body['nearest_times'], '409 body must include non-empty nearest_times.');
            }

            // DB: exactly one committed booking for the raced window.
            $bookings = Booking::query()
                ->where('start_at', $startStr)
                ->where('end_at', $endStr)
                ->get();
            $this->assertCount(1, $bookings, 'Exactly one booking may exist for the raced window.');
            $this->assertSame('pending_payment', $bookings[0]->status->value);
            $this->assertSame(2, BookingSlot::query()->count());
            $this->assertNoDuplicateSlotRows('S1c: duplicate slot rows.');

            // Changed-filter follow-up: same slot, preference pinned to the taken
            // court's type -> clean 409 (never 500).
            $winnerCourtType = $bookings[0]->court->type->value;
            $filtered = $this->rawPostJson('http://127.0.0.1:'.self::PORT_A.'/api/v1/holds', [
                'start_at' => $startStr,
                'duration' => 60,
                'preference' => $winnerCourtType,
                'name' => 'Filter Racer',
                'phone' => '09173333333',
            ]);
            $this->assertSame(409, $filtered['code'], 'Preference-filtered hold on a taken slot must 409, got body: '.var_export($filtered['body'], true));
            $this->assertLessThan(500, $filtered['code']);

            // Malformed preference -> 422 validation failure (never 500).
            $invalid = $this->rawPostJson('http://127.0.0.1:'.self::PORT_A.'/api/v1/holds', [
                'start_at' => $startStr,
                'duration' => 60,
                'preference' => 'banana',
                'name' => 'Validation Racer',
                'phone' => '09174444444',
            ]);
            $this->assertSame(422, $invalid['code'], 'Invalid preference must 422, got body: '.var_export($invalid['body'], true));
            $this->assertLessThan(500, $invalid['code']);
        });
    }

    /** POST JSON from the test process itself and capture code + body. */
    private function rawPostJson(string $url, array $payload): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'content' => json_encode($payload, JSON_UNESCAPED_SLASHES) ?: '{}',
                'ignore_errors' => true,
                'timeout' => 30,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);
        $code = 0;

        foreach (($http_response_header ?? []) as $header) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $header, $m) === 1) {
                $code = (int) $m[1];
            }
        }

        return ['code' => $code, 'body' => $body === false ? null : $body];
    }

    private function startServer(int $port): array
    {
        $repoRoot = dirname(__DIR__, 3);
        $logPath = __DIR__.DIRECTORY_SEPARATOR."server-{$port}.log";
        $pipes = [];

        $process = proc_open(
            [PHP_BINARY, 'artisan', 'serve', '--host=127.0.0.1', '--port='.(string) $port],
            [1 => ['file', $logPath, 'w'], 2 => ['file', $logPath, 'a']],
            $pipes,
            $repoRoot,
            $this->workerEnvironment()
        );

        if (! is_resource($process)) {
            self::fail("Failed to spawn artisan serve on port {$port}.");
        }

        return ['process' => $process, 'port' => $port];
    }

    private function awaitServerReadiness(int $port): void
    {
        $deadline = microtime(true) + 45;

        while (microtime(true) < $deadline) {
            $context = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 2, 'ignore_errors' => true]]);
            $body = @file_get_contents("http://127.0.0.1:{$port}/up", false, $context);

            if ($body !== false) {
                foreach (($http_response_header ?? []) as $header) {
                    if (str_contains((string) $header, ' 200 ')) {
                        return;
                    }
                }
            }

            usleep(400_000);
        }

        self::fail("artisan serve on port {$port} never became ready.\n".$this->serverLogTail($port));
    }

    private function killStaleListeners(int $port): void
    {
        $output = @shell_exec('netstat -ano | findstr ":'.$port.' "');

        if (! is_string($output) || $output === '') {
            return;
        }

        $pids = [];

        foreach (preg_split('/\r?\n/', $output) ?: [] as $line) {
            $tokens = preg_split('/\s+/', trim($line)) ?: [];

            if (count($tokens) >= 5 && str_ends_with($tokens[1], ':'.$port) && strtolower($tokens[3]) === 'listening') {
                $pid = (int) end($tokens);

                if ($pid > 0) {
                    $pids[] = $pid;
                }
            }
        }

        foreach (array_unique($pids) as $pid) {
            @shell_exec('taskkill /F /PID '.(string) $pid);
        }
    }

    private function serverLogTail(int $port, int $lines = 40): string
    {
        $path = __DIR__.DIRECTORY_SEPARATOR."server-{$port}.log";

        if (! is_file($path)) {
            return '(no server log)';
        }

        $content = file_get_contents($path) ?: '';
        $parts = preg_split('/\r?\n/', $content) ?: [];

        return implode("\n", array_slice($parts, -$lines));
    }
}
