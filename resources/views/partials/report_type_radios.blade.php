{{-- Settings > Reports: what the auto-email report contains. Needs $reportSetting. --}}
@php
    $reportTypeLabels = \App\Services\ScheduledReportService::REPORT_TYPE_LABELS;
    $reportTypeHints = [
        'data' => 'The records added in the period, module by module.',
        'summary' => 'Only the numbers: totals and counts grouped by status, country, type and more.',
        'charts' => 'The same grouped counts, drawn as bar charts.',
    ];
    $selectedReportType = old('report_type', optional($reportSetting)->report_type ?? 'data');
    $selectedReportType = array_key_exists($selectedReportType, $reportTypeLabels) ? $selectedReportType : 'data';
@endphp
<div class="row p-1 mb-3 align-items-center">
    <div class="col-6">
        <label>Report Type</label>
    </div>
    <div class="col-6">
        <div class="report-type-options d-flex flex-wrap gap-3">
            @foreach ($reportTypeLabels as $typeKey => $typeLabel)
                <div class="form-check mb-0">
                    <input class="form-check-input" type="radio" name="report_type" id="report-type-{{ $typeKey }}"
                        value="{{ $typeKey }}" {{ $selectedReportType === $typeKey ? 'checked' : '' }}>
                    <label class="form-check-label" for="report-type-{{ $typeKey }}" title="{{ $reportTypeHints[$typeKey] }}">{{ $typeLabel }}</label>
                </div>
            @endforeach
        </div>
        <small class="text-muted d-block mt-1" id="report-type-hint">{{ $reportTypeHints[$selectedReportType] }}</small>
        <script>
            (function () {
                var hints = @json($reportTypeHints);
                document.addEventListener('change', function (event) {
                    if (event.target && event.target.name === 'report_type' && hints[event.target.value]) {
                        var hint = document.getElementById('report-type-hint');
                        if (hint) { hint.textContent = hints[event.target.value]; }
                    }
                });
            })();
        </script>
    </div>
</div>
