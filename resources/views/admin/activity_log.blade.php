@extends('admin.layout.main')

@push('css')
<style>
    /* One row of filters (like the Analytics module), the table below gets the rest of the page. */
    .activity-filters { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)) auto; gap: 16px; align-items: end; margin-bottom: 16px; }
    .activity-filters label { font-weight: 700; margin-bottom: 4px; display: block; }
    .activity-filters .form-select { width: 100%; }
    .activity-filters .activity-reset { white-space: nowrap; padding-bottom: 8px; }
    .activity-summary { margin: 0 0 8px; color: var(--ds-ink-2, #4A4E6A); }
    .activity-type-tag { display: inline-block; margin-top: 2px; font-size: 12px; font-weight: 700; color: var(--ds-primary-700, #4C3BB7); background: #EEEDFE; border-radius: 999px; padding: 1px 8px; }
    #activityTable td { vertical-align: middle; }
    @media (max-width: 991.98px) { .activity-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575.98px) { .activity-filters { grid-template-columns: 1fr; } }
</style>
@endpush

@section('main-section')
        <div class="col-lg-10 column-client">
            <div class="client-dashboard">
                <div class="client-btn d-flex mb-2">
                    <h3 class="text-primary text-center flex-grow-1 m-0">Activity Logs</h3>
                </div>

                {{-- Filters reload the page so each list's counts follow the choices to its left. --}}
                <form class="activity-filters" method="GET" action="{{ route('activity_log') }}" id="activityFilters">
                    <div>
                        <label for="activityUserType">User Type</label>
                        <select class="form-select" id="activityUserType" name="user_type" data-resets="user_id,activity">
                            @foreach($userTypes as $key => $label)
                                <option value="{{ $key }}" {{ $filters['user_type'] === $key ? 'selected' : '' }}>{{ $label }} ({{ number_format($typeCounts[$key] ?? 0) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="activityUser">Select User</label>
                        <select class="form-select" id="activityUser" name="user_id" data-resets="activity">
                            <option value="">All Users ({{ number_format($userOptions->count()) }})</option>
                            @foreach($userOptions as $option)
                                <option value="{{ $option->user_id }}" {{ (int) $filters['user_id'] === (int) $option->user_id ? 'selected' : '' }}>{{ $option->name ?: ('User #' . $option->user_id) }} ({{ number_format($option->total) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="activityType">Activity Type</label>
                        <select class="form-select" id="activityType" name="activity">
                            <option value="">All ({{ number_format($activityOptions->sum('total')) }})</option>
                            @foreach($activityOptions as $option)
                                <option value="{{ $option->name }}" {{ $filters['activity'] === $option->name ? 'selected' : '' }}>{{ $option->name }} ({{ number_format($option->total) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="activityDuration">Duration</label>
                        <select class="form-select" id="activityDuration" name="duration">
                            @foreach($durations as $key => $label)
                                <option value="{{ $key }}" {{ $filters['duration'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="activity-reset">
                        <a href="{{ route('activity_log') }}">Reset</a>
                    </div>
                </form>

                <p class="activity-summary"><b>{{ number_format($totalCount) }}</b> {{ $totalCount === 1 ? 'activity' : 'activities' }} match these filters.</p>

                <div class="table-wrapper">
                    <table class="table table-hover table-bordered fl-table" id="activityTable" width="100%">
                        <thead>
                        <tr>
                            <th class="text-center">Sr No.</th>
                            <th class="text-center">Activity</th>
                            <th class="text-center">User</th>
                            <th class="text-center">Detail</th>
                            <th class="text-center">Date</th>
                        </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
    (function () {
        // A filter change reloads the page; lists to its right start again from "All".
        var form = document.getElementById('activityFilters');
        form.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () {
                (select.getAttribute('data-resets') || '').split(',').filter(Boolean).forEach(function (name) {
                    var other = form.elements[name];
                    if (other) { other.value = ''; }
                });
                form.submit();
            });
        });

        // The table loads one page at a time from the server, with the same filters.
        var esc = function (value) { return $('<div>').text(value == null ? '' : value).html(); };
        $('#activityTable').DataTable({
            processing: true,
            serverSide: true,
            order: [[4, 'desc']],
            ajax: { url: @json(route('activity_log')), data: @json(array_filter($filters, fn ($v) => $v !== null && $v !== '')) },
            columns: [
                { data: 'DT_RowIndex', name: 'activities.id', orderable: false, searchable: false, className: 'text-center' },
                { data: 'activity_name', name: 'activities.activity_name', className: 'text-center', render: function (d) { return esc(d); } },
                { data: 'user_name', name: 'activities.user_name', className: 'text-center', render: function (d, t, row) {
                    return esc(d) + (row.type_label ? '<br><span class="activity-type-tag">' + esc(row.type_label) + '</span>' : '');
                } },
                { data: 'activity_detail', name: 'activities.activity_detail', className: 'text-center', render: function (d) { return esc(d); } },
                { data: 'created_at', name: 'activities.created_at', className: 'text-center', searchable: false }
            ]
        });
    })();
</script>
@endpush
