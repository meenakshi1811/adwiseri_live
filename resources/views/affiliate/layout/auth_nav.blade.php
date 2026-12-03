<!---Navbar-->
@php

    use App\Models\UserRoles;
    use App\Models\Affiliates;
    $client_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Clients')
        ->first();
    $application_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Applications')
        ->first();
    $communication_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Communication')
        ->first();
    $invoice_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Invoices')
        ->first();
    $payment_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Payments')
        ->first();
    $report_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Reports')
        ->first();
    $subscription_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Subscription')
        ->first();
    $setting_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Settings')
        ->first();
    $support_roles = UserRoles::where('user_id', '=', $user->id)
        ->where('module', '=', 'Support')
        ->first();
    $affiliate =Affiliates::where('email',$user->email)->first();
@endphp
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<style>
  /* Sidebar icon wrapper (if using a span or i tag) */
.sidebar-menu-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: #695EEE;
    color: white;
    border-radius: 50%;
    width: 30px;
    height: 30px;
    margin-right: 10px;
    font-size: 14px;
}

/* Optional: make icons look consistent if they're inside <i> or <img> */
.sidebar-menu-icon i,
.sidebar-menu-icon img {
    max-width: 16px;
    max-height: 16px;
}

/* Align the entire menu item */
.sidebar-menu-item {
    display: flex;
    align-items: center;
    padding: 6px 10px;
    font-weight: 500;
    border-radius: 6px;
    background-color: white;
    margin-bottom: 6px;
    color: #333;
    text-decoration: none;
    transition: background 0.2s;
}

/* Hover effect */
.sidebar-menu-item:hover {
    background-color: #f0f0ff;
    text-decoration: none;
}

</style>

{{-- The white strip above the bar (logo + name) was removed: it took ~67px of every affiliate page and
     the subscriber pages have no such strip. A business affiliate's organisation shows inside the bar instead. --}}
{{-- The bar holds only actions (alerts, profile, logout), so it never collapses behind a hamburger:
     it stays one row at every width and the button labels drop to icons on phones (adwiseri-theme.css). --}}
<nav class="navbar navbar-expand navbar-light app-topbar">
    <div class="container-fluid">
        <a class="navbar-brand text-white" href="{{ route('/') }}"><img class="app-logo" src="{{ asset('web_assets/images/Style2_white.png') }}?v=20261126" alt="adwiseri" /></a>
        <div class="collapse navbar-collapse text-end" id="navbarSupportedContent">
            {{-- <ul class="navbar-nav me-auto mb-1 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link active" href="{{ route('features') }}">Features</a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" href="{{ route('membership') }}">Subscription</a>
          </li>
          <li class="nav-item">
            <a class="nav-link active" href="{{ ('aboutadwiseri') }}">About Adwiseri</a>
          </li>
          <li class="nav-item">
            <a href="{{ ('contactus') }}" class="contact-texthead li-contact"><img src="{{ asset('web_assets/images/contactus.png') }}" width="15" height="15" alt=""> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Contact Us</a>
          </li>
        </ul> --}}
            <form class="log-btn" style="width: 100%;margin:auto;">
                @if (isset($user))
                    {{-- Like the subscriber bar's organisation pill: affiliates have no organisation field,
                         so the pill carries the affiliate's name (and a business affiliate's logo, if uploaded). --}}
                    @php
                        $topbarName = $user->organization ?: (optional($affiliate)->name ?: $user->name);
                        $topbarLogo = optional($affiliate)->type !== 'Individual' ? $user->organization_logo : null;
                    @endphp
                    <span class="app-topbar-org" title="{{ $topbarName }}">
                        @if (!empty($topbarLogo))
                            <img src="{{ asset('web_assets/users/user' . $user->id . '/' . $topbarLogo) }}" alt="">
                        @endif
                        <span class="app-topbar-org-name">{{ $topbarName }}</span>
                    </span>
                    @include('partials.topbar_notifications')
                    <a href="{{ route('userprofile_affiliate') }}" class="btn btn-outline-success login-btn" title="{{ $user->name }}" aria-label="My profile: {{ $user->name }}"><img
                            src="{{ asset('web_assets/images/login.png') }}" width="20" height="20"
                            alt=""> <span class="topbar-btn-label">{{ $user->name }}</span></a>
                    <a href="{{ route('logout_affiliate') }}" class="btn btn-outline-success demo-btn" title="Logout" aria-label="Logout"><img
                            src="{{ asset('web_assets/images/logout.png') }}" width="20" height="20"
                            alt=""> <span class="topbar-btn-label">Logout</span></a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-success login-btn"><img
                            src="{{ asset('web_assets/images/login.png') }}" width="20" height="20"
                            alt=""> Login</a>
                    <a href="{{ route('user_register') }}" class="btn btn-outline-success demo-btn">Get a Demo</a>
                @endif
            </form>
        </div>
    </div>
</nav>
<!---Navbar END-->
<script src="{{ asset('web_assets/js/app-topbar-logo.js') }}?v=20261203a" defer></script>
@if (
    $page != 'index' and
        $page != 'features' and
        $page != 'membership' and
        $page != 'about_adwiseri' and
        $page != 'contact_us' and
        $page != 'privacy_policy' and
        $page != 'terms_conditions' and
        $page != 'terms_use' and
        $page != 'refund_policy')
    <div class="container-fluid dashboard-box mt-3 mb-5">

        <div class="row  client-row">
            <div class="col-lg-2 column-dashbox">
                <div class="dash-box">
                    @if (isset($user))
                            {{-- Affiliate modules: Dashboard, Leads (Enquiries), Subscribers, Referrals, Wallet, Commissions, Settings, Support --}}
                            <a href="{{ route('affiliate.dashboard_affiliate') }}" @if($page == "dashboard") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-house"></i>
                                </span>
                                Dashboard
                            </a>
                            <a href="{{ route('affiliate_leads') }}" @if($page == "leads") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-filter"></i>
                                </span>
                                Leads (Enquiries)
                            </a>
                            <a href="{{ route('subscribers_affiliate') }}" @if($page == "subscribers") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="fa-solid fa-subscript"></i>
                                </span>
                                Subscribers
                            </a>
                            <a href="{{ route('referrals_affiliate') }}" @if($page == "referrals") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="fas fa-asterisk"></i>
                                </span>
                                Referrals
                            </a>
                        <a href="{{ route('wallet_affiliate') }}" @if($page == "wallet") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="fas fa-dollar"></i>
                                </span>
                                Wallet
                            </a>
                        <a href="{{ route('commissions_affiliate') }}" @if($page == "commissions") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="fas fa-coins"></i>
                                </span>
                                Commissions
                            </a>
                        <a href="{{ route('affiliate_settings') }}" @if($page == "settings") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="fas fa-gear"></i>
                                </span>
                                Settings
                            </a>
                        <a href="{{ route('support_affiliate') }}" @if($page == "support") style="font-weight:700;background-color:#695EEE;color:white" @endif class="sidebar-menu-item">
                                <span class="sidebar-menu-icon">
                                    <i class="{{ \App\Support\ModuleIcons::for('support') }}"></i>
                                </span>
                                Support
                            </a>
                    @endif
                </div>
            </div>
@endif
