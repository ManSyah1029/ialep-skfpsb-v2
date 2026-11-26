<?php

namespace App\Http\Controllers;

use App\Models\CattleVoucher;
use App\Models\GeneralSetting;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class VoucherPdfController extends Controller
{
    public function download(CattleVoucher $cattleVoucher): Response
    {
        $cattleVoucher->load([
            'sourceUnit',
            'destinationUnit',
            'items.cattle',
            'issuer',
            'verifier',
            'witness',
            'approver',
        ]);

        $view = match ($cattleVoucher->voucher_type) {
            CattleVoucher::TYPE_CTV => 'pdfs.voucher-ctv',
            CattleVoucher::TYPE_RECEIVAL => 'pdfs.voucher-crf',
            CattleVoucher::TYPE_SIV => 'pdfs.voucher-siv',
            default => 'pdfs.voucher-ctv',
        };

        $pdf = Pdf::loadView($view, [
            'voucher' => $cattleVoucher,
            'companyName' => GeneralSetting::getValue('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.'),
            'companyAddress' => GeneralSetting::getValue('company_address', 'Kota Kinabalu, Sabah, Malaysia'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("{$cattleVoucher->voucher_no}.pdf");
    }
}
