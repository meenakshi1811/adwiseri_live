{{--
    Top of the Dashboard's centre section: the "Dashboard" title on the left and a "Customize" button
    on the right that opens the Dashboard settings (headers, charts, layout).
    Takes $customizeUrl: the settings link, or null to hide the button (no access to those settings).
--}}
<div class="dash-page-head">
  <h3 class="dash-page-title">Dashboard</h3>
  @if(!empty($customizeUrl))
    <a class="dash-customize-btn" href="{{ $customizeUrl }}" title="Choose the headers and charts shown on your Dashboard">
      <i class="fa-solid fa-sliders" aria-hidden="true"></i> Customize
    </a>
  @endif
</div>
