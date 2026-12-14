{{--
    Admin Settings > Price Tiers:
    - Plans: names, prices, limits, features, on/off and the Custom box (admin_pricing_tiers_editor);
    - Layout: the price plans as 5 tables, or as 4 boxes with the free plan on a strip above them,
      offered only where PRICE_TIER_LAYOUT_SWITCH=true (PriceTierLayoutService; save_price_tier_layout);
    - Data Migration Charges (admin_data_migration_settings).
--}}
@php
    $priceTierLayout = app(\App\Services\PriceTierLayoutService::class)->current();
    $priceTierLayoutSwitch = app(\App\Services\PriceTierLayoutService::class)->switchEnabled();
@endphp

<style>
    #price-tiers .cc-settings-hero { border: 1px solid #e0e7ff; border-radius: 14px; background: linear-gradient(135deg, #F7F8FF 0%, #E5E8FF 100%); padding: 1.15rem 1.25rem; margin-bottom: 1.25rem; }
    #price-tiers .cc-settings-hero h5 { font-size: 1.05rem; font-weight: 700; color: var(--adwiseri-primary, #695EEE); margin-bottom: .35rem; text-align: center; }
    #price-tiers .cc-settings-hero p { color: #4b5563; font-size: .875rem; text-align: center; }
    .price-tier-options { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; max-width: 860px; margin: 0 auto; }
    @media (max-width: 767.98px) { .price-tier-options { grid-template-columns: 1fr; } }
    .price-tier-option { position: relative; display: block; margin: 0; cursor: pointer; border: 2px solid #e5e7eb; border-radius: 14px; background: #fff; padding: 1rem; transition: border-color .2s, box-shadow .2s; }
    .price-tier-option:hover { border-color: #c7c2fb; }
    .price-tier-option:has(input:checked) { border-color: #695EEE; box-shadow: 0 0 0 3px rgba(105, 94, 238, .15); }
    .price-tier-option input { position: absolute; opacity: 0; pointer-events: none; }
    .price-tier-option input:focus-visible ~ .price-tier-option__title { outline: 2px solid #695EEE; outline-offset: 3px; }
    .price-tier-option__title { display: flex; align-items: center; justify-content: center; gap: .45rem; font-weight: 700; color: #111827; font-size: .95rem; }
    .price-tier-option__title .price-tier-check { width: 18px; height: 18px; border-radius: 50%; border: 2px solid #c4c9d4; display: inline-block; }
    .price-tier-option:has(input:checked) .price-tier-check { border-color: #695EEE; background: radial-gradient(circle, #695EEE 45%, #fff 50%); }
    .price-tier-option__hint { display: block; text-align: center; color: #6b7280; font-size: .8rem; margin-top: .3rem; }
    /* Small drawings of the two layouts. */
    .price-tier-preview { margin-top: .85rem; padding: .75rem; border-radius: 10px; background: #F0F3FF; height: 128px; display: flex; flex-direction: column; gap: 6px; }
    .price-tier-preview .pt-row { display: grid; gap: 6px; flex: 1; }
    .price-tier-preview .pt-row--5 { grid-template-columns: repeat(5, 1fr); }
    .price-tier-preview .pt-row--4 { grid-template-columns: repeat(4, 1fr); }
    .price-tier-preview .pt-col { border-radius: 6px; background: #fff; border: 1px solid #dcd9fb; overflow: hidden; display: flex; flex-direction: column; }
    .price-tier-preview .pt-col::before { content: ""; height: 26%; background: linear-gradient(135deg, #8B75EE, #695EEE); }
    .price-tier-preview .pt-col.is-popular::before { background: linear-gradient(135deg, #D946EF, #695EEE); }
    .price-tier-preview .pt-col--box::before { height: 34%; }
    .price-tier-preview .pt-strip { height: 20px; flex: 0 0 auto; border-radius: 6px; background: #fff; border: 1px dashed #b9b2f7; }
    .price-tier-actions { text-align: center; margin-top: 1.25rem; display: flex; justify-content: center; gap: .6rem; flex-wrap: wrap; }
</style>

<div class="tab-pane fade" id="price-tiers" role="tabpanel" aria-labelledby="price-tiers-tab">
    <div class="cc-settings-shell">
        <div class="cc-settings-hero">
            <h5><i class="fa fa-table-columns me-1"></i> Price Tiers</h5>
            <p class="mb-0">
                Plan names, prices, limits and features, which plans are offered, the Custom box,
                how the plans are laid out and the data migration charges: everything the Price Plans page shows.
            </p>
        </div>

        @include('admin.partials.admin_pricing_tiers_editor')

        @if($priceTierLayoutSwitch)
        <div class="pt-card">
            <div class="pt-card__head">
                <h5><i class="fa fa-table-columns"></i> Layout</h5>
                <small>How the price plans are shown on the homepage and the Price Plans page.</small>
            </div>
            <div class="p-3">
        <form id="priceTierLayoutForm" novalidate>
            <div class="price-tier-options" role="radiogroup" aria-label="Price plans layout">
                <label class="price-tier-option">
                    <input type="radio" name="layout" value="{{ \App\Services\PriceTierLayoutService::LAYOUT_TABLES }}" {{ $priceTierLayout === \App\Services\PriceTierLayoutService::LAYOUT_TABLES ? 'checked' : '' }}>
                    <span class="price-tier-option__title"><span class="price-tier-check" aria-hidden="true"></span> 5 Tables</span>
                    <span class="price-tier-option__hint">All 5 plans side by side, as now.</span>
                    <span class="price-tier-preview" aria-hidden="true">
                        <span class="pt-row pt-row--5">
                            <span class="pt-col"></span><span class="pt-col"></span><span class="pt-col"></span><span class="pt-col is-popular"></span><span class="pt-col"></span>
                        </span>
                    </span>
                </label>

                <label class="price-tier-option">
                    <input type="radio" name="layout" value="{{ \App\Services\PriceTierLayoutService::LAYOUT_BOXES }}" {{ $priceTierLayout === \App\Services\PriceTierLayoutService::LAYOUT_BOXES ? 'checked' : '' }}>
                    <span class="price-tier-option__title"><span class="price-tier-check" aria-hidden="true"></span> 4 Boxes</span>
                    <span class="price-tier-option__hint">The 4 paid plans as boxes; the free plan on a strip above them.</span>
                    <span class="price-tier-preview" aria-hidden="true">
                        <span class="pt-strip"></span>
                        <span class="pt-row pt-row--4">
                            <span class="pt-col pt-col--box"></span><span class="pt-col pt-col--box"></span><span class="pt-col pt-col--box is-popular"></span><span class="pt-col pt-col--box"></span>
                        </span>
                    </span>
                </label>
            </div>

            <div class="price-tier-actions">
                <button type="submit" class="btn btn-primary"><i class="fa fa-save me-1"></i> Save Layout</button>
                <a class="btn btn-outline-primary" href="{{ route('membership') }}#pricing" target="_blank" rel="noopener">
                    <i class="fa fa-up-right-from-square me-1"></i> View Price Plans
                </a>
            </div>
        </form>
            </div>
        </div>
        @endif

        @include('admin.partials.admin_data_migration_settings')
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('priceTierLayoutForm');
    if (!form) { return; }

    function alertBox(icon, title, text) {
        if (window.Swal) {
            Swal.fire(icon === 'warning'
                ? { icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: title, text: text }
                : { icon: icon, title: title, text: text });
        } else {
            window.alert(text);
        }
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var layout = (form.querySelector('input[name="layout"]:checked') || {}).value;
        if (!layout) {
            alertBox('warning', 'Oops!', 'Choose a layout.');
            return;
        }

        var button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        $.ajax({
            url: @json(route('save_price_tier_layout')),
            method: 'POST',
            data: { _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content'), layout: layout },
            dataType: 'json',
            headers: { Accept: 'application/json' }
        })
            .done(function (response) { alertBox('success', 'Saved', response.message || 'Layout saved.'); })
            .fail(function (xhr) {
                var json = xhr.responseJSON || {};
                var first = json.errors ? Object.values(json.errors)[0] : null;
                alertBox('warning', 'Oops!', (first && first[0]) || json.message || 'Could not save the layout. Please try again.');
            })
            .always(function () { button.disabled = false; });
    });
});
</script>
