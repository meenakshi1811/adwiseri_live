/*
 * Analytics: View / Download / Share Chart buttons.
 *
 * - While a chart is on screen (the Download button is shown), View Chart is hidden, so only
 *   Download and Share show, centred.
 * - Changing any selection (module, filter, duration, chart type, user type, subscriber ...) means
 *   the chart on screen no longer matches: Download / Share are hidden and View Chart comes back.
 *
 * The pages show and hide #downloadPdf from many places; this script only follows it.
 */
(function ($) {
  'use strict';

  if (!$) {
    return;
  }

  $(function () {
    var $view = $('#viewChartBtn');
    var download = document.getElementById('downloadPdf');
    if (!$view.length || !download) {
      return;
    }

    function chartShown() {
      return $(download).css('display') !== 'none' && !download.disabled;
    }

    function sync() {
      $view.toggle(!chartShown());
    }

    if (window.MutationObserver) {
      new MutationObserver(sync).observe(download, { attributes: true, attributeFilter: ['style', 'disabled'] });
    }
    sync();

    function selectionChanged() {
      if ($(download).css('display') === 'none') {
        return;
      }
      $(download).hide();
      if (window.ReportShare && typeof window.ReportShare.syncChartShareButton === 'function') {
        window.ReportShare.syncChartShareButton();
      } else {
        $('#shareReportPdf').hide();
      }
    }

    // "No data" for the chosen selection: nothing to download or share, so View Chart comes back.
    if (window.AdwiseriAlert && typeof window.AdwiseriAlert.noData === 'function') {
      var noData = window.AdwiseriAlert.noData;
      window.AdwiseriAlert.noData = function () {
        selectionChanged();
        return noData.apply(this, arguments);
      };
    }

    $(document).on('change', '.adw-filter-bar select, .adw-filter-bar input', selectionChanged);
    $(document).on('apply.daterangepicker', '#custom_date_picker', selectionChanged);
  });
})(window.jQuery);
