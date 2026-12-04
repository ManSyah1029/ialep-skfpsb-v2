<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Receipt {{ $order->order_no }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 28px; line-height: 1.45; }
        .header { border-bottom: 2px solid #047857; padding-bottom: 12px; margin-bottom: 18px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .company { font-size: 15px; font-weight: bold; color: #111827; }
        .company-meta { font-size: 10px; color: #4b5563; margin-top: 2px; }
        .doc-title { font-size: 13px; font-weight: bold; color: #047857; text-align: right; text-transform: uppercase; letter-spacing: 0.4px; }
        .doc-sub { font-size: 10px; color: #4b5563; text-align: right; margin-top: 2px; }
        .meta-grid { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .meta-grid td { width: 50%; vertical-align: top; padding: 10px 12px; border: 1px solid #e5e7eb; background: #f9fafb; }
        .section-label { font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #047857; margin-bottom: 4px; }
        .items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items th { background: #ecfdf5; color: #065f46; border: 1px solid #d1fae5; padding: 7px 8px; text-align: left; font-size: 10px; text-transform: uppercase; }
        .items td { border: 1px solid #e5e7eb; padding: 7px 8px; font-size: 10.5px; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        .center { text-align: center; }
        .totals-wrap { width: 100%; border-collapse: collapse; margin-top: 14px; }
        .totals-spacer { width: 55%; }
        .totals-box { width: 45%; }
        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 5px 8px; border-bottom: 1px solid #e5e7eb; font-size: 10.5px; }
        .totals-table .grand td { border-top: 2px solid #047857; border-bottom: 2px solid #047857; font-weight: bold; font-size: 12px; color: #111827; padding: 7px 8px; }
        .footer { margin-top: 28px; padding-top: 10px; border-top: 1px solid #e5e7eb; font-size: 9.5px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                @include('pdfs.partials.logo-cell', ['height' => 42, 'width' => 78])
                <td style="vertical-align: top;">
                    <div class="company">{{ $companyName }}</div>
                    <div class="company-meta">{{ $companyAddress }}</div>
                    @if ($companyPhone !== '' || $companyEmail !== '')
                        <div class="company-meta">
                            {{ trim(implode(' | ', array_filter([$companyPhone, $companyEmail]))) }}
                        </div>
                    @endif
                </td>
                <td style="vertical-align: top;">
                    <div class="doc-title">Official Order Receipt / Invoice</div>
                    <div class="doc-sub">Order No: <strong>{{ $order->order_no }}</strong></div>
                    <div class="doc-sub">Issued: {{ $order->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT</div>
                </td>
            </tr>
        </table>
    </div>

    @php
        $addr = $order->shipping_address_snapshot ?? [];
        $paymentRef = $order->payment_method === 'stripe'
            ? ($order->payment?->stripe_payment_intent_id ?: ($order->payment?->stripe_session_id ?: 'Pending Stripe Checkout'))
            : 'Cash on Delivery';
    @endphp

    <table class="meta-grid">
        <tr>
            <td>
                <div class="section-label">Customer &amp; Delivery Address</div>
                <div><strong>{{ $addr['recipient_name'] ?? $order->user->name }}</strong></div>
                <div>Account: {{ $order->user->name }} ({{ $order->user->email }})</div>
                @if (!empty($addr['phone']))
                    <div>Phone: {{ $addr['phone'] }}</div>
                @endif
                <div>
                    {{ $addr['address_line_1'] ?? '' }}@if(!empty($addr['address_line_2'])), {{ $addr['address_line_2'] }}@endif
                </div>
                <div>
                    {{ trim(($addr['postal_code'] ?? '') . ' ' . ($addr['city'] ?? '') . (!empty($addr['state']) ? ', ' . $addr['state'] : '')) }}
                </div>
            </td>
            <td>
                <div class="section-label">Payment &amp; Fulfillment Summary</div>
                <div>Method: <strong>{{ strtoupper($order->payment_method) }}</strong></div>
                <div>Payment Status: <strong>{{ ucfirst($order->payment_status) }}</strong></div>
                <div>Fulfillment Status: <strong>{{ ucwords(str_replace('_', ' ', $order->order_status)) }}</strong></div>
                <div>Paid At: {{ $order->paid_at ? $order->paid_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') . ' MYT' : 'Pending / Unpaid' }}</div>
                <div>Reference: {{ $paymentRef }}</div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="center" style="width: 36px;">#</th>
                <th>Product Description</th>
                <th class="num" style="width: 105px;">Unit Price (RM)</th>
                <th class="center" style="width: 60px;">Qty</th>
                <th class="num" style="width: 110px;">Line Total (RM)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>
                        {{ $item->product_name_snapshot }}
                        @if ($item->product?->sku)
                            <div style="font-size: 9px; color: #6b7280;">SKU: {{ $item->product->sku }}</div>
                        @endif
                    </td>
                    <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="num">{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals-wrap">
        <tr>
            <td class="totals-spacer"></td>
            <td class="totals-box">
                <table class="totals-table">
                    <tr>
                        <td>Subtotal</td>
                        <td class="num">RM {{ number_format((float) $order->subtotal, 2) }}</td>
                    </tr>
                    @if ((float) $order->discount_amount > 0)
                        <tr>
                            <td>Discount @if($order->coupon) ({{ $order->coupon->code }}) @endif</td>
                            <td class="num">- RM {{ number_format((float) $order->discount_amount, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="grand">
                        <td>Total Amount</td>
                        <td class="num">RM {{ number_format((float) $order->total_amount, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if (!empty($order->notes))
        <div style="margin-top: 14px; padding: 8px 10px; border: 1px solid #e5e7eb; background: #f9fafb; font-size: 10px;">
            <strong>Order Notes:</strong> {{ $order->notes }}
        </div>
    @endif

    <div class="footer">
        This is a computer-generated receipt issued by {{ $companyName }}. No signature is required.
    </div>
</body>
</html>
