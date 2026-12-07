@php
    $activeTab = $activeTab ?? 'ar';
    $arTabLabel = 'Invoices (AR)';
    $apTabLabel = 'Invoices (AP)';
    $pageTitle = $activeTab === 'ap' ? 'Invoices (AP)' : 'Invoices (AR)';
    $hasClients = $hasClients ?? (count($clients ?? []) > 0);
    $canWriteInvoices = ($invoice_roles->write_only ?? 0) == 1 || ($invoice_roles->read_write_only ?? 0) == 1;
@endphp

<div class="client-btn d-flex justify-content-between align-items-center mt-3 mb-3">
    <form class="form-inline d-flex justify-content-between align-items-center w-100">
        <h3 class="text-primary text-center flex-grow-1 text-center m-0">{{ $pageTitle }}</h3>
        {{-- "Add Invoices (AR/AP) Record" are the "+" in each tab below. --}}
    </form>
</div>
<div class="module-tab-strip invoice-module-tabs d-flex w-100 pb-2">
    <div class="flex-fill border p-1 text-center tab-anchor {{ $activeTab === 'ar' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'ar') onclick="window.location.href = '{{ route('invoices') }}';" @else onclick="adwiseriShowTabMain('{{ route('invoices') }}')" @endif>
        {{ $arTabLabel }}
        @if($hasClients)
            <a @if($canWriteInvoices) href="{{ route('new_invoice') }}" @else href="#" @endif class="tab-add" title="Add Invoices (AR) Record" aria-label="Add Invoices (AR) Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @else
            <a @if($canWriteInvoices) href="javascript:void(0)" onclick="showNoClientAlert(); return false;" @else href="#" @endif class="tab-add" title="Add Invoices (AR) Record" aria-label="Add Invoices (AR) Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @endif
    </div>
    <div class="flex-fill border p-1 text-center tab-anchor {{ $activeTab === 'ap' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'ap') onclick="window.location.href = '{{ route('invoice_payment_made') }}';" @else onclick="adwiseriShowTabMain('{{ route('invoice_payment_made') }}')" @endif>
        {{ $apTabLabel }}
        <a @if($canWriteInvoices) href="{{ route('new_invoice_ap') }}" @else href="#" @endif class="tab-add" title="Add Invoices (AP) Record" aria-label="Add Invoices (AP) Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
    </div>
</div>
