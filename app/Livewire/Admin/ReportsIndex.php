<?php

namespace App\Livewire\Admin;

use App\Services\ReportService;
use App\Services\SiteSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.admin')]
class ReportsIndex extends Component
{
    public string $fromDate = '';

    public string $toDate = '';

    protected function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->is_active && auth()->user()?->isAdmin(), 403);
    }

    public function mount(): void
    {
        $this->authorizeAdmin();

        $today = CarbonImmutable::now('Asia/Manila');
        $this->toDate = $today->toDateString();
        $this->fromDate = $today->subDays(6)->toDateString();
    }

    public function exportCsv(ReportService $reports): StreamedResponse
    {
        $this->authorizeAdmin();

        $from = CarbonImmutable::parse($this->fromDate ?: now('Asia/Manila')->toDateString(), 'Asia/Manila');
        $to = CarbonImmutable::parse($this->toDate ?: now('Asia/Manila')->toDateString(), 'Asia/Manila');
        $summary = $reports->summarize($from, $to);

        $slug = Str::slug(app(SiteSettingService::class)->venueName()) ?: 'venue';
        $filename = "{$slug}-report-{$from->toDateString()}-to-{$to->toDateString()}.csv";

        return response()->streamDownload(function () use ($summary, $reports): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Section', 'Item', 'Count / Rate', 'Amount (PHP)']);
            fputcsv($handle, ['Summary', 'Total Bookings', (string) $summary['total_bookings'], '']);
            fputcsv($handle, ['Summary', 'No-Show Rate', $summary['no_show_rate'].'%', '']);
            fputcsv($handle, ['Summary', 'Cancellation Rate', $summary['cancellation_rate'].'%', '']);
            fputcsv($handle, ['Summary', 'Collected Revenue', '', number_format($summary['collected_revenue_centavos'] / 100, 2, '.', '')]);
            fputcsv($handle, ['Summary', 'Rental Revenue', '', number_format($summary['rental_revenue_centavos'] / 100, 2, '.', '')]);

            foreach ($summary['revenue_by_day'] as $row) {
                fputcsv($handle, ['By Day', $reports->sanitizeCsvCell($row['date']), '', number_format($row['amount_centavos'] / 100, 2, '.', '')]);
            }

            foreach ($summary['revenue_by_court'] as $row) {
                fputcsv($handle, ['By Court', $reports->sanitizeCsvCell($row['court_name']), (string) $row['bookings_count'], number_format($row['amount_centavos'] / 100, 2, '.', '')]);
            }

            foreach ($summary['revenue_by_method'] as $row) {
                fputcsv($handle, ['By Method', $reports->sanitizeCsvCell($row['label']), (string) $row['count'], number_format($row['amount_centavos'] / 100, 2, '.', '')]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function render(ReportService $reports): View
    {
        $from = CarbonImmutable::parse($this->fromDate ?: now('Asia/Manila')->toDateString(), 'Asia/Manila');
        $to = CarbonImmutable::parse($this->toDate ?: now('Asia/Manila')->toDateString(), 'Asia/Manila');

        return view('livewire.admin.reports-index', [
            'summary' => $reports->summarize($from, $to),
        ]);
    }
}
