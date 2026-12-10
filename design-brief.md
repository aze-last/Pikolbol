# Pickleball Web App — Design Brief (vibe, pages, click budget, UI prompts)

> Companion to `spec.md` (which has been aligned with the §9 contract below; where fine-grained UI details diverge, this file wins for UI/UX).
> Build order: **Admin first** (§5–6, prompt in §10), customer UI later (§7–8, prompt in §11). Lock the customer-facing contract (§9) now so the customer UI is only a skin later. Native mobile (Flutter) is Phase 3, so **the v1 web app must always anticipate mobile devices across both customer and admin/staff surfaces**.

## 1. Design principles

1. **Two products, one brand.** Customer side = fast, playful, one thumb. Admin side = calm, dense, keyboard/tablet-friendly. Same colors and type, different volume.
2. **Wow lives outside the booking path.** Delight goes on arrival (live court status), on the hold countdown, and on the confirmation pass. Never add taps, modals, or animation delays between "I want 7pm" and "court held".
3. **Show price and time, not machinery.** Customers see time blocks and total price up front. No court numbers, no internal capacity, no grids (courts are auto-assigned; "Any / Indoor / Outdoor" is the only preference).
4. **Details come last.** Ask for name + phone only after a time is chosen. No forced account creation; phone number is the identity.
5. **No surprise fees.** Final price (court + rentals) visible before the hold button.
6. **Mobile first & cross-device responsive everywhere.** Customer side assumes a phone (`360px`+ width, one hand, bright sunlight, mediocre signal, tap targets ≥ 48px). Admin & Front Desk are optimized for tablet/desktop **but must never break on a phone (`360px`+)**: no horizontal page overflow, touch targets ≥ 44px, and every drag/hover/keyboard action must have a tap alternative.

Evidence (vendor/UX sources, see reply for links): customers find court-by-court grids confusing and ask for time-block lists with price and one Book action; booking flows should show availability before collecting personal details and avoid opening on a month grid; forced account creation and hidden costs are leading causes of checkout abandonment; field count matters more than step count; Playtomic reviewers complain of "too much going on" when they only want to book.

## 2. Vibe: "Modern Social Club" (crisp navy, cool mist, volt pop)

Not a generic sports template and not a drab corporate dashboard. Think crisp editorial pickleball club: deep club navy (`#0B192C` / `#13294B`), pure white & cool mist surfaces (`#FFFFFF` / `#F4F7F9`), slate secondary ink (`#5B6B7C`), and volt ball-yellow pop (`#D6F23A`), with chunky expressive headings and crisp clean body text. Tone of voice: short, friendly, light Taglish allowed ("Laro tayo!", "Court held — 29:41 left"). No jargon, no walls of text.

### 2.1 Design tokens (CSS variables / Tailwind theme)

| Token | Value | Use |
|---|---|---|
| `--paper` | `#FFFFFF` | Page background (`--pf-surface` crisp white) |
| `--mist` | `#F4F7F9` | Secondary light card/pill fill (`--pf-mist` cool mist) |
| `--card` | `#FFFFFF` | Cards/sheets/menus |
| `--ink` | `#0B192C` | Primary text & headings (`--pf-navy`) |
| `--ink-soft` | `#5B6B7C` | Secondary text (`--pf-ink-soft`) |
| `--court` | `#0B192C` | Primary brand / main buttons & dark feature containers (`--pf-navy`) |
| `--court-dark` | `#13294B` | Primary hover/pressed (`--pf-navy-hover`; paired with `rgba(2, 6, 23, 0.45)` / `#020618` photo scrims) |
| `--ball` | `#D6F23A` | Accent pop: hero status dot, selected time chip, highlights, confetti |
| `--sky` | `#3BA3E6` | Secondary accent fills / borders (outdoor tag, checked-in tint) |
| `--sky-ink` | `#0C5F96` | Accessible AA ink companion for `--sky` text on light surfaces |
| `--clay` | `#E8573C` | Error / destructive borders & light tint fills |
| `--clay-ink` | `#B4321B` | Accessible AA ink & solid destructive button surface (with `#FFFFFF`) |
| `--amber` | `#F2B233` | Rating stars, held / pending borders & tint fills |
| `--amber-ink` | `#8A5A00` | Accessible AA ink companion for `--amber` text on light surfaces |
| `--line` | `#E6EAF0` | Borders/dividers (`--pf-line`) |
| `--frost` | `rgba(255, 255, 255, 0.15)` | Translucent glass pill fill on photos (`--pf-frost-strong` `0.20`, border `0.25`–`0.30`) |
| `--ease-out` | `cubic-bezier(0.23, 1, 0.32, 1)` | Micro-interaction easing curve (150ms compositor transforms) |

Status colors (calendar and chips): free = `--ball` tint, held/pending = `--amber` / `--amber-ink`, confirmed = `--court`, checked-in = `--sky` / `--sky-ink`, no-show/late = `--clay` / `--clay-ink`, closed = hatched gray. Never rely on color alone: add icon or label. Always pair light backgrounds with `--ink`, `--court-dark`, or `-ink` tokens to maintain WCAG 2.2 AA contrast (≥ 4.5:1 normal text).

### 2.2 Typography (Google Fonts)
- Display/headings: **Bricolage Grotesque** (bold, characterful).
- Body/UI: **DM Sans** (or Inter). Numbers (prices, timers): tabular figures.
- Scale: 14/16 body, 20/24 section, 32–48 hero. Money always `₱1,200` format, no decimals unless needed.

### 2.3 Shape and motion
- Radius 16px cards, 999px chips/buttons. Soft shadows, thin `--line` borders.
- Motion: 150–250ms ease-out transitions; one signature animation (ball bounce) used sparingly. **Respect `prefers-reduced-motion`** (disable non-essential motion).
- Skeleton loaders instead of spinners. Optimistic UI where safe.

## 3. Roles and surfaces

| Surface | Users | Device priority |
|---|---|---|
| Customer site (public) | Players, guests | Phone first (`360px`+), scales cleanly to desktop |
| Front Desk workspace (admin app) | Staff at the counter | Tablet + desktop priority; **fully responsive on mobile phones (`360px`+)** |
| Admin workspace (admin app) | Owner/manager | Desktop + tablet priority; **fully responsive on mobile phones (`360px`+)** |

The admin app has two workspaces switched by a toggle at the top of the sidebar: **Front Desk** (daily operations) and **Admin** (configuration, reports). Staff default to Front Desk; owners can switch.

## 4. Click budget (hard targets)

| Journey | Target |
|---|---|
| New customer, court secured | **2 taps + 2 fields** (tap time chip → enter name + phone → tap "Hold my court"). Defaults pre-set: today or next day with slots, 60 min, any court |
| Returning customer (device remembered) | **2 taps** |
| Pay after hold | Upload proof + tap "I've paid" (separate step, 30-min timer) |
| Staff walk-in booking | ≤ 4 taps from calendar (tap empty slot → name/phone → tap Confirm) |
| Staff check-in | 1 tap on the booking card |
| Staff verify payment | 2 taps (open → Verify) |

Rule: any change that raises these numbers needs written justification.

## 5. Admin side — pages (build this first)

### 5.1 Global shell
- Left sidebar with workspace toggle (Front Desk / Admin), top bar with date jump, global search (customer name/phone/booking ref), notifications bell (new payment proofs, late rentals), user menu.
- Tablet (`md`–`lg`): sidebar collapses to icon rail; all primary actions reachable with one thumb.
- Mobile (`< 768px`, down to `360px`): sidebar becomes a slide-over drawer toggled from a sticky top bar (`>= 44px` tap target); workspace toggle (Front Desk / Admin) remains accessible at the top of the drawer and top bar.
- Responsive views on phones (`< 768px`):
  - **Calendar**: switches cleanly from multi-court columns to a single-court selector or vertical time-ordered agenda view so cards never squish or force page-wide horizontal scroll; drag-to-move is paired with a tap-driven **Move** action in the booking drawer.
  - **Tables & boards** (Rentals board, Customers, Pricing, Reports, Audit log): stack into readable mobile cards/accordion rows (or horizontally scrollable inner containers with sticky labels), never overflowing the viewport.
  - **Drawers & modals** (Booking drawer, Walk-in slide-over): full-width / bottom-sheet layout on mobile using `100dvh`, `env(safe-area-inset-bottom)`, and `>= 16px` input font sizes to prevent iOS Safari auto-zoom.
- Keyboard shortcuts on desktop (`N` new booking, `/` search, `T` jump to today, `←/→` change day) are progressive enhancements only — every action must have a visible touch button.
- Toasts with **Undo** for reversible actions (cancel, move, check-in).
- Live updates: Livewire polling every ~15 s on dashboard/calendar/queues (WebSockets later).

### 5.2 Front Desk workspace
| Page | What it shows | Primary actions |
|---|---|---|
| **Today (dashboard)** | Big "Upcoming today" list, KPI tiles (bookings today, courts in use now, payments waiting, rentals overdue), activity feed | Tap a booking → drawer; quick "New booking" |
| **Calendar** | Day view, court columns × time rows, color by status; week view secondary; filters (court type, status); drag to move; tap empty slot to book | New booking, Check in, Extend, Move, Cancel, No-show, Add rental, Record payment |
| **New booking (walk-in)** | Slide-over: customer autocomplete (phone first), court/time/duration, rentals, payment method, total | Confirm (cash = confirmed instantly) |
| **Payments queue** | Cards with proof image, amount, reference, booking summary, time-left on hold | Verify, Reject (reason), Open booking |
| **Rentals board** | Columns: Reserved → Out → Due soon → Late; item, qty, customer, due time, fee accrued | Issue, Return, Waive fee, Mark lost/damaged |
| **Customers** | Search/list, booking history, no-show count, notes | Add note, Block (admin only) |
| **Open play** (Phase 1.5) | Session list + roster | Create session, Mark attended |

### 5.3 Admin workspace
| Page | Purpose |
|---|---|
| **Courts** | Add/edit, active toggle, type, surface, notes, display order |
| **Pricing** | Default price + rules table (court/day/time/price/priority) with a live "price preview" for any slot |
| **Hours & closures** | Weekly hours, holidays, maintenance blocks |
| **Rental inventory** | Items, stock, price per block, late fee, deposit, active |
| **Settings** | All spec §7.1 limits, payment instructions + QR image, cancellation text, venue info |
| **Site & branding** | Venue name, logo, hero photo, colors (limited to token overrides), FAQ/rules text, announcement banner (customer site content, no code needed) |
| **Staff** | Create/deactivate staff, reset password, role |
| **Reports** | Date range; revenue by day/court/method; occupancy by hour (heatmap); no-show + cancellation rate; rental revenue; CSV export |
| **Audit log** | Who changed what, filterable |

### 5.4 Admin UX details
- Booking drawer (slide-over, not a new page) with status timeline and every action; audit history at the bottom.
- Calendar cards show: customer name, duration, status icon, rental/payment badges (e.g., "₱ pending", "paddles ×2").
- Empty states always have one clear action ("No bookings yet — add the first one").
- Confirmations only for destructive actions (cancel/no-show), and always with a reason field.
- Density toggle (comfortable/compact). Light theme default; dark theme optional later.

## 6. Admin build order (so you see the full picture early)

1. Auth, roles, shell + workspace toggle, design tokens, seeders.
2. Config pages: Courts, Hours/closures, Pricing (with preview), Rental inventory, Settings.
3. Calendar + booking drawer + walk-in booking (uses `BookingService` with the DB-enforced no-double-booking rule).
4. Payments queue.
5. Rentals board.
6. Customers.
7. Today dashboard.
8. Reports, audit log, site & branding.
9. Customer-facing contract endpoints (§9) with tests, even though the customer UI comes later.

## 7. Customer side — pages (build later)

Guiding shape: **one home screen does the whole booking**, a bottom sheet collects details, then payment, then a "pass".

### 7.1 Book (home)
1. **Framed Editorial Hero, live and alive.** Full-width `max-w-7xl` rounded `--court` photo stage (`public/images/hero-court.webp` fallback or admin-uploaded `$heroImageUrl` behind dark navy/slate scrim for >= 8:1 contrast), centered display headline (`Bricolage Grotesque` `text-4xl`–`6xl`), live status pill ("2 of 4 courts in play"), dual high-contrast pill CTAs (`First available slot` in `--ball` + `Drop-in Open Play` in `--paper`), bottom-left glass reassurance pill, and bottom-right floating Open Play / Quickest Opening card.
2. **Date strip.** Next 7 days as chips with availability dots; default = today (or next day with openings). Not a month grid.
3. **Duration stepper.** 60 min preselected; +/− in slot steps within limits.
4. **Time chips** grouped Morning / Afternoon / Evening, each chip shows the price; taken times hidden or disabled (never a grid of courts). "First available" SVG shortcut button.
5. **Optional chips (no extra screens):** Any court / Indoor / Outdoor; "Add paddles/balls" toggle that expands inline with live stock.
6. Sticky bottom bar: "Thu 7:00–8:00 PM • ₱400 — Continue".
7. **Below-the-fold Club Editorial Showcase (zero extra booking clicks):** Live Open Play mixer feed, 3-card Bento "About Pikolbol" (`--court-dark` QR card + `court-surface.webp` photo card + subtle court-line card), dark `--court-dark` 6-tile club feature band, 2-card courts & Open Play photo showcase (`court-surface.webp`, `social-rally.webp`), mid-page rally CTA banner, split sticky FAQ `<details>` accordion, and 2-card Bento footer.

### 7.2 Confirm sheet (bottom sheet, same page)
Summary, name, phone (autofill if remembered), rental add-ons, final price breakdown (no surprises), cancellation policy in one line, **Hold my court**. Court is auto-assigned in the background.

### 7.3 Pay
Countdown ring ("Pay within 28:41"), amount with Copy button, venue QR (GCash/Maya) and bank details, reference field, proof upload, **I've paid**. Clear states: waiting for verification → confirmed.

### 7.4 Booking pass (the wow moment)
Ticket-style card: big time, venue, assigned court, QR for check-in, status, Add to calendar, Get directions, Share ("Booked 7PM — who's in?"), Cancel/Move (shows policy and cutoff). Celebration on confirmation (ball bounce/confetti, ≤ 1.2 s, skippable, reduced-motion safe).

### 7.5 Find my booking
Via the private link sent by email/SMS or by phone number + booking reference. Lists upcoming bookings; Rebook button.

### 7.6 Venue info
Hours, map/directions, house rules, rental prices, FAQ, contact (Facebook/Viber), parking notes.

### 7.7 Later (Phase 1.5+)
Open play board (join/leave, spots left), saved profile/skill level, streaks and "games played" badges, referral share cards.

### 7.8 Wow ideas ranked (cheap → fancy)
1. Live court status hero (cheap, high impact).
2. Hold countdown ring + satisfying confirmation pass with QR (cheap).
3. Shareable booking card image generated server-side (medium).
4. "First available" one-tap booking (cheap).
5. Weather-aware banner: "Rain today — indoor courts only" (medium; only if the venue has outdoor courts).
6. Playful empty/loading states and microcopy (cheap).
Skip for v1: heavy 3D, auto-playing video backgrounds, social feeds, chat.

## 8. Customer UX rules

- Page loads fast on mobile data (budget: first render < 2 s on 4G; images compressed/WebP; no heavy libraries).
- No popups, newsletter prompts, or cross-sells in the booking path.
- Inline validation, specific error messages ("That time was just taken — here are the nearest options"), never a dead end.
- Accessible: semantic HTML, focus states, labels, AA contrast, tap targets ≥ 48px, screen-reader names on chips.
- Language: English default, copy kept in a lang file so Filipino/Bisaya can be added later.
- Cancellation/refund policy stated identically everywhere (booking screen, pass, emails) — one source of truth from settings.

## 9. Spec deltas and customer-facing contract (implement during the admin phase)

Changes to `spec.md`:
1. **Customer availability** = time-block list with auto court assignment; customers do not choose court numbers (optional preference: any/indoor/outdoor). Staff calendar keeps the full court grid.
2. **Auto-assignment rule:** inside the booking transaction, pick the first free court (by `sort_order`) that fits all slots; prefer a court whose neighboring slots are already booked (reduces fragmented gaps). The DB unique constraint on `booking_slots(court_id, slot_start)` remains the final guard; retry once with the next court on a conflict.
3. **Guest identity:** customers are identified by normalized phone. Add `bookings.public_token` (unguessable random string, unique) used in private manage links; never expose sequential IDs publicly. Optional account later ("save my details").
4. **Hold first, pay second** is already spec §7.2; keep `payment_hold_minutes` visible in the UI.
5. Add `site_settings` (branding, venue content, announcement) editable from the Admin workspace.

Customer-facing JSON/Livewire contract (stable, tested, no UI dependency):
- `GET availability?date=&duration=&preference=` → list of start times with price, grouped by period, plus `first_available`.
- `POST holds` {start_at, duration, preference, name, phone, rentals[]} → booking (`pending_payment`), `public_token`, `hold_expires_at`, total breakdown.
- `POST bookings/{token}/payment` {method, reference, proof} → `pending_verification`.
- `GET bookings/{token}` → status, pass data (QR payload, assigned court, times).
- `POST bookings/{token}/cancel` → applies policy.
- `GET venue` → hours, branding, rules, announcement.
Rate-limit all public endpoints; validate and normalize phone; no secrets or internal IDs in responses.

## 10. PROMPT — Admin UI (run now)

```
You are building the ADMIN side of a pickleball venue management web app. Read spec.md and design-brief.md fully first. Stack: Laravel, Livewire, Blade, Tailwind, MySQL.

Build in this order and stop after each step for me to review: (1) auth, roles, app shell with the Front Desk/Admin workspace toggle and design tokens from design-brief §2, seeders; (2) config pages: Courts, Hours & closures, Pricing with live price preview, Rental inventory, Settings; (3) Calendar day view with booking drawer, walk-in booking slide-over, check-in, extend, move, cancel, no-show — all via a BookingService using one DB transaction and the unique booking_slots(court_id, slot_start) constraint; (4) Payments queue; (5) Rentals board with time limits and late fees; (6) Customers; (7) Today dashboard; (8) Reports + audit log + Site & branding.

Rules: mobile-responsive, tablet-first admin layout (must work cleanly from 360px phones up to desktop: slide-over nav drawer on mobile, single-court/agenda calendar fallback on narrow screens, stacked card fallbacks for tables, 100dvh full-width drawers, >= 44px touch targets, >= 16px mobile inputs, zero page-level horizontal overflow, and visible tap buttons for all keyboard-shortcut or drag actions). Keyboard shortcuts (N, /, T), toasts with Undo, empty states with one action, live refresh by Livewire polling. Money in integer centavos, times stored UTC and shown Asia/Manila. Every staff mutation writes an audit_logs row. Authorization via policies. Include the customer-facing contract endpoints from design-brief §9 with feature tests, but do NOT build the customer UI yet. Write tests for every acceptance criterion in spec.md §13. Never put secrets or payment keys in code, repo, or frontend; use .env on the server only. Ask me before making any decision that is not covered by the two documents.
```

## 11. PROMPT — Customer UI (run later, after the admin side is approved)

```
Build the CUSTOMER-facing pages for the pickleball web app using the existing backend contract (design-brief §9). Read spec.md and design-brief.md first. Stack: Laravel Blade + Livewire + Alpine + Tailwind. Mobile-first (360px), no heavy libraries.

Visual direction: "Modern Social Club" — crisp white & cool mist surfaces (#FFFFFF / #F4F7F9), deep club navy (#0B192C / #13294B), slate secondary ink (#5B6B7C), volt ball-yellow accents (#D6F23A), Bricolage Grotesque headings + DM Sans body, 16px radius cards, pill buttons, tokens from design-brief §2.1. Playful microcopy, light Taglish allowed.

Build ONE home screen that does the whole booking: live court-status hero (illustrated, subtly animated), 7-day date strip with availability dots, duration stepper (60 min default), time chips grouped Morning/Afternoon/Evening showing price, a "First available" button, optional Any/Indoor/Outdoor chips, inline rental toggle with live stock, sticky bottom CTA. Details (name + phone) are collected only in a bottom sheet after a time is chosen; button text "Hold my court". No forced account, no court numbers, no month grid, no popups. Then: Pay screen (countdown ring, copy amount, QR, proof upload, "I've paid"), Booking pass (ticket style with QR, add-to-calendar, directions, share, cancel/move with policy), Find my booking, Venue info. Add a short celebration animation on confirmation (<1.2 s, skippable, respects prefers-reduced-motion).

Click budget: new customer 2 taps + 2 fields to hold a court; returning customer 2 taps. Show the final price before the hold button. Specific, recoverable error messages (e.g., slot just taken → offer nearest times). Accessibility: AA contrast, 48px targets, labels, focus states. Performance: first render < 2 s on 4G. Rate-limit and validate everything server-side. Never expose secrets, payment keys, or sequential IDs in the frontend; use the public_token for private links. Ask before deviating from the documents.
```
