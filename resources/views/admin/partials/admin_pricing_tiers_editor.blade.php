{{--
    Admin Settings > Price Tiers > Plans: every plan (columns) with its customer-facing name, price,
    limits and features (rows), which plans are offered, features added here, and the last "Custom"
    box. Saved in one go by save_pricing_tiers (PricingTiersService). Plans' internal names never change.
--}}
@php
    $pricingTiersService = app(\App\Services\PricingTiersService::class);
    $ready = $pricingTiersService->ready();
    $plans = $ready ? $pricingTiersService->plans() : collect();
    $features = $ready ? $pricingTiersService->features() : [];
    $customPlan = $ready ? $pricingTiersService->customPlan() : ['enabled' => false, 'title' => '', 'price_label' => '', 'tagline' => '', 'points' => [], 'email' => '', 'button_label' => ''];
    $settingsRow = $ready ? $pricingTiersService->settingsRow() : null;
@endphp
<style>
    .pt-page .pt-hero { border: 1px solid #e0e7ff; border-radius: 14px; background: linear-gradient(135deg, #F7F8FF 0%, #E5E8FF 100%); padding: 1rem 1.25rem; margin-bottom: 1rem; text-align: center; }
        .pt-page .pt-hero p { color: #4b5563; font-size: .875rem; margin: 0; }
    .pt-page .pt-rules { display: flex; flex-wrap: wrap; gap: .5rem; justify-content: center; margin-top: .65rem; }
    .pt-page .pt-rules span { background: #fff; border: 1px solid #dcd9fb; border-radius: 999px; padding: .2rem .7rem; font-size: .78rem; color: #4C3BB7; font-weight: 600; }
    .pt-card { border: 1px solid #e5e7eb; border-radius: 14px; background: #fff; margin-bottom: 1rem; overflow: hidden; }
    .pt-card__head { display: flex; justify-content: space-between; align-items: center; gap: .75rem; flex-wrap: wrap; padding: .8rem 1rem; background: #fafafa; border-bottom: 1px solid #f1f5f9; }
    .pt-card__head h5 { margin: 0; font-size: .98rem; font-weight: 700; color: #111827; }
    .pt-card__head h5 i { color: #8B75EE; margin-right: .35rem; }
    .pt-card__head small { color: #6b7280; }
    .pt-grid { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 860px; }
    .pt-grid th, .pt-grid td { padding: .45rem .55rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; font-size: .85rem; }
    .pt-grid thead th { background: #F7F8FF; color: #4C3BB7; text-align: center; position: sticky; top: 0; z-index: 1; }
    .pt-grid th.pt-row-label { text-align: left; color: #374151; font-weight: 600; width: 190px; min-width: 170px; background: #fff; }
    .pt-grid tr.pt-section th { background: #F7F8FF; color: #695EEE; font-size: .75rem; letter-spacing: .04em; text-transform: uppercase; text-align: left; }
    .pt-grid .form-control, .pt-grid .form-select { font-size: .85rem; min-height: 36px; padding: .3rem .55rem; }
    .pt-grid td { text-align: center; min-width: 150px; }
    .pt-grid tr.is-off-row td { }
    .pt-col-off { background: #f8fafc; }
    .pt-col-off .form-control, .pt-col-off .form-select { opacity: .65; }
    .pt-internal { display: block; font-size: .72rem; color: #94a3b8; font-weight: 500; }
    .pt-switch { display: inline-flex; align-items: center; gap: .4rem; font-weight: 600; font-size: .8rem; color: #374151; margin: 0; cursor: pointer; }
    .pt-switch input { width: 2.2em; height: 1.2em; accent-color: #695EEE; }
    .pt-check { width: 18px; height: 18px; accent-color: #695EEE; cursor: pointer; }
    .pt-forever { display: inline-flex; align-items: center; gap: .3rem; font-size: .78rem; color: #374151; margin-top: .3rem; cursor: pointer; }
    .pt-feature-label { display: flex; gap: .35rem; align-items: center; }
    .pt-feature-label .form-control { min-width: 0; }
    .pt-feature-type { font-size: .75rem !important; margin-top: .3rem; }
    .pt-remove { border: 0; background: transparent; color: #dc2626; padding: .2rem .35rem; }
    .pt-custom-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem 1rem; padding: 1rem; }
    @media (max-width: 991.98px) { .pt-custom-grid { grid-template-columns: 1fr; } }
    .pt-custom-grid label { font-weight: 600; font-size: .85rem; color: #374151; margin-bottom: .3rem; display: block; }
    .pt-custom-grid .pt-span-2 { grid-column: span 2; }
    @media (max-width: 991.98px) { .pt-custom-grid .pt-span-2 { grid-column: auto; } }
    .pt-hint { display: block; color: #6b7280; font-size: .76rem; margin-top: .3rem; }
    .pt-actions { display: flex; justify-content: center; gap: .6rem; flex-wrap: wrap; margin: 1.25rem 0 .5rem; }
</style>

<div class="pt-page">
    <div class="pt-rules mb-3">
        <span>1 Free plan + up to 4 paid plans</span><span>or 1 Free plan + 3 paid plans + the Custom box</span>
    </div>
        @if(!$ready)
            <div class="alert alert-warning">Pricing Tiers are not set up on this server yet. Run the database migrations (<code>php artisan migrate</code>) and reload this page.</div>
        @else
        <form id="pricingTiersForm" novalidate>
            @csrf

            {{-- Plans: one column each --}}
            <div class="pt-card">
                <div class="pt-card__head">
                    <h5><i class="fa fa-layer-group"></i> Plans</h5>
                    <small>Switched-off plans are hidden on the website and at sign-up; subscribers already on them keep them and can renew.</small>
                </div>
                <div class="table-responsive">
                    <table class="pt-grid" id="ptGrid">
                        <thead>
                            <tr>
                                <th class="pt-row-label">&nbsp;</th>
                                @foreach($plans as $plan)
                                    <th data-plan-col="{{ $plan->id }}">
                                        {{ $plan->display_name_text }}
                                        <span class="pt-internal">Internal name: {{ $plan->plan_name }}</span>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th class="pt-row-label">Offered on the website</th>
                                @foreach($plans as $plan)
                                    <td data-plan-col="{{ $plan->id }}">
                                        <label class="pt-switch">
                                            <input type="checkbox" role="switch" name="plans[{{ $plan->id }}][is_active]" value="1" data-plan-active {{ $plan->is_active ? 'checked' : '' }}>
                                            <span data-active-text>{{ $plan->is_active ? 'On' : 'Off' }}</span>
                                        </label>
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="pt-row-label">Plan name <span class="pt-internal">What customers see</span></th>
                                @foreach($plans as $plan)
                                    <td data-plan-col="{{ $plan->id }}"><input type="text" class="form-control" name="plans[{{ $plan->id }}][display_name]" maxlength="100" value="{{ $plan->display_name_text }}" aria-label="Plan name for {{ $plan->plan_name }}"></td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="pt-row-label">Who it's for <span class="pt-internal">The line under the price</span></th>
                                @foreach($plans as $plan)
                                    <td data-plan-col="{{ $plan->id }}"><textarea class="form-control" rows="2" name="plans[{{ $plan->id }}][tagline]" maxlength="255" aria-label="Who {{ $plan->plan_name }} is for">{{ $plan->tagline }}</textarea></td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="pt-row-label">Price (USD / year)</th>
                                @foreach($plans as $plan)
                                    <td data-plan-col="{{ $plan->id }}"><input type="number" class="form-control" min="0" step="0.01" name="plans[{{ $plan->id }}][price_per_year]" data-plan-price value="{{ $plan->price_per_year + 0 }}" aria-label="Price for {{ $plan->plan_name }}"></td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="pt-row-label">Validity (days)</th>
                                @foreach($plans as $plan)
                                    <td data-plan-col="{{ $plan->id }}">
                                        <input type="number" class="form-control" min="1" max="3650" name="plans[{{ $plan->id }}][validity]" data-plan-validity
                                            value="{{ $plan->isForever() ? '' : (int) $plan->validity }}" aria-label="Validity for {{ $plan->plan_name }}">
                                        <label class="pt-forever {{ $plan->isFreePlan() ? '' : 'd-none' }}" data-forever-wrap>
                                            <input type="checkbox" class="pt-check" name="plans[{{ $plan->id }}][forever]" value="1" data-plan-forever {{ $plan->isForever() ? 'checked' : '' }}>
                                            Free forever
                                        </label>
                                    </td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="pt-row-label">Most Popular <span class="pt-internal">Ribbon on one paid plan</span></th>
                                @foreach($plans as $plan)
                                    <td data-plan-col="{{ $plan->id }}"><input type="radio" class="pt-check" name="popular_plan" value="{{ $plan->id }}" {{ $plan->is_popular ? 'checked' : '' }} aria-label="Most Popular: {{ $plan->plan_name }}"></td>
                                @endforeach
                            </tr>
                            <tr>
                                <th class="pt-row-label">Card order</th>
                                @foreach($plans as $plan)
                                    <td data-plan-col="{{ $plan->id }}"><input type="number" class="form-control" min="0" max="999" name="plans[{{ $plan->id }}][sort_order]" value="{{ (int) $plan->sort_order }}" aria-label="Card order for {{ $plan->plan_name }}"></td>
                                @endforeach
                            </tr>

                            <tr class="pt-section"><th colspan="{{ $plans->count() + 1 }}">Limits</th></tr>
                            @foreach(\App\Services\PricingTiersService::LIMIT_FIELDS as $column => $meta)
                                <tr>
                                    <th class="pt-row-label">{{ $meta['label'] }}@if($meta['kind'] === 'number_or_unlimited') <span class="pt-internal">A number or "Unlimited"</span>@endif</th>
                                    @foreach($plans as $plan)
                                        <td data-plan-col="{{ $plan->id }}">
                                            <input type="{{ $meta['kind'] === 'number' ? 'number' : 'text' }}" class="form-control" @if($meta['kind'] === 'number') min="0" step="1" @endif
                                                name="plans[{{ $plan->id }}][{{ $column }}]" value="{{ $plan->{$column} }}" aria-label="{{ $meta['label'] }} for {{ $plan->plan_name }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach

                            <tr class="pt-section"><th colspan="{{ $plans->count() + 1 }}">Included features <span style="text-transform:none;font-weight:500;">(ticked = included)</span></th></tr>
                            @foreach(\App\Services\PricingTiersService::YES_NO_FIELDS as $column => $label)
                                <tr>
                                    <th class="pt-row-label">{{ $label }}</th>
                                    @foreach($plans as $plan)
                                        <td data-plan-col="{{ $plan->id }}">
                                            <input type="hidden" name="plans[{{ $plan->id }}][{{ $column }}]" value="No">
                                            <input type="checkbox" class="pt-check" name="plans[{{ $plan->id }}][{{ $column }}]" value="Yes" {{ ($plan->{$column} ?? 'No') === 'Yes' ? 'checked' : '' }} aria-label="{{ $label }} in {{ $plan->plan_name }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach

                            <tr class="pt-section"><th colspan="{{ $plans->count() + 1 }}">Added features <span style="text-transform:none;font-weight:500;">(shown on the plan cards)</span></th></tr>
                        </tbody>
                        <tbody id="ptFeatureRows">
                            @foreach($features as $feature)
                                <tr data-feature-row data-client-key="{{ $feature['key'] }}" data-feature-type="{{ $feature['type'] }}">
                                    <th class="pt-row-label">
                                        <input type="hidden" name="features[{{ $feature['key'] }}][key]" value="{{ $feature['key'] }}">
                                        <input type="hidden" name="features[{{ $feature['key'] }}][client_key]" value="{{ $feature['key'] }}">
                                        <div class="pt-feature-label">
                                            <input type="text" class="form-control" name="features[{{ $feature['key'] }}][label]" maxlength="80" value="{{ $feature['label'] }}" placeholder="Feature name" aria-label="Feature name">
                                            <button type="button" class="pt-remove" data-feature-remove title="Remove this feature" aria-label="Remove this feature"><i class="fa fa-trash"></i></button>
                                        </div>
                                        <select class="form-select pt-feature-type" name="features[{{ $feature['key'] }}][type]" data-feature-type-select aria-label="Feature type">
                                            @foreach(\App\Services\PricingTiersService::FEATURE_TYPES as $typeKey => $typeLabel)
                                                <option value="{{ $typeKey }}" {{ $feature['type'] === $typeKey ? 'selected' : '' }}>{{ $typeLabel }}</option>
                                            @endforeach
                                        </select>
                                    </th>
                                    @foreach($plans as $plan)
                                        @php $value = ((array) ($plan->extra_features ?? []))[$feature['key']] ?? ''; @endphp
                                        <td data-plan-col="{{ $plan->id }}" data-feature-cell data-plan-id="{{ $plan->id }}" data-value="{{ $value }}"></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 pt-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="ptAddFeature"><i class="fa fa-plus me-1"></i> Add Feature</button>
                    <span class="pt-hint">Added features are shown on the plan cards. "Included / Not included" adds a tick or cross; "Value" adds a line with your text (for example "WhatsApp messages: 500"). They are for display only; the limits above are the ones the system enforces.</span>
                </div>
            </div>

            {{-- The last box: custom pricing --}}
            <div class="pt-card">
                <div class="pt-card__head">
                    <h5><i class="fa fa-envelope-open-text"></i> Custom box (last box)</h5>
                    <label class="pt-switch">
                        <input type="checkbox" role="switch" name="custom[enabled]" value="1" id="ptCustomEnabled" {{ $customPlan['enabled'] ? 'checked' : '' }}>
                        <span id="ptCustomEnabledText">{{ $customPlan['enabled'] ? 'Shown' : 'Hidden' }}</span>
                    </label>
                </div>
                <div class="pt-custom-grid">
                    <div>
                        <label for="ptCustomTitle">Title</label>
                        <input type="text" class="form-control" id="ptCustomTitle" name="custom[title]" maxlength="60" value="{{ $customPlan['title'] }}">
                    </div>
                    <div>
                        <label for="ptCustomPrice">Price line</label>
                        <input type="text" class="form-control" id="ptCustomPrice" name="custom[price_label]" maxlength="40" value="{{ $customPlan['price_label'] }}">
                        <span class="pt-hint">For example "Let's talk" or "Custom pricing".</span>
                    </div>
                    <div>
                        <label for="ptCustomEmail">Contact email</label>
                        <input type="email" class="form-control" id="ptCustomEmail" name="custom[email]" maxlength="150" value="{{ $customPlan['email'] }}">
                        <span class="pt-hint">The box's button opens an email to this address.</span>
                    </div>
                    <div class="pt-span-2">
                        <label for="ptCustomTagline">Who it's for</label>
                        <input type="text" class="form-control" id="ptCustomTagline" name="custom[tagline]" maxlength="160" value="{{ $customPlan['tagline'] }}">
                    </div>
                    <div>
                        <label for="ptCustomButton">Button text</label>
                        <input type="text" class="form-control" id="ptCustomButton" name="custom[button_label]" maxlength="40" value="{{ $customPlan['button_label'] }}">
                    </div>
                    <div class="pt-span-2">
                        <label for="ptCustomPoints">Points in the box (one per line)</label>
                        <textarea class="form-control" id="ptCustomPoints" name="custom[points]" rows="4">{{ implode("\n", $customPlan['points']) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="pt-actions">
                <button type="submit" class="btn btn-primary" id="ptSave"><i class="fa fa-save me-1"></i> Save Plans</button>
                <a class="btn btn-outline-primary" href="{{ route('membership') }}#pricing" target="_blank" rel="noopener"><i class="fa fa-up-right-from-square me-1"></i> View Price Plans</a>
            </div>
            @if($settingsRow && $settingsRow->updated_at)
                <p class="text-center text-muted small mb-0">Last saved{{ $settingsRow->updated_by_name ? ' by ' . $settingsRow->updated_by_name : '' }} on {{ $settingsRow->updated_at->format('d-m-Y H:i') }}.</p>
            @endif
        </form>
        @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('pricingTiersForm');
    if (!form) { return; }
    var planIds = @json($plans->pluck('id')->values());
    var planNames = @json($plans->mapWithKeys(fn ($p) => [$p->id => $p->plan_name]));

    function alertBox(icon, title, text) {
        if (window.Swal) {
            Swal.fire(icon === 'warning'
                ? { icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: title, text: text }
                : { icon: icon, title: title, text: text });
        } else { window.alert(text); }
    }

    /* A switched-off plan's column is greyed out. */
    function refreshColumns() {
        form.querySelectorAll('[data-plan-active]').forEach(function (box) {
            var col = box.closest('[data-plan-col]').getAttribute('data-plan-col');
            box.closest('label').querySelector('[data-active-text]').textContent = box.checked ? 'On' : 'Off';
            form.querySelectorAll('[data-plan-col="' + col + '"]').forEach(function (cell) {
                cell.classList.toggle('pt-col-off', !box.checked);
            });
        });
    }

    /* "Free forever" only for a plan priced 0; ticked = no validity needed. */
    function refreshForever() {
        planIds.forEach(function (id) {
            var price = form.querySelector('[name="plans[' + id + '][price_per_year]"]');
            var wrap = form.querySelector('[data-plan-col="' + id + '"] [data-forever-wrap]');
            var forever = form.querySelector('[name="plans[' + id + '][forever]"]');
            var validity = form.querySelector('[name="plans[' + id + '][validity]"]');
            var isFree = price && price.value !== '' && Number(price.value) === 0;
            if (wrap) { wrap.classList.toggle('d-none', !isFree); }
            if (!isFree && forever) { forever.checked = false; }
            if (validity) {
                validity.disabled = !!(forever && forever.checked);
                validity.placeholder = forever && forever.checked ? 'Forever' : 'Days';
            }
        });
    }

    /* An added feature's cells: a tick box (Included / Not included) or a text box (Value). */
    function renderFeatureCells(row) {
        var key = row.getAttribute('data-client-key');
        var type = row.querySelector('[data-feature-type-select]').value;
        row.querySelectorAll('[data-feature-cell]').forEach(function (cell) {
            var planId = cell.getAttribute('data-plan-id');
            var name = 'plans[' + planId + '][extra][' + key + ']';
            var current = cell.querySelector('input:not([type=hidden])');
            var value = current ? (current.type === 'checkbox' ? (current.checked ? 'Yes' : '') : current.value) : cell.getAttribute('data-value');
            cell.innerHTML = '';
            if (type === 'yes_no') {
                var hidden = document.createElement('input');
                hidden.type = 'hidden'; hidden.name = name; hidden.value = 'No';
                var box = document.createElement('input');
                box.type = 'checkbox'; box.className = 'pt-check'; box.name = name; box.value = 'Yes';
                box.checked = value === 'Yes';
                box.setAttribute('aria-label', 'Included in ' + (planNames[planId] || 'plan'));
                cell.appendChild(hidden); cell.appendChild(box);
            } else {
                var text = document.createElement('input');
                text.type = 'text'; text.className = 'form-control'; text.name = name; text.maxLength = 60;
                text.value = value === 'Yes' || value === 'No' ? '' : (value || '');
                text.placeholder = 'Value';
                text.setAttribute('aria-label', 'Value for ' + (planNames[planId] || 'plan'));
                cell.appendChild(text);
            }
        });
        refreshColumns();
    }

    document.getElementById('ptAddFeature').addEventListener('click', function () {
        var key = 'new' + Date.now().toString(36);
        var types = @json(\App\Services\PricingTiersService::FEATURE_TYPES);
        var row = document.createElement('tr');
        row.setAttribute('data-feature-row', '');
        row.setAttribute('data-client-key', key);
        var options = Object.keys(types).map(function (k) { return '<option value="' + k + '">' + types[k] + '</option>'; }).join('');
        row.innerHTML = '<th class="pt-row-label">'
            + '<input type="hidden" name="features[' + key + '][key]" value="">'
            + '<input type="hidden" name="features[' + key + '][client_key]" value="' + key + '">'
            + '<div class="pt-feature-label"><input type="text" class="form-control" name="features[' + key + '][label]" maxlength="80" placeholder="Feature name" aria-label="Feature name">'
            + '<button type="button" class="pt-remove" data-feature-remove title="Remove this feature" aria-label="Remove this feature"><i class="fa fa-trash"></i></button></div>'
            + '<select class="form-select pt-feature-type" name="features[' + key + '][type]" data-feature-type-select aria-label="Feature type">' + options + '</select>'
            + '</th>'
            + planIds.map(function (id) { return '<td data-plan-col="' + id + '" data-feature-cell data-plan-id="' + id + '" data-value=""></td>'; }).join('');
        document.getElementById('ptFeatureRows').appendChild(row);
        renderFeatureCells(row);
        row.querySelector('input[type=text]').focus();
    });

    form.addEventListener('click', function (event) {
        var remove = event.target.closest('[data-feature-remove]');
        if (remove) { remove.closest('[data-feature-row]').remove(); }
    });

    form.addEventListener('change', function (event) {
        if (event.target.matches('[data-plan-active]')) { refreshColumns(); }
        if (event.target.matches('[data-plan-forever]')) { refreshForever(); }
        if (event.target.matches('[data-feature-type-select]')) { renderFeatureCells(event.target.closest('[data-feature-row]')); }
        if (event.target.id === 'ptCustomEnabled') {
            document.getElementById('ptCustomEnabledText').textContent = event.target.checked ? 'Shown' : 'Hidden';
        }
    });
    form.addEventListener('input', function (event) {
        if (event.target.matches('[data-plan-price]')) { refreshForever(); }
    });

    form.querySelectorAll('[data-feature-row]').forEach(renderFeatureCells);
    refreshColumns();
    refreshForever();

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var button = document.getElementById('ptSave');
        button.disabled = true;
        $.ajax({
            url: @json(route('save_pricing_tiers')),
            method: 'POST',
            data: $(form).serialize(),
            dataType: 'json',
            headers: { Accept: 'application/json' }
        })
            .done(function (response) {
                alertBox('success', 'Saved', response.message || 'Pricing Tiers saved.');
                setTimeout(function () { window.location.reload(); }, 1400);
            })
            .fail(function (xhr) {
                var json = xhr.responseJSON || {};
                var first = json.errors ? Object.values(json.errors)[0] : null;
                alertBox('warning', 'Oops!', (first && first[0]) || json.message || 'Could not save. Please try again.');
            })
            .always(function () { button.disabled = false; });
    });
});
</script>
