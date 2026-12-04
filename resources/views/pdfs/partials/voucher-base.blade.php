<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $voucher->voucher_no }} | {{ $docTitle }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222222; line-height: 1.45; margin: 24px; }
        .header { border-bottom: 2px solid #222222; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .company { font-size: 15px; font-weight: bold; }
        .address { font-size: 10px; color: #6a6a6a; }
        .doc-title { font-size: 14px; font-weight: bold; margin-top: 8px; text-transform: uppercase; letter-spacing: 0.4px; }
        .meta-bar { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .meta-bar td { padding: 6px 8px; border: 1px solid #dddddd; background: #f7f7f7; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; background: #f2f2f2; padding: 5px 8px; border: 1px solid #dddddd; margin-top: 12px; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { padding: 6px 8px; border: 1px solid #dddddd; text-align: left; vertical-align: top; }
        .grid th { background: #fafafa; font-weight: bold; }
        .label { width: 22%; font-weight: bold; color: #3f3f3f; background: #fafafa; }
        .badge { display: inline-block; padding: 2px 7px; border: 1px solid #222222; font-size: 9px; font-weight: bold; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                @include('pdfs.partials.logo-cell', ['height' => 40, 'width' => 74])
                <td>
                    <div class="company">{{ $companyName }}</div>
                    <div class="address">{{ $companyAddress }}</div>
                </td>
            </tr>
        </table>
        <div class="doc-title">{{ $docTitle }}</div>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Voucher No:</strong> {{ $voucher->voucher_no }}</td>
            <td><strong>Type:</strong> {{ $voucher->voucher_type }}</td>
            <td>
                <strong>Status:</strong>
                <span class="badge">{{ strtoupper($voucher->workflow_status) }}{{ $voucher->is_locked ? ' · LOCKED' : '' }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">1. Origin, Destination &amp; Logistics</div>
    <table class="grid">
        <tr>
            <td class="label">{{ $partyLeftLabel }}</td>
            <td>{{ $partyLeftValue }}</td>
            <td class="label">{{ $partyRightLabel }}</td>
            <td>{{ $partyRightValue }}</td>
        </tr>
        <tr>
            <td class="label">Vehicle Plate</td>
            <td>{{ $voucher->vehicle_plate }}</td>
            <td class="label">Driver Name / Phone</td>
            <td>{{ $voucher->driver_name }}{{ $voucher->driver_phone ? " ({$voucher->driver_phone})" : '' }}</td>
        </tr>
        <tr>
            <td class="label">Dispatch Timestamp</td>
            <td>{{ $voucher->dispatch_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }} MYT</td>
            <td class="label">Received Timestamp</td>
            <td>{{ $voucher->received_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }} MYT</td>
        </tr>
        @if ($voucher->remarks)
            <tr>
                <td class="label">Remarks</td>
                <td colspan="3">{{ $voucher->remarks }}</td>
            </tr>
        @endif
        @if ($voucher->rejection_reason)
            <tr>
                <td class="label">Rejection Reason</td>
                <td colspan="3">{{ $voucher->rejection_reason }}</td>
            </tr>
        @endif
    </table>

    <div class="section-title">2. Itemized Cattle Manifest ({{ $voucher->items->count() }} Head)</div>
    <table class="grid">
        <thead>
            <tr>
                <th>#</th>
                <th>Tag Number</th>
                <th>Category</th>
                <th>Breed</th>
                <th>Gender</th>
                <th>Transfer Weight (kg)</th>
                <th>Condition Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($voucher->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td><strong>{{ $item->cattle->tag_number }}</strong></td>
                    <td>{{ ucfirst($item->cattle->category) }}</td>
                    <td>{{ $item->cattle->breed }}</td>
                    <td>{{ ucfirst($item->cattle->gender) }}</td>
                    <td>{{ $item->weight_at_transfer_kg ? number_format((float) $item->weight_at_transfer_kg, 2) : '-' }}</td>
                    <td>{{ $item->condition_notes ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">3. Four-Tier Digital Endorsement Sign-Off</div>
    <table class="grid">
        <thead>
            <tr>
                <th>Stage</th>
                <th>Endorsed By</th>
                <th>Timestamp (MYT)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>1. Issued</strong></td>
                <td>{{ $voucher->issuer?->name ?? '-' }}</td>
                <td>{{ $voucher->issued_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }}</td>
                <td>Completed</td>
            </tr>
            <tr>
                <td><strong>2. Verified</strong></td>
                <td>{{ $voucher->verifier?->name ?? 'Pending' }}</td>
                <td>{{ $voucher->verified_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }}</td>
                <td>{{ $voucher->verified_at ? 'Completed' : 'Pending' }}</td>
            </tr>
            <tr>
                <td><strong>3. Witnessed</strong></td>
                <td>{{ $voucher->witness?->name ?? 'Pending' }}</td>
                <td>{{ $voucher->witnessed_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }}</td>
                <td>{{ $voucher->witnessed_at ? 'Completed' : 'Pending' }}</td>
            </tr>
            <tr>
                <td><strong>4. Approved (Admin)</strong></td>
                <td>{{ $voucher->approver?->name ?? 'Pending' }}</td>
                <td>{{ $voucher->approved_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') ?? '-' }}</td>
                <td>{{ $voucher->approved_at ? 'Approved & Locked' : ucfirst($voucher->workflow_status) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
