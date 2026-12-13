# AI Handoff — Pikolbol

> Purpose: let any AI agent catch up on what changed, why, and the rules that must not be broken.
> Last updated: 2026-12-13. Read this before working on the booking flow, policies, or Livewire components.

## Current state snapshot

- Stack: Laravel (PHP 8.4) + Livewire v4 + Tailwind v4. Tests: PHPUnit, **214 passing**.
- The customer booking page (`/book`) is a pure booking tool — all marketing lives on `public/landing.html`.
- Commit baseline: `40ef4a1` (includes the hydration fix + booking UX pass). `book-sim.mjs` is an untracked/kept regression tool.

## What's new (chronological, newest last per topic)

### 2026-12-10 — Security & policies
- **Privilege escalation fixed**: `CourtsIndex::save()` and `RentalsIndex::save()` were missing `authorizeAdmin()` — staff could mutate courts/rental pricing via Livewire's update endpoint (route middleware does NOT run on `/livewire/update`). Both fixed; regression tests added (`*_save_rejects_admin_demoted_to_staff_mid_session`).
- `Overview` (admin dashboard) now has the same `authorizeAdmin()` mount check as every other admin screen.
- **`AdminConfigPolicy` deleted** (never registered, unreachable dead code).
- **`BookingPolicy` is now enforced**: `Calendar` calls `Gate::authorize()` (createWalkIn/checkIn/extend/move/markNoShow/cancel) in every mutating action, matching PaymentsQueue/RentalsBoard. Negative policy assertions live in `CalendarTest`.
- Repaired pre-existing syntax error in `tests/Feature/Admin/HoursIndexTest.php:50` (was breaking the whole Admin suite).

### 2026-12-10 — Product workflow (walk-in-first philosophy)
- **Customers are mostly walk-ins without accounts.** Vacancy browsing is public; **login is only required to CONFIRM an online reservation** (`Book::holdCourt` gates on `auth()->check()`).
- Guest confirm → full selection stashed in `session('resume_booking')` → redirect to login → after login/register, redirected back to `/book` with the confirm sheet reopened, name/phone pre-filled, stale rental item codes dropped (`stashPendingReservation` / `restorePendingReservation`).
- Token-based flows (`/bookings/{token}/pay|cancel|view`) remain capability-based for guests — see the PHPDoc on `CustomerBookingController::findAuthorizedByToken()` explaining why they must NOT use `Gate::authorize()`.
- Guest-only login hint + `stashAndGoToLogin` action in the confirm sheet.

### 2026-12-10 — Booking page restructure + occupancy
- `/book` reduced 1,206 → ~600 lines: facilities carousel, testimonials, membership, FAQ, how-it-works, and banner cut (landing page owns marketing). Slim Open Play feed (2 cards) + house-rules strip kept.
- **"Right now" occupancy panel**: per court — Open / In-play + privacy-safe group label ("Mia S.") + minutes remaining, live via the root `wire:poll.30s`. Data: `courtOccupancy` in `Book::render()`.
- Footer deep-links (`#facilities/#membership/#faq`) repointed to landing anchors (`/#amenities`, `/#pricing`, `/#faq`).
- Hardcoded `#0B192C` overlays tokenized to `var(--court)`. Dead render data removed (`faqText`, `directionsUrl`, inline facility slides array).

### 2026-12-11 — CRITICAL: Livewire v4 hydration bug (fixed)
- **Symptom**: on `/book` only "First available" worked; every other wire:click did nothing.
- **Root cause**: `x-data` (Alpine) and `wire:id` (Livewire root) on the SAME element → Alpine's `initTree` walk throws `Snapshot missing on Livewire component with id: <id>` mid-walk → directive binding aborts after the first bound action.
- **Fix**: Alpine scope moved to an inner wrapper (`<div class="contents ...">` inside the Livewire root). Root keeps only `class` + `wire:poll.30s`.
- Verified with a headless-browser simulation (see tooling below): all interactions commit, zero JS errors.

### 2026-12-11 — Booking UX pass (option "B + C")
- Slot buttons show the **full play window** (`3:00 PM → 4:30 PM`) + price; only windows that fully fit before closing are offered (existing behavior, now visible).
- Duration strip in plain language (`1.5 hrs • 90 min`).
- Confirm sheet shows a **traceable billing breakdown** — court line with time window, and per-rental lines with block math: `2 blocks × ₱100 (120 min ÷ 60-min block)`. Data: `rentalLines` in `Book::render()`; same math as the charge server-side.
- deliberately NOT built (parked): start-time + end-time pickers (pick 3pm, then pick end from valid times). Revisit after walk-in feedback.

## Rules that must not be broken (instinct notes)

1. **Never co-locate `x-data` and `wire:id` on one element.** Livewire v4 throws "Snapshot missing" during Alpine's initTree and silently kills all directives after the first commit. Keep Alpine on an inner wrapper.
2. **Every mutating Livewire action must re-check authorization** (`authorizeAdmin()` / `authorizeStaff()` / `Gate::authorize()`). Route middleware + `mount()` only guard the initial page load — `/livewire/update` bypasses both, and any public method is client-callable.
3. **Customer token flows are capability-based, not policy-based.** Guests (no account) must be able to view/pay/cancel via `public_token`. Do not add `Gate::authorize()` to `findAuthorizedByToken()`.
4. **Walk-ins never need accounts.** Don't add auth to vacancy browsing (`/book`, `/open-play`, `/venue`, public API). Auth gate lives only in `holdCourt`.
5. **`public/hot` lingers after `npm run dev` stops** and breaks asset loading (@vite points at the dead dev server). Delete it if styles/JS 404.
6. **Rental items have no "extend" action** — overdue gear auto-accrues late fees per block (`late_fee_per_block_centavos` + grace minutes + `MarkLateRentalsJob`). Bookings DO have extend (`BookingService::extend`).

## Tooling

- `book-sim.mjs` (repo root): headless regression walk of `/book` via system Edge (playwright-core resolved from the npx cache fallback inside the script). Usage: start `php artisan serve --port=8088`, then `node book-sim.mjs http://127.0.0.1:8088`. Reports per-interaction commits, console errors, failed requests. Exclude from commits if undesired.
- Tests: `php artisan test --compact` (214). After any PHP change: `vendor/bin/pint --dirty --format agent`. After blade/CSS change: `npm run build`.

## Architecture quick map

- Role zones: Customer (public) / Front Desk (`role:staff,admin`, 6 pages) / Admin (`role:admin` + `can:admin-access`, 10 pages).
- Policies: `AdminAccessPolicy` (named gate `admin-access`), `BookingPolicy` (auto-discovered, now enforced), `PaymentPolicy`, `RentalPolicy`, `OpenPlayPolicy` — all express `is_active && role`.
- Admin screens (10): Overview, Courts, Hours, Pricing, Rentals, Settings, Staff, Reports, Audit Log, Site & Branding — all in `app/Livewire/Admin/*` + `resources/views/livewire/admin/*`.

## Parked / open items

- Rental "extend" action for front desk (push `due_at`; late fees keep accruing) — proposed, not built.
- Start-time + end-time pickers (see parked note above).
- Stitch MCP API key is plaintext in `opencode.json` — consider env var.
- ThemeForest template preview files were deleted in the working tree (deletions not yet committed).
