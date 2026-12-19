# Booking Race & Concurrency Audit — Pikolbol

> Read-only audit generated 2026-12-19. Zero application code was modified during this audit.
> Use this file as a checklist so AI agents can jump directly to each exact `file:line` and implement/verify fixes cleanly.

---

## Quick Fix Priority Checklist

- [x] **GAP 1A (High):** Move `notifier()->bookingCreated($created)` to `DB::afterCommit(...)` in `app/Services/BookingService.php:405`.
- [x] **GAP 1B (High):** Move `max_active_bookings_per_player` check inside `DB::transaction()` with `User::lockForUpdate()` in `app/Services/BookingService.php:337-350`.
- [x] **GAP 1C (Medium):** Narrow `QueryException` classification to exact duplicate-key codes (`errorInfo[1] === 1062` MySQL, `19` SQLite, `23505` Postgres) in `app/Services/BookingService.php:124-133`.
- [x] **GAP 2A (Medium):** Remove `->take(5)` retry cap in `app/Services/BookingService.php:360` so auto-assignment tries all free candidates.
- [x] **GAP 2C (Medium):** When `buffer_minutes > 0`, lock candidate `Court` row (`lockForUpdate()`) inside `DB::transaction()` before checking buffer overlap (`app/Services/BookingService.php:197-209`).
- [x] **GAP 3A (High):** Wrap `BookingService::extend()` in `DB::transaction()` with `Booking::lockForUpdate()` and re-read status/timestamps inside the lock (`app/Services/BookingService.php:434-494`).
- [x] **GAP 3B (Medium):** Enforce `extension_allowed` setting inside `BookingService::extend()` (`app/Services/BookingService.php:448-457`).
- [x] **GAP 4A (Medium):** Add `Booking::lockForUpdate()` + status re-check inside `BookingService::cancel()` transaction (`app/Services/BookingService.php:606-625`).
- [x] **GAP 4B (High):** Wrap `BookingService::markNoShow()` in `DB::transaction()` with `Booking::lockForUpdate()` (`app/Services/BookingService.php:667-684`).
- [x] **GAP 4C (Medium):** Wrap `BookingService::checkIn()` in `DB::transaction()` with `Booking::lockForUpdate()` (`app/Services/BookingService.php:419-432`).
- [x] **GAP 5B (Medium):** Compute `$chargeStartUtc` / `$bookingEndUtc` from `$lockedBooking` **after** `lockForUpdate()` in `RentalService::attachLateAddon()` (`app/Services/RentalService.php:177-209`).
- [x] **GAP 6A (Low):** In `Book::render()` (`app/Livewire/Customer/Book.php:651-657`), when `$showConfirmSheet && $selectedSlot === null && $conflictError === ''`, show a friendly conflict message + populate `$nearestAlternatives` instead of rendering `—`.
- [ ] **GAP 2B (Phase 2 — Optional):** Add `court_conflicts` pivot table if shared/overlapping physical courts are introduced.

---

## 1. Hold Creation (`BookingService` + `/book`)

### What already works
- **DB guard:** `database/migrations/2026_12_07_000002_create_booking_slots_table.php:18` defines `$table->unique(['court_id', 'slot_start'])`.
- **Transaction:** `app/Services/BookingService.php:370-403` wraps `Booking::create()`, `reserveSlots()`, and `audit->log()` inside one `DB::transaction()`.
- **Conflict mapping:** `app/Services/BookingService.php:124-133` catches `QueryException` and throws `SlotConflictException` (never a raw 500).
- **Chip tap safety:** `app/Livewire/Customer/Book.php:295-303` (`selectTime()`) mutates Livewire state only — zero DB/cache lock mutation.

### Confirmed gaps
1. **GAP 1A — Premature notification on rollback** (`app/Livewire/Customer/Book.php:493-528`, `app/Services/BookingService.php:405`):
   - `Book::holdCourt()` wraps `createBooking()` and `attachToBooking()` in an outer `DB::transaction()`.
   - `createBooking()` calls `$this->notifier()->bookingCreated($created)` before the outer transaction commits.
   - If rental attachment throws `RentalRuleException`, the booking rolls back after the notification already fired.
   - **Fix:** Wrap notifier call in `DB::afterCommit(fn () => $this->notifier()->bookingCreated($created))`.
2. **GAP 1B — Unlocked active-hold cap** (`app/Services/BookingService.php:337-350`):
   - Counts `PendingPayment` holds outside `DB::transaction()` with no lock on the `User` row.
   - Two parallel requests can both pass when count is `max - 1`.
   - **Fix:** Lock `User::query()->lockForUpdate()->find($userId)` inside `DB::transaction()` before counting.
3. **GAP 1C — Broad SQLSTATE `23000` match** (`app/Services/BookingService.php:126-129`):
   - SQLSTATE `23000` covers FK and NOT NULL violations on MySQL, not only duplicate keys.
   - **Fix:** Check `((int) ($e->errorInfo[1] ?? 0) === 1062)` for MySQL alongside SQLite `19` / Postgres `23505` + unique/duplicate message check.

---

## 2. Auto-Assignment & Overlapping Courts

### Confirmed gaps
1. **GAP 2A — Unlocked candidate lookup & `take(5)` retry cap** (`app/Services/BookingService.php:140-223`, `360-414`):
   - `findAvailableCourts()` reads availability outside the transaction.
   - Loop retries only `$candidateCourts->take(5)`; if 5 courts collide concurrently, a valid 6th+ free court is skipped.
   - **Fix:** Iterate all `$candidateCourts` (or remove arbitrary `take(5)` cap).
2. **GAP 2B — No shared/overlapping court schema** (`database/migrations/`, `app/Models/Court.php`):
   - Spec §14 item 8 (`conflicts_with`) is not implemented yet. Only single-court `UNIQUE(court_id, slot_start)` exists.
   - **Fix (only if venue has shared spaces):** Add `court_conflicts(court_id, conflicts_with_court_id)` and insert/delete mirrored `booking_slots` in the same transaction.
3. **GAP 2C — Buffer window unlocked** (`app/Services/BookingService.php:197-209`):
   - When `buffer_minutes > 0`, overlap check runs outside the transaction and `reserveSlots()` only inserts the booking's own slots.
   - **Fix:** Lock candidate `Court` row (`Court::query()->lockForUpdate()->find($court->id)`) inside `DB::transaction()` and re-run the buffer overlap query before `reserveSlots()`.

---

## 3. Mid-Booking Extension Race

### Confirmed gaps
1. **GAP 3A — Missing `lockForUpdate()` & stale reads** (`app/Services/BookingService.php:434-494`):
   - Reads `$booking->status`, `$booking->start_at`, `$booking->end_at`, and calculates duration/quote before `DB::transaction()`.
   - Parallel `extend()` calls or races with `cancel()` / `expireHold()` / `markNoShow()` can over-extend past `max_booking_minutes`, extend a cancelled booking, or apply a stale `total_centavos +=`.
   - **Fix:** Lock `$locked = Booking::query()->lockForUpdate()->findOrFail($booking->id)` inside `DB::transaction()` first, then validate status, duration, window, quote, insert slots, and update.
2. **GAP 3B — `extension_allowed` ignored** (`app/Services/BookingService.php:448-457`):
   - Only `max_booking_minutes` is checked; `extension_allowed` setting is never enforced.
   - **Fix:** Check `$this->settings->getBool('extension_allowed', true)` (unless `$overrideMax` is true).

---

## 4. Hold Expiry, Cancellation & No-Show Release

### What already works
- `expireHold()` (`app/Services/BookingService.php:686-713`): uses `DB::transaction()` + `where('status', PendingPayment)->lockForUpdate()`, updates status, deletes `booking_slots`, and audits atomically.

### Confirmed gaps
1. **GAP 4A — `cancel()` lacks `lockForUpdate()`** (`app/Services/BookingService.php:606-625`):
   - Uses a transaction and deletes `booking_slots`, but does not lock/re-check `$booking->status->holdsSlots()` inside the transaction.
2. **GAP 4B — `markNoShow()` is non-transactional and unlocked** (`app/Services/BookingService.php:667-684`):
   - Status update, `slots()->delete()`, and audit run as separate queries with no transaction or lock.
   - Can leave a `NoShow` booking holding slots on failure, or overwrite a concurrent `CheckedIn` booking and wipe its slots mid-play.
3. **GAP 4C — `checkIn()` lacks transaction and lock** (`app/Services/BookingService.php:419-432`):
   - Checks `$booking->status !== Confirmed` without `lockForUpdate()`.

---

## 5. Rental Stock & Late Add-Ons

### What already works
- `attachToBooking()` (`app/Services/RentalService.php:107-146`), `attachLateAddon()` (`177-221`), and `createWalkInRental()` (`259-289`) all lock `RentalItem::lockForUpdate()` (and `Booking::lockForUpdate()`) inside `DB::transaction()`.
- `Booking::balanceDueCentavos()` (`app/Models/Booking.php:92-95`) computes balance from `total_centavos - verifiedPaidCentavos()`.
- `ManualPaymentGateway` (`app/Services/ManualPaymentGateway.php:337-344`) recalculates `paid_centavos` under `Booking::lockForUpdate()`.

### Confirmed gap
- **GAP 5B — Stale timestamps in `attachLateAddon()`** (`app/Services/RentalService.php:165-179`):
  - `$bookingStartUtc` and `$bookingEndUtc` are read before `Booking::lockForUpdate()`.
  - If the booking is concurrently `extend()`ed or `move()`d, `due_at` and price can use stale timestamps.
  - **Fix:** Compute `$chargeStartUtc` / `$bookingEndUtc` from `$lockedBooking` inside the transaction.

---

## 6. Frontend Recovery & Privacy

### What already works
- `wire:poll.30s` does not clear `$showConfirmSheet`, `$selectedStartAt`, or `$rentalQuantities` (`app/Livewire/Customer/Book.php:539-749`).
- On `SlotConflictException` (`app/Livewire/Customer/Book.php:531-533`), the confirm sheet stays open with `$conflictError` and `$nearestAlternatives`.
- **Zero PII leak in public `wire:snapshot`:** Public properties (`app/Livewire/Customer/Book.php:34-62`) hold only the current visitor's own inputs. Occupancy board (`app/Livewire/Customer/Book.php:586-602`) returns court name, occupied boolean, and rounded `minutes_left` only.

### Confirmed gap
- **GAP 6A — Poll removes selected slot silently** (`app/Livewire/Customer/Book.php:651-657`, `resources/views/livewire/customer/book.blade.php:489`):
  - If a slot disappears on poll refresh while the confirm sheet is open, `$selectedSlot` becomes `null` and the sheet shows `—` for court price while leaving `Hold my court` enabled.
  - **Fix:** When `$showConfirmSheet && $selectedSlot === null && $conflictError === ''`, set a friendly conflict message and populate `$nearestAlternatives`.

---

## Minimal PHPUnit Concurrency Test Plan

1. **Hold creation (`tests/Feature/BookingServiceTest.php` / `SpecAcceptanceMatrixTest.php`):**
   - Duplicate-key `SlotConflictException` leaves zero orphan `bookings` rows and emits no `bookingCreated` notification when rental attachment fails in `Book::holdCourt()`.
   - `max_active_bookings_per_player` blocks the `(N+1)`th hold under lock.
   - Auto-assignment succeeds when the first 5 candidate courts collide and court #6 is free.
2. **Extension race (`tests/Feature/BookingServiceTest.php`):**
   - User A holds `4:30–5:00`, User B holds `5:00–5:30` → User A `extend(30)` throws `SlotConflictException` with `end_at` and `total_centavos` unchanged.
   - `extension_allowed = false` rejects non-staff extension.
   - Stale `$booking` (concurrently cancelled before `extend()`) throws `BookingRuleException`.
3. **Lifecycle release race (`tests/Feature/BookingServiceTest.php` / `ReleaseNoShowsJobTest.php`):**
   - Stale `Confirmed` booking already checked in concurrently → `markNoShow()` rejects and preserves `booking_slots`.
   - `cancel()` and `expireHold()` delete `booking_slots` inside the same transaction.
4. **Rental stock & late add-ons (`tests/Feature/RentalServiceTest.php` / `LateGearAddonAndPrivacyTest.php`):**
   - Two overlapping requests for the last unit (`stock_total = 1`) → one succeeds, second throws `RentalRuleException`.
   - `attachLateAddon()` uses the freshly locked booking `end_at` after a concurrent `extend()`.
   - `balanceDueCentavos()` stays exact across partial verified payment → late rental add-on → refund.
5. **Frontend recovery & privacy (`tests/Feature/Customer/BookHomeTest.php`):**
   - Open sheet → slot disappears on poll → sheet stays open with friendly conflict notice + `$nearestAlternatives`.
   - Confirm no other customer's name/phone appears in public `wire:snapshot`.

---

## Key Files Reference

| File | Role |
|---|---|
| `app/Services/BookingService.php` | Core booking creation, auto-assign, extend, move, cancel, no-show, expireHold |
| `app/Services/RentalService.php` | Stock checks, `attachToBooking`, `attachLateAddon`, walk-in rentals |
| `app/Services/ManualPaymentGateway.php` | Payment submission, verification, refund, `recalculatePaidCentavos` |
| `app/Services/CustomerAvailabilityService.php` | Day availability, period grouping (`morning`/`afternoon`/`evening`), overlap queries |
| `app/Livewire/Customer/Book.php` | `/book` Livewire component, `holdCourt()`, `wire:poll.30s` render |
| `resources/views/livewire/customer/book.blade.php` | `/book` UI, confirm sheet, slot cards |
| `app/Models/Booking.php` | `verifiedPaidCentavos()`, `balanceDueCentavos()` |
| `database/migrations/2026_12_07_000002_create_booking_slots_table.php` | `UNIQUE(court_id, slot_start)` constraint |
