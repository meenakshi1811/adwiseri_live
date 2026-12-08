@php
    $activeTab = $activeTab ?? 'ar';
    $arTabLabel = 'Payments (AR - Accounts Receivable)';
    $apTabLabel = 'Payments (AP - Accounts Payable)';
    $pageTitle = $activeTab === 'ap' ? 'Payments (AP)' : 'Payments (AR)';
    $hasClients = $hasClients ?? (count($clients ?? []) > 0);
@endphp

<div class="client-btn d-flex justify-content-between align-items-center mb-2">
    <form class="form-inline d-flex justify-content-between align-items-center w-100">
        <h3 class="text-primary text-center flex-grow-1 text-center m-0">{{ $pageTitle }}</h3>
        {{-- "Add Payments (AR/AP) Record" is the "+" in each tab below; Tax Summary is the icon at the left of the open tab. --}}
    </form>
</div>
<div class="module-tab-strip payment-module-tabs d-flex w-100 pb-2">
    <div class="flex-fill border p-1 text-center tab-anchor {{ $activeTab === 'ar' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'ar') onclick="window.location.href = '{{ route('my_payments') }}';" @else onclick="adwiseriShowTabMain('{{ route('my_payments') }}')" @endif>
        @if($activeTab === 'ar' && !$user->is_support)
        <span class="tab-tools">
            <a href="javascript:void(0)" class="tab-add tab-tool" title="Tax Summary" aria-label="Tax Summary" data-bs-toggle="modal" data-bs-target="#taxDataModal" onclick="if(typeof initTaxDataModal === 'function'){ initTaxDataModal(); }"><i class="fa-solid fa-calculator" aria-hidden="true"></i></a>
        </span>
        @endif
        {{ $arTabLabel }}
        @unless($user->is_support)
            @if($hasClients)
                <a href="{{ route('add_ar_payments') }}" class="tab-add" title="Add Payments (AR) Record" aria-label="Add Payments (AR) Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @else
                <a href="javascript:void(0)" onclick="showNoClientAlert(); return false;" class="tab-add" title="Add Payments (AR) Record" aria-label="Add Payments (AR) Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @endif
        @endunless
    </div>
    <div class="flex-fill border p-1 text-center tab-anchor {{ $activeTab === 'ap' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'ap') onclick="window.location.href = '{{ route('payment_made') }}';" @else onclick="adwiseriShowTabMain('{{ route('payment_made') }}')" @endif>
        @if($activeTab === 'ap' && !$user->is_support)
        <span class="tab-tools">
            <a href="javascript:void(0)" class="tab-add tab-tool" title="Tax Summary" aria-label="Tax Summary" data-bs-toggle="modal" data-bs-target="#taxDataModal" onclick="if(typeof initTaxDataModal === 'function'){ initTaxDataModal(); }"><i class="fa-solid fa-calculator" aria-hidden="true"></i></a>
        </span>
        @endif
        {{ $apTabLabel }}
        @unless($user->is_support)
            @if($hasClients)
                <a href="{{ route('add_ap_payments') }}" class="tab-add" title="Add Payments (AP) Record" aria-label="Add Payments (AP) Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @else
                <a href="javascript:void(0)" onclick="showNoClientAlert(); return false;" class="tab-add" title="Add Payments (AP) Record" aria-label="Add Payments (AP) Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @endif
        @endunless
    </div>
</div>

@include('partials.tax_data_modal', [
    'taxDataUrl' => route('payments_tax_data'),
])
