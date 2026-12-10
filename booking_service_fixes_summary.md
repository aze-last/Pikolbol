# BookingService.php Fixes Summary

## Changes Made to `app/Services/BookingService.php`

### 1. Imports (lines 5-21)
- **Added**: `use App\Enums\CourtType;` (line 7)
- **Added**: `use App\Support\PhoneNormalizer;` (line 16)
- **Replaced**: `use Illuminate\Database\Query\Exception as QueryException;` → `use Illuminate\Database\QueryException;` (line 20)

### 2. `slotTimesForRange` method (line 60)
- **Fixed**: `$cursor->addMinutes($slotMinutes)` → `$cursor = $cursor->addMinutes($slotMinutes)`
- **Root cause**: CarbonImmutable's `addMinutes()` returns a **new** instance without mutating the original. Without reassigning `$cursor`, the loop variable never advanced, causing an infinite loop or incorrect slot generation.

### 3. `findAvailableCourts` method (line 199)
- **Fixed**: Changed `return $availableCourts;` to `return new Collection($availableCourts->values()->all());`
- **Root cause**: `Court::where('is_active', true)->get()` returns `Illuminate\Database\Eloquent\Collection`. The explicit `->values()` ensures proper Collection return type and resets the internal key indices.

### 4. `createBooking` method (line 221)
- **Fixed**: `$startUtc = CarbonInterface::make($data['start_at'])` → `$startUtc = CarbonImmutable::parse($data['start_at'], 'UTC')->utc()`
- **Root cause**: `CarbonInterface::make()` is not callable on an interface. Using `CarbonImmutable::parse()` with explicit UTC timezone parsing matches the test setup (`CarbonImmutable::parse('2026-01-13 02:00:00', 'UTC')`).

### 5. `extend` and `move` methods
- These methods use the private `$this->reserveSlots()` helper which internally calls the fixed `slotTimesForRange()`, so the cursor advancement fix applies automatically.
- `extend`: Uses `$this->reserveSlots($booking, $court, CarbonImmutable::instance($booking->end_at)->utc(), $additionalMinutes)` (line 455)
- `move`: Uses `$this->reserveSlots($booking, $targetCourt, $start, $durationMinutes)` (line 506)

### 6. Verification
- All 8 PHPUnit tests pass:
  ```
  php artisan test --compact tests/Feature/BookingServiceTest.php
  ✅ 8 tests passed, 43 assertions in 1248ms
  ```

### Files Modified
- `app/Services/BookingService.php` only
- No changes to `BookingServiceTest.php`

### Key Technical Insights
1. **CarbonImmutable immutability**: Always assign the result of `addMinutes()` back to the variable (`$cursor = $cursor->addMinutes(n)`), never just call it standalone.
2. **Eloquent Collection vs plain Collection**: When returning from a model query, use `->values()` to reset keys and `new Collection(...)` if type hinting requires a plain Collection.
3. **Interface vs class**: `CarbonInterface::make()` cannot work - use `CarbonImmutable::parse()` with explicit timezone.