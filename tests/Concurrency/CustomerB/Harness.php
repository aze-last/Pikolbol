<?php

namespace Tests\Concurrency\CustomerB;

use App\Models\Court;
use App\Models\OperatingHour;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Parent-side plumbing for the multi-process QA race harness.
 *
 * Deliberately does NOT use RefreshDatabase / DatabaseTransactions: wrapping
 * transactions would hide committed rows from the spawned worker processes.
 */
class Harness
{
    private static bool $migrated = false;

    public const FROZEN_NOW = '2026-01-12 00:00:00';

    /**
     * Point the default MySQL connection at the QA database and (once per
     * process) run migrate:fresh against it. NEVER targets the main DB.
     */
    public static function boot(): void
    {
        config([
            'database.connections.mysql.database' => 'pikolbol_qa_b',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => 3306,
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => 'codenameHylux122818',
        ]);
        DB::purge('mysql');
        DB::reconnect('mysql');

        Carbon::setTestNow(CarbonImmutable::parse(self::FROZEN_NOW, 'UTC'));

        if (! self::$migrated) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            self::$migrated = true;
        }
    }

    /**
     * Truncate every table except the migrations bookkeeping table.
     */
    public static function truncateAll(): void
    {
        $tables = self::tableNames();

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach ($tables as $table) {
            DB::table($table)->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /**
     * @return list<string>
     */
    public static function tableNames(): array
    {
        $rows = DB::select('SHOW TABLES');
        $key = 'Tables_in_'.config('database.connections.mysql.database');

        $tables = [];
        foreach ($rows as $row) {
            $name = (array) $row;
            $value = reset($name);
            if ($value !== 'migrations' && $value !== 'cache_locks' && $value !== 'sessions') {
                $tables[] = $value;
            }
        }

        return $tables;
    }

    /**
     * Seed committed fixtures: operating hours, settings and active courts.
     *
     * @param  array<string, string>  $settings
     * @return list<Court>
     */
    public static function seedVenue(array $settings, int $courts = 1): array
    {
        foreach (range(0, 6) as $day) {
            OperatingHour::query()->create([
                'day_of_week' => $day,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ]);
        }

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        $created = [];
        foreach (range(1, $courts) as $i) {
            $created[] = Court::factory()->indoor()->create([
                'name' => 'QA Court '.$i,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }

        return $created;
    }

    /**
     * Spawn worker processes and wait for all of them to finish.
     *
     * @param  list<array<string, mixed>>  $plans
     * @return list<array<string, mixed>> decoded result envelopes (keyed by index)
     */
    public static function runRace(array $plans, float $barrierLeadMs = 350.0): array
    {
        $epoch = microtime(true) + ($barrierLeadMs / 1000.0);
        $workerPath = __DIR__.'/Worker.php';

        foreach ($plans as $index => $plan) {
            $plans[$index]['epoch'] = $epoch;
            $plans[$index]['worker'] = $index;
            $plans[$index]['frozen_now'] = $plan['frozen_now'] ?? self::FROZEN_NOW;
        }

        $procs = [];
        $pipes = [];

        foreach ($plans as $index => $plan) {
            $env = array_merge(getenv() ?: [], [
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'mysql',
                'DB_HOST' => '127.0.0.1',
                'DB_PORT' => '3306',
                'DB_DATABASE' => 'pikolbol_qa_b',
                'DB_USERNAME' => 'root',
                'DB_PASSWORD' => 'codenameHylux122818',
                'DB_URL' => '',
                'MAIL_MAILER' => 'array',
                'QUEUE_CONNECTION' => 'sync',
                'CACHE_STORE' => 'array',
                'SESSION_DRIVER' => 'array',
                'BROADCAST_CONNECTION' => 'null',
            ]);

            $spec = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];

            $proc = proc_open(
                [PHP_BINARY, $workerPath, json_encode($plan, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)],
                $spec,
                $childPipes,
                __DIR__,
                $env
            );

            if (! is_resource($proc)) {
                throw new RuntimeException("proc_open failed for worker {$index}.");
            }

            fclose($childPipes[0]);
            $procs[$index] = $proc;
            $pipes[$index] = $childPipes;
        }

        $results = [];
        foreach ($procs as $index => $proc) {
            $stdout = (string) stream_get_contents($pipes[$index][1]);
            $stderr = (string) stream_get_contents($pipes[$index][2]);
            fclose($pipes[$index][1]);
            fclose($pipes[$index][2]);

            $exitCode = proc_close($proc);

            $decoded = self::parseResultLine($stdout);
            if ($decoded === null) {
                throw new RuntimeException(
                    "Worker {$index} produced no parsable JSON result line (exit {$exitCode}).".
                    ' stdout='.substr($stdout, -2000).
                    ' stderr='.substr($stderr, -2000)
                );
            }
            $decoded['exit_code'] = $exitCode;
            $results[$index] = $decoded;
        }

        ksort($results);

        return array_values($results);
    }

    /**
     * The worker prints its envelope as the final stdout line.
     *
     * @return array<string, mixed>|null
     */
    private static function parseResultLine(string $stdout): ?array
    {
        $lines = preg_split('/\r?\n/', trim($stdout)) ?: [];

        for ($i = count($lines) - 1; $i >= 0; $i--) {
            $candidate = trim($lines[$i]);
            if ($candidate === '' || $candidate[0] !== '{') {
                continue;
            }

            $decoded = json_decode($candidate, true);
            if (is_array($decoded) && array_key_exists('worker', $decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * MySQL deadlock / lock-wait — retryable per harness contract.
     *
     * @param  array<string, mixed>  $result
     */
    public static function isDeadlock(array $result): bool
    {
        $class = (string) ($result['exception_class'] ?? '');
        $message = (string) ($result['exception_message'] ?? '');

        if ($class !== 'Illuminate\Database\QueryException') {
            return false;
        }

        return str_contains($message, '1213')
            || str_contains($message, '40001')
            || str_contains($message, '1205')
            || str_contains($message, 'Deadlock found')
            || str_contains($message, 'Lock wait timeout');
    }
}
