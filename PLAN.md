# PLAN.md — Pikolbol Milestone M2

**Scope: M2 ONLY — Venue Configuration & Admin CRUD**
**Preceded by:** M1 complete (Laravel 13, PHP 8.4, Livewire 4.4.11, Tailwind v4, PHPUnit 12, User model with `#[Fillable]` / `#[Hidden]`, `UserRole` enum, `/admin` middleware, admin layout).
**Following:** M3 (Customer-facing court booking).
**Reference:** `design-brief.md` §5.3, §6 #2, §10 step 2; `spec.md` §6, §7.1, §9.2.

## 1. Spec & Objective

Configure the venue administration backend: court types, operating hours, closures, price rules, rental inventory, venue settings, and staff accounts. All admin views must be mobile-first (360px+), responsive, and accessible. Every CRUD operation must write to `audit_logs`. Pricing uses integer centavos in Asia/Manila timezone.

## 2. Scoped Tasks

### T1 — M2 Schema, Enums, Models, Factories & VenueSeeder

**Files:**
- `app/Enums/CourtType.php` (`Indoor = 'indoor'`, `Outdoor = 'outdoor'`)
- `app/Enums/OvertimePolicy.php` (`Charge = 'charge'`, `Block = 'block'`)
- `database/migrations/YYYYMMDDHHMM_create_courts_table.php`
- `database/migrations/YYYYMMDDHHMM_create_operating_hours_table.php` (unique `day_of_week`)
- `database/migrations/YYYYMMDDHHMM_create_closures_table.php` (nullable `court_id` FK)
- `database/migrations/YYYYMMDDHHMM_create_price_rules_table.php` (nullable `court_id` FK)
- `database/migrations/YYYYMMDDHHMM_create_rental_items_table.php`
- `database/migrations/YYYYMMDDHHMM_create_settings_table.php` (unique `key`)
- `database/migrations/YYYYMMDDHHMM_create_audit_logs_table.php` (`user_id` nullable FK, `action`, `subject_type`, `subject_id`, `before_json`, `after_json`)
- `app/Models/Court.php` (`#[Fillable]`, explicit casts/return types)
- `app/Models/OperatingHour.php` (`#[Fillable]`, explicit casts/return types)
- `app/Models/Closure.php` (`#[Fillable]`, explicit casts/return types)
- `app/Models/PriceRule.php` (`#[Fillable]`, explicit casts/return types)
- `app/Models/RentalItem.php` (`#[Fillable]`, explicit casts/return types)
- `app/Models/Setting.php` (`#[Fillable]`, explicit casts/return types)
- `app/Models/AuditLog.php` (`#[Fillable]`, explicit casts/return types)
- `database/factories/CourtFactory.php`
- `database/factories/OperatingHourFactory.php`
- `database/factories/ClosureFactory.php`
- `database/factories/PriceRuleFactory.php`
- `database/factories/RentalItemFactory.php`
- `database/seeders/VenueSeeder.php` (called by `DatabaseSeeder`): idempotently seeds 4 courts (2 indoor, 2 outdoor), 7 `operating_hours` rows (`06:00`–`22:00`), sample peak/off-peak `price_rules`, sample `rental_items` (Paddle, Ball Set), and all `spec.md` §7.1 default `settings`.

**Test:** `php artisan test --filter=VenueSeederTest` — all seeds idempotent; `php artisan test --filter=CourtModelTest` — model attributes mass-assignable.

**Gate:** All migrations reversible; enum values match `spec.md`; factory states produce valid models; seeder is idempotent (re-run yields same row counts).

---

### T2 — `SettingService`, `AuditLogger` & `PricingService` (UTC -> Asia/Manila + Integer Centavos)

**Files:**
- `app/Services/SettingService.php`: `get(string $key, mixed $default = null)`, `getInt`, `getBool`, `set(string $key, mixed $value, ?User $actor = null)` + `defaults(): array` for all `spec.md` §7.1 keys.
- `app/Services/AuditLogger.php`: `log(?User $actor, string $action, Model $subject, ?array $before = null, ?array $after = null): AuditLog`.
- `app/Services/PricingService.php`: `hourlyRateFor(Court $court, CarbonInterface $slotStartUtc): int` and `slotPriceCentavos(Court $court, CarbonInterface $slotStartUtc, ?int $slotMinutes = null): int` + `quoteRangeCentavos(...)`. Converts `$slotStartUtc` to `Asia/Manila` before matching `day_of_week` & `start_time`/`end_time`, selects highest `priority` matching `PriceRule` (preferring court-specific tie-break or priority DESC, id ASC), falls back to `default_price_per_hour_centavos` (`30000`), uses integer math only (never floats).

**Test:** `php artisan test --filter=SettingServiceTest` — `getInt`/`getBool`/`set` + defaults match `spec.md` §7.1; `php artisan test --filter=AuditLoggerTest` — `log` writes valid `AuditLog`; `php artisan test --filter=PricingServiceTest` — `slotPriceCentavos` returns integer centavos, timezone conversion works, fallback to 30000.

**Gate:** All `SettingService` defaults present in `spec.md` §7.1; `AuditLogger` always writes to DB; `PricingService` uses integer centavos throughout; timezone conversion to Asia/Manila is correct; fallback default is exactly 30000 centavos (₱300.00).

---

### T3 — Admin Policies, Courts & Hours/Closures Livewire Pages

**Files:**
- `app/Policies/AdminConfigPolicy.php` (or model policies)
- `app/Livewire/Admin/CourtsIndex.php` (`GET /admin/courts`, name `admin.courts`): list/create/edit/toggle active/reorder courts; writes `audit_logs`; mobile-first card list (`< 768px`) + table (`md:+`), `>= 44px` tap targets, `>= 16px` inputs, no horizontal overflow at `360px`.
- `app/Livewire/Admin/HoursIndex.php` (`GET /admin/hours`, name `admin.hours`): weekly 7-day `operating_hours` editor (open/close/closed toggle) + `closures` CRUD (date, reason, all courts or specific court); writes `audit_logs`.

**Test:** `php artisan test --filter=CourtsIndexTest` — index/ create/ edit/ toggle function; mobile viewport `360px` no overflow. `php artisan test --filter=HoursIndexTest` — 7-day editor CRUD; closure CRUD; audit log written.

**Gate:** All Livewire components render without JS errors; mobile-first breakpoints honored; `>= 44px` tap targets; `>= 16px` input fonts; no horizontal overflow at `360px`; audit logs created on every write.

---

### T4 — Admin Pricing (+ Live Price Preview) & Rental Inventory Livewire Pages

**Files:**
- `app/Livewire/Admin/PricingIndex.php` (`GET /admin/pricing`, name `admin.pricing`): edit `default_price_per_hour_centavos`, CRUD `price_rules` (₱ display, stored integer centavos), plus **Live Price Preview** widget (select court + Manila date + time + duration -> shows matched rule & exact total in ₱ using `PricingService`).
- `app/Livewire/Admin/RentalsIndex.php` (`GET /admin/rentals`, name `admin.rentals`): CRUD `rental_items` (`stock_total`, `price_per_block_centavos`, `block_minutes`, `late_fee_per_block_centavos`, `deposit_centavos`, `is_active` toggle); writes `audit_logs`.

**Test:** `php artisan test --filter=PricingIndexTest` — Live Price Preview shows correct ₱ total; price_rule CRUD. `php artisan test --filter=RentalsIndexTest` — CRUD rental_items; audit logs.

**Gate:** Live Price Preview always shows exact total in ₱ (integer centavos / 100, rounded); price_rules stored as integer centavos; rental_item fields have valid constraints; audit logs written on every CRUD.

---

### T5 — Admin Settings, Staff Accounts & Sidebar Navigation Wiring

**Files:**
- `app/Livewire/Admin/SettingsIndex.php` (`GET /admin/settings`, name `admin.settings`): edit all `spec.md` §7.1 rules + venue info + payment instructions + payment QR upload (private disk `local`, image validation `<= 5 MB`); writes `audit_logs`.
- `app/Livewire/Admin/StaffIndex.php` (`GET /admin/staff`, name `admin.staff`): list staff/admin accounts, create staff/admin (phone normalized via `PhoneNormalizer`, role `Staff|Admin`, password), toggle `is_active` (prevent admin deactivating self), reset password; writes `audit_logs`.
- Update `resources/views/layouts/admin.blade.php` sidebar Admin links (`Overview`, `Courts`, `Hours & Closures`, `Pricing`, `Rental Inventory`, `Settings`, `Staff`) + `Admin\Overview` quick cards linking to these routes.

**Test:** `php artisan test --filter=SettingsIndexTest` — all `spec.md` §7.1 rules editable; QR upload validates `<= 5 MB`; `php artisan test --filter=StaffIndexTest` — create staff/admin with phone normalization; prevent self-deactivation; `php artisan test --filter=AdminLayoutTest` — sidebar links present and routing correctly.

**Gate:** Settings edit saves all `spec.md` §7.1 keys; QR upload rejects `> 5 MB`; staff creation normalizes phone via `PhoneNormalizer`; admin cannot deactivate self; Overview quick cards link to all five admin routes.

## 3. Edge Cases & Safety

- All `SettingService` defaults must be present in `spec.md` §7.1 — missing keys block PR merge.
- `PricingService` must never use float math; any `Carbon` comparison must convert to `Asia/Manila` first.
- `AuditLogger` must handle null `$before`/ `$after` gracefully.
- Mobile constraints: no horizontal overflow at `360px`; tap targets `>= 44px`; input fonts `>= 16px`; `prefers-reduced-motion` honored.
- Admin `StaffIndex` must prevent the last admin from deactivating themselves.
- All Livewire forms must include CSRF tokens; all write endpoints must validate authoriz