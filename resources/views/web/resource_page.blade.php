@extends('web.layout.main')

{{-- Resources pages (Help Centre, Demo Videos, User Guides, Product Updates) and Careers.
     The wording of each page is in App\Support\ResourcePages. --}}
@section('main-section')
<style>
  .ds .res-page{padding-top:56px}
  .ds .res-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}
  .ds .res-grid.five{grid-template-columns:repeat(5,minmax(0,1fr))}
  .ds .res-card{display:flex;flex-direction:column;padding:24px}
  .ds .res-card h3{font-size:18px}
  .ds .res-card p{font-size:14.5px;line-height:1.6;flex:1}
  .ds .res-card .link-arrow{margin-top:14px}
  .ds .res-sub{font-size:20px;text-align:center;margin:0 0 22px}
  .ds .res-soon{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:rgba(105,94,238,.1);color:var(--ds-primary);font-weight:700;font-size:13px}
  .ds .res-actions{display:flex;justify-content:center;gap:14px;flex-wrap:wrap;margin-top:40px}
  @media (max-width:1100px){.ds .res-grid,.ds .res-grid.five{grid-template-columns:repeat(2,minmax(0,1fr))}}
  @media (max-width:560px){.ds .res-grid,.ds .res-grid.five{grid-template-columns:minmax(0,1fr)}}
</style>

<div class="ds">
  <section class="section res-page">
    <div class="wrap">
      <div class="section-head">
        <span class="ds-eyebrow">{{ $resource['eyebrow'] }} · {{ $resource['title'] }}</span>
        <h1 class="ds-h2">{{ $resource['heading'] }}</h1>
        <p class="ds-lead">{{ $resource['lead'] }}</p>
        @if (!empty($resource['coming_soon']))
          <span class="res-soon"><svg class="icon" style="width:16px;height:16px"><use href="#i-sparkle"/></svg>Coming soon</span>
        @endif
      </div>

      @if (!empty($resource['cards']))
        @if (!empty($resource['cards_heading']))
          <h2 class="res-sub">{{ $resource['cards_heading'] }}</h2>
        @endif
        <div class="res-grid {{ count($resource['cards']) === 5 ? 'five' : '' }}">
          @foreach ($resource['cards'] as $card)
            <article class="fcard res-card">
              <span class="ci"><svg class="icon"><use href="#i-{{ $card['icon'] }}"/></svg></span>
              <h3>{{ $card['title'] }}</h3>
              <p>{{ $card['text'] }}</p>
              @if (!empty($card['url']))
                <a class="link-arrow" href="{{ $card['url'] }}">{{ $card['label'] }} <svg class="icon"><use href="#i-arrow"/></svg></a>
              @endif
            </article>
          @endforeach
        </div>
      @endif

      @if (!empty($resource['actions']))
        <div class="res-actions">
          @foreach ($resource['actions'] as $action)
            <a class="btn {{ $action['primary'] ? 'btn-primary' : 'btn-ghost' }}" href="{{ $action['url'] }}">{{ $action['label'] }}@if ($action['primary']) <svg class="icon icon-arrow"><use href="#i-arrow"/></svg>@endif</a>
          @endforeach
        </div>
      @endif
    </div>
  </section>
</div>
@endsection
