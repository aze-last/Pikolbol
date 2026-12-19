<?php

namespace Tests\Concurrency\Auditor;

use App\Enums\CourtType;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Shared QA-audit helpers: real HTTP server lifecycle, core seeding, and
 * wire:snapshot parsing. QA-only — never modifies app code.
 */
final class QaSupport
{
    public const MARKER = 'QA-AUDIT-MARKER-8804';

    public const HOST = '127.0.0.1';

    public const PORT = 8804;

    /** @var resource|null */
    private static $serveProcess = null;

    /** @var array<int, resource>|null */
    private static ?array $servePipes = null;

    private static ?int $servePid = null;

    public static function baseUrl(): string
    {
        return 'http://'.self::HOST.':'.self::PORT;
    }

    /**
     * Ensure the core venue data (settings, hours, courts) exists on the QA DB.
     */
    public static function seedCoreVenueData(): void
    {
        foreach ([
            'default_price_per_hour_centavos' => '30000',
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'buffer_minutes' => '0',
            'payment_hold_minutes' => '30',
            'cancel_cutoff_hours' => '2',
            'venue_name' => 'Pikolbol Club',
            'cancellation_policy_text' => 'Free cancellation up to 2 hours before start.',
        ] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach (SiteSettingService::defaults() as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Isolation marker: the served app must read THIS row, proving it is on
        // the QA DB (a server accidentally on `pikolbol` would not show it).
        SiteSetting::updateOrCreate(['key' => 'venue_name'], ['value' => self::MARKER]);

        foreach (range(0, 6) as $day) {
            OperatingHour::query()->updateOrCreate(
                ['day_of_week' => $day],
                ['open_time' => '06:00', 'close_time' => '22:00', 'is_closed' => false]
            );
        }

        Court::query()->updateOrCreate(
            ['name' => 'Court Alpha'],
            ['type' => CourtType::Indoor, 'sort_order' => 1, 'is_active' => true]
        );
        Court::query()->updateOrCreate(
            ['name' => 'Court Bravo'],
            ['type' => CourtType::Outdoor, 'sort_order' => 2, 'is_active' => true]
        );
    }

    /**
     * Spawn `php artisan serve` on port 8804 with the QA DB env, wait until
     * /api/v1/venue exposes the isolation marker. Falls back to a hand-rolled
     * `php -S public/index.php` router if artisan-serve env passthrough fails.
     */
    public static function ensureServeUp(): void
    {
        if (self::serveRespondsWithMarker()) {
            return;
        }

        self::spawnServer('artisan');

        if (! self::waitUntilMarker(45)) {
            self::killServe();
            self::spawnServer('builtin');

            if (! self::waitUntilMarker(30)) {
                self::killServe();

                throw new RuntimeException(
                    'QA server on :'.self::PORT.' never served the isolation marker from the QA DB.'
                );
            }
        }
    }

    private static function serverEnv(): array
    {
        return array_merge(getenv(), [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_DATABASE' => 'pikolbol_qa_audit',
            'DB_USERNAME' => 'root',
            'DB_PASSWORD' => 'codenameHylux122818',
            'DB_URL' => '',
            'APP_ENV' => 'testing',
            'CACHE_STORE' => 'database',
            'SESSION_DRIVER' => 'database',
            'QUEUE_CONNECTION' => 'sync',
            'MAIL_MAILER' => 'array',
        ]);
    }

    private static function spawnServer(string $mode): void
    {
        $repoRoot = __DIR__.'/../../..';

        if ($mode === 'artisan') {
            $cmd = ['php', 'artisan', 'serve', '--host='.self::HOST, '--port='.(string) self::PORT];
        } else {
            $cmd = ['php', '-S', self::HOST.':'.(string) self::PORT, 'public/index.php'];
        }

        $stdoutFile = __DIR__."/serve-{$mode}-stdout.log";
        $stderrFile = __DIR__."/serve-{$mode}-stderr.log";

        $proc = proc_open($cmd, [
            0 => ['pipe', 'r'],
            1 => ['file', $stdoutFile, 'w'],
            2 => ['file', $stderrFile, 'w'],
        ], $pipes, $repoRoot, self::serverEnv());

        if (! is_resource($proc)) {
            throw new RuntimeException("Failed to spawn QA server (mode: {$mode}).");
        }

        self::$serveProcess = $proc;
        self::$servePipes = $pipes;
        self::$servePid = (int) proc_get_status($proc)['pid'];

        register_shutdown_function(static function (): void {
            QaSupport::killServe();
        });
    }

    private static function waitUntilMarker(int $seconds): bool
    {
        $deadline = microtime(true) + $seconds;

        while (microtime(true) < $deadline) {
            if (self::serveRespondsWithMarker()) {
                return true;
            }

            usleep(400_000);
        }

        return false;
    }

    private static function serveRespondsWithMarker(): bool
    {
        [$code, $body] = self::httpGet(self::baseUrl().'/api/v1/venue', 4);

        return $code === 200 && str_contains($body, self::MARKER);
    }

    /** @return array{0: int, 1: string} */
    public static function httpGet(string $url, int $timeoutSeconds = 20): array
    {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => $timeoutSeconds,
                'ignore_errors' => true,
                'header' => "Accept: text/html,application/json\r\nUser-Agent: qa-auditor-parent\r\n",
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

    public static function killServe(): void
    {
        if (self::$servePid !== null && PHP_OS_FAMILY === 'Windows') {
            @exec('taskkill /PID '.self::$servePid.' /T /F 2>NUL');
        } elseif (self::$servePid !== null) {
            @posix_kill(self::$servePid, 15);
        }

        if (self::$serveProcess !== null && is_resource(self::$serveProcess)) {
            foreach (self::$servePipes ?? [] as $pipe) {
                if (is_resource($pipe)) {
                    @fclose($pipe);
                }
            }
            @proc_terminate(self::$serveProcess);
            @proc_close(self::$serveProcess);
        }

        self::$serveProcess = null;
        self::$servePipes = null;
        self::$servePid = null;
    }

    /**
     * Spawn a Worker.php child with the given plan. Returns
     * [exitCode, lastStdoutLine(raw JSON), fullStdout].
     *
     * @return array{0: int, 1: string, 2: string}
     */
    public static function runWorker(array $plan, int $timeoutSeconds = 40): array
    {
        $planJson = json_encode($plan, JSON_UNESCAPED_SLASHES);
        $repoRoot = __DIR__.'/../../..';

        $proc = proc_open(
            ['php', __DIR__.'/Worker.php', $planJson],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['file', __DIR__.'/worker-stderr.log', 'a'],
            ],
            $pipes,
            $repoRoot,
            array_merge(getenv(), [
                'DB_CONNECTION' => 'mysql',
                'DB_HOST' => '127.0.0.1',
                'DB_PORT' => '3306',
                'DB_DATABASE' => 'pikolbol_qa_audit',
                'DB_USERNAME' => 'root',
                'DB_PASSWORD' => 'codenameHylux122818',
                'DB_URL' => '',
            ])
        );

        if (! is_resource($proc)) {
            throw new RuntimeException('Failed to spawn QA worker.');
        }

        // Send the plan over stdin as well (worker falls back to it).
        @fwrite($pipes[0], $planJson);
        @fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);

        $stdout = '';
        $deadline = microtime(true) + $timeoutSeconds;

        while (microtime(true) < $deadline) {
            $status = proc_get_status($proc);
            $stdout .= (string) stream_get_contents($pipes[1]);

            if (! $status['running']) {
                $stdout .= (string) stream_get_contents($pipes[1]);

                break;
            }

            usleep(50_000);
        }

        $exitCode = -1;
        if (isset($status) && is_array($status) && isset($status['exitcode']) && $status['exitcode'] !== false) {
            $exitCode = (int) $status['exitcode'];
        }

        if (is_resource($proc)) {
            $closed = proc_close($proc);
            if ($exitCode === -1 && $closed !== false) {
                $exitCode = (int) $closed;
            }
        }

        $lines = array_values(array_filter(array_map('trim', explode("\n", $stdout))));
        $lastLine = $lines === [] ? '' : (string) end($lines);

        return [$exitCode, $lastLine, $stdout];
    }

    /** Decode a worker's final JSON line into an array. */
    public static function decodeWorkerJson(string $line): array
    {
        $decoded = json_decode($line, true);

        return is_array($decoded) ? $decoded : [];
    }

    /** Extract + parse every wire:snapshot attribute from raw HTML. */
    public static function extractSnapshots(string $html): array
    {
        $parsed = [];
        if (! preg_match_all('/wire:snapshot="([^"]*)"/', $html, $m)) {
            return $parsed;
        }

        foreach ($m[1] as $encoded) {
            $decoded = html_entity_decode($encoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $json = json_decode($decoded, true);
            $parsed[] = is_array($json) ? $json : ['__unparseable' => true, 'raw' => $decoded];
        }

        return $parsed;
    }

    /** Recursively serialize any value into one haystack string. */
    public static function serializeDeep(mixed $value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $json === false ? print_r($value, true) : $json;
    }

    /**
     * Collect every associative array inside a snapshot that carries the
     * occupancy-board 'occupied' key (recursively).
     *
     * @return list<array<string, mixed>>
     */
    public static function findOccupancyArrays(mixed $node, array &$out = []): array
    {
        if (is_array($node)) {
            if (array_key_exists('occupied', $node)) {
                $out[] = $node;
            }

            foreach ($node as $child) {
                self::findOccupancyArrays($child, $out);
            }
        }

        return $out;
    }

    /**
     * Collect every (key => scalar) string-valued entry under any 'token' key.
     *
     * @return list<string>
     */
    public static function findTokenValues(mixed $node, array &$out = []): array
    {
        if (is_array($node)) {
            foreach ($node as $key => $value) {
                if (is_string($key) && str_contains(strtolower($key), 'token') && is_scalar($value)) {
                    $out[] = (string) $value;
                }

                self::findTokenValues($value, $out);
            }
        }

        return $out;
    }

    /**
     * Next bookable start (UTC ISO-8601) for the real clock: next day at the
     * given Manila hour, inside the 06:00–22:00 operating window.
     */
    public static function futureStartIsoUtc(int $manilaHour = 9): string
    {
        $manila = CarbonImmutable::now('Asia/Manila')->addDay()->setTime($manilaHour, 0);

        return $manila->utc()->toIso8601String();
    }
}
