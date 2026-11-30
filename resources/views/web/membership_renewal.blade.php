@extends('web.layout.main')

@section('main-section')
@php
use App\Models\UserRoles;
if(isset($user)){
$client_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Clients')->first();
$application_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Applications')->first();
$communication_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Communication')->first();
$invoice_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Invoices')->first();
$payment_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Payments')->first();
$report_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Reports')->first();
$subscription_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Subscription')->first();
$setting_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Settings')->first();
$support_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Support')->first();
}
@endphp
<style>
        body{
            background-color: #F5F5F5;
        }
        .plan-title {
            font-size:20px;
            /* font-weight: 500; */
        }
        /* No banner: the title and the plan cards sit centred in the screen below the menu. */
        .member-mainbox.page-center {
            min-height: calc(100vh - var(--site-nav-height, 76px));
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding-top: 28px;
            padding-bottom: 28px;
        }
    </style>

    <div class="container-fluid member-mainbox page-center">
        <div class="plans-section-head text-center mb-3">
            <h1>Price Plans</h1>
        </div>
        <p class="text-center text-muted mb-4">Renew, upgrade, or downgrade at checkout — choose a 1, 2, 3, 4, or 5 year term with multi-year savings. Downgrades are only available during renewal.</p>
        <div class="owl-carousel owl-theme" id="subscription-plan">
        @php
            $today = \Carbon\Carbon::now();
            $expiry = \Carbon\Carbon::parse($subscriber->membership_expiry_date ?? null);
            $renewStart = $expiry->copy()->subDays(60);
            $renewEnd = $expiry->copy()->addDays(30);
        @endphp

        @foreach($membership as $plan)
            @php
                $showPlan = true;
                $isCurrentPlan = isset($myplan) && $plan->plan_name === $myplan->plan_name;
                $isHigherPlan = isset($myplan) && \App\Services\SubscriptionTermPricing::isUpgradePlan($myplan, $plan);
                $isLowerPlan = isset($myplan) && \App\Services\SubscriptionTermPricing::isDowngradePlan($myplan, $plan);
                $inRenewalWindow = isset($subscriber) && \App\Services\SubscriptionTermPricing::isRenewalWindowOpen($subscriber, $myplan);
            @endphp

            @if($isCurrentPlan)
                @if(isset($subscriber) && \App\Services\SubscriptionTermPricing::isSubscriptionLapsed($subscriber))
                    <div class="plan-card">
                        <h3 class="plan-title">{{ $plan->plan_name }}<span class="plan-title-price">${{ $plan->price_per_year + 0 }}<small class="plan-title-period">/ {{ ($plan->price_per_year + 0) == 0 ? ((int) $plan->validity . ' days') : 'year' }}</small></span></h3>
                        <ul class="plan-features">
                            <li><span class="plan-feat-label">Client Limit</span><span class="plan-feat-value">{{ $plan->client_limit }}</span></li>
                            <li><span class="plan-feat-label">User License</span><span class="plan-feat-value">{{ $plan->no_of_users }}</span></li>
                            <li><span class="plan-feat-label">Messages</span><span class="plan-feat-value">{{ $plan->messaging }}</span></li>
                            <li><span class="plan-feat-label">Emails</span><span class="plan-feat-value">{{ (int) ($plan->email_broadcast_limit ?? 0) > 0 ? number_format((int) $plan->email_broadcast_limit) : "0" }}</span></li>
                            <li><span class="plan-feat-label">Reports</span><span class="plan-feat-value">{{ $plan->reports }}</span></li>
                            <li><span class="plan-feat-label">Invoicing</span><span class="plan-feat-value">{!! $plan->invoicing === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Analytics</span><span class="plan-feat-value">{!! $plan->analytics === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Multi-Device Support</span><span class="plan-feat-value">{!! $plan->multi_device_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Secure Environment</span><span class="plan-feat-value">{!! $plan->secure_environment === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Free Data Migration</span><span class="plan-feat-value">{!! ($plan->free_data_migration ?? 'No') === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Multi-Currency Support</span><span class="plan-feat-value">{!! $plan->multi_currency_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        </ul>
                        <button class="subscribe-btn" @if($user->user_type == "Subscriber") onclick="window.location.href = '{{ route('upgrade_membership', $plan->plan_name) }}';" @else type="button" disabled title="Only the account owner can renew" @endif>Renew</button>
                    </div>
                @elseif($today->between($renewStart, $renewEnd))
                    {{-- Show current plan with "Renew" button only in renewal window --}}
                    <div class="plan-card">
                        <h3 class="plan-title">{{ $plan->plan_name }}<span class="plan-title-price">${{ $plan->price_per_year + 0 }}<small class="plan-title-period">/ {{ ($plan->price_per_year + 0) == 0 ? ((int) $plan->validity . ' days') : 'year' }}</small></span></h3>
                        <ul class="plan-features">
                            <li><span class="plan-feat-label">Client Limit</span><span class="plan-feat-value">{{ $plan->client_limit }}</span></li>
                            <li><span class="plan-feat-label">User License</span><span class="plan-feat-value">{{ $plan->no_of_users }}</span></li>
                            <li><span class="plan-feat-label">Messages</span><span class="plan-feat-value">{{ $plan->messaging }}</span></li>
                            <li><span class="plan-feat-label">Emails</span><span class="plan-feat-value">{{ (int) ($plan->email_broadcast_limit ?? 0) > 0 ? number_format((int) $plan->email_broadcast_limit) : "0" }}</span></li>
                            <li><span class="plan-feat-label">Reports</span><span class="plan-feat-value">{{ $plan->reports }}</span></li>
                            <li><span class="plan-feat-label">Invoicing</span><span class="plan-feat-value">{!! $plan->invoicing === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Analytics</span><span class="plan-feat-value">{!! $plan->analytics === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Multi-Device Support</span><span class="plan-feat-value">{!! $plan->multi_device_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Secure Environment</span><span class="plan-feat-value">{!! $plan->secure_environment === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Free Data Migration</span><span class="plan-feat-value">{!! ($plan->free_data_migration ?? 'No') === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                            <li><span class="plan-feat-label">Multi-Currency Support</span><span class="plan-feat-value">{!! $plan->multi_currency_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        </ul>
                        <button class="subscribe-btn" onclick="window.location.href = '{{ route('upgrade_membership', $plan->plan_name) }}';">Renew</button>
                    </div>
                @endif
            @elseif($isHigherPlan)
                {{-- Show upgrade plans that are more expensive than current --}}
                <div class="plan-card">
                    <h3 class="plan-title">{{ $plan->plan_name }}<span class="plan-title-price">${{ $plan->price_per_year + 0 }}<small class="plan-title-period">/ {{ ($plan->price_per_year + 0) == 0 ? ((int) $plan->validity . ' days') : 'year' }}</small></span></h3>
                    <ul class="plan-features">
                        <li><span class="plan-feat-label">Client Limit</span><span class="plan-feat-value">{{ $plan->client_limit }}</span></li>
                        <li><span class="plan-feat-label">User License</span><span class="plan-feat-value">{{ $plan->no_of_users }}</span></li>
                        <li><span class="plan-feat-label">Messages</span><span class="plan-feat-value">{{ $plan->messaging }}</span></li>
                        <li><span class="plan-feat-label">Emails</span><span class="plan-feat-value">{{ (int) ($plan->email_broadcast_limit ?? 0) > 0 ? number_format((int) $plan->email_broadcast_limit) : "0" }}</span></li>
                        <li><span class="plan-feat-label">Reports</span><span class="plan-feat-value">{{ $plan->reports }}</span></li>
                        <li><span class="plan-feat-label">Invoicing</span><span class="plan-feat-value">{!! $plan->invoicing === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Analytics</span><span class="plan-feat-value">{!! $plan->analytics === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Multi-Device Support</span><span class="plan-feat-value">{!! $plan->multi_device_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Secure Environment</span><span class="plan-feat-value">{!! $plan->secure_environment === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Free Data Migration</span><span class="plan-feat-value">{!! ($plan->free_data_migration ?? 'No') === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Multi-Currency Support</span><span class="plan-feat-value">{!! $plan->multi_currency_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                    </ul>
                    <button class="subscribe-btn" onclick="window.location.href = '{{ route('upgrade_membership', $plan->plan_name) }}';">Upgrade</button>
                </div>
            @elseif($isLowerPlan && $inRenewalWindow && $plan->plan_name !== 'Free')
                <div class="plan-card">
                    <h3 class="plan-title">{{ $plan->plan_name }}<span class="plan-title-price">${{ $plan->price_per_year + 0 }}<small class="plan-title-period">/ {{ ($plan->price_per_year + 0) == 0 ? ((int) $plan->validity . ' days') : 'year' }}</small></span></h3>
                    <ul class="plan-features">
                        <li><span class="plan-feat-label">Client Limit</span><span class="plan-feat-value">{{ $plan->client_limit }}</span></li>
                        <li><span class="plan-feat-label">User License</span><span class="plan-feat-value">{{ $plan->no_of_users }}</span></li>
                        <li><span class="plan-feat-label">Messages</span><span class="plan-feat-value">{{ $plan->messaging }}</span></li>
                        <li><span class="plan-feat-label">Emails</span><span class="plan-feat-value">{{ (int) ($plan->email_broadcast_limit ?? 0) > 0 ? number_format((int) $plan->email_broadcast_limit) : "0" }}</span></li>
                        <li><span class="plan-feat-label">Reports</span><span class="plan-feat-value">{{ $plan->reports }}</span></li>
                        <li><span class="plan-feat-label">Invoicing</span><span class="plan-feat-value">{!! $plan->invoicing === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Analytics</span><span class="plan-feat-value">{!! $plan->analytics === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Multi-Device Support</span><span class="plan-feat-value">{!! $plan->multi_device_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Secure Environment</span><span class="plan-feat-value">{!! $plan->secure_environment === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Free Data Migration</span><span class="plan-feat-value">{!! ($plan->free_data_migration ?? 'No') === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                        <li><span class="plan-feat-label">Multi-Currency Support</span><span class="plan-feat-value">{!! $plan->multi_currency_support === 'Yes' ? '<i class="fa fa-check plan-check"></i>' : '<i class="fa fa-times text-danger"></i>' !!}</span></li>
                    </ul>
                    @if(count($total_users) > $plan->no_of_users || count($total_clients) > $plan->client_limit)
                        <button class="subscribe-btn" onclick="Swal.fire({ icon: 'warning', title: 'User/Client Limit', text: 'This plan\'s user/client limit is lower than your current number of users and clients.' });">Downgrade</button>
                    @else
                        <button class="subscribe-btn" onclick="window.location.href = '{{ route('upgrade_membership', $plan->plan_name) }}';">Downgrade</button>
                    @endif
                </div>
            @endif
        @endforeach

        </div>
    </div>


      <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js"></script>
    <script>
      @if(isset($user))
      function downgrade_plan(name){
        var myformData = new FormData();
        myformData.append('id', "{{ $user->id }}");
        myformData.append('plan_name', name);
        myformData.append('_token', "{{ csrf_token() }}");
        console.log(myformData);
        $.ajax({
            url: "{{ route('downgrade_plan') }}",
            method: 'POST',
            data: myformData,
            cache: false,
            contentType: false,
            processData: false,
            success: function(data) {
                if(data == "success"){
                  window.location.reload();
                }
            }
        });
    }
    @endif
        $(document).ready(function() {


        });
    </script>

@if (session()->has('success'))
<script>
    Swal.fire({
        icon: 'success',
        title: 'Congratulations',
        text: 'Profile updated successfully.'
    })
</script>
@endif
@if(session()->has('membership_expiry'))
    <script>
      Swal.fire({
        icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' },
        title: 'Membership expired',
        text: 'Please renew or upgrade your membership.'
      })
    </script>

@endif

@endsection()
