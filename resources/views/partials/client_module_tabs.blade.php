@php
    $activeTab = $activeTab ?? 'clients';
    // Every tab shows its "+" on all four pages. A page can put its own "+" in a tab with
    // @section('tab_add_<tab>') (e.g. one that opens a form on that page); otherwise the default
    // below is used, which opens that tab's Add form.
    $tabUser = auth()->user();
    $tabClientRoles = $tabUser ? \App\Models\UserRoles::where('user_id', $tabUser->id)->where('module', 'Clients')->first() : null;
    $tabCanWriteClients = $tabClientRoles && ($tabClientRoles->write_only == 1 || $tabClientRoles->read_write_only == 1);
    $tabHasClients = $tabUser ? \App\Support\ModuleAvailability::hasClients($tabUser) : false;
    $tabNoClient = 'href="javascript:void(0)" onclick="showNoClientAlert(); return false;"';
@endphp
{{-- Any other actions go as icons at the left of the tab with @section('tab_tools_<tab>')
     (clients, dependents, enquiries, accounts). --}}
<div class="row m-0 pb-2 module-tab-row client-module-tabs">
    @unless(section_blocked('Clients', 'clients'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'clients' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'clients') onclick="window.location.href = '{{ route('client') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('client') }}')" @endif>
        @hasSection('tab_tools_clients')<span class="tab-tools">@yield('tab_tools_clients')</span>@endif
        Clients
        @hasSection('tab_add_clients')
            @yield('tab_add_clients')
        @else
            <a @if($tabCanWriteClients) href="{{ route('add_client') }}" @else href="#" @endif class="tab-add" title="Add Client" aria-label="Add Client"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @endif
    </div>
    @endunless
    @unless(section_blocked('Clients', 'dependents'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'dependents' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'dependents') onclick="window.location.href = '{{ route('subscriber_dependents') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('subscriber_dependents') }}')" @endif>
        Spouse/Dependants
        @hasSection('tab_add_dependents')
            @yield('tab_add_dependents')
        @elseif($tabHasClients)
            {{-- Opens the Spouse/Dependants page with its Add form already open. --}}
            <a href="{{ route('subscriber_dependents', ['open' => 'add_dependent']) }}" class="tab-add" title="Add Spouse/Dependant" aria-label="Add Spouse/Dependant"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @else
            <a {!! $tabNoClient !!} class="tab-add" title="Add Spouse/Dependant" aria-label="Add Spouse/Dependant"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @endif
    </div>
    @endunless
    @unless(section_blocked('Clients', 'enquiries'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'enquiries' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'enquiries') onclick="window.location.href = '{{ route('enquiries') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('enquiries') }}')" @endif>
        @hasSection('tab_tools_enquiries')<span class="tab-tools">@yield('tab_tools_enquiries')</span>@endif
        Enquiries (Leads)
        @hasSection('tab_add_enquiries')
            @yield('tab_add_enquiries')
        @else
            <a href="{{ route('enquiries.create') }}" class="tab-add" title="Add Lead" aria-label="Add Lead"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @endif
    </div>
    @endunless
    @unless(section_blocked('Clients', 'accounts'))
    <div class="col border p-1 text-center tab-anchor {{ $activeTab === 'accounts' ? 'bg-info text-white' : 'top_modules' }}"
        @if($activeTab !== 'accounts') onclick="window.location.href = '{{ route('client_accounts') }}';" style="cursor:pointer;" @else onclick="adwiseriShowTabMain('{{ route('client_accounts') }}')" @endif>
        Accounts
        @hasSection('tab_add_accounts')
            @yield('tab_add_accounts')
        @elseif($tabCanWriteClients)
            @if($tabHasClients)
            <a href="{{ route('add_client_account') }}" class="tab-add" title="Add Client Account Record" aria-label="Add Client Account Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @else
            <a {!! $tabNoClient !!} class="tab-add" title="Add Client Account Record" aria-label="Add Client Account Record"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
            @endif
        @endif
    </div>
    @endunless
</div>
