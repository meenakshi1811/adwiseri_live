<div class="dash-chart-panel">
    <h5 class="dash-chart-title text-primary text-center fw-bold {{ in_array($chart['type'], ['pie', 'doughnut', 'gauge'], true) ? 'dash-chart-title-radial' : '' }}">{{ $chart['title'] }}</h5>
    <div class="dash-chart-canvas">
        @if($chart['empty'])
            <div class="d-flex align-items-center justify-content-center h-100 text-muted" style="font-size:12px;">
                Not enough data
            </div>
        @else
            <canvas id="{{ $chart['id'] }}"></canvas>
        @endif
    </div>
</div>
