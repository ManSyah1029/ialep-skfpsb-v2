<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }} Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222222; margin: 20px; }
        .header { border-bottom: 2px solid #222222; padding-bottom: 8px; margin-bottom: 12px; }
        .header-table { width: 100%; border-collapse: collapse; margin-top: 0; }
        .header-table td { border: none; padding: 0; vertical-align: middle; }
        .company { font-size: 14px; font-weight: bold; }
        .sub { font-size: 10px; color: #6a6a6a; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #dddddd; padding: 5px 7px; text-align: left; }
        th { background: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                @include('pdfs.partials.logo-cell', ['height' => 36, 'width' => 68])
                <td>
                    <div class="company">{{ $companyName }}</div>
                    <div class="sub">Analytical Report: {{ $title }} ({{ $fromDate }} to {{ $toDate }})</div>
                </td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($headings as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headings) }}">No records found for this date range.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
