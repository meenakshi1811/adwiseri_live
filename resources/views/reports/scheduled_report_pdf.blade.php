<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">

<style>
body{
    font-family: DejaVu Sans, sans-serif;
    font-size:12px;
    color:#333;
    margin:0;
}

/* Header */
.header{
    background:#2c3e50;
    color:white;
    padding:15px 20px;
}

.header h1{
    margin:0;
    font-size:20px;
}

.header p{
    margin:3px 0;
    font-size:11px;
    opacity:0.9;
}

/* Report Info */
.report-info{
    padding:15px 20px;
    background:#f7f7f7;
    border-bottom:1px solid #ddd;
}

.info-row{
    margin:4px 0;
}

/* Section */
.section{
    padding:18px 20px;
}

.section-title{
    font-size:15px;
    font-weight:bold;
    margin-bottom:8px;
    border-left:4px solid #695EEE;
    padding-left:8px;
}

/* Table */
table{
    width:100%;
    border-collapse:collapse;
    margin-top:8px;
}

th{
    background:#695EEE;
    color:white;
    padding:7px;
    font-size:11px;
    text-align:left;
}

td{
    border:1px solid #e1e1e1;
    padding:6px;
    font-size:11px;
}

tr:nth-child(even){
    background:#fafafa;
}

.no-data{
    font-style:italic;
    color:#777;
    padding:6px 0;
}

/* Report (Summary) / Report (Charts) */
.summary-total{font-size:12px;color:#555;margin-bottom:6px}
.summary-total strong{color:#222;font-size:14px}
.group-title{font-size:12px;font-weight:bold;color:#4C3BB7;margin:12px 0 2px}
.count-cell{text-align:right;width:70px}
.amount-cell{text-align:right;width:110px}
.overview td.count-cell{font-weight:bold}
.bar-table td{border:0;padding:3px 4px;vertical-align:middle}
.bar-table tr:nth-child(even){background:none}
.bar-label{width:34%;font-size:11px;text-align:right;color:#333}
.bar-track{width:56%}
.bar{height:14px;background:#695EEE;border-radius:2px}
.bar-value{width:10%;font-size:11px;font-weight:bold;color:#222}
.groups{page-break-inside:auto}

/* Footer */
.footer{
    position:fixed;
    bottom:0;
    left:0;
    right:0;
    text-align:center;
    font-size:10px;
    color:#888;
}
</style>

</head>

<body>

<!-- Header -->
<div class="header">
    <h1>Adwiseri Scheduled Report</h1>
    <p>Automated System Report</p>
</div>

<!-- Report Info -->
<div class="report-info">
    <div class="info-row"><strong>Generated For:</strong> {{ $generatedFor->name }} ({{ $generatedFor->email }})</div>
    <div class="info-row"><strong>Report Type:</strong> {{ $reportTypeLabel ?? 'Report (Data)' }}</div>
    <div class="info-row"><strong>Frequency:</strong> {{ ucfirst($frequency) }}</div>
    <div class="info-row"><strong>Duration:</strong> {{ $startDate->format('d M Y') }} - {{ $endDate->format('d M Y') }}</div>
</div>

@php
    $reportType = $reportType ?? 'data';
    $fmtAmount = function ($v) { return number_format((float) $v, 2); };
@endphp

@if ($reportType !== 'data')
{{-- Report (Summary) / Report (Charts): only the numbers, counted by group. --}}
@php
    $maxTotal = max(1, collect($reportData)->max('total') ?: 1);
@endphp
<div class="section">
    <div class="section-title">Overview</div>
    @if ($reportType === 'charts')
        <table class="bar-table">
            @foreach ($reportData as $section)
                <tr>
                    <td class="bar-label">{{ $section['title'] }}</td>
                    <td class="bar-track"><div class="bar" style="width: {{ max(1, round($section['total'] / $maxTotal * 100)) }}%;"></div></td>
                    <td class="bar-value">{{ number_format($section['total']) }}</td>
                </tr>
            @endforeach
        </table>
    @else
        <table class="overview">
            <thead><tr><th>Module</th><th class="count-cell">Count</th><th class="amount-cell">Amount</th></tr></thead>
            <tbody>
                @foreach ($reportData as $section)
                    <tr>
                        <td>{{ $section['title'] }}</td>
                        <td class="count-cell">{{ number_format($section['total']) }}</td>
                        <td class="amount-cell">{{ array_key_exists('amount', $section) ? $fmtAmount($section['amount']) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@foreach ($reportData as $section)
<div class="section groups">
    <div class="section-title">{{ $section['title'] }}</div>
    <div class="summary-total">
        Total: <strong>{{ number_format($section['total']) }}</strong>
        @if (array_key_exists('amount', $section)) &nbsp;&middot;&nbsp; Amount: <strong>{{ $fmtAmount($section['amount']) }}</strong>@endif
    </div>
    @if ($section['total'] === 0)
        <div class="no-data">No records found for this module for the selected duration.</div>
    @endif
    @foreach ($section['groups'] as $group)
        @php
            $hasAmount = collect($group['items'])->contains(function ($i) { return array_key_exists('amount', $i); });
            $groupMax = max(1, collect($group['items'])->max('count') ?: 1);
        @endphp
        <div class="group-title">{{ $group['label'] }}</div>
        @if ($reportType === 'charts')
            <table class="bar-table">
                @foreach ($group['items'] as $item)
                    <tr>
                        <td class="bar-label">{{ $item['name'] }}</td>
                        <td class="bar-track"><div class="bar" style="width: {{ max(1, round($item['count'] / $groupMax * 100)) }}%;"></div></td>
                        <td class="bar-value">{{ number_format($item['count']) }}</td>
                    </tr>
                @endforeach
            </table>
        @else
            <table>
                <thead><tr><th>{{ preg_replace('/^By\s+/i', '', $group['label']) }}</th><th class="count-cell">Count</th>@if ($hasAmount)<th class="amount-cell">Amount</th>@endif</tr></thead>
                <tbody>
                    @foreach ($group['items'] as $item)
                        <tr>
                            <td>{{ $item['name'] }}</td>
                            <td class="count-cell">{{ number_format($item['count']) }}</td>
                            @if ($hasAmount)<td class="amount-cell">{{ $fmtAmount($item['amount'] ?? 0) }}</td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach
</div>
@endforeach

@else
@foreach ($reportData as $section)

<div class="section">

    <div class="section-title">
        {{ $section['title'] }} ({{ count($section['rows']) }})
    </div>

    @if (count($section['rows']) === 0)

        <div class="no-data">
            No records found for this module for the selected duration.
        </div>

    @else

        @php
            $columns = array_keys($section['rows'][0]);
        @endphp

        <table>
            <thead>
                <tr>
                    @foreach ($columns as $column)
                        <th>{{ ucfirst(str_replace('_', ' ', $column)) }}</th>
                    @endforeach
                </tr>
            </thead>

            <tbody>
                @foreach ($section['rows'] as $row)
                    <tr>
                        @foreach ($columns as $column)
                            <td>
                                @if ($column === 'created_at' && !empty($row[$column]))
                                    {{ \Carbon\Carbon::parse($row[$column])->format('d-m-Y H:i:s') }}
                                @else
                                    {{ is_array($row[$column]) ? json_encode($row[$column]) : $row[$column] }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

    @endif

</div>

@endforeach
@endif

<div class="footer">
Generated automatically by Adwiseri • {{ now()->format('d M Y H:i') }}
</div>

</body>
</html>