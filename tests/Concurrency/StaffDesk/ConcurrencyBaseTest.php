<?php

namespace Tests\Concurrency\StaffDesk;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;
use Throwable;

/**
 * Shared multi-process parallel harness for StaffDesk QA races.
 *
 * IMPORTANT: this suite intentionally does NOT use RefreshDatabase or
 * DatabaseTransactions — wrapping transactions would hide committed data from
 * the spawned child processes. Every iteration truncates + reseeds the
 * dedicated QA database (pikolbol_qa_staff) instead.
 */
abstract class ConcurrencyBaseTest extends TestCase
{
    protected const QA_DATABASE = 'pikolbol_qa_staff';

    protected const NOW = '2026-01-12 00:00:00';

    private static bool $schemaPrepared = false;

    protected array $settingOverrides = [];

    protected Court $courtA;

    protected Court $courtB;

    protected Court $courtC;

    protected User $staff;

    protected User $player;

    /** Barrier epoch offset used by spawnWorkers(). */
    protected float $barrierDelaySeconds = 0.35;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.mysql.database', self::QA_DATABASE);
        config()->set('database.default', 'mysql');
        DB::purge();

        $this->guardQaDatabase();

        if (! self::$schemaPrepared) {
            Artisan::call('migrate:fresh', ['--force' => true, '--no-interaction' => true]);
            self::$schemaPrepared = true;
        }

        CarbonImmutable::setTestNow(CarbonImmutable::parse(self::NOW, 'UTC'));

        $this->settingOverrides = [];

        $this->resetTables();
        $this->seedFixtures();
    }

    protected function guardQaDatabase(): void
    {
        $database = (string) config('database.connections.mysql.database');

        if ($database !== self::QA_DATABASE) {
            self::fail("SAFETY GUARD: refusing to run against [{$database}]; this suite may only touch ".self::QA_DATABASE);
        }
    }

    protected function resetTables(): void
    {
        $tables = [
            'booking_rentals', 'booking_slots', 'bookings', 'payments',
            'audit_logs', 'price_rules', 'closures', 'rental_items',
            'operating_hours', 'courts', 'settings', 'users',
        ];

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }

    protected function seedFixtures(): void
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
            'checkin_grace_minutes' => '15',
            'extension_allowed' => 'true',
        ] as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach ($this->settingOverrides as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $this->courtA = Court::factory()->indoor()->create(['name' => 'Court A', 'sort_order' => 1, 'is_active' => true]);
        $this->courtB = Court::factory()->indoor()->create(['name' => 'Court B', 'sort_order' => 2, 'is_active' => true]);
        $this->courtC = Court::factory()->indoor()->create(['name' => 'Court C', 'sort_order' => 3, 'is_active' => true]);
        Court::factory()->indoor()->create(['name' => 'Court D', 'sort_order' => 4, 'is_active' => true]);
        Court::factory()->outdoor()->create(['name' => 'Court E', 'sort_order' => 5, 'is_active' => true]);
        Court::factory()->outdoor()->create(['name' => 'Court F', 'sort_order' => 6, 'is_active' => true]);
        Court::factory()->outdoor()->create(['name' => 'Court G', 'sort_order' => 7, 'is_active' => true]);

        $this->staff = User::factory()->staff()->create(['name' => 'Staff QA', 'phone' => '+639170000901']);
        $this->player = User::factory()->player()->create(['name' => 'Player QA', 'phone' => '+639170000902']);
    }

    protected function workerEnvironment(): array
    {
        $env = [];

        foreach (getenv() as $key => $value) {
            if (is_string($value) || is_int($value)) {
                $env[(string) $key] = (string) $value;
            }
        }

        $env['APP_ENV'] = 'testing';
        $env['APP_KEY'] = (string) config('app.key');
        $env['APP_MAINTENANCE_DRIVER'] = 'file';
        $env['BCRYPT_ROUNDS'] = '4';
        $env['BROADCAST_CONNECTION'] = 'null';
        $env['CACHE_STORE'] = 'array';
        $env['DB_CONNECTION'] = 'mysql';
        $env['DB_HOST'] = '127.0.0.1';
        $env['DB_PORT'] = '3306';
        $env['DB_DATABASE'] = self::QA_DATABASE;
        $env['DB_USERNAME'] = 'root';
        $env['DB_PASSWORD'] = 'codenameHylux122818';
        $env['DB_URL'] = '';
        $env['MAIL_MAILER'] = 'array';
        $env['QUEUE_CONNECTION'] = 'sync';
        $env['SESSION_DRIVER'] = 'array';
        $env['PULSE_ENABLED'] = 'false';
        $env['TELESCOPE_ENABLED'] = 'false';
        $env['NIGHTWATCH_ENABLED'] = 'false';

        return $env;
    }

    /**
     * Spawn child OS processes that all begin racing at the same barrier epoch.
     *
     * @param  list<array<string, mixed>>  $plans
     * @return list<array<string, mixed>>
     */
    protected function spawnWorkers(array $plans, ?float $epoch = null): array
    {
        $epoch ??= microtime(true) + $this->barrierDelaySeconds;
        $repoRoot = dirname(__DIR__, 3);
        $workerPath = __DIR__.DIRECTORY_SEPARATOR.'Worker.php';
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];

        $workers = [];

        foreach (array_values($plans) as $index => $plan) {
            $plan['epoch'] = $epoch;
            $plan['worker'] = $plan['worker'] ?? 'W'.($index + 1);
            $plan['now'] = self::NOW;

            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, $workerPath, json_encode($plan, JSON_UNESCAPED_SLASHES)],
                $descriptors,
                $pipes,
                $repoRoot,
                $this->workerEnvironment()
            );

            if (! is_resource($process)) {
                throw new RuntimeException('Failed to spawn worker '.($plan['worker']));
            }

            fclose($pipes[0]);

            $workers[$index] = ['proc' => $process, 'pipes' => $pipes, 'name' => $plan['worker']];
        }

        $results = [];

        foreach ($workers as $worker) {
            $stdout = stream_get_contents($worker['pipes'][1]) ?: '';
            $stderr = stream_get_contents($worker['pipes'][2]) ?: '';
            fclose($worker['pipes'][1]);
            fclose($worker['pipes'][2]);

            $exitCode = proc_close($worker['proc']);

            $result = $this->parseWorkerOutput($stdout);

            if ($result === null) {
                throw new RuntimeException(sprintf(
                    'Worker %s produced no JSON result (exit=%d). stdout_tail=%s stderr_tail=%s',
                    $worker['name'],
                    $exitCode,
                    mb_substr($stdout, -600),
                    mb_substr($stderr, -600)
                ));
            }

            $result['exit_code'] = $exitCode;
            $results[] = $result;
        }

        return $results;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function parseWorkerOutput(string $stdout): ?array
    {
        $lines = array_values(array_filter(array_map('trim', explode("\n", $stdout))));

        foreach (array_reverse($lines) as $line) {
            if (! str_starts_with($line, '{')) {
                continue;
            }

            $decoded = json_decode($line, true);

            if (is_array($decoded) && array_key_exists('worker', $decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Run one race scenario, retrying the whole iteration (fresh truncate +
     * reseed) when the harness itself flakes: an InnoDB deadlock surfaced by a
     * worker (SQLSTATE 40001 / driver code 1213) or a barrier-timing skew.
     * Real assertion failures are rethrown immediately — never retried.
     *
     * @param  callable(): void  $attempt
     */
    protected function runRace(string $scenario, callable $attempt): void
    {
        $maxAttempts = 3;
        $lastThrowable = null;

        for ($iteration = 1; $iteration <= $maxAttempts; $iteration++) {
            $this->resetTables();
            $this->seedFixtures();

            try {
                $attempt();
                $this->mergeScenario($scenario, ['status' => 'PASS', 'iterations_run' => $iteration]);

                return;
            } catch (Throwable $throwable) {
                if (! $this->isHarnessFlake($throwable)) {
                    $this->recordScenario($scenario, [
                        'status' => 'FAIL',
                        'iterations_run' => $iteration,
                        'error' => $throwable->getMessage(),
                    ]);

                    throw $throwable;
                }

                $lastThrowable = $throwable;
            }
        }

        $this->recordScenario($scenario, [
            'status' => 'FAIL',
            'iterations_run' => $maxAttempts,
            'error' => 'Harness flake on every attempt: '.($lastThrowable?->getMessage() ?? 'unknown'),
        ]);

        throw $lastThrowable ?? new RuntimeException("Scenario {$scenario} flaked on every attempt.");
    }

    protected function isHarnessFlake(Throwable $throwable): bool
    {
        if ($throwable instanceof DeadlockDetectedException) {
            return true;
        }

        if ($throwable instanceof BarrierSkewException) {
            return true;
        }

        return $this->looksLikeDeadlock($throwable->getMessage());
    }

    protected function looksLikeDeadlock(string $message): bool
    {
        return str_contains($message, '40001')
            || str_contains($message, '1213')
            || str_contains($message, 'Deadlock found');
    }

    /**
     * A worker surfacing a MySQL deadlock is harness flake: retry the iteration.
     *
     * @param  list<array<string, mixed>>  $results
     */
    protected function failIfWorkerDeadlock(array $results): void
    {
        foreach ($results as $result) {
            $exceptionClass = (string) ($result['exception_class'] ?? '');
            $exceptionMessage = (string) ($result['exception_message'] ?? '');

            if ($exceptionClass === 'Illuminate\Database\QueryException' && $this->looksLikeDeadlock($exceptionMessage)) {
                throw new DeadlockDetectedException(sprintf(
                    'Worker %s hit InnoDB deadlock: %s',
                    $result['worker'] ?? '?',
                    $exceptionMessage
                ));
            }
        }
    }

    /**
     * Assert every worker started its action within 100ms of the barrier epoch.
     *
     * @param  list<array<string, mixed>>  $results
     */
    protected function assertBarrierSynchronized(array $results): void
    {
        $starts = array_filter(array_column($results, 't_start'));

        if (count($starts) !== count($results)) {
            throw new RuntimeException('Some workers did not report t_start.');
        }

        $spreadMs = (max($starts) - min($starts)) * 1000;

        if ($spreadMs >= 100) {
            throw new BarrierSkewException(sprintf(
                'Barrier skew %.1fms >= 100ms across workers (t_start values: %s).',
                $spreadMs,
                implode(', ', array_map(
                    fn ($result): string => sprintf('%s=%.1fms', $result['worker'] ?? '?', $result['t_start'] * 1000),
                    $results
                ))
            ));
        }
    }

    /**
     * Warm the worker bootstrap path (opcache/filesystem/MySQL pool) so the
     * barrier epoch is reached inside 350ms by every real racer.
     */
    protected function warmupWorker(): void
    {
        $this->spawnWorkers([['action' => 'noop', 'worker' => 'warmup']], microtime(true) + 5.0);
    }

    /**
     * Slots must never exist for a booking whose status no longer holds slots.
     */
    protected function assertNoOrphanSlots(string $message = ''): void
    {
        $holdingStatuses = ['pending_payment', 'pending_verification', 'confirmed', 'checked_in'];

        $orphans = BookingSlot::query()
            ->leftJoin('bookings', 'bookings.id', '=', 'booking_slots.booking_id')
            ->where(function ($query) use ($holdingStatuses): void {
                $query->whereNull('bookings.id')
                    ->orWhereNotIn('bookings.status', $holdingStatuses);
            })
            ->count();

        $this->assertSame(0, $orphans, $message !== '' ? $message : 'Found booking_slots rows not owned by a slot-holding booking.');
    }

    protected function auditCount(Booking $booking, ?string $action = null): int
    {
        return AuditLog::query()
            ->where('subject_type', Booking::class)
            ->where('subject_id', $booking->getKey())
            ->when($action !== null, fn ($query) => $query->where('action', $action))
            ->count();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function recordScenario(string $scenario, array $data): void
    {
        $this->writeScenario(static::class.'::'.$scenario, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function mergeScenario(string $scenario, array $data): void
    {
        $key = static::class.'::'.$scenario;
        $path = __DIR__.DIRECTORY_SEPARATOR.'results';
        $file = $path.DIRECTORY_SEPARATOR.'run-summary.json';
        $summary = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $existing = is_array($summary[$key] ?? null) ? $summary[$key] : [];
        $this->writeScenario($key, array_merge($existing, $data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeScenario(string $key, array $data): void
    {
        $path = __DIR__.DIRECTORY_SEPARATOR.'results';
        if (! is_dir($path)) {
            @mkdir($path, 0777, true);
        }

        $file = $path.DIRECTORY_SEPARATOR.'run-summary.json';
        $summary = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $summary[$key] = $data;
        @file_put_contents($file, json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
