# Pikolbol — Pages Inventory & UI Upgrade Plan

> Master checklist of every **Landing Page**, **Customer UI**, **Auth**, **Front Desk**, and **Club Admin** page in Pikolbol, grounded in `routes/web.php`, `design-brief.md`, `spec.md`, and `AGENTS.md`.

---

## 1. Cross-App Upgrade Priorities (All Surfaces)

1. **Unify Theme Tokens (`app.css` -> `design-brief.md` Landing Palette):**
   - `design-brief.md` §2.1 now uses the landing page palette (`#FFFFFF` `--paper`, `#F4F7F9` `--mist`, `#0B192C` `--ink` / `--court`, `#13294B` `--court-dark`, `#5B6B7C` `--ink-soft`, `#E6EAF0` `--line`, `#D6F23A` `--ball`, `#F2B233` `--amber`).
   - **Gap:** `resources/css/app.css`, `tests/Feature/DesignTokensTest.php`, `<meta name="theme-color" content="#0E5A44">` in layouts, and hardcoded `#093D2E` / `#0E5A44` photo gradients in Blade views still use the earlier emerald-green / warm-paper tokens (`#FAF7F0`, `#0E5A44`, `#093D2E`).
   - **Upgrade:** Migrate CSS variables in `resources/css/app.css`, add `--mist`, replace hardcoded `#093D2E` gradient scrims with `--court` / `--court-dark` / `#020618`, update `theme-color` meta tags to `#0B192C`, and update `DesignTokensTest.php` + rebuild `rtk pnpm run build`.
2. **Mobile-First & Touch Standards (`360px`+):**
   - Zero page-level horizontal overflow, `100dvh` full-height overlays/drawers, `>= 16px` mobile inputs, `>= 48px` customer tap targets (`min-h-12`), `>= 44px` admin tap targets (`min-h-11`), `prefers-reduced-motion` support, and visible tap buttons for every keyboard/drag action.
3. **Brand Consistency (`Pikolbol`):**
   - Replace remaining `Picklefit` copy, US `$` pricing text, and Jakarta placeholder address in `public/landing.html` (or convert to dynamic Blade backed by `SiteSettingService`) with `Pikolbol` and Philippine Peso (`₱`) / venue settings.

---

## 2. Landing Page Face

| Route (`Name`) | Source Files | Auth / Middleware | Current State | Planned Upgrade |
|---|---|---|---|---|
| `GET /` (`home`) | `public/landing.html`, `resources/css/landing.css`, `public/css/landing.css` | Public | Static HTML up to section 8 (`#amenities` Facilities carousel `01 / 04`). Uses `#0B192C` navy / `#FFFFFF` / `#F4F7F9` / `#D6F23A` theme. Hero `"Book a Court"`, membership `"Get Exclusive Access"`, and 6 `"See more"` links point to `/book`. | 1. Fix remaining `Picklefit` title/OG/alt/social-label copy and `$50` announcement text to `Pikolbol` / `₱` club copy.<br>2. Add bottom sections (`00:11–00:25`): Testimonials (`Alan Rivera` / local player stories), 3-tier Membership Pricing (`₱`), 2-column FAQ Accordion, Pre-Footer CTA (`BOOK YOUR SESSION` -> `/book`), and Dark Footer with working newsletter signup.<br>3. Upgrade Facilities carousel (`#amenities`) with smooth horizontal `translate3d` slide track + pagination dots/pills (keeping swipe, keyboard arrows, and `01 / 04` counter).<br>4. Optionally migrate `landing.html` -> `resources/views/landing.blade.php` wired to `SiteSettingService` so Admin `Site & Branding` edits reflect on `/` without editing static HTML. |
| *Legacy / Unrouted* | `resources/views/welcome.blade.php` | None (not in `routes/web.php`) | Earlier Blade landing prototype. | Remove or archive once `/` Blade or static landing upgrade is finalized. |

---

## 3. Customer UI & Auth Pages

### Shared Customer & Auth Shells
- **Customer Shell:** `resources/views/layouts/customer.blade.php` — sticky header with desktop pills + `md:hidden` slide-down drawer, announcement bar, and dark full-bleed footer + newsletter.
  - **Upgrade:** Switch `var(--court-dark)` / `var(--paper)` tokens to `#0B192C` / `#FFFFFF` / `#F4F7F9`, update `<meta name="theme-color">` to `#0B192C`, wire the footer newsletter form to a real backend endpoint/Livewire action instead of client-only state, and align nav links cleanly between `/` (Home) and `/book` (Book).
- **Guest Auth Shell:** `resources/views/layouts/guest.blade.php` — Vite + Livewire styles in `<head>`, `viewport-fit=cover`, centered `100dvh` layout.
  - **Upgrade:** Sync `--paper` (`#FFFFFF` / `#F4F7F9` backdrop), `--court` (`#0B192C`), and `theme-color` (`#0B192C`).

### Customer Routes

| Route (`Name`) | Livewire / Controller | Blade View | Middleware | Planned Upgrade |
|---|---|---|---|---|
| `GET /book` (`customer.book`) | `App\Livewire\Customer\Book` | `resources/views/livewire/customer/book.blade.php` | Public | 1. Restyle from `#0E5A44`/`#093D2E` green to `design-brief.md` Navy/Mist/Volt palette (keep `#D6F23A` selected time chips & hero CTA).<br>2. Decide whether below-the-fold marketing sections (`#facilities` carousel, Testimonials, Pricing, FAQ, Pre-footer) stay concise on `/book` or link cleanly to `/` so `/book` stays laser-focused on the 2-tap booking workbench.<br>3. Preserve 7-day date strip, duration stepper, period time chips, inline rentals, sticky bottom bar, and `100dvh` confirmation bottom sheet. |
| `GET /open-play` (`customer.open-play`) | `App\Livewire\Customer\OpenPlayBoard` | `resources/views/livewire/customer/open-play-board.blade.php` | Public | 1. Apply navy/mist theme & crisp skill-level filter pills (Beginner / Intermediate / Open).<br>2. Add live spots-remaining progress bar and 2-tap join drawer with instant pass link. |
| `GET /find-booking` (`customer.find`) | `App\Livewire\Customer\FindBooking` | `resources/views/livewire/customer/find-booking.blade.php` | Public | 1. Restyle upcoming/past booking cards with navy status badges & `--line` (`#E6EAF0`) borders.<br>2. Add quick 1-tap "Open Pass" and "Rebook same slot" actions cleanly on mobile cards. |
| `GET /venue` (`customer.venue`) | `App\Livewire\Customer\VenueInfo` | `resources/views/livewire/customer/venue-info.blade.php` | Public | 1. Restyle hero banner and operating hours / rental pricing / house rules cards in `#0B192C` + `#F4F7F9`.<br>2. Surface Facilities preview & parking/map card cleanly above FAQ. |
| `GET /profile` (`customer.profile`) | `App\Livewire\Customer\Profile` | `resources/views/livewire/customer/profile.blade.php` | `auth` | 1. Upgrade saved player details, stats/streaks summary, and booking history table/cards to navy/mist palette.<br>2. Add mobile card view for booking history (`< 640px`). |
| `GET /bookings/{token}/pay` (`customer.pay`) | `App\Livewire\Customer\PayBooking` | `resources/views/livewire/customer/pay-booking.blade.php` | Public (`public_token`) | 1. Restyle countdown ring banner in `#0B192C` navy with `--ball` (`#D6F23A`) timer accent.<br>2. Improve GCash/Maya QR payment card + 1-tap Copy amount/number feedback + accessible mobile upload dropzone (`min-h-12`). |
| `GET /bookings/{token}` (`customer.pass`) | `App\Livewire\Customer\BookingPass` | `resources/views/livewire/customer/booking-pass.blade.php` | Public (`public_token`) | 1. Restyle ticket-style pass card with perforated divider, high-contrast QR check-in block, `--ball` confirmation badge, and reduced-motion-safe celebration pulse.<br>2. Ensure `Add to calendar`, `Get directions`, `Share`, and `Cancel/Move` buttons stay `>= 48px` cleanly wrapped on `360px`. |
| `GET /bookings/{token}/calendar.ics` (`customer.ics`) | `App\Http\Controllers\Customer\BookingIcsController` | — (`.ics` download) | Public (`public_token`) | Keep UTC/Asia/Manila `.ics` export intact; verify venue title/location pulls from `SiteSettingService`. |

### Auth Routes

| Route (`Name`) | Livewire Class | Blade View | Middleware | Planned Upgrade |
|---|---|---|---|---|
| `GET /login` (`login`) | `App\Livewire\Auth\Login` | `resources/views/livewire/auth/login.blade.php` | `guest` | Restyle card borders (`#E6EAF0`), focus rings (`#0B192C`), and primary submit button (`bg-[#0B192C]` / hover `#13294B`) to match `landing.html`. |
| `GET /register` (`register`) | `App\Livewire\Auth\Register` | `resources/views/livewire/auth/register.blade.php` | `guest` | Add matching `Pikolbol` circular badge header + `"Book a court"` link (`route('customer.book')`) matching `login.blade.php`, and align colors with `#0B192C`. |
| `GET /forgot-password` (`password.request`) | `App\Livewire\Auth\ForgotPassword` | `resources/views/livewire/auth/forgot-password.blade.php` | `guest` | Align status banner & primary button to `#0B192C` / `#F4F7F9` theme tokens. |
| `GET /reset-password/{token}` (`password.reset`) | `App\Livewire\Auth\ResetPassword` | `resources/views/livewire/auth/reset-password.blade.php` | `guest` | Align form inputs (`>= 16px`), labels, and `#0B192C` submit CTA with unified auth layout. |
| `POST /logout` (`logout`) | Closure (`routes/web.php`) | — | `auth` | Keep session invalidation + redirect to `login`. |

---

## 4. Staff / Front Desk & Club Admin UI

### Shared Staff & Admin Shell
- **Admin Shell & Icons:** `resources/views/layouts/admin.blade.php`, `resources/views/layouts/partials/admin-icon.blade.php`
  - **Current State:** Grouped `Front Desk` / `Club Admin` sidebar with collapse rail, mobile `< 768px` slide-over drawer (`100dvh`), top-bar date jump / global search / pending payments bell, and `"View player site"` link (`route('home')`).
  - **Upgrade:** Transition sidebar active pills, top-bar buttons, and status badges from green/warm-paper (`#0E5A44` / `#FAF7F0`) to crisp `#FFFFFF` cards on `#F4F7F9` workspace canvas with `#0B192C` active states and `#E6EAF0` hairlines, while keeping semantic status colors (`--ball`, `--amber`, `--sky`, `--clay`).

### Front Desk Workspace (`middleware: auth, role:staff,admin`)

| Route (`Name`) | Livewire Class | Blade View | Planned Upgrade |
|---|---|---|---|
| `GET /front-desk` (`front-desk`) | `App\Livewire\FrontDesk\Today` | `resources/views/livewire/front-desk/today.blade.php` | 1. Restyle KPI tiles (Bookings today, Courts in use, Payments waiting, Overdue rentals) using `#FFFFFF` cards on `#F4F7F9` canvas.<br>2. Enhance quick check-in / collect payment 1-tap row actions and mobile stacked cards (`360px`). |
| `GET /front-desk/calendar` (`front-desk.calendar`) | `App\Livewire\FrontDesk\Calendar` | `resources/views/livewire/front-desk/calendar.blade.php` | 1. Update multi-slot `rowspan` court grid & mobile single-court/agenda view with navy/mist surface contrast.<br>2. Keep keyboard shortcuts (`N`, `/`, `T`, `←/→`), walk-in slide-over (`?walkin=1`), booking detail drawer, and undo toasts snappy (`150ms` `--ease-out`). |
| `GET /front-desk/payments` (`front-desk.payments`) | `App\Livewire\FrontDesk\PaymentsQueue` | `resources/views/livewire/front-desk/payments-queue.blade.php` | 1. Improve proof image lightbox/preview modal (`100dvh` mobile-safe) paired with protected `/payments/{payment}/proof` route.<br>2. Clear 2-tap `Verify` / `Reject (with reason)` buttons with `min-h-11` targets. |
| `GET /front-desk/rentals` (`front-desk.rentals`) | `App\Livewire\FrontDesk\RentalsBoard` | `resources/views/livewire/front-desk/rentals-board.blade.php`, `partials/rental-card.blade.php` | 1. Restyle 4-stage pipeline columns (`Reserved` -> `Out` -> `Due soon` -> `Late`) with clean mobile segmented tabs (`< 768px`) so staff never scroll horizontally across columns.<br>2. Highlight accrued late fees (`--clay-ink`) and 1-tap Issue / Return / Waive actions. |
| `GET /front-desk/customers` (`front-desk.customers`) | `App\Livewire\FrontDesk\CustomersIndex` | `resources/views/livewire/front-desk/customers-index.blade.php` | 1. Add mobile summary cards replacing dense tables on phones.<br>2. Surface no-show counter badge, booking history drawer, and staff notes cleanly. |
| `GET /front-desk/open-play` (`front-desk.open-play`) | `App\Livewire\FrontDesk\OpenPlayIndex` | `resources/views/livewire/front-desk/open-play-index.blade.php` | 1. Restyle session roster & attendance toggle buttons in `#0B192C` / `#F4F7F9`.<br>2. Add clear cap/waitlist counter and quick session creation drawer. |

### Club Admin Workspace (`middleware: auth, role:admin, can:admin-access`)

| Route (`Name`) | Livewire Class | Blade View | Planned Upgrade |
|---|---|---|---|
| `GET /admin` (`admin.dashboard`) | `App\Livewire\Admin\Overview` | `resources/views/livewire/admin/overview.blade.php` | Restyle executive summary cards & quick-setup links to `#0B192C` + `#F4F7F9` (`--line` `#E6EAF0`), verifying live DB counts and mobile 1-column/2-column grid flow. |
| `GET /admin/courts` (`admin.courts`) | `App\Livewire\Admin\CourtsIndex` | `resources/views/livewire/admin/courts-index.blade.php` | Polish Indoor/Outdoor toggles, display sort order controls (tap up/down + input), and mobile card layout. |
| `GET /admin/hours` (`admin.hours`) | `App\Livewire\Admin\HoursIndex` | `resources/views/livewire/admin/hours-index.blade.php` | Improve weekly schedule grid + holiday/maintenance closure blocks on mobile viewports; also resolve pre-existing syntax error in `tests/Feature/Admin/HoursIndexTest.php` line 50. |
| `GET /admin/pricing` (`admin.pricing`) | `App\Livewire\Admin\PricingIndex` | `resources/views/livewire/admin/pricing-index.blade.php` | Highlight live "Price Preview" simulator card in `--mist` (`#F4F7F9`) and clean rule priority badges. |
| `GET /admin/rentals` (`admin.rentals`) | `App\Livewire\Admin\RentalsIndex` | `resources/views/livewire/admin/rentals-index.blade.php` | Restyle stock/deposit/late-fee config table + mobile cards (`min-h-11` active toggle & edit button). |
| `GET /admin/branding` (`admin.branding`) | `App\Livewire\Admin\SiteBrandingIndex` | `resources/views/livewire/admin/site-branding-index.blade.php` | Connect default color token presets to the new `#0B192C` / `#13294B` / `#D6F23A` theme and add live preview card for Hero + Announcement bar. |
| `GET /admin/settings` (`admin.settings`) | `App\Livewire\Admin\SettingsIndex` | `resources/views/livewire/admin/settings-index.blade.php` | Group hold window, QR payment upload, cancellation copy, and venue contact sections into crisp `#FFFFFF` cards with sticky Save bar on mobile. |
| `GET /admin/staff` (`admin.staff`) | `App\Livewire\Admin\StaffIndex` | `resources/views/livewire/admin/staff-index.blade.php` | Restyle role badges (`admin` / `staff`), active toggles, and password-reset modal (`100dvh` mobile-safe). |
| `GET /admin/reports` (`admin.reports`) | `App\Livewire\Admin\ReportsIndex` | `resources/views/livewire/admin/reports-index.blade.php` | Restyle revenue KPI cards, hourly occupancy heatmap, cancellation/no-show breakdown, and CSV export CTA in `#0B192C` / `#F4F7F9`. |
| `GET /admin/audit-log` (`admin.audit-log`) | `App\Livewire\Admin\AuditLogIndex` | `resources/views/livewire/admin/audit-log-index.blade.php` | Add clean filter chips + expandable before/after JSON diff cards for mobile (`< 768px`) and sticky-header table on desktop. |

### Supporting Non-Page Routes
- `GET /payments/{payment}/proof` (`payments.proof`) -> `App\Http\Controllers\PaymentProofController` (`auth`) — private proof image streaming.
- `resources/views/mail/booking-notification.blade.php` — email template (sync accent color header to `#0B192C` + `#D6F23A`).

---

## 5. Upgrade Execution Order & Verification Gate

1. **Phase 1 — Theme Foundation:** Update `resources/css/app.css`, `tests/Feature/DesignTokensTest.php`, and shared layouts (`customer.blade.php`, `guest.blade.php`, `admin.blade.php`) to the `#0B192C` / `#FFFFFF` / `#F4F7F9` / `#D6F23A` palette from `design-brief.md` §2.1, then run `rtk pnpm run build`.
2. **Phase 2 — Landing Page Face (`/`):** Complete brand alignment (`Pikolbol`, `₱`), remaining sections (`00:11–00:25`), smooth Facilities carousel track, and optional dynamic Blade migration.
3. **Phase 3 — Customer & Auth Surfaces:** Sweep all 7 customer Livewire views + 4 auth views for `#0B192C` / `#F4F7F9` / `#E6EAF0` polish and `360px` touch verification.
4. **Phase 4 — Front Desk & Admin Surfaces:** Sweep all 6 Front Desk + 10 Admin views for visual consistency, mobile card/agenda fallbacks, and fix `tests/Feature/Admin/HoursIndexTest.php` line 50.
5. **Final Gate:** Run `rtk pnpm run build`, `rtk vendor/bin/pint --dirty --format agent`, `rtk php artisan test --compact`, and Playwright visual checks at `360x800` and `1440x900` across `/`, `/book`, `/login`, `/front-desk`, `/front-desk/calendar`, and `/admin`.
