<?php

namespace App\Http\Controllers;

use App\Exports\AnalyticsReportExport;
use App\Models\GeneralSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportExportController extends Controller
{
    public function exportPdf(Request $request): Response
    {
        [$type, $from, $to] = $this->validatedParams($request);
        $export = new AnalyticsReportExport($type, $from, $to);

        $pdf = Pdf::loadView('pdfs.analytics-report', [
            'title' => $export->title(),
            'headings' => $export->headings(),
            'rows' => $export->collection(),
            'fromDate' => $from,
            'toDate' => $to,
            'companyName' => GeneralSetting::getValue('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("ialep-{$type}-report-{$from}-to-{$to}.pdf");
    }

    public function exportExcel(Request $request): Response
    {
        [$type, $from, $to] = $this->validatedParams($request);

        return Excel::download(
            new AnalyticsReportExport($type, $from, $to),
            "ialep-{$type}-report-{$from}-to-{$to}.xlsx",
            ExcelFormat::XLSX
        );
    }

    public function exportCsv(Request $request): Response
    {
        [$type, $from, $to] = $this->validatedParams($request);

        return Excel::download(
            new AnalyticsReportExport($type, $from, $to),
            "ialep-{$type}-report-{$from}-to-{$to}.csv",
            ExcelFormat::CSV,
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function validatedParams(Request $request): array
    {
        $toRules = ['nullable', 'date'];
        if ($request->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        $validated = $request->validate([
            'type' => ['nullable', 'in:sales,cattle,feeding'],
            'from' => ['nullable', 'date'],
            'to' => $toRules,
        ], [
            'to.after_or_equal' => 'The To Date must be on or after the From Date.',
        ]);

        $type = $validated['type'] ?? 'sales';
        $from = $validated['from'] ?? now()->startOfMonth()->format('Y-m-d');
        $to = $validated['to'] ?? now()->format('Y-m-d');

        if ($to < $from) {
            throw ValidationException::withMessages([
                'to' => 'The To Date must be on or after the From Date.',
            ]);
        }

        return [$type, $from, $to];
    }
}
