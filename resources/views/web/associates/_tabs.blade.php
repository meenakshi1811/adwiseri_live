{{-- Shared tab bar for the Associates module. A page puts its "Add ..." action in its tab as a "+" with
     @section('tab_add_<tab>') (associates, business, invoices, payments). --}}
<div class="row m-0 pb-2 module-tab-row">
    @unless(section_blocked('Associates', 'associates'))
    <div class="col border p-1 text-center tab-anchor {{ request()->routeIs('associates') ? 'bg-info text-white' : 'top_modules' }}"
         @if(!request()->routeIs('associates')) onclick="window.location.href='{{ route('associates') }}';" @else onclick="adwiseriShowTabMain('{{ route('associates') }}')" @endif>
        Associates (B2B)
        @yield('tab_add_associates')
    </div>
    @endunless
    @unless(section_blocked('Associates', 'business'))
    <div class="col border p-1 text-center tab-anchor {{ request()->routeIs('associate_business') ? 'bg-info text-white' : 'top_modules' }}"
         @if(!request()->routeIs('associate_business')) onclick="window.location.href='{{ route('associate_business') }}';" @else onclick="adwiseriShowTabMain('{{ route('associate_business') }}')" @endif>
        Referrals
        @yield('tab_add_business')
    </div>
    @endunless
    @unless(section_blocked('Associates', 'invoices'))
    <div class="col border p-1 text-center tab-anchor {{ request()->routeIs('associate_invoices') ? 'bg-info text-white' : 'top_modules' }}"
         @if(!request()->routeIs('associate_invoices')) onclick="window.location.href='{{ route('associate_invoices') }}';" @else onclick="adwiseriShowTabMain('{{ route('associate_invoices') }}')" @endif>
        Invoices
        @yield('tab_add_invoices')
    </div>
    @endunless
    @unless(section_blocked('Associates', 'payments'))
    <div class="col border p-1 text-center tab-anchor {{ request()->routeIs('associate_payments') ? 'bg-info text-white' : 'top_modules' }}"
         @if(!request()->routeIs('associate_payments')) onclick="window.location.href='{{ route('associate_payments') }}';" @else onclick="adwiseriShowTabMain('{{ route('associate_payments') }}')" @endif>
        Payments
        @yield('tab_add_payments')
    </div>
    @endunless
</div>
