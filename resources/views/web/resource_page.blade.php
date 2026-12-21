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
  /* Demo video */
  .ds .res-video{max-width:960px;margin:0 auto 48px;border-radius:var(--ds-r-lg);overflow:hidden;box-shadow:var(--ds-shadow);background:#0F0B33;aspect-ratio:16/9}
  .ds .res-video iframe,.ds .res-video video{display:block;width:100%;height:100%;border:0}
  /* One-page Getting Started guide */
  .ds .guide-sheet{max-width:1040px;margin:0 auto 48px;background:#fff;border:1px solid var(--ds-border);border-radius:var(--ds-r-lg);box-shadow:var(--ds-shadow-sm);padding:28px 30px}
  .ds .guide-sheet__head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap}
  .ds .guide-sheet__head h2{font-size:22px;margin:0;color:var(--ds-primary)}
  .ds .guide-steps{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 22px;margin:0;padding:0;list-style:none;counter-reset:step}
  .ds .guide-step{display:flex;gap:12px;align-items:flex-start;counter-increment:step}
  .ds .guide-step__num{flex:0 0 34px;height:34px;border-radius:50%;background:var(--ds-grad-btn);color:#fff;display:grid;place-items:center;font-family:var(--ds-font-head);font-weight:800;font-size:15px}
  .ds .guide-step__num::before{content:counter(step)}
  .ds .guide-step h3{font-size:15.5px;margin:2px 0 2px;display:flex;flex-wrap:wrap;align-items:baseline;gap:6px}
  .ds .guide-step h3 small{font-size:12px;font-weight:700;color:var(--ds-primary);background:rgba(105,94,238,.1);padding:1px 8px;border-radius:999px}
  .ds .guide-step p{font-size:13.5px;line-height:1.5;margin:0;color:var(--ds-text)}
  .ds .guide-tips{margin:18px 0 0;padding:14px 16px;border-radius:12px;background:#F0F3FF;list-style:none;display:grid;gap:6px}
  .ds .guide-tips li{font-size:13.5px;line-height:1.5;color:var(--ds-ink-2);padding-left:22px;position:relative}
  .ds .guide-tips li .icon{position:absolute;left:0;top:3px;width:15px;height:15px;color:var(--ds-green)}
  /* Product Updates timeline */
  .ds .updates{max-width:860px;margin:0 auto;list-style:none;padding:0;position:relative}
  .ds .updates::before{content:"";position:absolute;left:21px;top:8px;bottom:8px;width:2px;background:var(--ds-border)}
  .ds .update{position:relative;display:flex;gap:18px;margin-bottom:18px}
  .ds .update__dot{flex:0 0 44px;height:44px;border-radius:50%;background:#fff;border:2px solid rgba(105,94,238,.35);display:grid;place-items:center;color:var(--ds-primary);position:relative;z-index:1}
  .ds .update__dot .icon{width:20px;height:20px}
  .ds .update__body{flex:1;background:#fff;border:1px solid var(--ds-border);border-radius:16px;padding:16px 20px;box-shadow:var(--ds-shadow-sm)}
  .ds .update__meta{display:flex;gap:10px;align-items:center;flex-wrap:wrap;font-size:12.5px;color:var(--ds-muted);margin-bottom:4px}
  .ds .update__tag{font-weight:700;color:var(--ds-primary);background:rgba(105,94,238,.1);padding:2px 10px;border-radius:999px}
  .ds .update__body h3{font-size:17px;margin:0 0 4px}
  .ds .update__body p{font-size:14.5px;line-height:1.6;margin:0;color:var(--ds-text)}
  .ds .res-section-gap{margin-top:8px}
  @media (max-width:760px){.ds .guide-steps{grid-template-columns:minmax(0,1fr)}.ds .guide-sheet{padding:22px 18px}}
  /* Print / Save as PDF (the guide's button): only the guide, on one A4 page. The button copies the
     guide into #guide-print-root at the top of the page and hides everything else while printing. */
  #guide-print-root{display:none}
  @media print{
    @page{size:A4;margin:12mm}
    html,body{background:#fff!important}
    body.print-guide > *:not(#guide-print-root){display:none!important}
    body.print-guide #guide-print-root{display:block}
    .ds .guide-sheet{max-width:none;margin:0;border:0;box-shadow:none;padding:0}
    .ds .guide-sheet__print{display:none!important}
    .ds .guide-steps{gap:8px 16px}
    .ds .guide-step p,.ds .guide-tips li{font-size:11.5px}
    .ds .guide-step h3{font-size:13.5px}
    .ds .guide-step__num,.ds .guide-tips{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  }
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

      @if (!empty($resource['video']))
        @php $video = $resource['video']; @endphp
        <div class="res-video">
          @if ($video['type'] === 'file')
            <video src="{{ $video['src'] }}" controls preload="metadata" playsinline title="{{ $video['title'] }}"></video>
          @else
            <iframe src="{{ $video['src'] }}" title="{{ $video['title'] }}" loading="lazy"
              allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
          @endif
        </div>
      @endif

      @if (!empty($resource['guide']))
        @php $guide = $resource['guide']; @endphp
        <div class="guide-sheet" id="getting-started">
          <div class="guide-sheet__head">
            <h2>{{ $guide['title'] }}</h2>
            <button type="button" class="btn btn-primary guide-sheet__print" data-print-guide>
              <svg class="icon"><use href="#i-download"/></svg> Print / Save as PDF
            </button>
          </div>
          <ol class="guide-steps">
            @foreach ($guide['steps'] as $step)
              <li class="guide-step">
                <span class="guide-step__num" aria-hidden="true"></span>
                <div>
                  <h3>{{ $step['title'] }} <small>{{ $step['module'] }}</small></h3>
                  <p>{{ $step['text'] }}</p>
                </div>
              </li>
            @endforeach
          </ol>
          @if (!empty($guide['tips']))
            <ul class="guide-tips">
              @foreach ($guide['tips'] as $tip)
                <li><svg class="icon"><use href="#i-check"/></svg>{{ $tip }}</li>
              @endforeach
            </ul>
          @endif
        </div>
      @endif

      @if (!empty($resource['updates']))
        <ol class="updates">
          @foreach ($resource['updates'] as $update)
            <li class="update">
              <span class="update__dot"><svg class="icon"><use href="#i-{{ $update['icon'] }}"/></svg></span>
              <article class="update__body">
                <div class="update__meta">
                  <span class="update__tag">{{ $update['tag'] }}</span>
                  <time datetime="{{ $update['date'] }}">{{ \Carbon\Carbon::parse($update['date'])->format('j M Y') }}</time>
                </div>
                <h3>{{ $update['title'] }}</h3>
                <p>{{ $update['text'] }}</p>
              </article>
            </li>
          @endforeach
        </ol>
      @endif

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
<script>
  // Print / Save as PDF: just the Getting Started guide.
  document.addEventListener('click', function (event) {
    if (!event.target.closest('[data-print-guide]')) { return; }
    var sheet = document.getElementById('getting-started');
    if (!sheet) { return; }
    var root = document.getElementById('guide-print-root');
    if (root) { root.remove(); }
    root = document.createElement('div');
    root.id = 'guide-print-root';
    root.className = 'ds';
    root.appendChild(sheet.cloneNode(true));
    document.body.appendChild(root);
    document.body.classList.add('print-guide');
    // "Save as PDF" names the file after the page title: give it the guide's full name.
    var pageTitle = document.title;
    document.title = 'Adwiseri - Getting Started';
    var done = function () {
      document.title = pageTitle;
      document.body.classList.remove('print-guide');
      root.remove();
      window.removeEventListener('afterprint', done);
    };
    window.addEventListener('afterprint', done);
    window.print();
  });
</script>
@endsection
