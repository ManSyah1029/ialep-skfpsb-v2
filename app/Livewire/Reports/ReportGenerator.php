<?php

namespace App\Livewire\Reports;

use App\Exports\AnalyticsReportExport;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Analytical Report Exports', 'header' => 'Reports & Exports'])]
class ReportGenerator extends Component
{
    public string $reportType = 'sales';
    public string $fromDate = '';
    public string $toDate = '';

    public function mount(): void
    {
        $this->fromDate = now()->startOfMonth()->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
    }

    public function render()
    {
        $dateRangeInvalid = $this->fromDate !== ''
            && $this->toDate !== ''
            && $this->toDate < $this->fromDate;

        $export = new AnalyticsReportExport($this->reportType, $this->fromDate, $this->toDate);

        return view('livewire.reports.report-generator', [
            'title' => $export->title(),
            'headings' => $export->headings(),
            'dateRangeInvalid' => $dateRangeInvalid,
            'rows' => $dateRangeInvalid ? collect() : $export->collection()->take(50),
        ]);
    }
}
