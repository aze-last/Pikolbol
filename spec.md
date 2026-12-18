# Pickleball Management System — Web App Spec (v1)

> Audience: an AI coding agent / developer. Companion to `design-brief.md` (which defines visual design, UX flows, and UI prompts). Build exactly what is here. Anything marked **OPEN** must be confirmed with the client before building that part; until then implement it as an admin-configurable setting with the stated default.

## 1. Goal

A mobile-friendly web app for a single pickleball venue where:
- Players see live court availability, book, pay, and manage bookings.
- Staff run the day: walk-in bookings, check-in, rentals, payment verification.
- The owner sees revenue, occupancy, and no-shows.

Success = zero double bookings, no manual spreadsheets, staff can run a full day from the admin pages.

## 2. Non-goals (v1)

- Native mobile/desktop apps (a Flutter app with local SQLite may come in Phase 3 if the client asks; the backend must stay API-friendly for that). Meanwhile, **the v1 web app itself must always anticipate mobile devices** with mobile-first responsive layouts across both player and staff/admin pages.
- Multi-venue / franchise support.
- Memberships, leagues, ladders, DUPR integration, door access, video replay, dynamic/weather pricing, waitlist auto-backfill (all Phase 2+).
- Online card/wallet payment gateway in v1 (see §8; design a payment adapter so PayMongo can be added later).

## 3. Assumptions (confirm — see §14)

- Single venue, N courts, one timezone: **Asia/Manila**.
- Players book online; staff can also book on their behalf (walk-ins, phone/Messenger).
- Currency: PHP. Store money as **integer centavos**. Never floats.
- Players pay via GCash/Maya QR + upload proof; staff verify (v1). 

## 4. Stack

- Laravel (latest stable), Livewire (with bundled Alpine.js) for interactive pages, Blade, Tailwind CSS.
- MySQL 8 (same VPS as the app).
- Queue + scheduler (database queue driver is fine) for hold expiry, auto-release, reminders.
- File storage: local disk (private) for payment proofs; never publicly listable.
- Store timestamps in UTC; display in Asia/Manila.
- **Mobile-first responsive UI across the entire web app**: Players primarily use phones (`360px`+ viewports, one-hand thumb ergonomics, tap targets `>= 48px`). Staff/Admin pages are tablet/desktop-first for dense operations **and must also remain fully responsive down to `360px` mobile viewports** (drawer nav, stacked cards/agenda fallbacks, touch targets `>= 44px`, no page-level horizontal overflow, no keyboard-only or hover-only actions).
- Keep business logic in service classes (`BookingService`, `PricingService`, `RentalService`, `PaymentService`) and expose it through thin controllers/Livewire components so a future mobile app can reuse it via an API.

## 5. Roles

| Role | Can do |
|---|---|
| Guest | View availability and prices; book with name + normalized phone (no forced account creation), manage via private `public_token` link, and join Open Play mixers as a guest (name + phone) — or optionally sign in/create account |
| Player | Book, pay, cancel (within rules), view own history, join open play |
| Staff | Everything operational: walk-in bookings, check-in, rentals, verify payments, move/cancel bookings |
| Owner/Admin | Staff + settings, pricing, courts, rentals inventory, staff accounts, reports |

Use role-based authorization (policies/gates). A player must never read another player's data, and guest booking/payment routes must use unguessable `public_token` capability links (never sequential IDs).

## 6. Data model

All tables: `id`, `created_at`, `updated_at`. Money = integer centavos. Times = UTC.

- **users**: name, phone (unique, normalized +63), email (nullable unique), password, role (`player|staff|admin`), skill_level (nullable), is_active.
- **courts**: name, type (`indoor|outdoor`), surface (nullable), notes, is_active, sort_order.
- **settings** (key/value, admin-editable): see §7.1 for keys and defaults.
- **site_settings** (or structured keys in `settings`): venue name, hero headline, hero subtitle, announcement banner, FAQ text, house rules, primary/accent theme colors, logo, hero photo (editable in Admin → Site & branding).
- **operating_hours**: day_of_week, open_time, close_time, is_closed. Optional **closures**: date, reason (holidays/maintenance), optional court_id.
- **price_rules**: name, court_id (nullable = all), day_of_week (nullable = all), start_time, end_time, price_per_hour_centavos, priority. Highest priority matching rule wins; fall back to `default_price_per_hour_centavos`.
- **bookings**: user_id (nullable for guest/walk-in), `public_token` (unique unguessable string for private manage links), customer_name, customer_phone, court_id (auto-assigned on public holds via `sort_order` + gap-packing; selectable by staff), start_at, end_at, status, source (`online|staff`), total_centavos, paid_centavos, notes, hold_expires_at (nullable), checked_in_at, cancelled_at, cancel_reason.
  - status: `pending_payment`, `pending_verification`, `confirmed`, `checked_in`, `completed`, `cancelled`, `no_show`, `expired`.
- **booking_slots** (THE double-booking guard): booking_id, court_id, slot_start (UTC). **UNIQUE(court_id, slot_start)**. One row per `slot_minutes` slot the booking occupies. Rows for cancelled/expired bookings are deleted in the same transaction as the status change.
- **payments**: booking_id, method (`gcash|maya|bank|cash`), amount_centavos, reference_no, proof_path (nullable), status (`pending|verified|rejected|refunded`), verified_by, verified_at, note.
- **rental_items**: name (paddle, ball set…), stock_total, price_per_block_centavos, block_minutes, late_fee_per_block_centavos, deposit_centavos (nullable), is_active.
- **booking_rentals**: booking_id, rental_item_id, qty, price_centavos, due_at, status (`reserved|out|returned|late|lost|damaged`), issued_at, returned_at, late_fee_centavos, note.
- **open_play_sessions**: court_id (or court group), start_at, end_at, max_players, min_skill, max_skill, price_per_player_centavos, status.
- **open_play_signups**: session_id, user_id (nullable for guest signups), guest_name (nullable), guest_phone (nullable), guest_skill_level (nullable), status (`joined|cancelled|attended|no_show`), payment_id. Unique `(session_id, user_id)` and `(session_id, guest_phone)`.
- **audit_logs**: user_id, action, subject_type, subject_id, before_json, after_json (every staff change to bookings/payments/rentals/settings).

## 7. Business rules

### 7.1 Settings (admin-editable) and defaults
| Key | Default | Meaning |
|---|---|---|
| `default_price_per_hour_centavos` | 30000 | Fallback hourly rate (₱300) when no `price_rules` match |
| `slot_minutes` | 30 | Booking granularity |
| `min_booking_minutes` | 60 | Shortest booking |
| `max_booking_minutes` | 120 | **Time limit per booking** |
| `max_active_bookings_per_player` | 3 | Upcoming bookings allowed |
| `max_advance_days` | 7 | How far ahead a player can book |
| `buffer_minutes` | 0 | Gap between bookings (cleanup) |
| `payment_hold_minutes` | 30 | Unpaid booking auto-expires |
| `cancel_cutoff_hours` | 2 | Free cancellation until this long before start |
| `checkin_grace_minutes` | 15 | Court auto-released if no check-in after start + grace |
| `extension_allowed` | true | Staff/player may extend if next slot is free |
| `overtime_policy` | `charge` | `charge` (bill extra blocks) or `block` (hard stop) |
| `rental_grace_minutes` | 5 | Grace period after `due_at` before late rental fees accrue |

### 7.2 Booking
1. Availability = within operating hours AND not closed AND no `booking_slots` row for that court/slot.
2. Creating a booking runs in **one DB transaction**: validate rules → insert booking → insert all `booking_slots`. If the unique constraint fails, return "Slot just taken, pick another" — never a 500.
3. Duration must be a multiple of `slot_minutes`, between min and max. Must not cross closing time.
4. Online booking starts as `pending_payment` with `hold_expires_at = now + payment_hold_minutes`. A scheduled job (every minute) marks overdue holds `expired` and frees their slots.
5. Staff can create `confirmed` bookings directly (cash/walk-in).
6. Price = sum of per-slot prices from `price_rules` at booking time; **snapshot** `total_centavos` on the booking (later price changes don't alter existing bookings).
7. Cancel: player allowed until `cancel_cutoff_hours` before start; staff can always cancel with a reason. Cancelling frees slots. Refund handling is manual (mark payment `refunded`).
8. No-show: if not `checked_in` by start + `checkin_grace_minutes`, a job sets `no_show` and frees remaining slots. Staff can override ("Mark checked in").
9. Move/reschedule (staff): atomic — new slots acquired and old released in one transaction; player notified.
10. Extend: allowed only if next slot(s) free and total ≤ `max_booking_minutes` (staff may override). Extra cost added to total.

### 7.3 Rentals (time-limited)
1. Rentals attach to a booking (or a walk-in rental ticket). Rental `due_at` = booking end time (never later than court end).
2. Availability of an item for a time window = `stock_total` − sum of `qty` of overlapping rentals in status `reserved|out`. Reject if qty exceeds available. Show live "X left".
3. Statuses: `reserved` → staff taps **Issue** → `out` → staff taps **Return** → `returned`.
4. After `due_at` + `rental_grace_minutes` (default 5), status shows `late` and late fee accrues per `block_minutes` × `late_fee_per_block_centavos` until returned. Staff can waive.
5. `lost`/`damaged` allowed with a note and an editable charge.
6. Optional deposit (`deposit_centavos`) recorded as part of payment; refunded on return.

### 7.4 Open play (Phase 1.5 — implemented)
Staff creates a session with player cap and skill range; both signed-in players and guests (via name + normalized phone, zero account walls) can join and leave; sessions block their court slots like a booking.

## 8. Payments (v1)

- Methods shown: GCash, Maya, Bank transfer, Cash (at venue).
- Flow for online booking (**hold first, pay second**): select time block & optional rentals → Confirm bottom sheet shows **final price (no surprise fees)**, collects name + phone, and taps **Hold my court** (court auto-assigned, booking starts `pending_payment` with visible hold timer) → Pay screen shows venue QR/instructions + countdown ring → player uploads proof + reference number and taps **I've paid** → booking becomes `pending_verification` → staff opens **Payments queue** → Verify (booking → `confirmed`) or Reject with reason (booking returns to `pending_payment` while hold remains, else `expired`).
- Hold timer is visible to the player ("Pay within 28:41").
- Proof upload: images/PDF only, max 5 MB, stored in private storage, served only to staff and the owner player via signed/authorized route. Validate MIME type server-side; never trust the extension.
- Build a `PaymentGateway` interface with a `ManualPaymentGateway` implementation. Phase 2 adds `PayMongoGateway` (GCash/Maya/QR Ph) with webhooks.
- **Security**: payment-provider secret keys and webhook secrets live only in server `.env` and are read on the backend. Never put them in Blade/JS/frontend bundles or commit them. Webhooks (Phase 2) must verify the provider signature before marking anything paid and be idempotent.

## 9. Pages and buttons

### 9.1 Public / Player (see `design-brief.md` §7 for detailed UX)
| Page | Elements |
|---|---|
| Landing (`/`) | Editorial hero with settings-driven `hero_headline` & `hero_subtitle`, court-action photo + `--court-dark` left-to-right gradient, live "Live Club Pulse" glass card (`courts free now`, `next open slot`, `price from ₱X/hr`), `--ball` primary CTAs, 4-column desktop feature grid (carousel on mobile), dark club feature band, player stories, settings-driven FAQ, pre-footer CTA with clubhouse crowd shot, footer |
| Book (`/book`) | Compact status summary (`N of M courts free`), 7-day date strip & grouped time-block chips above the fold (2-row mobile-safe chip layout, auto-assigned courts), duration stepper, court preference (`Any / Indoor / Outdoor`), **First available** shortcut, inline rental add-ons with live stock, sticky bottom `--ball` CTA |
| Confirm sheet (same page) | Booking summary, name + phone (autofill if remembered), final price breakdown, 1-line cancellation policy, **Hold my court** |
| Pay | Countdown ring ("Pay within 28:41"), copyable amount, downloadable venue QR (`/venue/payment-qr`) + bank instructions, reference no. input, proof upload, **I've paid**, status badge |
| Booking pass | Ticket card with assigned court, time, check-in **QR**, status, **Add to calendar**, **Get directions**, **Share**, **Cancel / Move** (disabled after cutoff with explanation) |
| Find my booking | Accessible via private `public_token` link or phone + booking ref; upcoming/past bookings, **Rebook** |
| Venue info | Hours, map/directions, house rules, rental prices, FAQ, contact |
| Open play (`/open-play`) | Session list with spots left, skill range, guest **Join** (name + phone, no login required) or authenticated **Join**, **Leave** |
| Optional Auth / Profile | Optional account save/login/logout/forgot password, skill level, change password |

### 9.2 Staff / Admin
| Page | Elements |
|---|---|
| Dashboard | Today's bookings, courts currently in use, pending payments count, overdue rentals, quick actions |
| Calendar (day view) | Court columns × time rows, color by status, click empty slot → **New booking**, click booking → centered modal with Booking Details & actions below |
| Booking drawer actions | **Check in**, **Extend**, **Move**, **Cancel** (reason required), **Mark no-show**, **Add rental**, **Record payment**, **Print/Show receipt**, notes, audit history |
| Walk-in booking | Customer name/phone (autocomplete existing), court, time, duration, rentals, payment, **Confirm** |
| Payments queue | Pending verification list, proof viewer, **Verify**, **Reject** (reason) |
| Rentals board | Items out, due soon, late; **Issue**, **Return**, **Waive late fee**, **Mark lost/damaged** |
| Customers | Search, booking history, no-show count, notes, **Block customer** (admin) |
| Open play | Create/edit sessions, roster, **Mark attended** |
| Courts (admin) | Add/edit, active toggle, type/surface/notes, order |
| Pricing (admin) | Price rules table (court/day/time range/price/priority), default price |
| Hours & closures (admin) | Weekly hours, holiday/maintenance closures |
| Rental inventory (admin) | Items, stock, price per block, late fee, deposit, active toggle |
| Settings (admin) | All §7.1 keys, payment instructions + QR image, venue info |
| Staff accounts (admin) | Create/deactivate staff, reset password |
| Reports (admin) | Date range; revenue by day/court/payment method; occupancy % by hour; no-show and cancellation rate; rental revenue; CSV export |
| Audit log (admin) | Filter by user/action/date |

## 10. Notifications

- v1: on-screen status + email (if provided). Events: booking created, payment verified/rejected, hold about to expire, booking cancelled/moved, reminder 2 hours before start.
- SMS/Viber/Messenger = Phase 2; wrap sending in a `Notifier` interface so channels can be added.

## 11. Security and privacy

- Authorization on every route/action via policies; test that player A cannot access player B's bookings/payments/proofs.
- CSRF on all forms, validation on every input, rate-limit login, booking creation, and registration.
- Passwords hashed (Laravel default). Admin/staff 2FA optional in Phase 2.
- No secrets in the repo; `.env` only on the server; `.env.example` has placeholder values.
- Collect minimum personal data (name, phone, optional email). Provide an admin "delete/anonymize customer" action.
- Production: HTTPS only, DB port closed to the internet, SSH keys, firewall on.

## 12. Non-functional

- Timezone handling tested around midnight and day boundaries.
- Backups: nightly DB dump copied **off the server**; document and test a restore.
- **Mobile & responsive web standards (every page — player and admin):**
  - Layouts must work cleanly from `360px` width up to desktop with zero unintended horizontal overflow (`overflow-x`).
  - Use `100dvh` (not `100vh`) for full-height sheets/drawers, respect `env(safe-area-inset-*)`, keep form inputs `>= 16px` font size on mobile to avoid iOS Safari auto-zoom, and size interactive tap targets `>= 48px` on customer UI (`>= 44px` on admin UI).
  - Never gate any action behind hover-only states or desktop-only keyboard shortcuts; touch alternatives must always exist.
  - Respect `prefers-reduced-motion` for all animations and transitions.
- Page loads fast on mobile data; availability query/render for one day in < 1.5 s with 10 courts (first render < 2 s on 4G).
- Seeders: sample courts, hours, prices, rental items, one admin, one staff, demo bookings.
- Database indexes on `bookings(court_id,start_at)`, `bookings(user_id,start_at)`, `bookings(status)`.

## 13. Acceptance criteria / tests (must pass)

1. Two concurrent requests for the same court/slot → exactly one succeeds, the other gets a friendly "slot taken" message (test with parallel requests).
2. Booking longer than `max_booking_minutes`, outside hours, on a closed date, or beyond `max_advance_days` is rejected.
3. Unpaid online booking expires after `payment_hold_minutes` and its slots become bookable again.
4. Player cannot cancel after the cutoff; staff can, with a reason, and it appears in the audit log.
5. No check-in by start + grace → booking becomes `no_show` and slots are released.
6. Rental quantity can never exceed available stock for any overlapping window; late fee accrues correctly per block after grace.
7. Extending into an occupied slot is rejected; into a free slot succeeds and updates the total.
8. Changing a price rule does not alter existing bookings' totals.
9. A player cannot view another player's booking, payment proof, or customer data (HTTP 403/404).
10. Uploading a non-image/PDF or >5 MB file as proof is rejected.
11. All times display in Asia/Manila; stored in UTC.

## 14. OPEN questions for the client (ask before building the affected part)

1. How many courts, indoor or outdoor, and operating hours per day of week?
2. Current prices (peak/off-peak?) and what counts as peak.
3. Cancellation/refund policy and the no-show grace period they actually want.
4. Do players book online, or will staff do all bookings at first? (If staff-only, skip player pages in Phase 1.)
5. Which payment methods does the venue really have (GCash/Maya QR, bank, cash only)? Do they have a business account for a gateway later?
6. Rental items list, stock counts, prices, time blocks, late fees, deposits.
7. Do they run open play, coaching, or leagues on day one?
8. Do any courts overlap/share space (e.g., a multi-use court)? If yes, add a `conflicts_with` court mapping so booking one blocks the other.
9. Who owns the hosting/domain account (client should own it)?

## 15. Build phases

**Phase 1 — Core (ship first, in two UI steps per `design-brief.md`):**
- *Step 1A (Admin + Contract first):* auth + roles, courts/hours/pricing/settings/site_settings, staff calendar + booking drawer + walk-in + check-in, payments verification queue, rentals board with time limits, customers, dashboard, reports, audit log, hold expiry + no-show jobs, seeders, tests from §13, and tested customer-facing backend contract endpoints (`design-brief.md` §9).
- *Step 1B (Customer UI):* mobile-first booking home (time-block chips + auto-assignment), confirm bottom sheet, payment upload + countdown, booking pass (`public_token` + QR), find my booking, venue info.

**Phase 1.5:** open play sessions, customer notes/blocking, CSV exports, email reminders.

**Phase 2:** PayMongo gateway + webhooks, SMS/Viber notifications, waitlist with auto-backfill, memberships/prepaid hour packs, DUPR/skill filtering, public embed/QR booking link.

**Phase 3 (only if client asks):** Flutter mobile/desktop app consuming a JSON API from the same backend (optionally with local SQLite cache and sync; server remains the source of truth).

## 16. Deployment notes

- Single VPS or shared hosting (Laravel + MySQL + queue worker + scheduler via cron/supervisor; e.g., Hostinger `pikolbol.cids.io`). Client owns the hosting account.
- Required scheduled jobs: expire holds (every minute), release no-shows (every minute), mark late rentals (every 5 minutes), nightly DB backup.
- Environment: `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=UTC`, display timezone `Asia/Manila`.
- Asset sync: run `pnpm build` (and keep `public/css/landing.css` synced; `landing.blade.php` appends `?v=filemtime(...)` for cache busting) before deploying `public/build/` and `public/css/landing.css`.
