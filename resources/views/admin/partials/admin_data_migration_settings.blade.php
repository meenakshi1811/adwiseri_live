{{--
    Admin Settings > Price Tiers > Data Migration Charges: what moving a new subscriber's data into
    adwiseri costs (standard and larger clients). Saved by save_data_migration_charges.
--}}
@php
    $migrationService = app(\App\Services\PricingTiersService::class);
    $migrationReady = $migrationService->ready();
    $migration = $migrationReady ? $migrationService->dataMigrationCharges() : [
        'standard' => \App\Services\PricingTiersService::DEFAULT_MIGRATION_STANDARD,
        'larger' => \App\Services\PricingTiersService::DEFAULT_MIGRATION_LARGER,
        'larger_note' => '', 'show_on_price_plans' => false, 'saved' => false,
    ];
@endphp
<style>
    .dm-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem 1rem; padding: 1rem; align-items: start; }
    @media (max-width: 991.98px) { .dm-grid { grid-template-columns: 1fr; } }
    .dm-grid label { font-weight: 600; font-size: .85rem; color: #374151; margin-bottom: .3rem; display: block; }
    .dm-money { display: flex; align-items: center; gap: .4rem; }
    .dm-money span { font-size: .85rem; color: #64748b; }
</style>

<form class="pt-card" id="dataMigrationForm" novalidate>
    <div class="pt-card__head">
        <h5><i class="fa fa-right-left"></i> Data Migration Charges</h5>
        <small>What we charge to move a new subscriber's data into adwiseri, on plans without Free Data Migration.</small>
    </div>
    @if(!$migrationReady)
        <div class="alert alert-warning m-3">Run the database migrations (<code>php artisan migrate</code>) to save these charges.</div>
    @endif
    <div class="dm-grid">
        <div>
            <label for="dmStandard">Standard charge</label>
            <div class="dm-money"><span>USD</span><input type="number" class="form-control" id="dmStandard" name="standard" min="0" step="0.01" value="{{ $migration['standard'] + 0 }}"></div>
        </div>
        <div>
            <label for="dmLarger">Larger clients charge</label>
            <div class="dm-money"><span>USD</span><input type="number" class="form-control" id="dmLarger" name="larger" min="0" step="0.01" value="{{ $migration['larger'] + 0 }}"></div>
        </div>
        <div>
            <label for="dmLargerNote">Who counts as a larger client <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" class="form-control" id="dmLargerNote" name="larger_note" maxlength="120" value="{{ $migration['larger_note'] }}" placeholder="e.g. more than 5,000 client records">
        </div>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 pb-3">
        <label class="pt-switch">
            <input type="checkbox" role="switch" name="show_on_price_plans" value="1" {{ $migration['show_on_price_plans'] ? 'checked' : '' }}>
            Show these charges on the Price Plans page
        </label>
        <button type="submit" class="btn btn-primary" {{ $migrationReady ? '' : 'disabled' }}><i class="fa fa-save me-1"></i> Save Charges</button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('dataMigrationForm');
    if (!form) { return; }
    form.addEventListener('submit', function (event) {
        event.preventDefault();
        var button = form.querySelector('button[type="submit"]');
        var notify = function (icon, title, text) {
            if (window.Swal) {
                Swal.fire(icon === 'warning'
                    ? { icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: title, text: text }
                    : { icon: icon, title: title, text: text });
            } else { window.alert(text); }
        };
        button.disabled = true;
        $.ajax({
            url: @json(route('save_data_migration_charges')),
            method: 'POST',
            data: $(form).serialize() + '&_token=' + encodeURIComponent(document.querySelector('meta[name="csrf-token"]').getAttribute('content')),
            dataType: 'json',
            headers: { Accept: 'application/json' }
        })
            .done(function (response) { notify('success', 'Saved', response.message || 'Data migration charges saved.'); })
            .fail(function (xhr) {
                var json = xhr.responseJSON || {};
                notify('warning', 'Oops!', json.message || 'Could not save the charges. Please try again.');
            })
            .always(function () { button.disabled = false; });
    });
});
</script>
