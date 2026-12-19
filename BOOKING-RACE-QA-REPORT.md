# Booking Race Concurrency QA Report — Pikolbol

> Role-scoped multi-agent stress test executed 2026-12-19 against `BOOKING-RACE-AUDIT.md`.
> Four QA agents (Customer-A, Customer-B, Staff-Desk, Auditor) ran **real multi-process parallel harnesses**
> (PHPUnit + `proc_open` PHP workers + MySQL row-lock barriers + real HTTP curl barriers) on four isolated
> MySQL databases. Zero application code was modified by this QA campaign.
>
> **Verdict: 21/22 scenarios PASS.** All 12 audited gaps (1A, 1B, 1C, 2A, 2C, 3A, 3B, 4A, 4B, 4C, 5B, 6A)
> **hold under genuine parallel load**. One **new defect outside the audited checklist** was proven (R6, §3).

---

## 1. Harness architecture (proof of real concurrency)

- **True multi-process:** each race spawns 2–8 independent `php Worker.php '<plan>'` OS processes via
  `proc_open`. Every worker bootstraps the full Laravel app with its **own MySQL connection** to its
  role's QA database — real `SELECT ... FOR UPDATE` row locks, real `UNIQUE(court_id, slot_start)`
  dupe-key collisions, real 201/409/422 HTTP responses.
- **Epoch barrier:** all workers busy-wait until a shared absolute `microtime` epoch, then fire.
  Asserted worker-start spread every batch: **13–68 ms** (contract < 100 ms). Customer-A used a 0.9 s
  offset because worker bootstrap ≈ 0.6 s; the absolute-time barrier itself keeps spread < 100 ms.
- **No wrapping transactions:** parents skip `RefreshDatabase`/`DatabaseTransactions` so child processes
  see committed fixtures. Per class: `migrate:fresh --force` once (static guard) against the role's QA DB
  only, then per-iteration `TRUNCATE` (FK checks off/on) + factory reseed of committed rows.
- **Isolation:** one database + one `phpunit-qa.xml` + one file directory per agent; fail-fast guards
  prevent the suites from ever touching the main `pikolbol` DB.
- **Flake discipline:** every race repeated ≥ 3 iterations; MySQL 40001/1213/1205 deadlock → retry
  iteration (max 2), assertion failures never retried; every reported result was reproduced across
  **3–5 consecutive full-suite green runs** per agent.
- **Deterministic clock:** `Carbon::setTestNow('2026-01-12 00:00:00 UTC')` propagated to workers via the
  plan JSON; operating hours 06:00–22:00 daily; Settings seeded per existing test conventions.
- **HTTP surfaces:** real `php artisan serve` instances on ports 8801/8802/8804 with
  `DB_DATABASE=pikolbol_qa_*` env override (real env beats `.env`; verified via a seeded isolation
  marker). Windows note: the built-in server is single-threaded, so Customer-A ran **two independent
  serve processes** for true concurrent request handling.

Agent sessions: Customer-A `ses_d7365eb70ffeaHiXXqW7PFNaJe` · Customer-B `ses_d7365eb70ffdkFktgRh9B9FOI7`
· Staff-Desk `ses_d7365eb6dffd9o65oFUihX2nVu` · Auditor `ses_d7365eb67ffeUdmtv9q0XUVIMj`.

---

## 2. Consolidated scenario matrix

### 2.1 Customer-A — DB `pikolbol_qa_a` — 8/8 PASS (4 green runs, 27 race iterations, 541–543 assertions/run)

| Scenario | GAPs | Result | Exception / HTTP evidence | DB rows (bookings / slots / audit) | Iters |
|---|---|---|---|---|---|
| S1a Same-slot hold race (2 workers) | 1B/1C | PASS | Loser `SlotConflictException` — "Requested court slots are already occupied" (asserted free of SQLSTATE/Duplicate/Integrity/unique tokens); winner `PendingPayment` | 1 / 2 / 1 `booking.created`; dupes 0; orphans 0; loser mail 0 | 3 |
| S1b Cap race, 2 parallel (cap=2, 1 pre-existing) | 1B | PASS | Loser `BookingRuleException` — "You already have 2 unpaid court holds in progress. Complete payment or cancel one in Find My Booking before holding another slot." | PendingPayment for user = 2 exact | 3 |
| S1b Cap race, 3 parallel | 1B | PASS | Exactly 1 success, 2 × same friendly message | PendingPayment = 2 | 3 |
| S1c Real HTTP curl barrier `POST /api/v1/holds` | 1C | PASS | Codes exactly **{201, 409}**; 409 body `{"message":"That slot was just taken. Please pick another time.","nearest_times":[…]}` non-empty; changed-filter → 409; `preference=banana` → 422; **0×5xx across 12 requests** | 1 / 2 / 0 dupes | 3 |
| S1d Auto-assign exhaustion (6 parallel + 2 extras) | 2A | PASS | All 6 succeed on 6 distinct courts (**take(5) cap proven removed**, `BookingService.php:347` iterates all candidates); extras → `SlotConflictException` "No available courts for the requested time" | 6 / 12 / 0 dupes | 3 |
| S1e Cleanup-buffer race (buffer=2) + positive control | 2C | PASS | Both racers at 03:00 → `SlotConflictException` "Requested court slots conflict with cleanup buffer" (court row locked in-txn, `BookingService.php:368-385`); buffer-overlap verification query = 0 rows; control (buffer=0) hold succeeds | 1/2 → 2/4 | 3 |
| S3a v1 Double parallel extend into taken slot | 3A | PASS | Both `SlotConflictException`; `end_at`/`total_centavos` byte-identical after; slots still 2; `booking.extended` audit = 0 | 2 / 4 | 3 |
| S3a v2 extend vs concurrent create race | 3A | PASS | Exactly one winner, both orders safe: B wins → A unchanged (`end_at=05:00`); A wins → `end_at=05:30`, slots 3, audit 1, B got `SlotConflictException`. Invariant `A.end_at==05:00 ⇔ B succeeded` held; 0 overlaps, 0 orphans | — | 3 |
| S3b `extension_allowed=false` | 3B | PASS | Player → `BookingRuleException` "Court extensions are currently disabled." Staff without `overrideMax` (only production caller, `app/Livewire/FrontDesk/Calendar.php:232`) blocked by same setting; with `overrideMax=true` service-level escape hatch extends into free window (+15000¢, audit 1) | Booking unchanged after rejections | 1 |
| S3c extend vs cancel race | 3A | PASS | Terminal state consistent every iteration: `Cancelled` + 0 slots + total unchanged XOR pre+15000; `booking.cancelled`=1; `booking.extended`=1 iff total grew; cancel-win → extend threw `BookingRuleException` "Booking does not hold slots"; no stale apply, no partial state | — | 3 |

### 2.2 Customer-B — DB `pikolbol_qa_b` — 5/6 PASS (5 suite passes; barrier ≤ 68.3 ms; 0 deadlocks)

| Scenario | GAPs | Result | Exception / evidence | Iters |
|---|---|---|---|---|
| R1 High contention: 8 holds / 2 courts | 1C/2A | PASS | Exactly 2 win (distinct courts), 6 × `SlotConflictException` (friendly, no raw SQL) | 1 (×5 suites) |
| R2 Per-user cap 3-way race | 1B | PASS | 2 × `BookingRuleException` "…unpaid court holds…"; final PendingPayment = 2 | 1 (×5) |
| R3 Rental last-unit race (`stock_total=1`) | 5B | PASS | Loser `RentalRuleException` — "Only 0 Last Paddle left for the selected window."; `booking_rentals`=1; total +price exactly once | 1 (×5) |
| R4 `attachLateAddon()` vs concurrent `extend(30)` | 5B | PASS | `due_at ∈ {03:00, 03:30}` — observed `03:30` (extend won lock; addon priced from **locked** end); exact ints: price `ceil(40/30)=2 blocks × 2500 = 5000¢`; total `30000 + 15000 + 5000 = 50000¢`; `end_at=03:30` — **GAP 5B fix verified under load** | 1 (×5) |
| R5 `balanceDueCentavos()` exactness | 5B | PASS | `verifiedPaidCentavos()==10000`, `balanceDueCentavos()==total−10000` exact, zero drift | 1 (×5) |
| R6 Expired-hold late add-on | **NEW** | **FAIL — APP DEFECT (proven)** | Ended-booking probe correctly throws; expired-hold probe **succeeds**: `booking_rentals`=1, total 60000→65000¢, status still `pending_payment` | 1 (×6 total, identical every run → deterministic) |

### 2.3 Staff-Desk — DB `pikolbol_qa_staff` — 9/9 PASS (3 green runs; worker spread ~13 ms)

| Scenario | GAPs | Result | Outcome observed |
|---|---|---|---|
| L1 cancel vs checkIn | 4A/4C | PASS | Exactly one transition per iteration (both legal branches covered across runs): `Cancelled` ⇒ 0 slots / `CheckedIn` ⇒ 2; loser throws `BookingRuleException` ("must be confirmed to check in" / "does not hold slots"); winner-only audit rows; 0 orphans |
| L2 markNoShow vs checkIn | 4B/4C | PASS | Exactly one winner always (markNoShow requires strict `Confirmed`); `booking.no_show XOR booking.checked_in = 1`; never NoShow+slots>0, never CheckedIn+slots=0 |
| L3 expireHold vs extend | 4C/3A | PASS | Branch A observed: `Expired` + 0 slots, extend threw "Booking does not hold slots", audit expired=1/extended=0. Branch B verified possible and recorded (extend commits, then expireHold still expires — consistent terminal state). Branch C asserted when it occurs |
| L4 expireHold vs checkIn (expiring hold) | 4C | PASS | checkIn always rejected: `BookingRuleException` "Booking must be confirmed to check in"; final `Expired`+0 slots or `PendingPayment`+2; never `CheckedIn`; 0 orphans |
| L5 GAP 1A rollback mail under parallel load | 1A | PASS | **afterCommit proven:** rolled-back hold's fake mail queue = **empty**; clean hold queues exactly 1 `BookingNotificationMail`; total mailables across workers == committed bookings (1) |
| L6 Auto-assign exhaustion (7 parallel + 1) | 2A | PASS | All 7 staff holds commit on **7 distinct courts** (14 slots, 0 duplicate pairs) → `take(5)` cap removed; 8th → `SlotConflictException` "No available courts for the requested time"; bookings stay 7 |
| L7 Buffer-lock race staff-side (buffer=2) + control | 2C | PASS | Both adjacent 03:00 holds → `SlotConflictException` containing "cleanup buffer" (court row lock serializes, `BookingService.php:369`); overlap verification query = 1 row (seed only); control (buffer=0) succeeds, slots 2→4 |
| L8 Same-slot Online holds / orphan sweep | 1C | PASS | Exactly 1 commits; loser `SlotConflictException` (never `QueryException`, never 500-shaped); orphan checks both directions + `holdsSlots()` ownership = 0 |

### 2.4 Auditor — DB `pikolbol_qa_audit` — 4/4 PASS (3 consecutive runs × 184 assertions)

| Scenario | GAPs | Result | Evidence |
|---|---|---|---|
| P1 Poll removes selected slot while confirm sheet open | 6A | PASS | Drove real flow (`selectTime` → `openConfirmSheet`), stole the slot via 2 real `createBooking()` calls, then `call('$refresh')` (the `wire:poll.30s` path). Asserted **exact copy** `'That time is no longer available — pick a nearby time below.'` (`app/Livewire/Customer/Book.php:665`, rendered at `resources/views/livewire/customer/book.blade.php:457`); sheet stays open (`role="dialog"`); submit button disabled (blade:615 compiles to bare `disabled`) with label swap to **"Pick an available time above"** (blade:620-621); `$nearestAlternatives` populated with real service shape (`start_at, start_at_manila, end_at_manila, label, price_centavos, available_courts_count`) and rendered chips carry `pickNearestAlternative` wire actions (blade:471) |
| P2 Public `wire:snapshot` PII scan (real 3-process race ×9) | 6A | PASS | 3 workers/iteration (`create_booking` + 2× `fetch_book_page`) on real `php artisan serve :8804` bound to `pikolbol_qa_audit` (isolation proven via seeded marker `QA-AUDIT-MARKER-8804`). For **every** snapshot from both fetchers × 3 iterations + full raw HTML: `'Bee Racer'`, `'09181234567'`, `'639181234567'`, email, and B's ULID token — **zero occurrences**; occupancy array never serializes (render view-data only, `Book.php:586-602`); no booking `token` keys in snapshots; dead `groupLabel()` output absent |
| P3 Cross-customer isolation via public API | — | PASS | `GET /api/v1/bookings/{B.token}` → 200 with B's own data only; raw body contains none of rival `Carla Cruz` / `09187776666` / `639187776666` / rival email / rival token (`CustomerBookingController.php:27-41` capability model intact) |
| P4 Cross-cutting integrity sweep | all | PASS | After 3 race iterations: bookings=3, booking_slots=6, `booking.created` audit=3; zero duplicate `(court_id, slot_start)` rows; zero `holdsSlots()` bookings without a slot; zero orphan slots on non-holdsSlots bookings; audit count == commits (vacuous-pass guard included) |

---

## 3. Failing file:line

| # | Severity | Location | Defect | Evidence |
|---|---|---|---|---|
| 1 | **Medium** (proven, deterministic ×6) | `app/Services/RentalService.php:171-173` — `attachLateAddon()` gate checks only `$lockedBooking->status->holdsSlots()` and never checks the hold window (`Booking::isHoldActive()` / `hold_expires_at`); same gate shape in `attachToBooking()` at `app/Services/RentalService.php:111-113` | **NEW GAP 5C (proposed):** gear can be added to a `PendingPayment` booking whose `hold_expires_at` already lapsed (pre-sweep by `ExpirePendingHoldsJob`) — booking `total_centavos` silently inflated (+5000¢ in the probe) | Failing assert: `tests/Concurrency/CustomerB/RentalStockRaceTest.php:446` — "attachLateAddon must reject a PendingPayment booking whose hold_expires_at is in the past, but it succeeded" (full worker envelopes + row snapshots embedded in the failure message). Repro: `--filter test_r6` |

### Advisory findings (not defects — product decisions)

| # | Location | Behavior | Risk |
|---|---|---|---|
| A1 | `app/Services/BookingService.php:641` | `cancel()` accepts `CheckedIn` via `holdsSlots()` — a checked-in booking can be cancelled afterwards | Terminal state internally consistent in every interleaving; confirm this is intended front-desk policy |
| A2 | `app/Services/BookingService.php:726-753` | `expireHold()` has no `hold_expires_at` guard — safe only because `ExpirePendingHoldsJob` pre-filters by time; a direct concurrent call after a winning `extend()` expires the freshly extended hold | No invariant broken in testing; document or harden if `expireHold()` is ever called outside the job |

---

## 4. Minimal reproducible commands (repo root, PowerShell)

```powershell
# Full suites (self-bootstrapping: own phpunit-qa.xml, own MySQL QA DB, own artisan-serve lifecycle)
php vendor/phpunit/phpunit/phpunit -c tests/Concurrency/CustomerA/phpunit-qa.xml tests/Concurrency/CustomerA
php vendor/phpunit/phpunit/phpunit -c tests/Concurrency/CustomerB/phpunit-qa.xml tests/Concurrency/CustomerB
php vendor/phpunit/phpunit/phpunit -c tests/Concurrency/StaffDesk/phpunit-qa.xml tests/Concurrency/StaffDesk
php vendor/phpunit/phpunit/phpunit -c tests/Concurrency/Auditor/phpunit-qa.xml  tests/Concurrency/Auditor

# Isolate the one failing scenario (R6):
php vendor/phpunit/phpunit/phpunit -c tests/Concurrency/CustomerB/phpunit-qa.xml tests/Concurrency/CustomerB --filter test_r6
```

Databases used (pre-created): `pikolbol_qa_a`, `pikolbol_qa_b`, `pikolbol_qa_staff`, `pikolbol_qa_audit`
on `127.0.0.1:3306`. Ports 8801/8802/8804 are spawned and torn down by the suites themselves and were
verified free after runs. Suites are triple-guarded against ever running against the main `pikolbol` DB.

---

## 5. Files created by the QA campaign (all under `tests/Concurrency/`)

| Agent | Files |
|---|---|
| Customer-A | `phpunit-qa.xml`, `Worker.php`, `QaRaceTestCase.php`, `DeadlockDetected.php`, `HoldRaceTest.php`, `ExtendRaceTest.php`, `HttpHoldRaceTest.php` + runtime artifacts (`qa-race-iterations.log`, `server-8801.log`, `server-8802.log`, `.phpunit-qa-result-cache/`) |
| Customer-B | `phpunit-qa.xml`, `Worker.php`, `Harness.php`, `RaceHelpers.php`, `ContentionRaceTest.php`, `RentalStockRaceTest.php` + `.phpunit-cache/` |
| Staff-Desk | `phpunit-qa.xml`, `Worker.php`, `ConcurrencyBaseTest.php`, `RaceHarnessExceptions.php`, `LifecycleRaceTest.php`, `AutoAssignBufferRaceTest.php`, `results/run-summary.json` |
| Auditor | `phpunit-qa.xml`, `Worker.php`, `QaSupport.php`, `PollRecoveryTest.php`, `PrivacyRaceTest.php` + run artifacts (`serve-artisan-*.log`, `worker-stderr.log`) |

Known harness-only side effects (cosmetic, no logic): first-run `vendor/bin/pint --dirty` applied style
fixers to some sibling agents' test files; later Pint runs were scoped per directory. Nothing under
`app/`, `routes/`, `database/migrations/`, or `phpunit.xml` was changed by this campaign.

---

## 6. Verdict recap

- **GAP 1A** (afterCommit notifier) — proven under parallel rollback (L5).
- **GAP 1B** (locked per-user hold cap) — proven under 2-way and 3-way races (S1b, R2).
- **GAP 1C** (narrow duplicate-key classification) — proven: losers always get friendly
  `SlotConflictException`, never raw `QueryException`/500 (S1a, S1c, R1, L8).
- **GAP 2A** (no `take(5)` retry cap) — proven with 6-way and 7-way auto-assign saturation (S1d, L6).
- **GAP 2C** (buffer-window court lock) — proven with parallel adjacent holds, buffer>0 (S1e, L7).
- **GAP 3A** (locked extend with re-read) — proven across extend-vs-extend, extend-vs-create,
  extend-vs-cancel races; totals byte-identical on failure (S3a, S3c).
- **GAP 3B** (`extension_allowed` enforced) — proven (S3b).
- **GAP 4A/4B/4C** (locked cancel / markNoShow / checkIn) — proven across L1–L4; orphans zero everywhere.
- **GAP 5B** (locked-booking timestamps in `attachLateAddon()`) — proven with exact centavo math (R4, R5).
- **GAP 6A** (poll recovery + privacy) — proven: friendly copy, disabled submit, populated
  `nearestAlternatives`, zero PII in `wire:snapshot` (P1, P2).
- **NEW GAP 5C** — expired-hold late add-on accepted (see §3). Recommended fix: add a
  `hold_expires_at` lapsed-check alongside the `holdsSlots()` gate in both `attachLateAddon()`
  (`RentalService.php:171-173`) and `attachToBooking()` (`:111-113`).
