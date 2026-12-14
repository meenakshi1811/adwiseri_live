{{--
    Price Plans section: the plan cards, the plan benefits and the long-term discounts.
    Shared by the homepage and the Price Plans page so both show exactly the same thing.
    Takes $plans (the membership plans) and, when signed in, $user / $myplan / $subscriber from the page.
    Optional: $priceEyebrow (the small label above the title), $priceHeadingTag (h1 on its own page).
--}}
@php
    $plans = collect($plans ?? []);
    $myplan = $myplan ?? null;
    $num = $num ?? function ($v) { return is_numeric($v) ? number_format((float) $v) : $v; };
    $isFree = $isFree ?? function ($p) { return (float) $p->price_per_year == 0.0 || in_array($p->plan_name, ['Free', 'Free Plan'], true); };
    // Short "who it's for" lines for the known plans; anything new describes itself from its limits.
    $planBlurbs = $planBlurbs ?? [
        'free' => 'Explore adwiseri with your first clients.',
        'solo' => 'For independent advisors and consultants.',
        'adwiseri' => 'For small teams growing their caseload.',
        'adwiseri+' => 'For established consultancies and multi-advisor teams.',
        'enterprise' => 'For law firms and multi-branch networks.',
    ];
@endphp
@php
    // "Most Popular" ribbon + highlighted card on this plan; set $showPopularBadge to false to hide it.
    $showPopularBadge = true;
    $popularPlanName = 'Adwiseri+';
    // Admin > Pricing Tiers: names, taglines, "Most Popular", plans switched on/off, added features, Custom box.
    $tiersReady = \App\Models\Membership::hasTierColumns();
    $pricingTiers = app(\App\Services\PricingTiersService::class);
    try {
        $extraFeatures = $pricingTiers->ready() ? $pricingTiers->features() : [];
        $customPlan = $pricingTiers->ready() ? $pricingTiers->customPlan() : ['enabled' => false];
        $migrationCharges = $pricingTiers->ready() ? $pricingTiers->dataMigrationCharges() : ['show_on_price_plans' => false];
    } catch (\Throwable $e) {
        $extraFeatures = [];
        $customPlan = ['enabled' => false];
        $migrationCharges = ['show_on_price_plans' => false];
    }
    $planName = function ($plan) { return $plan instanceof \App\Models\Membership ? $plan->display_name_text : $plan->plan_name; };
    $planBlurb = function ($plan) use ($planBlurbs, $num) {
        $tagline = trim((string) ($plan->tagline ?? ''));
        return $tagline !== '' ? $tagline : ($planBlurbs[strtolower(trim((string) $plan->plan_name))]
            ?? ('Up to ' . $num($plan->client_limit) . ' clients and ' . $num($plan->no_of_users) . ' user license' . ((int) $plan->no_of_users === 1 ? '' : 's') . '.'));
    };
    $validityText = function ($plan) { return (int) $plan->validity >= \App\Models\Membership::FOREVER_DAYS ? 'forever' : ((int) $plan->validity . ' days'); };
    $visiblePlans = $plans->filter(function ($plan) use ($myplan, $tiersReady) {
        // Switched off: not offered, except to a subscriber already on it.
        if ($tiersReady && isset($plan->is_active) && !$plan->is_active && !($myplan && $plan->plan_name === $myplan->plan_name)) { return false; }
        if (empty($myplan)) { return true; }
        if ($plan->plan_name == 'Free') { return false; }
        $isCurrentPlan = $plan->plan_name === $myplan->plan_name;
        $isHigherPlan = \App\Services\SubscriptionTermPricing::isUpgradePlan($myplan, $plan);
        return $isCurrentPlan || $isHigherPlan;
    })->values();
    // Admin Settings > Price Tiers: '4 Boxes' shows the paid plans as boxes and the free plan on a strip above them.
    $priceTierLayout = $priceTierLayout ?? app(\App\Services\PriceTierLayoutService::class)->current();
    $boxLayout = $priceTierLayout === \App\Services\PriceTierLayoutService::LAYOUT_BOXES;
    $freeStripPlan = $boxLayout ? $visiblePlans->first(function ($plan) use ($isFree) { return $isFree($plan); }) : null;
    if ($freeStripPlan) {
        $visiblePlans = $visiblePlans->reject(function ($plan) use ($freeStripPlan) { return $plan === $freeStripPlan; })->values();
    }
    $planCount = $visiblePlans->count();
@endphp
<section class="section pricing" id="pricing">
  <div class="wrap">
    <div class="section-head">
      <span class="ds-eyebrow" data-reveal>// {{ $priceEyebrow ?? 'Price Plans' }}</span>
      <{{ $priceHeadingTag ?? 'h2' }} class="ds-h2" data-reveal style="--d:.06s">Simple, fixed pricing. <span class="ds-grad-text">No surprises.</span></{{ $priceHeadingTag ?? 'h2' }}>
      <p class="ds-lead" data-reveal style="--d:.12s">Choose the plan that fits your practice — upgrade anytime.</p>
    </div>

    <div class="plans-wrap {{ $boxLayout ? 'is-boxes' : '' }}">
      @if($freeStripPlan)
        @php
            $freeBlurb = trim((string) ($freeStripPlan->tagline ?? '')) ?: ($planBlurbs[strtolower(trim((string) $freeStripPlan->plan_name))] ?? 'Explore adwiseri free of charge.');
        @endphp
        {{-- 4 Boxes layout: the free plan on one slim line above the paid plans. --}}
        <div class="plan-free-strip" data-reveal>
          <div class="plan-free-strip__name">
            <h3>{{ $planName($freeStripPlan) }}</h3>
            <span class="plan-free-strip__price"><b>${{ $freeStripPlan->price_per_year + 0 }}</b> / {{ $validityText($freeStripPlan) }}</span>
          </div>
          <p class="plan-free-strip__for">{{ $freeBlurb }}</p>
          <ul class="plan-free-strip__limits">
            <li><b>{{ $num($freeStripPlan->client_limit) }}</b> clients</li>
            <li><b>{{ $num($freeStripPlan->no_of_users) }}</b> user license{{ (int) $freeStripPlan->no_of_users === 1 ? '' : 's' }}</li>
            <li><b>{{ $num($freeStripPlan->messaging) }}</b> messages</li>
          </ul>
          <div class="plan-free-strip__cta">
            <a class="btn btn-primary" href="{{ route('user_register_plan', $freeStripPlan->plan_name) }}">Try for Free</a>
            <span>No credit card required</span>
          </div>
        </div>
      @endif
      @php
          // The Custom box is the last card (Admin > Pricing Tiers).
          $showCustom = !empty($customPlan['enabled']);
          $planCount += $showCustom ? 1 : 0;
          $plansClass = $boxLayout ? 'is-boxes' : ($planCount <= 3 ? 'is-few' : '');
          $plansStyle = (!$boxLayout && $planCount > 3) ? 'grid-template-columns:repeat(' . $planCount . ',minmax(0,1fr))' : null;
      @endphp
      <div class="plans {{ $plansClass }}" id="plans" @if($plansStyle) style="{{ $plansStyle }}" @endif>
        @foreach($visiblePlans as $i => $plan)
          @php
              $free = $isFree($plan);
              $isPopular = $showPopularBadge && ($tiersReady
                  ? (bool) ($plan->is_popular ?? false)
                  : strcasecmp(trim((string) $plan->plan_name), $popularPlanName) === 0);
              $price = $plan->price_per_year + 0;
              $blurb = $planBlurb($plan);
              $emails = (int) ($plan->email_broadcast_limit ?? 0) > 0 ? number_format((int) $plan->email_broadcast_limit) : '0';
              $inclusions = [
                  'Invoicing' => $plan->invoicing == 'Yes',
                  'Analytics' => $plan->analytics === 'Yes',
                  'Multi-Device' => $plan->multi_device_support === 'Yes',
                  'Secure Environment' => $plan->secure_environment === 'Yes',
                  'Free Data Migration' => ($plan->free_data_migration ?? 'No') === 'Yes',
                  'Multi-Currency' => $plan->multi_currency_support === 'Yes',
              ];
              // Features added in Admin > Pricing Tiers: Included / Not included ones join the ticks, values join the limits.
              $extraLimits = [];
              foreach ($extraFeatures as $feature) {
                  $value = \App\Services\PricingTiersService::featureValue($plan, $feature);
                  if ($feature['type'] === 'yes_no') {
                      $inclusions[$feature['label']] = $value;
                  } elseif ($value !== '') {
                      $extraLimits[$feature['label']] = $value;
                  }
              }
              $isCurrentPlan = isset($myplan) && $myplan && $plan->plan_name === $myplan->plan_name;
              $isHigherPlan = isset($myplan) && $myplan && \App\Services\SubscriptionTermPricing::isUpgradePlan($myplan, $plan);
              // Solid buttons on every plan (not hollow outlines).
              $btnClass = 'btn btn-primary';
          @endphp
          <article class="plan {{ $isPopular ? 'popular' : '' }}" data-reveal style="--d:{{ number_format($i * 0.06, 2) }}s">
            @if($isPopular)<span class="ribbon">★ MOST POPULAR</span>@endif
            {{-- Theme-coloured header: plan name + price, centred --}}
            <div class="plan-head">
              <h3>{{ $planName($plan) }}</h3>
              <div class="price"><b>${{ $price }}</b><span>/ {{ $free ? $validityText($plan) : 'year' }}</span></div>
              {{-- Plans are sold yearly only; the free plan's validity is already in the price line. --}}
              {{-- Who the plan suits, in white on the coloured header so it stands out. --}}
              <p class="for">{{ $blurb }}</p>
            </div>

            <ul class="limits">
              <li><span>Client limit</span><b>{{ $num($plan->client_limit) }}</b></li>
              <li><span>User license</span><b>{{ $num($plan->no_of_users) }}</b></li>
              <li><span>Messages</span><b>{{ $num($plan->messaging) }}</b></li>
              <li><span>Emails</span><b>{{ $emails }}</b></li>
              <li><span>Reports</span><b>{{ $plan->reports }}</b></li>
              @foreach($extraLimits as $label => $value)
                <li><span>{{ $label }}</span><b>{{ $num($value) }}</b></li>
              @endforeach
            </ul>
            <ul class="incl">
              @foreach($inclusions as $label => $included)
                <li class="{{ $included ? '' : 'no' }}"><svg class="icon"><use href="#i-{{ $included ? 'check' : 'x' }}"/></svg>{{ $label }}<span class="sr-only">{{ $included ? ' — included' : ' — not included' }}</span></li>
              @endforeach
            </ul>

            {{-- The button is the last thing in the card, after the plan's details, and lines up across cards.
                 Same actions as before the redesign: guests subscribe; signed-in users see renew / upgrade / current-plan states. --}}
            <div class="plan-cta">
            @if(empty($myplan))
              {{-- Free needs no card; paid plans have no free trial and are paid at sign-up. --}}
              <a class="{{ $btnClass }}" href="{{ route('user_register_plan', $plan->plan_name) }}">{{ $free ? 'Try for Free' : 'Subscribe' }}</a>
              <p class="plan-cta-note">{{ $free ? 'No credit card required' : 'Fixed yearly pricing · upgrade anytime' }}</p>
            @elseif(isset($user))
              @if($isCurrentPlan)
                @if(isset($subscriber) && \App\Services\SubscriptionTermPricing::isSubscriptionLapsed($subscriber))
                  <button type="button" class="{{ $btnClass }} is-current" disabled>Lapsed</button>
                @elseif((new DateTime("now")) > (new DateTime($subscriber->membership_expiry_date)) || ($user->membership_type != "Trial" && \App\Services\SubscriptionTermPricing::isRenewalWindowOpen($subscriber)))
                  <a class="btn btn-primary" @if($user->user_type == "Subscriber") href="{{ route('upgrade_membership', $plan->plan_name) }}" @else href="javascript:void(0)" @endif>Renew Subscription</a>
                @elseif($user->membership_type == "Trial")
                  <a class="{{ $btnClass }}" @if($user->user_type == "Subscriber") href="{{ route('upgrade_membership', $plan->plan_name) }}" @else href="javascript:void(0)" @endif>Active</a>
                @else
                  <button type="button" class="{{ $btnClass }} is-current" disabled>Current Plan</button>
                @endif
              @elseif($isHigherPlan)
                <a class="btn btn-primary" @if($user->user_type == "Subscriber") href="{{ route('upgrade_membership', $plan->plan_name) }}" @else href="javascript:void(0)" @endif>Upgrade <svg class="icon icon-arrow"><use href="#i-arrow"/></svg></a>
              @endif
            @else
              <a class="{{ $btnClass }}" href="{{ route('user_register_plan', $plan->plan_name) }}">{{ $free ? 'Try for Free' : 'Subscribe' }}</a>
              <p class="plan-cta-note">{{ $free ? 'No credit card required' : 'Fixed yearly pricing · upgrade anytime' }}</p>
            @endif
            </div>
          </article>
        @endforeach
        @if($showCustom)
          @php
              $customMail = 'mailto:' . $customPlan['email'] . '?subject=' . rawurlencode(($customPlan['title'] ?? 'Custom') . ' plan enquiry');
          @endphp
          {{-- Last box: custom pricing, by email (Admin > Pricing Tiers). --}}
          <article class="plan plan-custom" data-reveal style="--d:{{ number_format($visiblePlans->count() * 0.06, 2) }}s">
            <div class="plan-head">
              <h3>{{ $customPlan['title'] }}</h3>
              <div class="price"><b>{{ $customPlan['price_label'] }}</b></div>
              @if(!empty($customPlan['tagline']))<p class="for">{{ $customPlan['tagline'] }}</p>@endif
            </div>
            @if(!empty($customPlan['points']))
            <ul class="incl">
              @foreach($customPlan['points'] as $point)
                <li><svg class="icon"><use href="#i-check"/></svg>{{ $point }}</li>
              @endforeach
            </ul>
            @endif
            <div class="plan-cta">
              <a class="btn btn-primary" href="{{ $customMail }}">{{ $customPlan['button_label'] }}</a>
              <p class="plan-cta-note">Email us: <a href="{{ $customMail }}">{{ $customPlan['email'] }}</a></p>
            </div>
          </article>
        @endif
      </div>
      @if($planCount > 3 && !$boxLayout)
      <div class="plans-nav">
        <button type="button" id="plansPrev" aria-label="Previous plans"><svg class="icon"><use href="#i-left"/></svg></button>
        <button type="button" id="plansNext" aria-label="Next plans"><svg class="icon"><use href="#i-arrow"/></svg></button>
      </div>
      @endif
    </div>

    @if(!empty($migrationCharges['show_on_price_plans']))
      @php $money = function ($v) { return '$' . rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); }; @endphp
      {{-- Admin Settings > Price Tiers > Data Migration Charges. --}}
      <p class="plans-migration-note" data-reveal style="text-align:center;margin:22px auto 0;max-width:760px;font-size:14px;color:var(--ds-ink-2,#334155);">
        <b>Data migration:</b> free on plans with Free Data Migration; otherwise {{ $money($migrationCharges['standard']) }},
        or {{ $money($migrationCharges['larger']) }} for larger clients{{ $migrationCharges['larger_note'] !== '' ? ' (' . $migrationCharges['larger_note'] . ')' : '' }}.
      </p>
    @endif

    @include('partials.price_plans_extras')
  </div>
</section>
