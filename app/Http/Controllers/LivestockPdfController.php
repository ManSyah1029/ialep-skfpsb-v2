<?php

namespace App\Http\Controllers;

use App\Models\CalvingRecord;
use App\Models\GeneralSetting;
use App\Models\MortalityRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class LivestockPdfController extends Controller
{
    public function downloadLcc(CalvingRecord $calvingRecord): Response
    {
        $calvingRecord->load(['dam', 'sire', 'calf', 'operatingUnit', 'recorder', 'approver']);

        $companyName = GeneralSetting::getValue('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.');
        $companyAddress = GeneralSetting::getValue('company_address', 'Kota Kinabalu, Sabah, Malaysia');

        $pdf = Pdf::loadView('pdfs.lcc', [
            'record' => $calvingRecord,
            'companyName' => $companyName,
            'companyAddress' => $companyAddress,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("{$calvingRecord->certificate_no}.pdf");
    }

    public function downloadLmc(MortalityRecord $mortalityRecord): Response
    {
        $mortalityRecord->load(['cattle', 'operatingUnit', 'recorder', 'approver']);

        $companyName = GeneralSetting::getValue('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.');
        $companyAddress = GeneralSetting::getValue('company_address', 'Kota Kinabalu, Sabah, Malaysia');

        $pdf = Pdf::loadView('pdfs.lmc', [
            'record' => $mortalityRecord,
            'organs' => MortalityRecord::ORGANS,
            'companyName' => $companyName,
            'companyAddress' => $companyAddress,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("{$mortalityRecord->certificate_no}.pdf");
    }
}
