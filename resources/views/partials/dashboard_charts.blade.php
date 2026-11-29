{{--
    Dashboard charts (subscriber and admin dashboards).
    $charts, $dashboardChartCount, $dashboardChartLayout:
      grid_4  - 2 x 2, sized by dashboard-charts.js to end level with the module menu
      grid_2  - one row of 2 (the controller passes only the first 2 charts)
      marquee - 2 visible at a time, sliding through all of them
--}}
@php
    $layout = $dashboardChartLayout ?? 'grid_4';
    $chartList = $charts ?? [];
@endphp
@if(count($chartList) > 0)
    @if($layout === 'marquee')
        <div class="dash-charts-row dash-layout-marquee" data-dash-marquee data-interval="5000">
            <div class="dash-marquee-viewport">
                <div class="dash-marquee-track">
                    @foreach($chartList as $chart)
                        <div class="dash-marquee-item">
                            @include('partials.dashboard_chart_panel', ['chart' => $chart])
                        </div>
                    @endforeach
                </div>
            </div>
            @if(count($chartList) > 2)
                <div class="dash-marquee-dots" role="tablist" aria-label="Charts">
                    @for($i = 0; $i < count($chartList) - 1; $i++)
                        <button type="button" class="dash-marquee-dot{{ $i === 0 ? ' active' : '' }}" data-index="{{ $i }}" aria-label="Show charts {{ $i + 1 }} and {{ $i + 2 }}"></button>
                    @endfor
                </div>
            @endif
        </div>
    @else
        <div class="row m-0 p-0 dash-charts-row dash-layout-{{ $layout }} dash-charts-row--count-{{ $layout === 'grid_2' ? 2 : (int) ($dashboardChartCount ?? count($chartList)) }}">
            @foreach($chartList as $chart)
                <div class="col-md-6">
                    @include('partials.dashboard_chart_panel', ['chart' => $chart])
                </div>
            @endforeach
        </div>
    @endif
@endif
