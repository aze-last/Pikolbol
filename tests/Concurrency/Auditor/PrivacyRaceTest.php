<?php

namespace Tests\Concurrency\Auditor;

use App\Enums\BookingSource;
use App\Enums\BookingStatus;
use App\Livewire\Customer\Book;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Multi-process race harness:
 *  - P2: public wire:snapshot PII privacy scan under a real parallel
 *    create-vs-fetch race against a REAL HTTP server (port 8804, QA DB).
 *  - P3: cross-customer isolation via the public token API (in-process).
 *  - P4: cross-cutting integrity sweep after the 3-iteration P2 run.
 */
final class PrivacyRaceTest extends TestCase
{
    private const RACER_NAME = 'Bee Racer';

    private const RACER_PHONE = '09181234567';

    private const RACER_PHONE_NORMALIZED = '639181234567'; // substring of +639181234567

    private const RACER_EMAIL = 'bee.racer.audit@example.com';

    private const RIVAL_NAME = 'Carla Cruz';

    private const RIVAL_PHONE = '09187776666';

    private const RIVAL_PHONE_NORMALIZED = '639187776666';

    private const RIVAL_EMAIL = 'carla.cruz.audit@example.com';

    private const RACE_ITERATIONS = 3;

    private const MAX_DEADLOCK_RETRIES = 2;

    private static bool $migrated = false;

    private static bool $skipTruncateNext = false;

    private static int $p2CommittedBookings = 0;

    /** @var list<string> */
    private static array $p2CommittedTokens = [];

    protected function setUp(): void
    {
        parent::setUp();

        if (! self::$migrated) {
            Artisan::call('migrate:fresh', ['--force' => true]);
            self::$migrated = true;
        }

        if (self::$skipTruncateNext) {
            self::$skipTruncateNext = false; // P4 continues on P2's data

            return;
        }

        $this->truncateAll();
        QaSupport::seedCoreVenueData();
    }

    private function truncateAll(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach (DB::select('SHOW TABLES') as $table) {
            $name = array_values((array) $table)[0];
            DB::statement("TRUNCATE TABLE `{$name}`");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS = 1');
    }

    // -------------------------------------------------------------------------
    // P3 — cross-customer isolation via the public token API (in-process HTTP)
    // -------------------------------------------------------------------------

    public function test_p3_public_token_api_returns_own_data_and_leaks_no_rival_pii(): void
    {
        $service = app(BookingService::class);

        $own = $service->createBooking([
            'customer_name' => self::RACER_NAME,
            'customer_phone' => self::RACER_PHONE,
            'start_at' => CarbonImmutable::parse(QaSupport::futureStartIsoUtc(), 'UTC')->utc(),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);
        $rival = $service->createBooking([
            'customer_name' => self::RIVAL_NAME,
            'customer_phone' => self::RIVAL_PHONE,
            'start_at' => CarbonImmutable::parse(QaSupport::futureStartIsoUtc(), 'UTC')->addMinutes(120),
            'duration_minutes' => 60,
            'source' => BookingSource::Online,
        ]);

        // Own token → own data is fine and expected.
        $this->getJson('/api/v1/bookings/'.$own->public_token)
            ->assertOk()
            ->assertJsonPath('customer_name', self::RACER_NAME)
            ->assertJsonPath('public_token', $own->public_token)
            ->assertJsonPath('status', BookingStatus::PendingPayment->value);

        $ownBody = $this->getJson('/api/v1/bookings/'.$own->public_token)->getContent();

        // …but it must leak NOTHING about the rival customer.
        $this->assertStringNotContainsString(self::RIVAL_NAME, $ownBody);
        $this->assertStringNotContainsString(self::RIVAL_PHONE, $ownBody);
        $this->assertStringNotContainsString(self::RIVAL_PHONE_NORMALIZED, $ownBody);
        $this->assertStringNotContainsString(self::RIVAL_EMAIL, $ownBody);
        $this->assertStringNotContainsString($rival->public_token, $ownBody);

        // Control: rival token really does resolve to rival data (sanity).
        $this->getJson('/api/v1/bookings/'.$rival->public_token)
            ->assertOk()
            ->assertJsonPath('customer_name', self::RIVAL_NAME);
    }

    // -------------------------------------------------------------------------
    // P2 — real multi-process race: create vs concurrent public page fetches
    // -------------------------------------------------------------------------

    public function test_p2_wire_snapshot_pii_scan_across_three_parallel_create_vs_fetch_races(): void
    {
        QaSupport::ensureServeUp();

        $url = QaSupport::baseUrl().'/book';
        // Distinct non-overlapping window per iteration so each create_booking
        // has free courts (both courts would be exhausted after iteration 2
        // if every race targeted the same slot).
        $iterationStarts = [
            1 => QaSupport::futureStartIsoUtc(9),
            2 => QaSupport::futureStartIsoUtc(11),
            3 => QaSupport::futureStartIsoUtc(13),
        ];
        $scanNeedles = [
            self::RACER_NAME,
            self::RACER_PHONE,
            self::RACER_PHONE_NORMALIZED,
            self::RACER_EMAIL,
        ];

        self::$p2CommittedBookings = 0;
        self::$p2CommittedTokens = [];

        for ($iteration = 1; $iteration <= self::RACE_ITERATIONS; $iteration++) {
            $created = $this->runOneRaceIteration($iteration, $url, $iterationStarts[$iteration], $scanNeedles);

            self::$p2CommittedBookings++;
            self::$p2CommittedTokens[] = (string) $created['public_token'];
        }

        $this->assertSame(self::RACE_ITERATIONS, self::$p2CommittedBookings);
        $this->assertSame(self::RACE_ITERATIONS, Booking::query()->count());

        fwrite(STDERR, "\n[P2] committed tokens across ".self::RACE_ITERATIONS.' races: '
            .implode(' | ', self::$p2CommittedTokens)."\n");

        // P2 finished: hand P4 the live dataset without truncating.
        self::$skipTruncateNext = true;
    }

    /**
     * One full race iteration: 3 workers released on the same epoch.
     * Retries the whole iteration on MySQL deadlock (SQLSTATE 40001 / driver 1213).
     *
     * @param  list<string>  $scanNeedles
     * @return array<string, mixed> the create_booking worker result
     */
    private function runOneRaceIteration(int $iteration, string $url, string $startAt, array $scanNeedles): array
    {
        $attempt = 0;

        while (true) {
            $attempt++;
            $epoch = microtime(true) + 1.5;

            $createPlan = [
                'action' => 'create_booking',
                'epoch' => $epoch,
                'start_at' => $startAt,
                'customer_name' => self::RACER_NAME,
                'customer_phone' => self::RACER_PHONE,
                'duration_minutes' => 60,
            ];
            $fetchPlan = ['action' => 'fetch_book_page', 'epoch' => $epoch, 'url' => $url];

            [$c1, $r1] = $this->spawnAndCollect($createPlan);
            [$c2, $r2] = $this->spawnAndCollect($fetchPlan);
            [$c3, $r3] = $this->spawnAndCollect($fetchPlan);

            // Deadlock? → retry this iteration from scratch.
            if (($r1['ok'] ?? false) === false) {
                $sqlstate = (string) ($r1['sqlstate'] ?? '');
                $driverCode = (int) ($r1['driver_code'] ?? 0);
                if ($sqlstate === '40001' || $driverCode === 1213) {
                    fwrite(STDERR, "\n[P2] iteration {$iteration} attempt {$attempt}: deadlock ({$sqlstate}/{$driverCode}), retrying.\n");
                    if ($attempt > self::MAX_DEADLOCK_RETRIES) {
                        $this->fail("Iteration {$iteration}: create_booking kept deadlocking after ".self::MAX_DEADLOCK_RETRIES.' retries: '
                            .(string) ($r1['error'] ?? '?').' — '.(string) ($r1['exception'] ?? '?'));
                    }

                    continue;
                }

                $this->fail("Iteration {$iteration} create_booking worker failed: "
                    .(string) ($r1['error'] ?? '?').' — '.(string) ($r1['exception'] ?? '?'));
            }

            $this->assertSame(0, $c1, 'create_booking worker exit code');
            $this->assertSame(0, $c2, 'fetch_book_page worker #2 exit code');
            $this->assertSame(0, $c3, 'fetch_book_page worker #3 exit code');

            $token = (string) $r1['public_token'];
            $scanNeedles = array_merge($scanNeedles, [$token]);
            $scanNeedles[] = 'qr://'.$token; // defensive: token render forms

            foreach (['#2' => $r2, '#3' => $r3] as $which => $fetch) {
                $this->assertSame(200, (int) ($fetch['http_code'] ?? 0), "fetcher {$which} HTTP status — server must serve /book on the QA DB.");

                $html = (string) ($fetch['html'] ?? '');
                $this->assertNotSame('', $html, "fetcher {$which} got an empty page.");
                $this->assertStringContainsString(
                    QaSupport::MARKER,
                    $html,
                    "fetcher {$which} page must be served from the QA DB (isolation marker missing)."
                );

                $this->assertPageHasNoPii($which, $fetch['snapshots'] ?? [], $html, $scanNeedles, $iteration);
            }

            return $r1;
        }
    }

    /**
     * Core PII assertions for one fetcher: every parsed wire:snapshot object
     * AND the full raw HTML must be free of the racer's PII and token.
     *
     * @param  array<int, mixed>  $snapshots
     * @param  list<string>  $needles
     */
    private function assertPageHasNoPii(string $which, array $snapshots, string $html, array $needles, int $iteration): void
    {
        $this->assertNotEmpty($snapshots, "fetcher {$which} iteration {$iteration}: page must contain wire:snapshot payload(s).");

        $bookSeen = false;

        foreach ($snapshots as $index => $snapshot) {
            $this->assertArrayNotHasKey('__unparseable', $snapshot, "fetcher {$which} snapshot #{$index} did not JSON-decode.");
            $haystack = QaSupport::serializeDeep($snapshot);

            foreach ($needles as $needle) {
                if ($needle === '') {
                    continue;
                }

                $this->assertStringNotContainsString(
                    $needle,
                    $haystack,
                    "fetcher {$which} iteration {$iteration}: PII substring '{$needle}' leaked into wire:snapshot #{$index} (see app/Livewire/Customer/Book.php public props / resources/views/livewire/customer/book.blade.php)."
                );
            }

            $memoName = (string) ($snapshot['memo']['name'] ?? '');
            if (str_contains($memoName, 'customer.book')) {
                $bookSeen = true;

                // (d) occupancy board shape: only court / occupied / minutes_left allowed.
                foreach (QaSupport::findOccupancyArrays($snapshot) as $i => $occ) {
                    $this->assertEmpty(
                        array_diff(array_keys($occ), ['court', 'occupied', 'minutes_left']),
                        "fetcher {$which} iteration {$iteration}: occupancy entry #{$i} exposes unexpected keys: "
                        .implode(',', array_keys($occ)).' — expected only court/occupied/minutes_left (Book.php:586-602).'
                    );
                }

                // (e) no booking token may ride along in the snapshot.
                foreach (QaSupport::findTokenValues($snapshot) as $i => $tokenValue) {
                    $this->assertNotSame(
                        (string) $needles[count($needles) - 1],
                        $tokenValue,
                        "fetcher {$which} iteration {$iteration}: Book component snapshot carries a booking token (index {$i})."
                    );
                }
            }
        }

        $this->assertTrue($bookSeen, "fetcher {$which} iteration {$iteration}: Book component snapshot not found in page.");

        // Full raw HTML scan (not just snapshots).
        foreach ($needles as $needle) {
            if ($needle === '') {
                continue;
            }

            $this->assertStringNotContainsString(
                $needle,
                $html,
                "fetcher {$which} iteration {$iteration}: PII substring '{$needle}' appears in the raw /book HTML."
            );
        }

        // The dead groupLabel() path (Book.php:774-789) must never render names.
        $this->assertStringNotContainsString('Group Bee', $html);
        $this->assertStringNotContainsString('Group Bee R.', $html);
    }

    /** @return array{0: int, 1: array<string, mixed>} */
    private function spawnAndCollect(array $plan): array
    {
        [$exitCode, $lastLine, $stdout] = QaSupport::runWorker($plan);
        $decoded = QaSupport::decodeWorkerJson($lastLine);

        if ($decoded === []) {
            $this->fail('Worker returned no JSON line. stdout was: '.$stdout);
        }

        return [$exitCode, $decoded];
    }

    // -------------------------------------------------------------------------
    // P4 — cross-cutting integrity sweep (runs on the P2 dataset)
    // -------------------------------------------------------------------------

    /**
     * @depends test_p2_wire_snapshot_pii_scan_across_three_parallel_create_vs_fetch_races
     */
    public function test_p4_integrity_sweep_after_parallel_races(): void
    {
        // Guard against a vacuous pass: P2 must have committed its races.
        $this->assertSame(
            self::RACE_ITERATIONS,
            self::$p2CommittedBookings,
            'P4 requires the P2 race run to have committed '.self::RACE_ITERATIONS.' bookings first.'
        );

        // (1) Zero duplicate (court_id, slot_start) rows in booking_slots.
        $dupes = DB::table('booking_slots')
            ->selectRaw('court_id, slot_start, COUNT(*) AS c')
            ->groupBy('court_id', 'slot_start')
            ->havingRaw('COUNT(*) > 1')
            ->get();
        $this->assertCount(0, $dupes, 'Duplicate (court_id, slot_start) rows found: '.$dupes->toJson());

        // (2) Every holdsSlots() booking has at least one booking_slot.
        $slotless = Booking::query()
            ->whereIn('status', [
                BookingStatus::PendingPayment,
                BookingStatus::PendingVerification,
                BookingStatus::Confirmed,
                BookingStatus::CheckedIn,
            ])
            ->whereDoesntHave('slots')
            ->get(['id', 'status']);
        $this->assertCount(0, $slotless, 'holdsSlots() bookings without slots: '.$slotless->toJson());

        // (3) Zero orphan booking_slots whose booking no longer holds slots.
        $orphans = BookingSlot::query()
            ->whereHas('booking', fn ($q) => $q->whereNotIn('status', [
                BookingStatus::PendingPayment,
                BookingStatus::PendingVerification,
                BookingStatus::Confirmed,
                BookingStatus::CheckedIn,
            ]))
            ->get(['id', 'booking_id']);
        $this->assertCount(0, $orphans, 'Orphan booking_slots (booking does not holdSlots): '.$orphans->toJson());

        // (4) Audit rows for booking.created == committed bookings from the run.
        $auditCreated = AuditLog::query()
            ->where('action', 'booking.created')
            ->where('subject_type', Booking::class)
            ->count();

        $this->assertSame(
            self::$p2CommittedBookings,
            $auditCreated,
            "AuditLog booking.created rows ({$auditCreated}) must equal committed bookings created during the run (".self::$p2CommittedBookings.').'
        );
        $this->assertSame(
            self::$p2CommittedBookings,
            Booking::query()->count(),
            'Total bookings on the fresh QA DB must equal the committed count from the run.'
        );

        // Each committed booking carries the racer identity exactly once.
        foreach (self::$p2CommittedTokens as $token) {
            $booking = Booking::query()->where('public_token', $token)->first();
            $this->assertNotNull($booking, "Committed booking with token {$token} vanished.");
            $this->assertSame(self::RACER_NAME, $booking->customer_name);
            $this->assertSame('+639181234567', $booking->customer_phone);
        }

        fwrite(STDERR, "\n[P4] bookings=".Booking::query()->count()
            .' slots='.BookingSlot::query()->count()
            .' audit_created='.$auditCreated."\n");
    }
}
