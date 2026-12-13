@extends('affiliate.layout.main')

@push('css')
<style>
    /* Affiliate Dashboard: headline totals in theme colours, then four charts of referred subscribers. */
    /* Six headline tiles in one row on desktop: icon + label on top, the value below, so large amounts fit. */
    .aff-dash-tiles { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
    .aff-dash-tile { border-radius: 12px; padding: 10px 12px; color: #fff; display: flex; flex-direction: column; gap: 6px; min-width: 0; }
    .aff-dash-tile .aff-dash-head { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .aff-dash-tile .aff-dash-icon { flex: 0 0 28px; width: 28px; height: 28px; border-radius: 50%; background: rgba(255, 255, 255, .2); display: grid; place-items: center; font-size: 13px; }
    .aff-dash-tile h4, .aff-dash-tile p { color: #fff !important; margin: 0; }
    .aff-dash-tile h4 { font-size: 20px; font-weight: 800; line-height: 1.15; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .aff-dash-tile p { font-size: 12.5px; font-weight: 700; opacity: .95; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .aff-dash-tile--churn { background: #695EEE; }
    .aff-dash-tile--subscribers { background: #4C3BB7; }
    .aff-dash-tile--referrals { background: #695EEE; }
    .aff-dash-tile--commission { background: #15803D; }
    .aff-dash-tile--wallet { background: #B45309; }
    .aff-dash-tile--leads { background: #0891B2; }
    .aff-dash-tile--conversion { background: #DB2777; }
    .aff-dash-tile--link { cursor: pointer; }
    .aff-dash-tile--link:hover, .aff-dash-tile--link:focus { filter: brightness(1.06); outline: none; }
    .aff-dash-charts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    /* Chart panels in the soft section colour (same as section panels elsewhere), so they stand out on the white page card. */
    .aff-dash-chart { background: var(--section-panel-bg, var(--ds-bg-soft, #F0F3FF)); border: 0; border-radius: 12px; padding: 12px 12px 4px; min-width: 0; }
    .aff-dash-chart h5 { margin: 0 0 4px; text-align: center; font-size: 14px !important; font-weight: 700; color: var(--ds-primary-700, #4C3BB7) !important; }
    .aff-dash-chart .aff-dash-canvas { width: 100%; height: 280px; }
    /* The chart library's credits link would otherwise pick up the purple link-button style. */
    .aff-dash-chart .anychart-credits { display: none !important; }
    /* Charts on the left, Recent Referrals panel on the right, as tall as the charts (its list scrolls if longer). */
    .aff-dash-body { display: grid; grid-template-columns: minmax(0, 1fr) 290px; gap: 12px; align-items: stretch; }
    .aff-recent { position: relative; min-height: 0; background: var(--section-panel-bg, var(--ds-bg-soft, #F0F3FF)); border-radius: 12px; }
    .aff-recent-inner { position: absolute; inset: 0; display: flex; flex-direction: column; padding: 12px 14px; }
    .aff-recent-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 6px; }
    .aff-recent-head h5 { margin: 0; font-size: 14px !important; font-weight: 700; color: var(--ds-primary-700, #4C3BB7) !important; }
    .aff-recent-all { font-size: 12.5px; font-weight: 600; color: var(--ds-primary, #695EEE); cursor: pointer; }
    .aff-recent-all:hover, .aff-recent-all:focus { text-decoration: underline; filter: none; outline: none; }
    .aff-recent-list { list-style: none; margin: 0; padding: 0; flex: 1 1 auto; min-height: 0; overflow-y: auto; }
    .aff-recent-list li { display: flex; flex-direction: column; gap: 1px; padding: 6px 10px; margin-bottom: 4px; background: #fff; border-radius: 8px; line-height: 1.25; }
    .aff-recent-list li:last-child { margin-bottom: 0; }
    .aff-recent-list strong { font-size: 13.5px; font-weight: 700; color: var(--ds-ink, #1F2240); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .aff-recent-list span { font-size: 12.5px; color: var(--ds-ink-2, #3F4463); }
    .aff-recent-empty { margin: 8px 0 0; font-size: 13px; color: var(--ds-ink-2, #3F4463); }
    @media (max-width: 1199.98px) {
        .aff-dash-body { grid-template-columns: 1fr; }
        .aff-recent-inner { position: static; }
    }
    @media (max-width: 1199.98px) { .aff-dash-tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 767.98px) { .aff-dash-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767.98px) { .aff-dash-charts { grid-template-columns: 1fr; } }
    @media (max-width: 479.98px) { .aff-dash-tiles { grid-template-columns: 1fr; } }
</style>
@endpush

@section('main-section')
    <div class="col-lg-10 column-client">
        <div class="client-dashboard">
            <div class="client-btn d-flex mb-3">
                <h3 class="text-primary text-center flex-grow-1 m-0">Dashboard</h3>
            </div>

            <div class="aff-dash-tiles">
                <div class="aff-dash-tile aff-dash-tile--subscribers">
                    <div class="aff-dash-head"><span class="aff-dash-icon"><i class="fa-solid fa-users"></i></span><p>{{ $totalSubscribers === 1 ? 'Subscriber' : 'Subscribers' }}</p></div>
                    <h4>{{ number_format($totalSubscribers) }}</h4>
                </div>
                {{-- Churn: of the subscribers referred, the share who have left (deactivated, or past the 30-day lapse term). --}}
                <div class="aff-dash-tile aff-dash-tile--churn" title="{{ $churn['churned'] }} of {{ $churn['total'] }} referred subscribers have left (deactivated, or not renewed within the 30-day lapse term)">
                    <div class="aff-dash-head"><span class="aff-dash-icon"><i class="fa-solid fa-person-walking-arrow-right"></i></span><p>Churn Ratio</p></div>
                    <h4>{{ $churn['ratio_label'] }}</h4>
                </div>
                {{-- Leads: still in the pipeline, and the share that subscribed (matched by email). --}}
                <div class="aff-dash-tile aff-dash-tile--leads aff-dash-tile--link" role="link" tabindex="0" data-href="{{ route('affiliate_leads') }}">
                    <div class="aff-dash-head"><span class="aff-dash-icon"><i class="fa-solid fa-filter"></i></span><p>Leads (Open)</p></div>
                    <h4>{{ number_format($leadStats['open']) }}</h4>
                </div>
                <div class="aff-dash-tile aff-dash-tile--conversion aff-dash-tile--link" role="link" tabindex="0" data-href="{{ route('affiliate_leads') }}">
                    <div class="aff-dash-head"><span class="aff-dash-icon"><i class="fa-solid fa-arrow-trend-up"></i></span><p>Conversion Ratio</p></div>
                    <h4>{{ $leadStats['ratio_label'] }}</h4>
                </div>
                <div class="aff-dash-tile aff-dash-tile--commission">
                    <div class="aff-dash-head"><span class="aff-dash-icon"><i class="fa-solid fa-coins"></i></span><p>Total Commission</p></div>
                    <h4>$ {{ number_format($totalCommission, 2) }}</h4>
                </div>
                <div class="aff-dash-tile aff-dash-tile--wallet">
                    <div class="aff-dash-head"><span class="aff-dash-icon"><i class="fa-solid fa-wallet"></i></span><p>Wallet Balance</p></div>
                    <h4>$ {{ number_format($wallet, 2) }}</h4>
                </div>
            </div>

            <div class="aff-dash-body">
                <div class="aff-dash-charts">
                    @foreach($charts as $chart)
                        <section class="aff-dash-chart" aria-label="{{ $chart['title'] }}">
                            <h5>{{ $chart['title'] }}</h5>
                            <div id="{{ $chart['id'] }}" class="aff-dash-canvas"></div>
                        </section>
                    @endforeach
                </div>

                {{-- Last 10 referrals: name, then plan · years · sign-up date. --}}
                <aside class="aff-recent" aria-label="Recent referrals">
                    <div class="aff-recent-inner">
                        <div class="aff-recent-head">
                            <h5>Recent Referrals</h5>
                            @if($recentReferrals->isNotEmpty())
                                <span class="aff-recent-all aff-dash-tile--link" role="link" tabindex="0" data-href="{{ route('subscribers_affiliate') }}">View all</span>
                            @endif
                        </div>
                        @if($recentReferrals->isEmpty())
                            <p class="aff-recent-empty">No referrals yet. Subscribers who sign up with your referral code will appear here.</p>
                        @else
                            <ol class="aff-recent-list">
                                @foreach($recentReferrals as $ref)
                                    <li>
                                        <strong>{{ $ref['name'] }}</strong>
                                        <span>{{ implode(' - ', array_filter([$ref['plan'], $ref['years'], $ref['date']])) }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </div>
@endsection

@push('other-scripts')
{{-- Line, area and bar charts (the layout loads only the pie module). --}}
<script src="https://cdn.anychart.com/releases/8.0.1/js/anychart-cartesian.min.js"></script>
<script>
    (function () {
        // The lead tiles open the Leads page.
        document.querySelectorAll('.aff-dash-tile--link').forEach(function (tile) {
            var go = function () { window.location.href = tile.getAttribute('data-href'); };
            tile.addEventListener('click', go);
            tile.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
        });
        var charts = @json($charts);
        var palette = ['#695EEE', '#4C3BB7', '#D946EF', '#15803D', '#B45309', '#0891B2', '#DB2777', '#65A30D', '#7C3AED', '#EA580C'];
        var drawn = [];

        /*
         * The whole dashboard fits the window on desktop, ending just above the copyright line: each
         * chart area gets an equal share of the height left, between 120px and 520px.
         */
        function fitChartsToMenu() {
            var areas = Array.prototype.slice.call(document.querySelectorAll('.aff-dash-canvas'));
            areas.forEach(function (a) { a.style.height = ''; });
            var grid = document.querySelector('.aff-dash-charts');
            if (!grid || !areas.length || window.matchMedia('(max-width: 991.98px)').matches) {
                return;
            }
            // Bottom of the space: just above the copyright line, which stays at the foot of the window.
            var footer = document.querySelector('.last-footer');
            var footerHeight = footer ? footer.getBoundingClientRect().height : 0;
            var menuBottom = window.innerHeight - footerHeight - 14;

            var rows = Math.ceil(areas.length / 2);
            // Where the charts start on the page (the first screen is what has to fit).
            var gridTop = grid.getBoundingClientRect().top + window.scrollY;
            var overhead = grid.getBoundingClientRect().height - areas.reduce(function (sum, a, i) {
                return i % 2 === 0 ? sum + a.getBoundingClientRect().height : sum;
            }, 0);
            var container = grid.closest('.client-dashboard');
            // Space under the charts row. When the Recent Referrals panel sits below the charts (narrower
            // screens), the charts still fill the first screen and the panel follows on scroll.
            var body = grid.closest('.aff-dash-body') || grid;
            var below = container ? (container.getBoundingClientRect().bottom - body.getBoundingClientRect().bottom) : 0;
            var each = Math.floor((menuBottom - gridTop - overhead - below) / rows);
            each = Math.max(120, Math.min(520, each));
            areas.forEach(function (a) { a.style.height = each + 'px'; });
        }

        // One chart per type: line, area, bar (horizontal, for long country names) and pie.
        function buildChart(type, rows, width) {
            var hasCartesian = typeof anychart.line === 'function' && typeof anychart.bar === 'function' && typeof anychart.area === 'function';
            if (type === 'pie' || !hasCartesian) {
                var pie = anychart.pie();
                if (!rows.length) {
                    pie.noData().label().enabled(true).text('No subscribers yet').fontSize(14);
                    return pie;
                }
                pie.data(rows);
                pie.labels().position('outside').format('{%Value}');
                pie.connectorStroke({ color: '#C3C9DC' });
                // About a line and a half of space between the pie and its colour key (as on every chart).
                pie.legend().enabled(true).position('bottom').itemsLayout('horizontal-expandable')
                    .padding([20, 0, 0, 0]);
                return pie;
            }

            var chart = type === 'line' ? anychart.line() : (type === 'area' ? anychart.area() : anychart.bar());
            if (!rows.length) {
                chart.noData().label().enabled(true).text('No subscribers yet').fontSize(14);
                return chart;
            }
            // Every category (plan, duration, country) has its own colour, as in the pie, and a colour
            // key names each one with its count. Line and area keep one brand-coloured line and colour
            // their points; the bar chart colours each bar.
            var series;
            if (type === 'line' || type === 'area') {
                var points = rows.map(function (r) {
                    return { x: r.x, value: r.value, marker: { enabled: true, type: 'circle', size: 6, fill: r.fill, stroke: { color: '#ffffff', thickness: 1.5 } } };
                });
                series = type === 'line' ? chart.line(points) : chart.area(points);
                if (type === 'area') {
                    series.fill(['#695EEE 0.35', '#695EEE 0.04'], -90);
                    series.stroke({ color: '#695EEE', thickness: 2 });
                } else {
                    series.stroke({ color: '#695EEE', thickness: 3 });
                }
                series.markers().enabled(true).type('circle').size(6).stroke('#ffffff');
            } else {
                series = chart.bar(rows);
                series.stroke(null);
            }
            series.name('Subscribers');
            series.labels().enabled(true).format('{%Value}').fontColor('#1B1E3C').fontSize(11);
            if (type !== 'bar') {
                // Counts sit just above their point, not on top of it.
                series.labels().anchor('center-bottom').offsetY(6);
            }
            series.tooltip().format('Subscribers: {%Value}');
            chart.yScale().minimum(0);
            // Whole-number steps (about five of them), so the count axis is never left with only "0".
            var maxValue = rows.reduce(function (m, r) { return Math.max(m, Number(r.value) || 0); }, 0);
            chart.yScale().ticks().interval(Math.max(1, Math.ceil(maxValue / 5)));
            // Counts are whole subscribers: hide any in-between (fractional) axis steps.
            chart.yAxis().labels().fontSize(11).fontColor('#5B6178').format(function () {
                return Math.round(this.value) === this.value ? this.value : '';
            });
            // Category names stay on the axis (for the bar chart that is the vertical axis: the countries).
            chart.xAxis().labels().enabled(true).fontSize(11).fontColor('#5B6178');
            if (type !== 'bar') {
                // In a narrow chart, crowded names go onto two staggered lines instead of being dropped.
                chart.xAxis().staggerMode(true);
            }
            chart.yGrid().enabled(true).stroke({ color: '#EEF0F6', dash: '3 3' });

            // Colour key on the right, one category per line: on a laptop the chart is short, and a key
            // under the plot would squeeze it flat. A long list pages inside the key.
            var legend = chart.legend();
            legend.enabled(true).position('right').align('center').itemsLayout('vertical')
                .fontSize(11).fontColor('#1B1E3C').iconSize(10).itemsSpacing(2).padding([0, 0, 0, 8])
                .maxWidth(type === 'bar' || (width && width < 520) ? '45%' : '35%');
            legend.items(rows.map(function (r) {
                return { text: r.x + ' (' + r.value + ')', iconType: 'square', iconFill: r.fill, iconStroke: 'none' };
            }));
            return chart;
        }

        function drawCharts() {
            fitChartsToMenu();
            if (typeof anychart === 'undefined') {
                return;
            }
            charts.forEach(function (def) {
                try {
                    var rows = Object.keys(def.data || {}).map(function (label, i) {
                        return { x: label, value: def.data[label], fill: palette[i % palette.length] };
                    });
                    var box = document.getElementById(def.id);
                    var chart = buildChart(def.type, rows, box ? box.clientWidth : 0);
                    chart.background().enabled(false); // the panel's colour shows through
                    chart.credits().enabled(false);
                    chart.container(def.id);
                    chart.draw();
                    drawn.push(chart);
                } catch (e) {
                    // One chart failing must not leave the others blank.
                    if (window.console) { console.warn('Affiliate chart ' + def.id + ' failed', e); }
                }
            });
        }

        var resizeTimer = null;
        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function () {
                fitChartsToMenu();
                drawn.forEach(function (chart) { try { chart.draw(); } catch (e) {} });
            }, 150);
        });

        if (typeof anychart !== 'undefined' && anychart.onDocumentReady) {
            anychart.onDocumentReady(drawCharts);
        } else {
            document.addEventListener('DOMContentLoaded', drawCharts);
        }
    })();
</script>
@endpush
