<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $record->certificate_no }} | Livestock Calving Certificate</title>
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
        .grid td, .grid th { padding: 7px 10px; border: 1px solid #dddddd; text-align: left; vertical-align: top; }
        .label { width: 32%; font-weight: bold; color: #3f3f3f; background: #fafafa; }
        .sig-table { width: 100%; border-collapse: collapse; margin-top: 24px; }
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
        <div class="doc-title">Livestock Calving Certificate (LCC)</div>
    </div>

    <table class="meta-bar">
        <tr>
            <td><strong>Certificate No:</strong> {{ $record->certificate_no }}</td>
            <td><strong>Operating Unit:</strong> {{ $record->operatingUnit->name }} ({{ $record->operatingUnit->code }})</td>
            <td><strong>Status:</strong> <span class="badge">{{ ucfirst($record->status) }}</span></td>
        </tr>
    </table>

    <div class="section-title">1. Calving &amp; Lineage Details</div>
    <table class="grid">
        <tr>
            <td class="label">Calving Date</td>
            <td>{{ $record->calving_date->format('d M Y') }}</td>
        </tr>
        <tr>
            <td class="label">Calving Ease</td>
            <td>{{ ucfirst($record->calving_ease) }}</td>
        </tr>
        <tr>
            <td class="label">Dam (Mother) Tag / Name</td>
            <td>{{ $record->dam->tag_number }} {{ $record->dam->name ? "({$record->dam->name})" : '' }}, {{ $record->dam->breed }}</td>
        </tr>
        <tr>
            <td class="label">Sire (Father) Tag / Name</td>
            <td>{{ $record->sire ? $record->sire->tag_number . ($record->sire->name ? " ({$record->sire->name})" : '') : 'Not Recorded' }}</td>
        </tr>
    </table>

    <div class="section-title">2. Registered Newborn Calf Details</div>
    <table class="grid">
        <tr>
            <td class="label">Calf Tag Number</td>
            <td><strong>{{ $record->calf->tag_number }}</strong></td>
        </tr>
        <tr>
            <td class="label">Calf Name</td>
            <td>{{ $record->calf->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Gender</td>
            <td>{{ ucfirst($record->calf->gender) }}</td>
        </tr>
        <tr>
            <td class="label">Breed &amp; Coat Color</td>
            <td>{{ $record->calf->breed }} / {{ $record->calf->coat_color }}</td>
        </tr>
        <tr>
            <td class="label">Birth Weight</td>
            <td>{{ number_format((float) $record->birth_weight_kg, 2) }} kg</td>
        </tr>
        <tr>
            <td class="label">Remarks</td>
            <td>{{ $record->remarks ?? '-' }}</td>
        </tr>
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
