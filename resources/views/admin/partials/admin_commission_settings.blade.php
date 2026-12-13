{{--
    Admin Settings > Commissions: the referral commission for Subscribers and for Affiliates,
    Flat (one %) or Tiered (a % per revenue tier). Saved per audience by save_commission_settings.
--}}
@php
    $commissionService = app(\App\Services\CommissionSettingsService::class);
    $commissionStates = [];
    foreach (\App\Services\CommissionSettingsService::AUDIENCES as $audienceKey => $audienceLabel) {
        $commissionStates[$audienceKey] = $commissionService->formState($audienceKey);
    }
    $builtInRates = [
        'subscriber' => '15% of every first payment (flat).',
        'affiliate' => '15% until the affiliate has earned USD 10,000 in commission, 18% up to USD 25,000, then 20%.',
    ];
    $audienceIcons = ['subscriber' => 'fa-building', 'affiliate' => 'fa-handshake'];
@endphp

<style>
    /* Same look as the other settings cards (the shared rules live only on the subscriber Settings page). */
    #commissions .cc-settings-hero { border: 1px solid #e0e7ff; border-radius: 14px; background: linear-gradient(135deg, #F7F8FF 0%, #E5E8FF 100%); padding: 1.15rem 1.25rem; margin-bottom: 1.25rem; }
    #commissions .cc-settings-hero h5 { font-size: 1.05rem; font-weight: 700; color: var(--adwiseri-primary, #695EEE); margin-bottom: .35rem; text-align: center; }
    #commissions .cc-settings-hero p { color: #4b5563; font-size: .875rem; text-align: center; }
    #commissions .cc-picker-card { border: 1px solid #e5e7eb; border-radius: 14px; background: #fff; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 1px 3px rgba(15, 23, 42, .04); }
    #commissions .cc-picker-header { display: flex; justify-content: space-between; align-items: center; gap: .75rem; padding: .95rem 1rem .75rem; border-bottom: 1px solid #f1f5f9; background: #fafafa; }
    #commissions .cc-picker-header h6 { margin: 0 0 .2rem; font-size: .95rem; font-weight: 700; color: #111827; }
    #commissions .cc-picker-header h6 i { color: #8B75EE; margin-right: .35rem; }
    .commission-card .commission-card__body { padding: 1rem 1.1rem 1.1rem; }
    .commission-card .commission-status { font-size: .8rem; color: #64748b; }
    .commission-card .commission-status.is-saved { color: #15803d; }
    .commission-structure { display: inline-flex; border: 1px solid #d1d5db; border-radius: 8px; overflow: hidden; }
    .commission-structure label { margin: 0; padding: .45rem 1.1rem; font-size: .875rem; font-weight: 600; color: #374151; cursor: pointer; background: #fff; }
    .commission-structure label + label { border-left: 1px solid #d1d5db; }
    .commission-structure input { position: absolute; opacity: 0; pointer-events: none; }
    .commission-structure input:checked + span { color: #fff; }
    .commission-structure label:has(input:checked) { background: #695EEE; color: #fff; }
    .commission-structure input:focus-visible + span { outline: 2px solid #695EEE; outline-offset: 3px; }
    .commission-field-label { display: block; color: #374151; font-size: .875rem; font-weight: 600; margin-bottom: .35rem; }
    .commission-hint { display: block; color: #6b7280; font-size: .78rem; margin-top: .4rem; }
    .commission-tiers { width: 100%; margin: 0; }
    .commission-tiers th { font-size: .78rem; font-weight: 700; color: #475569; background: #f8fafc; padding: .5rem .55rem; white-space: nowrap; }
    .commission-tiers td { padding: .4rem .55rem; vertical-align: middle; }
    .commission-tiers .form-control { min-height: 38px; font-size: .875rem; }
    .commission-tiers .commission-from, .commission-tiers .commission-open { font-size: .875rem; color: #334155; white-space: nowrap; }
    .commission-tiers .commission-open { color: #64748b; font-style: italic; }
    .commission-input-group { display: flex; align-items: center; gap: .35rem; }
    .commission-input-group span { font-size: .8rem; color: #64748b; }
    .commission-remove { border: 0; background: transparent; color: #dc2626; padding: .25rem .4rem; }
    .commission-remove:disabled { color: #cbd5e1; }
</style>

<div class="tab-pane fade" id="commissions" role="tabpanel" aria-labelledby="commissions-tab">
    <div class="cc-settings-shell">
        <div class="cc-settings-hero">
            <h5><i class="fa fa-percent me-1"></i> Commissions</h5>
            <p class="mb-0">
                Set the commission paid when a subscriber someone referred makes their first paid purchase:
                one flat percentage, or a percentage for each revenue tier. Subscribers and Affiliates are set separately.
            </p>
        </div>

        <div class="row g-3">
            @foreach (\App\Services\CommissionSettingsService::AUDIENCES as $audienceKey => $audienceLabel)
                @php $state = $commissionStates[$audienceKey]; @endphp
                <div class="col-12 col-lg-6">
                    <form class="cc-picker-card commission-card h-100" data-commission-audience="{{ $audienceKey }}" novalidate>
                        <div class="cc-picker-header">
                            <div>
                                <h6><i class="fa {{ $audienceIcons[$audienceKey] }}"></i> {{ $audienceLabel }}</h6>
                                <span class="commission-status {{ $state['saved'] ? 'is-saved' : '' }}" data-commission-status>
                                    @if ($state['saved'])
                                        Saved{{ $state['updated_by_name'] ? ' by ' . $state['updated_by_name'] : '' }}{{ $state['updated_at'] ? ' on ' . $state['updated_at'] : '' }}.
                                    @else
                                        Not saved yet. Until it is, the built-in rate applies: {{ $builtInRates[$audienceKey] }}
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="commission-card__body">
                            <span class="commission-field-label" id="commission-structure-{{ $audienceKey }}">Structure</span>
                            <div class="commission-structure mb-3" role="radiogroup" aria-labelledby="commission-structure-{{ $audienceKey }}">
                                @foreach (\App\Services\CommissionSettingsService::STRUCTURES as $structureKey => $structureLabel)
                                    <label>
                                        <input type="radio" name="structure" value="{{ $structureKey }}" {{ $state['structure'] === $structureKey ? 'checked' : '' }}>
                                        <span>{{ $structureLabel }}</span>
                                    </label>
                                @endforeach
                            </div>

                            {{-- Flat --}}
                            <div data-commission-panel="flat" class="{{ $state['structure'] === 'flat' ? '' : 'd-none' }}">
                                <label class="commission-field-label" for="commission-flat-{{ $audienceKey }}">Commission (%)</label>
                                <div class="commission-input-group" style="max-width: 220px;">
                                    <input type="number" class="form-control" id="commission-flat-{{ $audienceKey }}" name="flat_rate"
                                        min="0" max="100" step="0.01" placeholder="e.g. 15" value="{{ $state['flat_rate'] }}">
                                    <span>%</span>
                                </div>
                                <span class="commission-hint">Paid on every first purchase by a subscriber they referred.</span>
                            </div>

                            {{-- Tiered --}}
                            <div data-commission-panel="tiered" class="{{ $state['structure'] === 'tiered' ? '' : 'd-none' }}">
                                <div class="table-responsive">
                                    <table class="table table-bordered commission-tiers">
                                        <thead>
                                            <tr>
                                                <th>Tier</th>
                                                <th>Revenue From (USD)</th>
                                                <th>Revenue To (USD)</th>
                                                <th>Commission (%)</th>
                                                <th><span class="visually-hidden">Remove</span></th>
                                            </tr>
                                        </thead>
                                        <tbody data-commission-tiers>
                                            @foreach ($state['tiers'] as $tier)
                                                <tr data-tier-row>
                                                    <td data-tier-number></td>
                                                    <td><span class="commission-from" data-tier-from></span></td>
                                                    <td>
                                                        <input type="number" class="form-control" data-tier-up-to min="0" step="0.01"
                                                            aria-label="Revenue To (USD)" value="{{ $tier['up_to'] }}">
                                                        <span class="commission-open d-none" data-tier-open>and above</span>
                                                    </td>
                                                    <td>
                                                        <div class="commission-input-group">
                                                            <input type="number" class="form-control" data-tier-rate min="0" max="100" step="0.01"
                                                                aria-label="Commission (%)" placeholder="%" value="{{ $tier['rate'] }}">
                                                            <span>%</span>
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="commission-remove" data-tier-remove aria-label="Remove this tier" title="Remove this tier">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-tier-add>
                                    <i class="fa fa-plus me-1"></i> Add Tier
                                </button>
                                <span class="commission-hint">
                                    Revenue is everything the subscribers they referred have paid so far. The commission is the % of the
                                    tier they are in when a new payment comes in. The last tier covers everything above the tier before it.
                                </span>
                            </div>

                            <div class="text-end mt-3">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-save me-1"></i> Save {{ rtrim($audienceLabel, 's') }} Commission
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var saveUrl = @json(route('save_commission_settings'));
    var money = function (value) {
        return 'USD ' + Number(value).toLocaleString('en-US', { maximumFractionDigits: 2 });
    };

    function refreshTiers(form) {
        var rows = Array.prototype.slice.call(form.querySelectorAll('[data-tier-row]'));
        var previous = null;
        rows.forEach(function (row, index) {
            var isLast = index === rows.length - 1;
            var upTo = row.querySelector('[data-tier-up-to]');
            row.querySelector('[data-tier-number]').textContent = index + 1;
            row.querySelector('[data-tier-from]').textContent = index === 0
                ? money(0)
                : (previous !== null && previous !== '' && !isNaN(previous) ? money(Math.floor(Number(previous)) + 1) : '—');
            // The last tier has no upper limit ("and above").
            upTo.classList.toggle('d-none', isLast);
            row.querySelector('[data-tier-open]').classList.toggle('d-none', !isLast);
            if (isLast) { upTo.value = ''; }
            row.querySelector('[data-tier-remove]').disabled = rows.length === 1;
            previous = upTo.value;
        });
    }

    function showPanel(form) {
        var structure = (form.querySelector('input[name="structure"]:checked') || {}).value;
        form.querySelectorAll('[data-commission-panel]').forEach(function (panel) {
            panel.classList.toggle('d-none', panel.getAttribute('data-commission-panel') !== structure);
        });
    }

    function alertBox(icon, title, text) {
        if (window.Swal) {
            Swal.fire(icon === 'warning'
                ? { icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: title, text: text }
                : { icon: icon, title: title, text: text });
        } else {
            window.alert(text);
        }
    }

    document.querySelectorAll('[data-commission-audience]').forEach(function (form) {
        refreshTiers(form);

        form.querySelectorAll('input[name="structure"]').forEach(function (radio) {
            radio.addEventListener('change', function () { showPanel(form); });
        });

        form.addEventListener('input', function (event) {
            if (event.target.matches('[data-tier-up-to]')) { refreshTiers(form); }
        });

        form.querySelector('[data-tier-add]').addEventListener('click', function () {
            var body = form.querySelector('[data-commission-tiers]');
            var rows = body.querySelectorAll('[data-tier-row]');
            var copy = rows[rows.length - 1].cloneNode(true);
            copy.querySelectorAll('input').forEach(function (input) { input.value = ''; });
            body.appendChild(copy);
            refreshTiers(form);
            // The tier that was last now needs its upper limit.
            var needsLimit = rows[rows.length - 1].querySelector('[data-tier-up-to]');
            if (needsLimit) { needsLimit.focus(); }
        });

        form.addEventListener('click', function (event) {
            var remove = event.target.closest('[data-tier-remove]');
            if (!remove || remove.disabled) { return; }
            remove.closest('[data-tier-row]').remove();
            refreshTiers(form);
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var structure = (form.querySelector('input[name="structure"]:checked') || {}).value;
            var data = {
                _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                audience: form.getAttribute('data-commission-audience'),
                structure: structure
            };
            if (structure === 'flat') {
                data.flat_rate = form.querySelector('[name="flat_rate"]').value;
                if (data.flat_rate === '') {
                    alertBox('warning', 'Oops!', 'Enter the commission percentage.');
                    return;
                }
            } else {
                var missing = false;
                form.querySelectorAll('[data-tier-row]').forEach(function (row, index, rows) {
                    var upTo = row.querySelector('[data-tier-up-to]').value;
                    var rate = row.querySelector('[data-tier-rate]').value;
                    if (rate === '' || (index < rows.length - 1 && upTo === '')) { missing = true; }
                    data['tiers[' + index + '][up_to]'] = index < rows.length - 1 ? upTo : '';
                    data['tiers[' + index + '][rate]'] = rate;
                });
                if (missing) {
                    alertBox('warning', 'Oops!', 'Fill in "Revenue To" and "Commission (%)" for every tier (the last tier needs only the %).');
                    return;
                }
            }

            var button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            $.ajax({ url: saveUrl, method: 'POST', data: data, dataType: 'json', headers: { Accept: 'application/json' } })
                .done(function (response) {
                    var status = form.querySelector('[data-commission-status]');
                    var state = response.state || {};
                    status.classList.add('is-saved');
                    status.textContent = 'Saved' + (state.updated_by_name ? ' by ' + state.updated_by_name : '')
                        + (state.updated_at ? ' on ' + state.updated_at : '') + '.';
                    alertBox('success', 'Saved', response.message || 'Commission saved.');
                })
                .fail(function (xhr) {
                    var json = xhr.responseJSON || {};
                    var first = json.errors ? Object.values(json.errors)[0] : null;
                    alertBox('warning', 'Oops!', (first && first[0]) || json.message || 'Could not save the commission. Please try again.');
                })
                .always(function () { button.disabled = false; });
        });
    });
});
</script>
