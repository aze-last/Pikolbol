# PLAN.md — Milestone M4: Manual Payments & Verification Queue

## Scope & Acceptance
- `spec.md` §6 (`payments`), §8 (Payments v1: `PaymentGateway`, `ManualPaymentGateway`, private proof upload <= 5 MB image/PDF, MIME check, authorized serving), §11, §13 (#9–10).
- `design-brief.md` §5.2 (`Payments queue`), §5.5, §6 #4, §10 step 4.
- `designer-worker.md` 4 invariants (`min-h-11` / >= 44px tap targets, `text-base` >= 16px inputs, `100dvh` sheets/modals, `env(safe-area-inset-bottom)`, `truncate`/`break-words`, Pikolbol CSS variables only, zero horizontal overflow on 360px+).

## Atomic Tasks (Vertical TDD Slices: RED -> GREEN -> IMPROVE)

### M4 T1 — Payment Enums, Schema, Model, Factory & Seeder
- **Write surface:**
  - `app/Enums/PaymentMethod.php` (`Gcash`, `Maya`, `Bank`, `Cash`)
  - `app/Enums/PaymentStatus.php` (`Pending`, `Verified`, `Rejected`, `Refunded`)
  - `database/migrations/2026_12_07_000003_create_payments_table.php`
  - `app/Models/Payment.php`, `app/Models/Booking.php` (`payments()` relation)
  - `database/factories/PaymentFactory.php`, `database/seeders/DemoBookingsSeeder.php`
  - `tests/Feature/PaymentSchemaTest.php`
- **Exit gate:** `php artisan test --compact tests/Feature/PaymentSchemaTest.php` passes.

### M4 T2 — PaymentGateway Contract, ManualPaymentGateway & Upload Validation
- **Write surface:**
  - `app/Contracts/PaymentGateway.php`
  - `app/Exceptions/PaymentRuleException.php`
  - `app/Services/ManualPaymentGateway.php`
  - `app/Providers/AppServiceProvider.php` (bind `PaymentGateway` -> `ManualPaymentGateway`)
  - `tests/Feature/ManualPaymentGatewayTest.php`
- **Exit gate:** Submit proof (valid image/PDF <= 5 MB stored on private `local` disk, non-image/PDF or > 5 MB rejected), verify (`Confirmed` + `paid_centavos` + audit log), reject (`PendingPayment` if hold remains else `Expired` + slots released + reason audit log), manual record, refund (`Refunded` + recalculated `paid_centavos`) all pass.

### M4 T3 — PaymentPolicy & Private Proof Route
- **Write surface:**
  - `app/Policies/PaymentPolicy.php`
  - `app/Http/Controllers/PaymentProofController.php`
  - `routes/web.php` (`GET /payments/{payment}/proof` `payments.proof`)
  - `tests/Feature/PaymentProofAuthorizationTest.php`
- **Exit gate:** Player A cannot view Player B's proof (`403`), guest redirects to login, missing file returns `404`, owner & active staff/admin receive file with `X-Content-Type-Options: nosniff`.

### M4 T4 — Front Desk Payments Queue, Calendar Drawer Payment & Sidebar Nav
- **Write surface:**
  - `app/Livewire/FrontDesk/PaymentsQueue.php`
  - `resources/views/livewire/front-desk/payments-queue.blade.php`
  - `app/Livewire/FrontDesk/Calendar.php` & `resources/views/livewire/front-desk/calendar.blade.php` (`?booking=` query support + Record Payment & payment list in drawer)
  - `resources/views/layouts/admin.blade.php` (`Payments` nav link)
  - `routes/web.php` (`GET /front-desk/payments` `front-desk.payments`)
  - `tests/Feature/FrontDesk/PaymentsQueueTest.php`
- **Exit gate:** Staff/Admin access (200), Player/inactive/guest denied, verify/reject/refund + validation + proof modal + drawer manual payment + mobile responsive classes pass.

### M4 T5 — M4 Acceptance, Full Suite, Vite Build, MySQL & Team Gates
- **Exit gate:** Pint passes, full `php artisan test --compact` green, `pnpm run build` clean, local MySQL migrated & seeded, `.agents/team/diff-scan.ps1` GREEN, verifier passes, `progress.md` updated to `[x]` Done.
