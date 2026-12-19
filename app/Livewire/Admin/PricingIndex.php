<?php

namespace App\Livewire\Admin;

use App\Models\Court;
use App\Models\PriceRule;
use App\Services\AuditLogger;
use App\Services\PricingService;
use App\Services\SettingService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class PricingIndex extends Component
{
    public string $defaultHourlyPesos = '300.00';

    public ?int $ruleId = null;

    public string $name = '';

    public int|string|null $courtId = null;

    public int|string|null $dayOfWeek = null;

    public string $startTime = '17:00';

    public string $endTime = '22:00';

    public string $hourlyPesos = '400.00';

    public int|string $priority = 10;

    public int|string|null $previewCourtId = null;

    public string $previewDate = '';

    public string $previewStartTime = '18:00';

    public int|string $previewDurationMinutes = 60;

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    // Helper: pesosToCentavos using pure string math, no float arithmetic
    protected function pesosToCentavos(string $value): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            return -1;
        }
        if (str_contains($value, '.')) {
            [$intPart, $decPart] = explode('.', $value, 2);
            $decPart = substr($decPart, 0, 2);
            $decPart = str_pad($decPart, 2, '0');

            return (int) $intPart * 100 + (int) $decPart;
        }

        return (int) $value * 100;
    }

    // Helper: centavosToPesos using sprintf
    protected function centavosToPesos(int $centavos): string
    {
        return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
    }

    public function mount(SettingService $settings): void
    {
        $this->authorizeAdmin();

        $this->defaultHourlyPesos = $this->centavosToPesos($settings->getInt('default_price_per_hour_centavos', 30000));
        $this->previewDate = now('Asia/Manila')->format('Y-m-d');
        $this->previewCourtId = Court::query()->orderBy('sort_order')->value('id');
    }

    public function saveDefaultRate(SettingService $settings): void
    {
        $this->authorizeAdmin();

        $centavos = $this->pesosToCentavos($this->defaultHourlyPesos);

        if ($centavos <= 0) {
            $this->addError('defaultHourlyPesos', 'Enter a valid hourly rate.');

            return;
        }

        $settings->set('default_price_per_hour_centavos', $centavos, auth()->user());

        session()->flash('status', 'Default hourly rate saved.');
    }

    public function startCreateRule(): void
    {
        $this->authorizeAdmin();

        $this->ruleId = null;
        $this->name = '';
        $this->courtId = null;
        $this->dayOfWeek = null;
        $this->startTime = '17:00';
        $this->endTime = '22:00';
        $this->hourlyPesos = '400.00';
        $this->priority = 10;
    }

    public function startEditRule(int $id): void
    {
        $this->authorizeAdmin();

        $rule = PriceRule::findOrFail($id);

        $this->ruleId = $rule->id;
        $this->name = $rule->name;
        $this->courtId = $rule->court_id;
        $this->dayOfWeek = $rule->day_of_week;
        $this->startTime = substr((string) $rule->start_time, 0, 5);
        $this->endTime = substr((string) $rule->end_time, 0, 5);
        $this->hourlyPesos = $rule->price_per_hour_centavos > 0
            ? $this->centavosToPesos($rule->price_per_hour_centavos)
            : '400.00';
        $this->priority = $rule->priority;
    }

    public function saveRule(AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $this->courtId = ($this->courtId === '' || $this->courtId === null) ? null : (int) $this->courtId;
        $this->dayOfWeek = ($this->dayOfWeek === '' || $this->dayOfWeek === null) ? null : (int) $this->dayOfWeek;

        $this->validate([
            'name' => 'required|string|max:100',
            'courtId' => 'nullable|integer|exists:courts,id',
            'dayOfWeek' => 'nullable|integer|min:0|max:6',
            'startTime' => 'required|date_format:H:i',
            'endTime' => 'required|date_format:H:i|after:startTime',
            'priority' => 'required|integer',
        ]);

        if ($this->endTime <= $this->startTime) {
            $this->addError('endTime', 'End time must be after start time.');

            return;
        }

        $centavos = $this->pesosToCentavos($this->hourlyPesos);

        if ($centavos <= 0) {
            $this->addError('hourlyPesos', 'Enter a valid hourly rate.');

            return;
        }

        $before = null;
        $isUpdate = $this->ruleId !== null;

        if ($isUpdate) {
            $rule = PriceRule::findOrFail($this->ruleId);
            $before = $rule->only(['name', 'court_id', 'day_of_week', 'start_time', 'end_time', 'price_per_hour_centavos', 'priority']);
        }

        $data = [
            'name' => $this->name,
            'court_id' => $this->courtId,
            'day_of_week' => $this->dayOfWeek,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'price_per_hour_centavos' => $centavos,
            'priority' => $this->priority,
        ];

        if ($isUpdate) {
            $rule = PriceRule::findOrFail($this->ruleId);
            $rule->update($data);
            $auditLogger->log(auth()->user(), 'price_rule.updated', $rule, $before, $rule->only(['name', 'court_id', 'day_of_week', 'start_time', 'end_time', 'price_per_hour_centavos', 'priority']));
        } else {
            $rule = PriceRule::create($data);
            $auditLogger->log(auth()->user(), 'price_rule.created', $rule, [], $rule->only(['name', 'court_id', 'day_of_week', 'start_time', 'end_time', 'price_per_hour_centavos', 'priority']));
        }

        $this->startCreateRule();

        session()->flash('status', $isUpdate ? 'Price rule updated successfully.' : 'Price rule created successfully.');
    }

    public function deleteRule(int $id, AuditLogger $auditLogger): void
    {
        $this->authorizeAdmin();

        $rule = PriceRule::findOrFail($id);
        $before = $rule->only(['name', 'court_id', 'day_of_week', 'start_time', 'end_time', 'price_per_hour_centavos', 'priority']);

        $auditLogger->log(auth()->user(), 'price_rule.deleted', $rule, $before, []);

        $rule->delete();
    }

    public function render(PricingService $pricingService): View
    {
        $court = $this->previewCourtId ? Court::find($this->previewCourtId) : Court::query()->first();

        $previewTotalFormatted = '0.00';
        $previewMatchedRule = 'Default fallback';

        if ($court) {
            $manila = CarbonImmutable::createFromFormat('Y-m-d H:i', "{$this->previewDate} {$this->previewStartTime}", 'Asia/Manila');
            $startUtc = $manila->setTimezone('UTC');
            $manilaTime = $manila->format('H:i');
            $manilaDay = $manila->dayOfWeek;

            $duration = max(30, (int) $this->previewDurationMinutes);

            $totalCentavos = $pricingService->quoteRangeCentavos(
                $court,
                $startUtc,
                $duration
            );

            $previewTotalFormatted = $this->centavosToPesos($totalCentavos);

            // Resolve matched rule name at the given time
            $matchedRuleName = 'Default fallback';

            // Check price rules for a matching rule at the given time
            $rule = PriceRule::query()->where(fn ($q) => $q->whereNull('court_id')->orWhere('court_id', $court->id))->where(fn ($q) => $q->whereNull('day_of_week')->orWhere('day_of_week', $manilaDay))->where('start_time', '<=', $manilaTime)->where('end_time', '>', $manilaTime)->orderByDesc('priority')->orderByRaw('CASE WHEN court_id IS NULL THEN 1 ELSE 0 END ASC')->orderBy('id')->first();

            if ($rule) {
                $matchedRuleName = $rule->name;
            }

            $previewMatchedRule = $matchedRuleName;
        }

        return view('livewire.admin.pricing-index', [
            'rules' => PriceRule::orderBy('priority', 'desc')->get(),
            'courts' => Court::query()->orderBy('sort_order')->orderBy('id')->get(),
            'previewTotalFormatted' => $previewTotalFormatted,
            'previewMatchedRule' => $previewMatchedRule,
            'dayNames' => ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
        ]);
    }
}
