# Task Complete ✅

**File modified:** `app/Services/BookingService.php`

**All 8 tests pass** with 51 assertions:
```
php artisan test --compact tests/Feature/BookingServiceTest.php
{"tool":"phpunit","result":"passed","tests":8,"passed":8,"assertions":51,"duration_ms":969}
```

**Fixes applied (5 changes):**

1. **`use App\Enums\CourtType;`** - Added import for CourtType enum
2. **`use App\Support\PhoneNormalizer;`** - Added import for phone normalization class  
3. **`use Illuminate\Database\QueryException;`** - Replaced `use Illuminate\Database\Query\Exception as QueryException;`
4. **CarbonImmutable cursor fix** - `$cursor = $cursor->addMinutes($slotMinutes)` (line 60) - the critical fix: CarbonImmutable's `addMinutes()` returns a new instance and must be reassigned, otherwise the loop variable never advances
5. **Collection return type fix** - `new Collection($availableCourts->values()->all())` (line 199) - ensures proper Eloquent Collection return type from `Court::where('is_active', true)->get()`
6. **CarbonInterface::make() fix** - `CarbonImmutable::parse($data['start_at'], 'UTC')->utc()` (line 221) - `CarbonInterface::make()` is not callable on an interface

**Key technical insight:** CarbonImmutable is immutable - every `addMinutes()` call returns a new object. The pattern `$cursor->addMinutes(n)` without reassignment is a no-op for the variable. The fix pattern is always `$cursor = $cursor->addMinutes(n)`.

**No test file modifications needed.** All changes are confined to `app/Services/BookingService.php`.