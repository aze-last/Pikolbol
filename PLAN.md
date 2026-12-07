# Milestone 7 — Customer-Facing Backend Contract & Full Acceptance Suite (`PLAN.md`)

## Scope
Implement the rate-limited versioned JSON contract (`/api/v1/*`) specified in `design-brief.md` §9 and verify every requirement in `spec.md` §11, §12, and §13 (#1–#11) before pausing for client review prior to Customer UI (M8).

## Tasks

### T1 — Domain Polish: Neighbor Gap-Packing, Conflict Retry & Rental Public Code (TDD)
- Migration `database/migrations/2026_12_07_000007_add_code_to_rental_items_table.php` + `App\Models\RentalItem` auto-generated unique `code` (`Str::slug`) so public API responses never expose sequential IDs.
- Update `App\Services\BookingService`:
  - `findAvailableCourts()`: neighbor gap-packing tie-breaker (`[$prefScore, $gapScore, $court->sort_order, $court->id]`) + optional `$strictPreference` filter for `indoor`/`outdoor`.
  - `createBooking()`: retry auto-assignment across remaining candidate courts if `reserveSlots()` catches `SlotConflictException`.
  - `cancel(Booking $booking, ?User $actor = null, ?string $reason = null)`: support guest capability-token cancellations (`$actor === null`) with cutoff enforcement while protecting owned player bookings against other players.

### T2 — `GET /api/v1/venue` & `GET /api/v1/availability` (TDD)
- `App\Services\CustomerAvailabilityService`: single-pass batched query computing available time slots grouped into `morning`, `afternoon`, `evening` + `first_available` + nearest alternative start times + live rental stock (`< 1.5s` for 10 courts).
- Named rate limiters in `App\Providers\AppServiceProvider`: `public-read`, `public-hold`, `public-payment`, `public-cancel`.
- Wire `routes/api.php` in `bootstrap/app.php` (`apiPrefix: 'api'`) with `GET /api/v1/venue` (`CustomerVenueController`) and `GET /api/v1/availability` (`CustomerAvailabilityController`). Zero sequential IDs in responses.

### T3 — `POST /api/v1/holds`, `GET/POST /api/v1/bookings/{token}` Contract (TDD)
- FormRequests (`HoldBookingRequest`, `SubmitPublicPaymentRequest`, `CancelPublicBookingRequest`), `App\Http\Resources\CustomerBookingResource`, and `App\Http\Controllers\Api\V1\CustomerBookingController` & `CustomerHoldController`:
  - `POST /api/v1/holds`: normalized phone, auto-assigned court, optional rentals inside one DB transaction, returns `201` with `public_token`, `hold_expires_at`, breakdown; `409` + `nearest_times` on conflict; `422` on rule errors.
  - `GET /api/v1/bookings/{token}`: pass payload (`status`, assigned court name/type, Manila + UTC times, QR payload, totals, rentals, cancel eligibility); zero sequential IDs; `403`/`404` when an authenticated user accesses another user's booking.
  - `POST /api/v1/bookings/{token}/payment`: MIME (`jpg,jpeg,png,pdf`) & 5 MB guard -> `PaymentGateway::submitProof` -> `pending_verification`.
  - `POST /api/v1/bookings/{token}/cancel`: cutoff policy enforcement via `BookingService::cancel`.

### T4 — Spec §13 Acceptance Matrix (#1–#11) & Non-Functional Tests
- `tests/Feature/Api/CustomerBookingContractTest.php`
- `tests/Feature/SpecAcceptanceMatrixTest.php`: explicit end-to-end verification of all 11 criteria in `spec.md` §13, Manila/UTC midnight boundary tests, and 10-court `< 1.5s` availability benchmark.

### T5 — Final M7 Verification & Exit Gate
- `rtk pint --dirty --format agent`
- `rtk php artisan test --compact`
- `rtk pnpm run build`
- `rtk php artisan migrate --no-interaction; rtk php artisan db:seed --no-interaction`
- `rtk run powershell -NoProfile -ExecutionPolicy Bypass -File .\.agents\team\diff-scan.ps1` -> `RESULT: GREEN`
- Mark M7 `[x]` Done in `progress.md` and stop for client review before M8.
