# Milestone 9 — Open Play Sessions & Email Reminders (`PLAN.md`)

## Scope (`spec.md` §7.4, §9.1, §9.2, §10; `progress.md` M9)
Implement Open Play sessions (slot blocking, capacity, skill range, staff roster & attendance, player board Join/Leave) and the `Notifier` interface with queued email notifications and automated pre-start / hold-expiry reminders.

## Tasks

### T1 — Open Play Schema, Models & Domain Service (TDD)
- Migration `2026_12_07_000008_create_open_play_tables.php`:
  - `open_play_sessions`: `title`, `court_id`, `booking_id` (foreignId to blocking `bookings`), `start_at`, `end_at`, `max_players`, `min_skill` nullable decimal(3,1), `max_skill` nullable decimal(3,1), `price_per_player_centavos`, `status` (`scheduled|cancelled|completed`), `notes`, `timestamps`.
  - `open_play_signups`: `session_id`, `user_id`, `status` (`joined|cancelled|attended|no_show`), `payment_id` nullable foreignId, `paid_centavos`, `timestamps`, unique `(session_id, user_id)`.
  - `users`: add nullable `skill_level` decimal(3,1).
  - `bookings`: add nullable `reminder_sent_at`, `hold_reminder_sent_at` timestamps for idempotent reminder dispatch.
- Enums & Models: `OpenPlaySessionStatus`, `OpenPlaySignupStatus`, `OpenPlaySession` (+ factory), `OpenPlaySignup` (+ factory). Update `User`, `Booking`, `Court` relations.
- `App\Services\OpenPlayService`:
  - `createSession(array $data, User $staff): OpenPlaySession`: reserves court slots atomically via `BookingService::createBooking` (`source: Staff`), creates session inside one DB transaction, logs `open_play.created`.
  - `cancelSession(OpenPlaySession $session, User $staff, string $reason): OpenPlaySession`: cancels blocking booking via `BookingService::cancel` (releasing `booking_slots`), updates session status + audit log.
  - `join(OpenPlaySession $session, User $player): OpenPlaySignup`: transactional `lockForUpdate()`, checks active status, spots `< max_players`, and player `skill_level` within `[min_skill, max_skill]` when restricted, records signup + `AuditLogger`.
  - `leave(OpenPlaySession $session, User $player): OpenPlaySignup`: allows leaving before `cancel_cutoff_hours` (or updates signup to `cancelled`).
  - `markAttendance(OpenPlaySignup $signup, OpenPlaySignupStatus $status, User $staff): OpenPlaySignup` (`attended|no_show`) & `markSignupPaid(OpenPlaySignup $signup, User $staff)`.
- Policy: `OpenPlayPolicy` registered in `AppServiceProvider`.

### T2 — `Notifier` Interface, `EmailNotifier`, Queued Mail & Scheduled Reminder Job (TDD)
- `App\Contracts\Notifier` + `App\Services\EmailNotifier` bound in `AppServiceProvider`.
- `App\Mail\BookingNotificationMail` implementing `ShouldQueue`.
- Wire notification hooks after DB commit in `BookingService` (`bookingCreated`, `bookingCancelled`, `bookingMoved`) and `ManualPaymentGateway` (`paymentVerified`, `paymentRejected`).
- `App\Jobs\SendBookingNotificationsJob` scheduled `everyFiveMinutes()` in `routes/console.php` for 2-hour pre-start reminders and hold-expiring-soon alerts (idempotent via `reminder_sent_at` / `hold_reminder_sent_at`).

### T3 — Front Desk Open Play Roster UI (TDD)
- `App\Livewire\FrontDesk\OpenPlayIndex` + `resources/views/livewire/front-desk/open-play-index.blade.php`.
- Route `/front-desk/open-play` (`front-desk.open-play`) + sidebar link in `layouts/admin.blade.php`.
- Create/cancel sessions, view joined player roster in `100dvh` slide-over drawer, mark paid, mark attended, mark no-show.

### T4 — Customer Open Play Board & Profile Skill Level (TDD)
- `App\Livewire\Customer\OpenPlayBoard` + `resources/views/livewire/customer/open-play-board.blade.php`.
- Route `/open-play` (`customer.open-play`) + nav link in `layouts/customer.blade.php`.
- Displays spots left, skill range, Manila time, court type, `₱` fee, `Join` / `Leave` (`min-h-12`).
- Add `skill_level` selector (`1.0–5.5`) to `App\Livewire\Customer\Profile` + `profile.blade.php`.

### T5 — Final M9 Verification & Exit Gate
- Update `DemoBookingsSeeder` with 1–2 idempotent demo Open Play sessions.
- Run `rtk pint --dirty --format agent`, full `rtk php artisan test --compact`, `rtk pnpm run build`, MySQL `migrate` + `db:seed`, and `.agents/team/diff-scan.ps1` -> `RESULT: GREEN`.
- Mark M9 `[x]` Done in `progress.md`.
