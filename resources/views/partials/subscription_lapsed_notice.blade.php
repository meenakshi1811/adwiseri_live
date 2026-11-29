{{--
    Shown when the subscription is past its 30-day lapse term: the user is signed in but has no
    module access until it is renewed. Needs $user and $subscriber (the account owner).
--}}
@php
    $lapseService = app(\App\Services\SubscriptionLapseService::class);
    $lapsedOwner = $subscriber ?? null;
    $isLapsedNow = $lapsedOwner && $user->user_type !== 'admin' && \App\Services\SubscriptionTermPricing::isSubscriptionLapsed($lapsedOwner);
    $lapsedOn = $isLapsedNow && !empty($lapsedOwner->membership_expiry_date)
        ? \Carbon\Carbon::parse($lapsedOwner->membership_expiry_date)->format('d M Y') : null;
    $isOwner = $user->user_type === 'Subscriber';
    $renewUrl = $isLapsedNow && !empty($lapsedOwner->membership)
        ? route('upgrade_membership', $lapsedOwner->membership) : route('membership');
@endphp
@if($isLapsedNow)
<div class="lapse-notice" role="alert">
    <div class="lapse-notice-icon"><i class="fa-solid fa-hourglass-end" aria-hidden="true"></i></div>
    <div class="lapse-notice-body">
        <h4>Your subscription has lapsed</h4>
        <p>
            @if($isOwner)
                Your {{ $lapsedOwner->membership }} plan expired on {{ $lapsedOn }} and was not renewed within the {{ \App\Services\SubscriptionLapseService::LAPSE_TERM_DAYS }}-day lapse term.
                Your data is safe, but the modules stay locked until you renew. Wallet credit and offers from the previous term have ended.
            @else
                Your organisation's subscription expired on {{ $lapsedOn }} and was not renewed within the {{ \App\Services\SubscriptionLapseService::LAPSE_TERM_DAYS }}-day lapse term.
                The modules stay locked until your account owner renews it. Please contact them.
            @endif
        </p>
    </div>
    @if($isOwner)
    <div class="lapse-notice-actions">
        <a href="{{ $renewUrl }}" class="btn btn-primary">Renew Now</a>
        <a href="{{ route('membership') }}" class="btn btn-outline-primary">See All Plans</a>
    </div>
    @endif
</div>
<style>
    .lapse-notice{display:flex;flex-wrap:wrap;align-items:center;gap:14px 18px;margin:0 8px 16px;padding:16px 18px;border:1px solid #FCD34D;border-left:5px solid #F59E0B;border-radius:10px;background:#FFFBEB;color:#1F2937}
    .lapse-notice-icon{flex:0 0 auto;display:grid;place-items:center;width:44px;height:44px;border-radius:50%;background:#FEF3C7;color:#B45309;font-size:20px}
    .lapse-notice-body{flex:1 1 320px;min-width:0}
    .lapse-notice-body h4{margin:0 0 4px;font-size:17px;font-weight:700;color:#92400E}
    .lapse-notice-body p{margin:0;font-size:14px;line-height:1.5}
    .lapse-notice-actions{display:flex;flex-wrap:wrap;gap:8px}
    @media (max-width:575.98px){.lapse-notice-actions{width:100%}.lapse-notice-actions .btn{flex:1 1 auto}}
</style>
@if(session()->has('subscription_lapsed'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof Swal === 'undefined') { return; }
        Swal.fire({
            icon: 'warning',
            customClass: { icon: 'adwiseri-oops-icon' },
            titleText: 'Your subscription has lapsed',
            text: @json($isOwner
                ? 'Your plan expired on ' . $lapsedOn . ' and the ' . \App\Services\SubscriptionLapseService::LAPSE_TERM_DAYS . '-day lapse term is over. Renew now to unlock all modules again.'
                : 'Your organisation\'s plan expired on ' . $lapsedOn . '. Please ask your account owner to renew it.'),
            showCancelButton: @json($isOwner),
            confirmButtonText: @json($isOwner ? 'Renew Now' : 'OK'),
            cancelButtonText: 'Later'
        }).then(function (result) {
            if (result.isConfirmed && @json($isOwner)) {
                window.location.href = @json($renewUrl);
            }
        });
    });
</script>
@endif
@endif
