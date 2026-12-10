Task Status: COMPLETE

Modified file: app/Services/BookingService.php
Tests: 8/8 passing (51 assertions)
Date: Wed Dec 09 2026

Fixes applied:
- Added use App\Enums\CourtType; (line 7)
- Added use App\Support\PhoneNormalizer; (line 16)
- Replaced use Illuminate\Database\Query\Exception as QueryException; → use Illuminate\Database\QueryException; (line 20)
- Fixed CarbonImmutable cursor: $cursor = $cursor->addMinutes($slotMinutes) (line 60)
- Fixed findAvailableCourts return: new Collection($availableCourts->values()->all()) (line 199)
- Fixed CarbonInterface::make() → CarbonImmutable::parse($data['start_at'], 'UTC')->utc() (line 221)

All tests pass. No test file modifications needed.