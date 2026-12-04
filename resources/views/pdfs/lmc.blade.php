<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $record->certificate_no }} | Livestock Mortality Certificate</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222222; line-height: 1.5; margin: 28px; }
        .header { border-bottom: 2px solid #222222; padding-bottom: 12px; margin-bottom: 18px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .company { font-size: 16px; font-weight: bold; }
        .address { font-size: 10px; color: #6a6a6a; }
        .doc-title { font-size: 15px; font-weight: bold; margin-top: 10px; text-transform: uppercase; letter-spacing: 0.5px; }
        .meta-bar { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta-bar td { padding: 6px 10px; border: 1px solid #dddddd; background: #f7f7f7; }
        .section-title { font-size: 12px; font-weight: bold; text-transform: uppercase; background: #f2f2f2; padding: 6px 10px; border: 1px solid #dddddd; margin-top: 14px; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { padding: 6px 10px; border: 1px solid #dddddd; text-align: left; vertical-align: top; }
        .label { width: 32%; font-weight: bold; color: #3f3f3f; background: #fafafa; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .sig-table td { width: 50%; padding: 10px; border: 1px solid #dddddd; vertical-align: top; }
        .badge { display: inline-block; padding: 2px 8px; border: 1px solid #222222; font-size: 10px; font-weight: bold; text-transform: uppercase; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                @include('pdfs.partials.logo-cell', ['height' => 42, 'width' => 78])
                <td>
                    <div class="company">{{ $companyName }}</div>
                    <div class="address">{{ $companyAddress }}</div>
                </td>
            </tr>
        </table>
        <div class="doc-title">Livestock Mortality Certificate (LMC)</div>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Certificate No:</strong> {{ $record->certificate_no }}</td>
            <td><strong>Operating Unit:</strong> {{ $record->operatingUnit->name }} ({{ $record->operatingUnit->code }})</td>
            <td><strong>Status:</strong> <span class="badge">{{ ucfirst($record->status) }}</span></td>
        </tr>
    </table>

    <div class="section-title">1. Deceased Animal &amp; Mortality Summary</div>
    <table class="grid">
        <tr>
            <td class="label">Tag Number / Name</td>
            <td><strong>{{ $record->cattle->tag_number }}</strong> {{ $record->cattle->name ? "({$record->cattle->name})" : '' }}</td>
        </tr>
        <tr>
            <td class="label">Category / Gender / Breed</td>
            <td>{{ ucfirst($record->cattle->category) }} / {{ ucfirst($record->cattle->gender) }} / {{ $record->cattle->breed }}</td>
        </tr>
        <tr>
            <td class="label">Date of Death</td>
            <td>{{ $record->date_of_death->format('d M Y') }}</td>
        </tr>
        <tr>
            <td class="label">Cause of Death</td>
            <td>{{ $record->cause_of_death }}</td>
        </tr>
        <tr>
            <td class="label">Carcass Disposal Method</td>
            <td>{{ ucfirst($record->carcass_disposal_method) }}</td>
        </tr>
        <tr>
            <td class="label">Post-Mortem Findings</td>
            <td>{{ $record->post_mortem_findings }}</td>
        </tr>
    </table>

    <div class="section-title">2. Post-Mortem Organ Inspection Logs</div>
    <table class="grid">
        <thead>
            <tr>
                <th class="label">Organ</th>
                <th>Inspection Findings</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($organs as $key => $label)
                <tr>
                    <td class="label">{{ $label }}</td>
                    <td>{{ $record->organ_inspection_logs[$key] ?? 'No abnormalities recorded' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sig-table">
        <tr>
            <td>
                <strong>Recorded By:</strong><br>
                {{ $record->recorder->name }}<br>
                <span class="address">Recorded at: {{ $record->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT</span>
            </td>
            <td>
                <strong>Approved By (Admin):</strong><br>
                @if ($record->approver)
                    {{ $record->approver->name }}<br>
                    <span class="address">Approved at: {{ $record->approved_at?->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i') }} MYT</span>
                @else
                    <em>Pending Admin Approval</em>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
