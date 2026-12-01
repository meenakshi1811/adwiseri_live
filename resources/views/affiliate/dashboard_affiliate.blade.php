@extends('affiliate.layout.main')

@push('css')
<style>
    /* Affiliate Dashboard: headline totals in theme colours, then four charts of referred subscribers. */
    .aff-dash-tiles { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .aff-dash-tile { border-radius: 12px; padding: 16px; color: #fff; display: flex; align-items: center; gap: 14px; min-width: 0; }
    .aff-dash-tile .aff-dash-icon { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 50%; background: rgba(255, 255, 255, .2); display: grid; place-items: center; font-size: 18px; }
    .aff-dash-tile h4, .aff-dash-tile p { color: #fff !important; margin: 0; }
    .aff-dash-tile h4 { font-size: 24px; font-weight: 800; line-height: 1.1; }
    .aff-dash-tile p { font-size: 13px; font-weight: 700; opacity: .92; }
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
    .aff-dash-chart { background: var(--section-panel-bg, var(--ds-bg-soft, #F5F6FA)); border: 0; border-radius: 12px; padding: 12px 12px 4px; min-width: 0; }
    .aff-dash-chart h5 { margin: 0 0 4px; text-align: center; font-size: 14px !important; font-weight: 700; color: var(--ds-primary-700, #4C3BB7) !important; }
    .aff-dash-chart .aff-dash-canvas { width: 100%; height: 280px; }
    /* The chart library's credits link would otherwise pick up the purple link-button style. */
    .aff-dash-chart .anychart-credits { display: none !important; }
    @media (max-width: 1199.98px) { .aff-dash-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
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
                    <span class="aff-dash-icon"><i class="fa-solid fa-users"></i></span>
                    <div><h4>{{ number_format($totalSubscribers) }}</h4><p>{{ $totalSubscribers === 1 ? 'Subscriber' : 'Subscribers' }}</p></div>
                </div>
                <div class="aff-dash-tile aff-dash-tile--referrals">
                    <span class="aff-dash-icon"><i class="fa-solid fa-handshake"></i></span>
                    <div><h4>{{ number_format($totalReferrals) }}</h4><p>{{ $totalReferrals === 1 ? 'Referral' : 'Referrals' }}</p></div>
                </div>
                {{-- Leads: still in the pipeline, and the share that subscribed (matched by email). --}}
                <div class="aff-dash-tile aff-dash-tile--leads aff-dash-tile--link" role="link" tabindex="0" data-href="{{ route('affiliate_leads') }}">
                    <span class="aff-dash-icon"><i class="fa-solid fa-filter"></i></span>
                    <div><h4>{{ number_format($leadStats['open']) }}</h4><p>Leads (Open)</p></div>
                </div>
                <div class="aff-dash-tile aff-dash-tile--conversion aff-dash-tile--link" role="link" tabindex="0" data-href="{{ route('affiliate_leads') }}">
                    <span class="aff-dash-icon"><i class="fa-solid fa-arrow-trend-up"></i></span>
                    <div><h4>{{ $leadStats['ratio_label'] }}</h4><p>Conversion Ratio</p></div>
                </div>
                <div class="aff-dash-tile aff-dash-tile--commission">
                    <span class="aff-dash-icon"><i class="fa-solid fa-coins"></i></span>
                    <div><h4>$ {{ number_format($totalCommission, 2) }}</h4><p>Total Commission</p></div>
                </div>
                <div class="aff-dash-tile aff-dash-tile--wallet">
                    <span class="aff-dash-icon"><i class="fa-solid fa-wallet"></i></span>
                    <div><h4>$ {{ number_format($wallet, 2) }}</h4><p>Wallet Balance</p></div>
                </div>
            </div>

            <div class="aff-dash-charts">
                @foreach($charts as $chart)
                    <section class="aff-dash-chart" aria-label="{{ $chart['title'] }}">
                        <h5>{{ $chart['title'] }}</h5>
                        <div id="{{ $chart['id'] }}" class="aff-dash-canvas"></div>
                    </section>
                @endforeach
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
         * Charts end level with the module menu on desktop: each chart area gets an equal share of the
         * height left beside the menu, between 190px (still readable) and 320px.
         */
        function fitChartsToMenu() {
            var areas = Array.prototype.slice.call(document.querySelectorAll('.aff-dash-canvas'));
            areas.forEach(function (a) { a.style.height = ''; });
            var menu = document.querySelector('.column-dashbox');
            var grid = document.querySelector('.aff-dash-charts');
            if (!menu || !grid || !areas.length || window.matchMedia('(max-width: 991.98px)').matches) {
                return;
            }
            var prev = menu.style.alignSelf;
            menu.style.alignSelf = 'flex-start';
            var menuBottom = menu.getBoundingClientRect().bottom;
            menu.style.alignSelf = prev;

            var rows = Math.ceil(areas.length / 2);
            var gridTop = grid.getBoundingClientRect().top;
            var overhead = grid.getBoundingClientRect().height - areas.reduce(function (sum, a, i) {
                return i % 2 === 0 ? sum + a.getBoundingClientRect().height : sum;
            }, 0);
            var container = grid.closest('.client-dashboard');
            var below = container ? (container.getBoundingClientRect().bottom - grid.getBoundingClientRect().bottom) : 0;
            var each = Math.floor((menuBottom - gridTop - overhead - below) / rows);
            each = Math.max(190, Math.min(320, each));
            areas.forEach(function (a) { a.style.height = each + 'px'; });
        }

        // One chart per type: line, area, bar (horizontal, for long country names) and pie.
        function buildChart(type, rows) {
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
                pie.legend().enabled(true).position('bottom').itemsLayout('horizontal-expandable');
                return pie;
            }

            var chart = type === 'line' ? anychart.line() : (type === 'area' ? anychart.area() : anychart.bar());
            if (!rows.length) {
                chart.noData().label().enabled(true).text('No subscribers yet').fontSize(14);
                return chart;
            }
            var series;
            var points = rows.map(function (r) { return { x: r.x, value: r.value }; });
            if (type === 'line') {
                series = chart.line(points);
                series.stroke({ color: '#695EEE', thickness: 3 });
                series.markers().enabled(true).type('circle').size(5).fill('#695EEE').stroke('#ffffff');
            } else if (type === 'area') {
                series = chart.area(points);
                series.fill(['#695EEE 0.45', '#695EEE 0.05'], -90);
                series.stroke({ color: '#695EEE', thickness: 2 });
                series.markers().enabled(true).type('circle').size(4).fill('#695EEE').stroke('#ffffff');
            } else {
                series = chart.bar(rows);
                series.stroke(null);
            }
            series.name('Subscribers');
            series.labels().enabled(true).format('{%Value}').fontColor('#1B1E3C').fontSize(11);
            series.tooltip().format('Subscribers: {%Value}');
            chart.yScale().minimum(0);
            // Counts are whole subscribers: hide any in-between (fractional) axis steps.
            chart.yAxis().labels().fontSize(11).fontColor('#5B6178').format(function () {
                return Math.round(this.value) === this.value ? this.value : '';
            });
            chart.xAxis().labels().fontSize(11).fontColor('#5B6178');
            chart.yGrid().enabled(true).stroke({ color: '#EEF0F6', dash: '3 3' });
            chart.legend().enabled(false);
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
                    var chart = buildChart(def.type, rows);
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
