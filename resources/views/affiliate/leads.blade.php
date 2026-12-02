@extends('affiliate.layout.main')

@push('css')
<style>
    /* Affiliate Leads (Enquiries): the consultancies an affiliate is bringing to adwiseri. */
    .aff-leads-stats { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin: 4px 0 10px; }
    .aff-leads-note { text-align: center; }
    /* The table scrolls sideways itself (DataTables scrollX), so its box must not add a second scrollbar. */
    .aff-leads-table-wrap.table-wrapper, .aff-leads-table-wrap .dataTables_wrapper { overflow: visible; }
    .aff-leads-stat { background: var(--ds-bg-soft, #F5F6FA); border-radius: 10px; padding: 8px 14px; font-size: 13px; color: #5B6178; text-align: center; min-width: 120px; }
    .aff-leads-stat b { display: block; font-size: 18px; color: #1B1E3C; }
    #affiliateLeadsTable td, #affiliateLeadsTable th { vertical-align: middle; white-space: nowrap; }
    #affiliateLeadsTable .aff-lead-actions { display: inline-flex; gap: 6px; }
    #affiliateLeadsTable .aff-lead-actions { gap: 4px; }
    #affiliateLeadsTable .aff-lead-actions .btn { width: 30px; height: 30px; padding: 0; min-width: 0; font-size: 12.5px; display: inline-grid; place-items: center; }
    #affiliateLeadsTable .aff-lead-actions .btn:not(:hover) { background: #fff; }
    /* Long text wraps so the whole table, Action column included, fits without sideways scrolling on a laptop. */
    #affiliateLeadsTable td:nth-child(2), #affiliateLeadsTable td:nth-child(3), #affiliateLeadsTable td:nth-child(5), #affiliateLeadsTable td:nth-child(6) { white-space: normal; min-width: 90px; }
    #affiliateLeadsTable td:nth-child(5) { overflow-wrap: anywhere; }
    .aff-lead-followups { cursor: pointer; text-decoration: underline; color: var(--ds-primary-700, #4C3BB7); background: none; border: 0; padding: 0; }
    .aff-followup-item { border-left: 3px solid var(--ds-primary, #695EEE); padding: 6px 10px; margin-bottom: 8px; background: var(--ds-bg-soft, #F5F6FA); border-radius: 0 8px 8px 0; }
    .aff-followup-item small { color: #6B7185; }
    #affiliateLeadsTable .aff-lead-status { min-width: 120px; margin: 0 auto; }
    #affiliateLeadsTable .aff-lead-status:disabled { opacity: .6; }
    #affiliateLeadsTable .aff-lead-status-badge { display: inline-block; }
</style>
@endpush

@section('main-section')
@php
    $statusClass = function ($status) {
        return match ($status ?: 'Open') {
            'Open' => 'bg-primary',
            'Contacted' => 'bg-info text-dark',
            'Followup' => 'bg-warning text-dark',
            'Converted' => 'bg-success',
            'Closed' => 'bg-secondary',
            'Reopen' => 'bg-danger',
            default => 'bg-light text-dark',
        };
    };
@endphp
<div class="col-lg-10 column-client">
    <div class="client-dashboard">
        <div class="client-btn d-flex align-items-center mb-2">
            <h3 class="text-primary flex-grow-1 m-0">Leads (Enquiries)</h3>
            <button type="button" class="btn btn-primary btn-sm" id="affLeadAddBtn">Add Lead</button>
        </div>

        <div class="aff-leads-stats" aria-label="Lead summary">
            <div class="aff-leads-stat"><b data-stat="total">{{ number_format($stats['total']) }}</b>Total leads</div>
            <div class="aff-leads-stat"><b data-stat="open">{{ number_format($stats['open']) }}</b>Leads (Open)</div>
            <div class="aff-leads-stat"><b data-stat="converted">{{ number_format($stats['converted']) }}</b>Subscribed (new sales)</div>
            <div class="aff-leads-stat"><b data-stat="ratio_label">{{ $stats['ratio_label'] }}</b>Conversion Ratio</div>
        </div>
        <p class="small text-muted mb-2 aff-leads-note">A lead counts as a new sale (Converted) automatically once a subscriber signs up with the same email.</p>

        <div class="table-wrapper aff-leads-table-wrap mt-2">
            <table class="fl-table table table-hover p-0 m-0" id="affiliateLeadsTable">
                <thead>
                    <tr>
                        <th class="text-center">ID</th>
                        <th class="text-center">Lead Name</th>
                        <th class="text-center">Business Name</th>
                        <th class="text-center">Phone</th>
                        <th class="text-center">Email</th>
                        <th class="text-center">Country</th>
                        <th class="text-center">Created</th>
                        <th class="text-center">Source</th>
                        <th class="text-center">Follow-up Status</th>
                        <th class="text-center">Last Worked</th>
                        <th class="text-center">Followups</th>
                        <th class="text-center">Subscribed</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($leads as $lead)
                        @php
                            $subscriber = $lead->email ? $subscribersByEmail->get(strtolower(trim($lead->email))) : null;
                            $leadJson = [
                                'id' => $lead->id, 'name' => $lead->name, 'business_name' => $lead->business_name,
                                'email' => $lead->email, 'phone' => $lead->phone, 'country' => $lead->country, 'city' => $lead->city,
                                'lead_source' => $lead->lead_source, 'lead_status' => $lead->lead_status, 'notes' => $lead->notes,
                                'update_url' => route('affiliate_leads.update', $lead->id),
                                'follow_up_url' => route('affiliate_leads.follow_up', $lead->id),
                                'delete_url' => route('affiliate_leads.delete', $lead->id),
                                'history' => $lead->followUps->map(fn ($f) => [
                                    'status' => $f->status, 'note' => $f->note,
                                    'at' => \Carbon\Carbon::parse($f->created_at)->format('d-m-Y H:i'),
                                ])->values(),
                            ];
                        @endphp
                        <tr>
                            <td class="text-center">{{ $lead->id }}</td>
                            <td class="text-center">{{ $lead->name }}</td>
                            <td class="text-center">{{ $lead->business_name ?: '-' }}</td>
                            <td class="text-center">{{ $lead->phone ?: '-' }}</td>
                            <td class="text-center">{!! $lead->email ? str_replace('@', '@<wbr>', e($lead->email)) : '-' !!}</td>
                            <td class="text-center">{{ trim(($lead->city ? $lead->city . ', ' : '') . ($lead->country ?? ''), ', ') ?: '-' }}</td>
                            <td class="text-center" data-order="{{ \Carbon\Carbon::parse($lead->created_at)->timestamp }}">{{ \Carbon\Carbon::parse($lead->created_at)->format('d-m-Y H:i:s') }}</td>
                            <td class="text-center">{{ $lead->lead_source ?: 'Walk-in' }}</td>
                            <td class="text-center" data-order="{{ $lead->lead_status ?: 'Open' }}" data-search="{{ $lead->lead_status ?: 'Open' }}">
                                @if($subscriber)
                                    {{-- Subscribed with this email: Converted is set automatically and stays. --}}
                                    <span class="badge {{ $statusClass('Converted') }}" title="Subscribed with this email, so this lead is a new sale">Converted</span>
                                @else
                                    <select class="form-select form-select-sm aff-lead-status" aria-label="Follow-up status for {{ $lead->name }}"
                                            data-url="{{ route('affiliate_leads.status', $lead->id) }}" data-current="{{ $lead->lead_status ?: 'Open' }}">
                                        @foreach($statuses as $status)
                                            <option value="{{ $status }}" {{ ($lead->lead_status ?: 'Open') === $status ? 'selected' : '' }}>{{ $status }}</option>
                                        @endforeach
                                    </select>
                                    <span class="badge {{ $statusClass($lead->lead_status) }} mt-1 aff-lead-status-badge">{{ $lead->lead_status ?: 'Open' }}</span>
                                @endif
                            </td>
                            <td class="text-center aff-lead-worked">{{ $lead->last_worked_at ? $lead->last_worked_at->format('d-m-Y H:i') : '-' }}</td>
                            <td class="text-center">
                                <button type="button" class="aff-lead-followups" data-lead='@json($leadJson)'>{{ $lead->followUps->count() }}</button>
                            </td>
                            <td class="text-center">
                                @if($subscriber)
                                    <span class="badge bg-success">Yes</span>
                                    <small class="d-block text-muted">{{ $subscriber->membership ?: '-' }} · {{ \Carbon\Carbon::parse($subscriber->created_at)->format('d-m-Y') }}</small>
                                @else
                                    <span class="badge bg-light text-dark">Not yet</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="aff-lead-actions">
                                    <button type="button" class="btn btn-outline-primary aff-lead-edit" data-lead='@json($leadJson)' title="Edit lead" aria-label="Edit {{ $lead->name }}"><i class="fa-solid fa-pen"></i></button>
                                    <button type="button" class="btn btn-outline-primary aff-lead-follow" data-lead='@json($leadJson)' title="Add follow-up" aria-label="Add follow-up for {{ $lead->name }}"><i class="fa-solid fa-comment-dots"></i></button>
                                    <button type="button" class="btn btn-outline-danger aff-lead-delete" data-lead='@json($leadJson)' title="Delete lead" aria-label="Delete {{ $lead->name }}"><i class="fa-solid fa-trash"></i></button>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($leads->isEmpty())
                <p class="p-3 text-center text-muted m-0">No leads yet. Use <b>Add Lead</b> to record the consultancies you are talking to.</p>
            @endif
        </div>
    </div>
</div>

{{-- Add / edit a lead --}}
<div class="modal fade" id="affLeadModal" tabindex="-1" aria-labelledby="affLeadModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="affLeadForm" method="POST" action="{{ route('affiliate_leads.store') }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title text-primary" id="affLeadModalTitle">Add Lead</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadName">Lead name <span class="text-danger">*</span></label>
                        <input class="form-control" id="affLeadName" name="name" maxlength="191" required value="{{ old('name') }}"></div>
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadBusiness">Business name</label>
                        <input class="form-control" id="affLeadBusiness" name="business_name" maxlength="191" value="{{ old('business_name') }}"></div>
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadEmail">Email</label>
                        <input class="form-control" type="email" id="affLeadEmail" name="email" maxlength="191" value="{{ old('email') }}">
                        <small class="text-muted">Used to spot when this lead subscribes.</small></div>
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadPhone">Phone</label>
                        <input class="form-control" id="affLeadPhone" name="phone" maxlength="50" value="{{ old('phone') }}"></div>
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadCountry">Country</label>
                        <select class="form-select" id="affLeadCountry" name="country">
                            <option value="">Select country</option>
                            @foreach($countries as $country)
                                <option value="{{ $country }}" {{ (old('country') === $country) ? 'selected' : '' }}>{{ $country }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadCity">City</label>
                        <input class="form-control" id="affLeadCity" name="city" maxlength="100" value="{{ old('city') }}"></div>
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadSource">Source</label>
                        <select class="form-select" id="affLeadSource" name="lead_source">
                            @foreach($sources as $source)
                                <option value="{{ $source }}" {{ (old('lead_source', 'Walk-in') === $source) ? 'selected' : '' }}>{{ $source }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label mb-1" for="affLeadStatus">Follow-up status</label>
                        <select class="form-select" id="affLeadStatus" name="lead_status">
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" {{ (old('lead_status', 'Open') === $status) ? 'selected' : '' }}>{{ $status }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-12"><label class="form-label mb-1" for="affLeadNotes">Notes</label>
                        <textarea class="form-control" id="affLeadNotes" name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="affLeadSave">Save Lead</button>
            </div>
        </form>
    </div>
</div>

{{-- Add a follow-up --}}
<div class="modal fade" id="affFollowModal" tabindex="-1" aria-labelledby="affFollowModalTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="affFollowForm" method="POST" action="#">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title text-primary" id="affFollowModalTitle">Follow-up</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label class="form-label mb-1" for="affFollowStatus">Follow-up status</label>
                <select class="form-select mb-2" id="affFollowStatus" name="lead_status" required>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}">{{ $status }}</option>
                    @endforeach
                </select>
                <label class="form-label mb-1" for="affFollowNote">Note <span class="text-danger">*</span></label>
                <textarea class="form-control" id="affFollowNote" name="note" rows="3" maxlength="2000" required placeholder="e.g. Called, demo booked for Friday"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Follow-up</button>
            </div>
        </form>
    </div>
</div>

{{-- Follow-up history --}}
<div class="modal fade" id="affHistoryModal" tabindex="-1" aria-labelledby="affHistoryTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-primary" id="affHistoryTitle">Follow-ups</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="affHistoryBody"></div>
        </div>
    </div>
</div>

<form id="affLeadDeleteForm" method="POST" action="#" class="d-none">@csrf</form>
@endsection

@push('other-scripts')
<script>
    (function () {
        var storeUrl = @json(route('affiliate_leads.store'));
        var modalEl = document.getElementById('affLeadModal');
        var form = document.getElementById('affLeadForm');

        function lead(btn) { try { return JSON.parse(btn.getAttribute('data-lead')); } catch (e) { return {}; } }
        function show(id) { bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show(); }
        function setField(name, value) { var el = form.elements[name]; if (el) { el.value = value == null ? '' : value; } }

        document.getElementById('affLeadAddBtn').addEventListener('click', function () {
            form.reset();
            form.action = storeUrl;
            document.getElementById('affLeadModalTitle').textContent = 'Add Lead';
            setField('lead_source', 'Walk-in');
            setField('lead_status', 'Open');
            show('affLeadModal');
        });

        document.addEventListener('click', function (event) {
            var btn = event.target.closest('.aff-lead-edit, .aff-lead-follow, .aff-lead-delete, .aff-lead-followups');
            if (!btn) { return; }
            var data = lead(btn);
            if (btn.classList.contains('aff-lead-edit')) {
                form.action = data.update_url;
                document.getElementById('affLeadModalTitle').textContent = 'Edit Lead';
                ['name', 'business_name', 'email', 'phone', 'country', 'city', 'lead_source', 'lead_status', 'notes'].forEach(function (k) { setField(k, data[k]); });
                show('affLeadModal');
            } else if (btn.classList.contains('aff-lead-follow')) {
                var f = document.getElementById('affFollowForm');
                f.action = data.follow_up_url;
                f.reset();
                f.elements['lead_status'].value = data.lead_status || 'Open';
                document.getElementById('affFollowModalTitle').textContent = 'Follow-up: ' + (data.name || '');
                show('affFollowModal');
            } else if (btn.classList.contains('aff-lead-delete')) {
                Swal.fire({
                    icon: 'warning', titleText: 'Delete this lead?', text: (data.name || '') + ' and its follow-ups will be removed.',
                    showCancelButton: true, confirmButtonText: 'Delete', confirmButtonColor: '#DC2626'
                }).then(function (r) {
                    if (r.isConfirmed) { var d = document.getElementById('affLeadDeleteForm'); d.action = data.delete_url; d.submit(); }
                });
            } else {
                var body = document.getElementById('affHistoryBody');
                body.innerHTML = '';
                document.getElementById('affHistoryTitle').textContent = 'Follow-ups: ' + (data.name || '');
                (data.history || []).forEach(function (h) {
                    var item = document.createElement('div');
                    item.className = 'aff-followup-item';
                    var head = document.createElement('small');
                    head.textContent = h.at + (h.status ? ' · ' + h.status : '');
                    var note = document.createElement('div');
                    note.textContent = h.note || '';
                    item.appendChild(head); item.appendChild(note);
                    body.appendChild(item);
                });
                if (!body.children.length) { body.textContent = 'No follow-ups yet.'; }
                show('affHistoryModal');
            }
        });

        // Status dropdown in the table: saves straight away and logs the change in the follow-up history.
        var statusClasses = @json(collect($statuses)->mapWithKeys(fn ($s) => [$s => $statusClass($s)]));
        var csrf = document.querySelector('#affLeadDeleteForm input[name="_token"]').value;
        document.addEventListener('change', function (event) {
            var select = event.target.closest('.aff-lead-status');
            if (!select) { return; }
            var previous = select.getAttribute('data-current');
            var chosen = select.value;
            if (chosen === previous) { return; }
            var row = select.closest('tr');
            select.disabled = true;
            var body = new FormData();
            body.append('_token', csrf);
            body.append('lead_status', chosen);
            fetch(select.getAttribute('data-url'), { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
                .then(function (data) {
                    select.disabled = false;
                    if (!data || !data.ok) {
                        select.value = previous;
                        Swal.fire({ icon: 'warning', titleText: 'Status not changed', text: (data && data.message) || 'Please try again.' });
                        return;
                    }
                    select.setAttribute('data-current', data.lead_status);
                    var cell = select.closest('td');
                    cell.setAttribute('data-order', data.lead_status);
                    cell.setAttribute('data-search', data.lead_status);
                    var badge = cell.querySelector('.aff-lead-status-badge');
                    if (badge) { badge.className = 'badge mt-1 aff-lead-status-badge ' + (statusClasses[data.lead_status] || 'bg-light text-dark'); badge.textContent = data.lead_status; }
                    var worked = row.querySelector('.aff-lead-worked');
                    if (worked) { worked.textContent = data.last_worked; }
                    // Keep the Edit / Follow-up / history buttons in step with the new status.
                    row.querySelectorAll('[data-lead]').forEach(function (btn) {
                        var d = lead(btn);
                        d.lead_status = data.lead_status;
                        if (data.history_entry) { d.history = (d.history || []).concat([data.history_entry]); }
                        btn.setAttribute('data-lead', JSON.stringify(d));
                        if (btn.classList.contains('aff-lead-followups')) { btn.textContent = (d.history || []).length; }
                    });
                    Object.keys(data.stats || {}).forEach(function (k) {
                        var el = document.querySelector('[data-stat="' + k + '"]');
                        if (el) { el.textContent = typeof data.stats[k] === 'number' && k !== 'ratio' ? Number(data.stats[k]).toLocaleString() : data.stats[k]; }
                    });
                    if (window.jQuery && jQuery.fn.DataTable && jQuery.fn.DataTable.isDataTable('#affiliateLeadsTable')) {
                        jQuery('#affiliateLeadsTable').DataTable().row(row).invalidate('dom');
                    }
                    Swal.fire({ icon: 'success', titleText: 'Status changed to ' + data.lead_status, timer: 1400, showConfirmButton: false });
                })
                .catch(function () {
                    select.disabled = false;
                    select.value = previous;
                    Swal.fire({ icon: 'warning', titleText: 'Status not changed', text: 'Please check your connection and try again.' });
                });
        });

        if (window.jQuery && jQuery.fn.DataTable && document.querySelectorAll('#affiliateLeadsTable tbody tr').length) {
            jQuery('#affiliateLeadsTable').DataTable({ order: [[6, 'desc']], scrollX: true, columnDefs: [{ orderable: false, targets: [12] }] });
        }

        @if($errors->any())
            // Validation failed: reopen the form with what was typed.
            document.getElementById('affLeadModalTitle').textContent = 'Add Lead';
            show('affLeadModal');
            Swal.fire({ icon: 'warning', titleText: 'Please check the lead', text: @json($errors->first()) });
        @endif
        @if(session('lead_saved'))
            Swal.fire({ icon: 'success', titleText: @json(session('lead_saved')), timer: 1800, showConfirmButton: false });
        @endif
    })();
</script>
@endpush
