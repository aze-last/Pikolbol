<?php

namespace App\Livewire\Admin;

use App\Models\Closure;
use App\Models\Court;
use App\Models\OperatingHour;
use App\Services\AuditLogger;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class HoursIndex extends Component
{
    // use WithPagination;  // Removed

    public array $hours = [];

    public string $closureDate = '';

    public string $closureReason = '';

    public int|string|null $closureCourtId = null;

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeAdmin();

        $this->hours = OperatingHour::query()
            ->orderBy('day_of_week')
            ->get()
            ->keyBy('day_of_week')
            ->map(fn (OperatingHour $hour): array => ['day_of_week' => $hour->day_of_week, 'open_time' => substr((string) $hour->open_time, 0, 5), 'close_time' => substr((string) $hour->close_time, 0, 5), 'is_closed' => (bool) $hour->is_closed])
            ->all();

        // Fill missing days 0..6 with defaults
        for ($i = 0; $i < 7; $i++) {
            if (! isset($this->hours[$i])) {
                $this->hours[$i] = [
                    'day_of_week' => $i,
                    'open_time' => '06:00',
                    'close_time' => '22:00',
                    'is_closed' => false,
                ];
            }
        }

        // Ensure all 7 days are present and properly ordered
        $ordered = [];
        for ($i = 0; $i < 7; $i++) {
            $ordered[$i] = $this->hours[$i] ?? [
                'day_of_week' => $i,
                'open_time' => '06:00',
                'close_time' => '22:00',
                'is_closed' => false,
            ];
        }
        $this->hours = $ordered;
    }

    public function saveHours(AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $this->validate([
            'hours.0.open_time' => 'required|date_format:H:i',
            'hours.0.close_time' => 'required|date_format:H:i',
            'hours.0.is_closed' => 'boolean',
            'hours.1.open_time' => 'required|date_format:H:i',
            'hours.1.close_time' => 'required|date_format:H:i',
            'hours.1.is_closed' => 'boolean',
            'hours.2.open_time' => 'required|date_format:H:i',
            'hours.2.close_time' => 'required|date_format:H:i',
            'hours.2.is_closed' => 'boolean',
            'hours.3.open_time' => 'required|date_format:H:i',
            'hours.3.close_time' => 'required|date_format:H:i',
            'hours.3.is_closed' => 'boolean',
            'hours.4.open_time' => 'required|date_format:H:i',
            'hours.4.close_time' => 'required|date_format:H:i',
            'hours.4.is_closed' => 'boolean',
            'hours.5.open_time' => 'required|date_format:H:i',
            'hours.5.close_time' => 'required|date_format:H:i',
            'hours.5.is_closed' => 'boolean',
            'hours.6.open_time' => 'required|date_format:H:i',
            'hours.6.close_time' => 'required|date_format:H:i',
            'hours.6.is_closed' => 'boolean',
        ]);

        // Validate close_time > open_time for non-closed rows
        for ($i = 0; $i < 7; $i++) {
            $row = $this->hours[$i] ?? [];
            if (! $row['is_closed']) {
                $open = \DateTime::createFromFormat('H:i', $row['open_time'] ?? '06:00');
                $close = \DateTime::createFromFormat('H:i', $row['close_time'] ?? '22:00');
                if ($open && $close && $close <= $open) {
                    $this->addError("hours.{$i}.close_time", 'Close time must be after open time.');

                    return;
                }
            }
        }

        $before = OperatingHour::query()
            ->orderBy('day_of_week')
            ->get()
            ->keyBy('day_of_week')
            ->map(fn (OperatingHour $hour): array => ['day_of_week' => $hour->day_of_week, 'open_time' => substr((string) $hour->open_time, 0, 5), 'close_time' => substr((string) $hour->close_time, 0, 5), 'is_closed' => (bool) $hour->is_closed])
            ->all();

        $subject = OperatingHour::query()->where('day_of_week', 0)->firstOrFail();

        for ($i = 0; $i < 7; $i++) {
            $row = $this->hours[$i] ?? [];
            OperatingHour::query()->updateOrCreate(
                ['day_of_week' => $i],
                ['open_time' => $row['open_time'], 'close_time' => $row['close_time'], 'is_closed' => (bool) $row['is_closed']]
            );
        }

        $after = OperatingHour::query()
            ->orderBy('day_of_week')
            ->get()
            ->keyBy('day_of_week')
            ->map(fn (OperatingHour $hour): array => ['day_of_week' => $hour->day_of_week, 'open_time' => substr((string) $hour->open_time, 0, 5), 'close_time' => substr((string) $hour->close_time, 0, 5), 'is_closed' => (bool) $hour->is_closed])
            ->all();

        $auditLogger->log(auth()->user(), 'operating_hours.updated', $subject, $before, $after);

        session()->flash('status', 'Operating hours updated successfully.');
    }

    public function addClosure(AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $this->closureCourtId = ($this->closureCourtId === '' || $this->closureCourtId === null) ? null : (int) $this->closureCourtId;

        $this->validate([
            'closureDate' => 'required|date',
            'closureReason' => 'required|string|max:255',
            'closureCourtId' => 'nullable|integer|exists:courts,id',
        ]);

        $courtId = $this->closureCourtId;

        $closure = Closure::create([
            'date' => $this->closureDate,
            'reason' => $this->closureReason,
            'court_id' => $courtId,
        ]);

        $auditLogger->log(auth()->user(), 'closure.created', $closure, null, $closure->only(['date', 'reason', 'court_id']));

        $this->closureDate = '';
        $this->closureReason = '';
        $this->closureCourtId = null;
    }

    public function deleteClosure(int $closureId, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $closure = Closure::findOrFail($closureId);
        $before = $closure->only(['date', 'reason', 'court_id']);
        $auditLogger->log(auth()->user(), 'closure.deleted', $closure, $before, null);
        $closure->delete();
    }

    public function render(): View
    {
        $closures = Closure::query()->with('court')->orderBy('date')->get();
        $courts = Court::query()->orderBy('sort_order')->orderBy('id')->get();
        $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        return view('livewire.admin.hours-index', [
            'closures' => $closures,
            'courts' => $courts,
            'dayNames' => $dayNames,
        ]);
    }
}
