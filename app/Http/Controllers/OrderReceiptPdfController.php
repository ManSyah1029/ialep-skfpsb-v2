<?php

namespace App\Http\Controllers;

use App\Models\GeneralSetting;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OrderReceiptPdfController extends Controller
{
    public function download(Request $request, Order $order): Response
    {
        $user = $request->user();

        abort_unless(
            $user !== null && ($order->user_id === $user->id || $user->isAdmin() || $user->isStaff()),
            403
        );

        $order->load(['user', 'items.product', 'coupon', 'payment']);

        $pdf = Pdf::loadView('pdfs.order-receipt', [
            'order' => $order,
            'companyName' => GeneralSetting::getValue('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.'),
            'companyAddress' => GeneralSetting::getValue('company_address', 'Kota Kinabalu, Sabah, Malaysia'),
            'companyPhone' => GeneralSetting::getValue('company_phone', ''),
            'companyEmail' => GeneralSetting::getValue('company_email', ''),
        ])->setPaper('a4', 'portrait');

        return $pdf->download("SKFPSB-Receipt-{$order->order_no}.pdf");
    }
}
