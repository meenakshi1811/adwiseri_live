{{-- Under the plan cards: the plan benefits and the long-term discounts strip (homepage and Price Plans page). --}}
    <div class="pricing-note" data-reveal>
      {{-- Benefits of the plans and subscription themselves (not product features). --}}
      <span><svg class="icon"><use href="#i-tag"/></svg>Fixed yearly pricing</span>
      <span><svg class="icon"><use href="#i-up"/></svg>Easy-to-upgrade</span>
      <span><svg class="icon"><use href="#i-percent"/></svg>Long-term discounts</span>
      <span><svg class="icon"><use href="#i-calendar"/></svg>30-days lapse-term</span>
      {{-- "Compare plans in detail" is hidden until the plans have more features that set them apart. --}}
    </div>

    {{-- Long-term discounts, from the same table checkout prices use (SubscriptionTermPricing). --}}
    @php
      $termDiscounts = [];
      foreach (\App\Services\SubscriptionTermPricing::TERM_MULTIPLIERS as $years => $multiplier) {
          $pct = (int) round((1 - $multiplier) * 100);
          if ($years > 1 && $pct > 0) {
              $termDiscounts[] = ['years' => $years, 'pct' => $pct];
          }
      }
    @endphp
    @if(count($termDiscounts))
    <div class="term-discounts" data-reveal aria-label="Long-term discounts">
      <p class="term-discounts-title"><svg class="icon"><use href="#i-percent"/></svg>Long-term discounts</p>
      <div class="marquee term-discounts-marquee">
        <div class="marquee-track" data-marquee-track>
          @foreach($termDiscounts as $d)
            <span class="chip term-chip"><span class="cc">{{ $d['pct'] }}% off</span>{{ $d['years'] }} Years &ndash; {{ $d['pct'] }}% discount</span>
          @endforeach
        </div>
      </div>
    </div>
    @endif
