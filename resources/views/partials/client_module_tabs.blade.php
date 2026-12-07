@php
    $activeTab = $activeTab ?? 'clients';
@endphp
{{-- A page puts its "Add ..." actions in the tabs as a "+" with @section('tab_add_<tab>')
     (clients, dependents, enquiries, accounts). --}}
<div class="row m-0 pb-2 module-tab-row client-module-tabs">
    @unless(section_blocked('Clients', 'clients'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'clients' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'clients') onclick="window.location.href = '{{ route('client') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('client') }}')" @endif>
        Clients
        @yield('tab_add_clients')
    </div>
    @endunless
    @unless(section_blocked('Clients', 'dependents'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'dependents' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'dependents') onclick="window.location.href = '{{ route('subscriber_dependents') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('subscriber_dependents') }}')" @endif>
        Spouse/Dependants
        @yield('tab_add_dependents')
    </div>
    @endunless
    @unless(section_blocked('Clients', 'enquiries'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'enquiries' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'enquiries') onclick="window.location.href = '{{ route('enquiries') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('enquiries') }}')" @endif>
        Enquiries (Leads)
        @yield('tab_add_enquiries')
    </div>
    @endunless
    @unless(section_blocked('Clients', 'accounts'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'accounts' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'accounts') onclick="window.location.href = '{{ route('client_accounts') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('client_accounts') }}')" @endif>
        Accounts
        @yield('tab_add_accounts')
    </div>
    @endunless
</div>
