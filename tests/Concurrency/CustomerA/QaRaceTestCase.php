<?php

namespace Tests\Concurrency\CustomerA;

use App\Enums\BookingStatus;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\OperatingHour;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Base class for the Customer-A multi-process race harness.
 *
 * Deliberately does NOT use RefreshDatabase / DatabaseTransactions: wrapping
 * tests in transactions would hide committed data from the child worker
 * processes. Instead each scenario truncates + reseeds the real tables and
 * workers race against genuinely committed rows.
 */
abstract class QaRaceTestCase extends TestCase
{
    protected const QA_DATABASE = 'pikolbol_qa_a';

    protected const TEST_NOW = '2026-01-12 00:00:00';

    /**
     * Absolute-time barrier offset (seconds) between spawning the workers and
     * their shared fire epoch. Workers bootstrap Laravel first, then busy-wait
     * until microtime(true) >= epoch, so this only needs to exceed the slowest
     * parallel bootstrap; it does not affect simultaneity of the actual race.
     * Measured worker bootstrap on this Windows machine is ~0.6s, so 0.35s
     * (the nominal suggestion) would fire workers mid-bootstrap; 0.9s keeps
     * every worker aligned inside the asserted <100ms window.
     */
    protected float $epochOffsetSeconds = 0.9;

    private static bool $migrated = false;

    protected function setUp(): void
    {
        parent::setUp();

        $resolved = (string) config('database.connections.mysql.database');

        if ($resolved !== self::QA_DATABASE) {
            self::fail(sprintf(
                'QA harness misconfigured: expected database "%s" but the mysql connection resolves to "%s". Refusing to run against anything but the QA database.',
                self::QA_DATABASE,
                $resolved
            ));
        }

        $this->travelTo(CarbonImmutable::parse(self::TEST_NOW, 'UTC'));

        if (! self::$migrated) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            self::$migrated = true;
        }
    }

    /**
     * Truncate every domain table (FK checks disabled during the batch).
     *
     * @param  list<string>  $extraTables
     */
    protected function truncateTables(array $extraTables = []): void
    {
        $tables = array_merge([
            'users',
            'password_reset_tokens',
            'sessions',
            'courts',
            'operating_hours',
            'closures',
            'price_rules',
            'rental_items',
            'settings',
            'site_settings',
            'audit_logs',
            'bookings',
            'booking_slots',
            'payments',
            'booking_rentals',
            'jobs',
            'job_batches',
            'failed_jobs',
            'cache',
            'cache_locks',
            'page_views',
            'page_sections',
            'page_section_versions',
            'open_play_sessions',
            'open_play_signups',
        ], $extraTables);

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::statement(sprintf('TRUNCATE TABLE `%s`', $table));
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /** Committed base fixtures shared by every scenario. */
    protected function seedBaseFixtures(): void
    {
        foreach (range(0, 6) as $day) {
            OperatingHour::query()->create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        foreach ([
            'slot_minutes' => '30',
            'min_booking_minutes' => '60',
            'max_booking_minutes' => '120',
            'max_active_bookings_per_player' => '3',
            'max_advance_days' => '7',
            'payment_hold_minutes' => '30',
            'default_price_per_hour_centavos' => '30000',
            'buffer_minutes' => '0',
            'cancel_cutoff_hours' => '2',
            'extension_allowed' => 'true',
        ] as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /** Fresh state for one race iteration: truncate, base seed, scenario seed. */
    protected function resetScenario(callable $scenarioSeed): void
    {
        $this->truncateTables();
        $this->seedBaseFixtures();
        $scenarioSeed();
    }

    /**
     * Run $body once per iteration with fresh truncate+seed. If the body throws
     * DeadlockDetected (a worker surfaced MySQL 40001/1213), the iteration is
     * retried up to $maxDeadlockRetries extra times before failing.
     *
     * @return list<array{iteration: int, deadlock_retries: int}>
     */
    protected function runIterations(callable $body, int $times = 3, int $maxDeadlockRetries = 2): array
    {
        $log = [];

        for ($iteration = 1; $iteration <= $times; $iteration++) {
            $retries = 0;

            while (true) {
                try {
                    $body($iteration, $retries);
                    $log[] = ['iteration' => $iteration, 'deadlock_retries' => $retries];
                    $this->logIterations(sprintf("iteration %d ok (deadlock_retries=%d)\n", $iteration, $retries));
                    break;
                } catch (DeadlockDetected $deadlock) {
                    $this->logIterations(sprintf("iteration %d DEADLOCK retry %d/%d: %s\n", $iteration, $retries + 1, $maxDeadlockRetries, $deadlock->getMessage()));

                    if ($retries >= $maxDeadlockRetries) {
                        throw $deadlock;
                    }

                    $retries++;
                }
            }
        }

        return $log;
    }

    /** Append a line to the harness iteration log (diagnostics only). */
    private function logIterations(string $line): void
    {
        @file_put_contents(
            __DIR__.DIRECTORY_SEPARATOR.'qa-race-iterations.log',
            '['.date('H:i:s').'] '.static::class.' '.$line,
            FILE_APPEND
        );
    }

    /**
     * Spawn a batch of workers that all share one absolute-time epoch, feed
     * each its plan JSON on STDIN (robust on Windows, where cmd.exe mangles
     * quoted JSON arguments), reap them, and decode each worker's final stdout
     * JSON line.
     *
     * @param  list<array<string, mixed>>  $plans
     * @return list<array<string, mixed>>
     */
    protected function spawnWorkers(array $plans): array
    {
        $epoch = microtime(true) + $this->epochOffsetSeconds;
        $repoRoot = dirname(__DIR__, 3);
        $workerPath = __DIR__.DIRECTORY_SEPARATOR.'Worker.php';
        $running = [];

        foreach (array_values($plans) as $index => $plan) {
            $plan['epoch'] = $epoch;
            $plan['worker'] = $plan['worker'] ?? 'w'.($index + 1);
            $plan['test_now'] = self::TEST_NOW;

            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, $workerPath],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                $repoRoot,
                $this->workerEnvironment()
            );

            if (! is_resource($process)) {
                self::fail("Failed to spawn worker {$plan['worker']}.");
            }

            fwrite($pipes[0], json_encode($plan, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            fclose($pipes[0]);

            $running[$index] = ['worker' => $plan['worker'], 'process' => $process, 'pipes' => $pipes, 'plan' => $plan];
        }

        $workers = [];

        foreach ($running as $index => $entry) {
            $stdout = stream_get_contents($entry['pipes'][1]);
            fclose($entry['pipes'][1]);
            $stderr = stream_get_contents($entry['pipes'][2]);
            fclose($entry['pipes'][2]);
            $exitCode = proc_close($entry['process']);

            $stdout = is_string($stdout) ? $stdout : '';
            $stderr = is_string($stderr) ? $stderr : '';

            $lines = array_values(array_filter(
                array_map('trim', explode("\n", $stdout)),
                fn (string $line): bool => $line !== ''
            ));

            $lastLine = $lines === [] ? '' : (string) end($lines);
            $decoded = json_decode($lastLine, true);

            if (! is_array($decoded)) {
                self::fail(sprintf(
                    "Worker %s did not emit a parseable JSON result line (exit %d).\nSTDOUT:\n%s\nSTDERR:\n%s",
                    $entry['worker'],
                    $exitCode,
                    $stdout,
                    $stderr
                ));
            }

            $decoded['stderr'] = $stderr;
            $decoded['exit_code'] = $exitCode;
            $decoded['plan'] = $entry['plan'];
            $workers[$index] = $decoded;
        }

        return $workers;
    }

    /** Environment handed to every worker/server process (qa DB, array drivers). */
    protected function workerEnvironment(): array
    {
        $mysql = (array) config('database.connections.mysql');
        $base = [];

        foreach (getenv() as $key => $value) {
            if (is_string($value) || is_int($value)) {
                $base[(string) $key] = (string) $value;
            }
        }

        return array_merge($base, [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => (string) ($mysql['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($mysql['port'] ?? '3306'),
            'DB_DATABASE' => self::QA_DATABASE,
            'DB_USERNAME' => (string) ($mysql['username'] ?? 'root'),
            'DB_PASSWORD' => (string) ($mysql['password'] ?? ''),
            'DB_URL' => '',
            'MAIL_MAILER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'BROADCAST_CONNECTION' => 'null',
            'BCRYPT_ROUNDS' => '4',
        ]);
    }

    /** Split worker results into successes and failures. */
    protected function partitionResults(array $workers): array
    {
        $succeeded = [];
        $failed = [];

        foreach ($workers as $worker) {
            if (($worker['ok'] ?? false) === true) {
                $succeeded[] = $worker;
            } else {
                $failed[] = $worker;
            }
        }

        return [$succeeded, $failed];
    }

    /** Re-throw as DeadlockDetected when a worker surfaced MySQL 40001/1213. */
    protected function assertNoWorkerDeadlocks(array $workers): void
    {
        foreach ($workers as $worker) {
            if (($worker['exception_class'] ?? null) !== QueryException::class) {
                continue;
            }

            $sqlState = (string) ($worker['exception_sql_state'] ?? '');
            $driverCode = (int) ($worker['exception_driver_code'] ?? 0);
            $message = (string) ($worker['exception_message'] ?? '');

            if ($sqlState === '40001' || $driverCode === 1213 || str_contains($message, 'Deadlock')) {
                throw new DeadlockDetected(sprintf(
                    'Worker %s hit a MySQL deadlock (SQLSTATE %s, driver %d): %s',
                    $worker['worker'] ?? '?',
                    $sqlState,
                    $driverCode,
                    $message
                ));
            }
        }
    }

    /** Prove the time barrier worked: all worker action starts within 100ms. */
    protected function assertBarrierWithin100ms(array $workers): void
    {
        $starts = [];

        foreach ($workers as $worker) {
            $starts[] = (float) ($worker['t_start'] ?? 0);
        }

        $spreadMs = (max($starts) - min($starts)) * 1000;

        $this->assertLessThan(
            100,
            $spreadMs,
            'Barrier failed: worker t_start spread was '.round($spreadMs, 2)."ms\n".$this->workerSummary($workers)
        );
    }

    /** Zero (court_id, slot_start) pairs may ever be duplicated. */
    protected function assertNoDuplicateSlotRows(string $message = 'Duplicate (court_id, slot_start) rows found.'): void
    {
        $duplicates = BookingSlot::query()
            ->selectRaw('court_id, slot_start, COUNT(*) as total')
            ->groupBy('court_id', 'slot_start')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $this->assertCount(0, $duplicates, $message);
    }

    /** No booking may exist without slots in hold-race scenarios. */
    protected function assertNoOrphanBookings(string $message = 'Orphan bookings (zero slots) found.'): void
    {
        $orphans = Booking::query()->whereDoesntHave('slots')->get();

        $this->assertCount(0, $orphans, $message);
    }

    /** Exception messages must never leak raw SQL driver text. */
    protected function assertFriendlyExceptionMessage(string $message, string $context = ''): void
    {
        foreach ([
            'SQLSTATE',
            'Integrity constraint',
            'Duplicate entry',
            'unique constraint',
            'for key',
            'CONSTRAINT',
            'INSERT INTO',
        ] as $rawSqlToken) {
            $this->assertStringNotContainsStringIgnoringCase(
                $rawSqlToken,
                $message,
                "Exception message leaked raw SQL text ({$context}): {$message}"
            );
        }
    }

    protected function workerSummary(array $workers): string
    {
        return collect($workers)->map(function (array $worker): string {
            return sprintf(
                '[%s] ok=%s exception=%s message=%s stderr=%s',
                $worker['worker'] ?? '?',
                var_export($worker['ok'] ?? null, true),
                $worker['exception_class'] ?? '-',
                $worker['exception_message'] ?? '-',
                $worker['stderr'] !== '' ? $worker['stderr'] : '-'
            );
        })->implode("\n");
    }

    /** @return list<string> */
    protected function holdingStatusValues(): array
    {
        return [
            BookingStatus::PendingPayment->value,
            BookingStatus::PendingVerification->value,
            BookingStatus::Confirmed->value,
            BookingStatus::CheckedIn->value,
        ];
    }

    /** Count audit rows for a given action on bookings. */
    protected function auditCount(string $action): int
    {
        return (int) AuditLog::query()
            ->where('action', $action)
            ->where('subject_type', Booking::class)
            ->count();
    }
}
