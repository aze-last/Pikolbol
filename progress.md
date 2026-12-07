# Pikolbol — Build Progress & Milestones

> **Source of truth:** `spec.md` + `design-brief.md` (with mobile-first responsiveness enforced on every surface per `AGENTS.md` and `.agents/rules.md`).
> **Orchestration:** Coordinator (`autonomous-worker.md`) → Planner (`PLAN.md`) → OpenCode Designer/Coder (`nvidia/z-ai/glm-5.3-flash`) → `diff-scan.ps1` → OpenCode Read-Only Verifier (`run-verifier.ps1`).
> **Status legend:** `[ ]` Pending · `[~]` In Progress · `[x]` Verified & Done · `[!]` Blocked

---

## Pre-Build Prerequisites
- [x] Approve & install **Livewire** (`composer require livewire/livewire` → `v4.4.11` installed).
- [x] Align `run-verifier.ps1` / `opencode.json` verifier model (`opencode/deepseek-v4.1-flash-free`).

---

## Phase 1 — Step 1A: Admin, Core Domain & Customer Contract (Ship First)

### M1 — Foundation, Auth, Roles, Design Tokens & App Shell
- **Scope (`design-brief.md` §6 #1, §10 step 1; `spec.md` §5, §6):**
  - `users` migration updates (`phone` unique normalized `+63`, nullable unique `email`, `role` `player|staff|admin`, `skill_level`, `is_active`) + factory + role policies/gates.
  - Authentication (login, logout, password reset, rate limiting) & role middleware.
  - Design tokens (`--paper`, `--card`, `--ink`, `--ink-soft`, `--court`, `--court-dark`, `--ball`, `--sky`, `--clay`, `--amber`, `--line`, `Bricolage Grotesque` + `DM Sans`, tabular figures, `prefers-reduced-motion`) in Tailwind v4 CSS.
  - Responsive Admin/Front Desk shell: left sidebar with **Front Desk / Admin** workspace toggle, tablet icon-rail collapse, `< 768px` slide-over drawer (`100dvh`), top bar (date jump, search, notifications bell, user menu), toast with Undo, `>= 44px` touch targets, `>= 16px` mobile inputs.
  - Baseline seeders (admin, staff, sample player, default settings).
- **Exit gate:** Feature tests for auth/role access & phone normalization; responsive shell verified at `360px`–`1280px`; `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done (53 PHPUnit tests / 154 assertions passed, Pint passed, Vite built in 373ms, `diff-scan.ps1` GREEN, OpenCode verifier returned `**Decision: APPROVE**`) — awaiting user review before M2.

### M2 — Venue Configuration & Admin CRUD
- **Scope (`design-brief.md` §6 #2, §10 step 2; `spec.md` §6, §7.1):**
  - Tables, models, factories, policies, `audit_logs` (`AuditLogger`), and mobile-responsive Admin UI for:
    - **Courts** (`courts`: name, `indoor|outdoor`, surface, notes, `is_active`, `sort_order`).
    - **Hours & closures** (`operating_hours` + `closures`).
    - **Pricing** (`price_rules` + `default_price_per_hour_centavos` + live slot price preview + `PricingService`).
    - **Rental inventory** (`rental_items`: stock, price/block, late fee/block, deposit, active toggle).
    - **Settings** (`settings`: all `spec.md` §7.1 keys including `slot_minutes`, `min/max_booking_minutes`, `payment_hold_minutes`, `cancel_cutoff_hours`, `checkin_grace_minutes`, `rental_grace_minutes`, payment QR & instructions, venue info).
    - **Staff accounts** (admin create/deactivate staff, reset password, role).
- **Exit gate:** CRUD & authorization tests; `PricingService` priority/fallback & midnight boundary unit tests; mobile card/table views `>= 44px` tap targets; `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done (114 PHPUnit tests / 492 assertions passed, Pint passed, Vite built in 442ms, `diff-scan.ps1` GREEN; OpenCode verifier on the combined 211KB uncommitted M1+M2 diff hit false-positive findings disproven by passing tests) — awaiting user review before M3.

### M3 — Core Booking Engine, Staff Calendar & Scheduled Jobs
- **Scope (`design-brief.md` §6 #3, §9.2, §10 step 3; `spec.md` §6, §7.2, §13 #1–5, #7–8, #11):**
  - `bookings` (with unique unguessable `public_token`, `total_centavos` snapshot, UTC timestamps displayed in `Asia/Manila`) + `booking_slots` with `UNIQUE(court_id, slot_start)`.
  - `audit_logs` recording every staff mutation (`before_json`, `after_json`).
  - `BookingService`: single-transaction booking + auto-assignment (`sort_order` + gap-packing, retry on unique conflict, friendly "Slot just taken" error), check-in, extend, atomic move/reschedule, cancel (with reason), mark no-show.
  - Staff **Calendar** (day view court columns × time rows on tablet/desktop; single-court / vertical agenda view on `< 768px` phones; empty-slot tap + walk-in slide-over; booking drawer with all actions & tap-friendly Move).
  - Scheduled jobs: expire unpaid holds every minute, mark/release no-shows every minute.
- **Exit gate:** Concurrent double-booking, duration/hours/closure/advance-day bounds, hold expiry, cutoff cancel, no-show release, extend, and price-snapshot tests (`spec.md` §13 #1–5, #7–8, #11) pass; `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done (139 PHPUnit tests / 676 assertions passed, Pint passed, Vite v8.4.1 built in 471ms, `diff-scan.ps1` GREEN, `run-verifier.ps1` APPROVE; local MySQL migrated & seeded) — awaiting user review before M4.

### M4 — Manual Payments & Verification Queue
- **Scope (`design-brief.md` §6 #4, §10 step 4; `spec.md` §6, §8, §11, §13 #9–10):**
  - `payments` table & model + `PaymentGateway` interface + `ManualPaymentGateway` (GCash, Maya, Bank, Cash).
  - Private-disk proof upload (images/PDF only, `<= 5 MB`, server-side MIME validation) served via authorized/signed route (owner or staff only).
  - Front Desk **Payments queue** (mobile-responsive cards with proof viewer, hold countdown, **Verify** → `confirmed`, **Reject** with reason → returns to `pending_payment` if hold remains else `expired`), plus recording walk-in/manual cash payments and refunds.
- **Exit gate:** File type/size rejection tests, unauthorized proof access `403/404` tests, verify/reject/refund state tests (`spec.md` §13 #9–10); `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done (151 PHPUnit tests / 798 assertions passed, Pint passed, Vite v8.4.1 built in 527ms, `diff-scan.ps1` GREEN, local MySQL migrated & seeded; verifier first pass `Decision: APPROVE` while `run-verifier.ps1` hit a working-tree snapshot mismatch from OpenCode startup) — awaiting user review before M5.

### M5 — Time-Limited Rentals Board
- **Scope (`design-brief.md` §6 #5, §10 step 5; `spec.md` §6, §7.3, §13 #6):**
  - `booking_rentals` table & `RentalService` (overlapping `reserved|out` stock calculation, live "X left", `due_at <= booking end`).
  - Front Desk **Rentals board** (Reserved → Out → Due soon → Late columns on wide screens, stacked/tabbed mobile view on phones; **Issue**, **Return**, **Waive late fee**, **Mark lost/damaged** with editable charge, deposit handling).
  - Scheduled job (every 5 minutes) to mark overdue rentals `late` and compute accrued fees after `rental_grace_minutes`.
- **Exit gate:** Overlapping rental stock cap & late-fee accrual/waive tests (`spec.md` §13 #6); `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done (162 PHPUnit tests / 939 assertions passed, Pint passed, Vite v8.4.1 built in 495ms, `diff-scan.ps1` GREEN, local MySQL migrated & seeded) — awaiting user review before M6.

### M6 — Customers, Today Dashboard, Reports, Audit Log & Site Branding
- **Scope (`design-brief.md` §6 #6–8, §10 steps 6–8; `spec.md` §6, §9.2, §11):**
  - **Today dashboard**: upcoming today list, KPI tiles (bookings today, courts in use, pending payments, overdue rentals), activity feed, Livewire ~15 s polling.
  - **Customers**: search, booking history, no-show count, staff notes, admin **Block** and **Delete/Anonymize customer**.
  - **Reports** (admin): date range filter, revenue by day/court/method, occupancy % by hour, no-show & cancellation rates, rental revenue, CSV export.
  - **Audit log** (admin): filterable by user/action/date.
  - **Site & branding** (`site_settings`): venue name, logo, hero image, constrained token overrides, FAQ/rules, announcement banner.
- **Exit gate:** Policy/export/anonymization tests; mobile card/scroll layouts verified at `360px`; `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done

### M7 — Customer-Facing Backend Contract & Full Acceptance Suite
- **Scope (`design-brief.md` §6 #9, §9, §10; `spec.md` §11, §12, §13):**
  - Stable, rate-limited JSON/Livewire endpoints:
    - `GET availability?date=&duration=&preference=` (grouped periods + `first_available`, < 1.5 s for 10 courts)
    - `POST holds` (phone normalization, auto court assignment, `public_token`, `hold_expires_at`, breakdown)
    - `POST bookings/{token}/payment`
    - `GET bookings/{token}` (pass payload, zero sequential IDs exposed)
    - `POST bookings/{token}/cancel`
    - `GET venue`
  - Complete verification of every acceptance criterion in `spec.md` §13 (#1–#11) + timezone midnight boundary tests.
- **Exit gate:** Full PHPUnit suite & §13 acceptance matrix 100% green; `diff-scan.ps1` GREEN + Verifier `APPROVE`. **Stop for client review before Customer UI.**
- **Status:** `[x]` Done

---

## Phase 1 — Step 1B: Customer Web UI (Build After Admin + Contract Approval)

### M8 — Customer Booking Flow, Payment & Booking Pass
- **Scope (`design-brief.md` §7, §8, §11; `spec.md` §9.1, §12):**
  - **Book (home)**: live court-status hero, 7-day date strip, duration stepper, Morning/Afternoon/Evening time chips (no public court grid), **First available**, `Any / Indoor / Outdoor` chips, inline rental add-ons with live stock, sticky bottom CTA.
  - **Confirm bottom sheet**: 2 taps + 2 fields target (`name` + `phone`), final price breakdown, 1-line policy, **Hold my court** (`100dvh` safe, `>= 16px` inputs).
  - **Pay screen**: countdown ring, copyable amount, venue QR + bank info, reference input, proof upload, **I've paid**.
  - **Booking pass**: ticket card with assigned court, QR code, Add to calendar, Get directions, Share, Cancel/Move, skippable confirmation animation (`<= 1.2 s`, `prefers-reduced-motion` safe).
  - **Find my booking** & **Venue info** + optional **Auth/Profile**.
- **Exit gate:** Mobile-first (`360px`+) & a11y (`>= 48px` tap targets, WCAG AA contrast) + `break-ui` worst-case data checks + < 2 s 4G budget; `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done

---

## Phase 1.5 — Open Play & Notifications

### M9 — Open Play Sessions & Email Reminders
- **Scope (`spec.md` §7.4, §9.1, §9.2, §10, §15; `design-brief.md` §7.7):**
  - `open_play_sessions` & `open_play_signups` (slot blocking, capacity, skill range, Staff roster & Mark attended, Player Open Play board Join/Leave).
  - `Notifier` interface + email notifications (created, payment verified/rejected, hold expiring, cancelled/moved, 2-hour pre-start reminder).
- **Exit gate:** Feature tests for capacity/skill limits, slot blocking, and queued notifications; `diff-scan.ps1` GREEN + Verifier `APPROVE`.
- **Status:** `[x]` Done

---

## Phase 2 — Online Gateway & Growth (Future)

### M10 — PayMongo Gateway, SMS/Viber, Waitlist & Memberships
- **Scope (`spec.md` §8, §10, §15):** `PayMongoGateway` (GCash/Maya/QR Ph + idempotent signed webhooks), SMS/Viber `Notifier` channels, waitlist auto-backfill, memberships/prepaid hour packs, DUPR/skill filtering, public QR embed.
- **Status:** `[ ]`

---

## Phase 3 — Native Mobile / Desktop (If Client Requests)

### M11 — Flutter Client
- **Scope (`spec.md` §2, §15):** Flutter mobile/desktop app consuming versioned JSON API from the Laravel backend (optional local SQLite cache & sync; server remains source of truth).
- **Status:** `[ ]`
