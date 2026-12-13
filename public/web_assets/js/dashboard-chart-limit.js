/*
 * Settings > Dashboard (subscriber and admin): "2 charts in one row" allows at most 2 charts.
 *
 * - With that layout, once any 2 Chart Positions have a module, the other positions are locked
 *   (greyed out) until one of the 2 is cleared, so any 2 of the 4 positions can be used.
 * - Switching to it with more than 2 charts chosen keeps the first 2 and clears the rest; switching
 *   back to another layout before saving puts the cleared charts back.
 * - The other layouts (4 charts, moving strip) use all 4 positions.
 *
 * Works with the page's own chart scripts (same ids: #dashChartLayout, #dashChartModule0..3, ...),
 * so it must be loaded after them. The server keeps only 2 charts for this layout as well.
 */
(function ($) {
    'use strict';

    var LIMITED_LAYOUT = 'grid_2';
    var LIMIT = 2;

    function $slots() {
        return $('#dashChartSlots .dash-chart-slot');
    }

    function slotIndex($slot) {
        return parseInt($slot.attr('data-slot-index'), 10);
    }

    function isUsed(i) {
        return !!$('#dashChartModule' + i).val();
    }

    function layoutLimit() {
        return $('#dashChartLayout').val() === LIMITED_LAYOUT ? LIMIT : $slots().length;
    }

    function ensureUi() {
        if (!document.getElementById('dashChartLimitStyle')) {
            $('<style id="dashChartLimitStyle">' +
                '.dash-chart-slot.dash-chart-slot--locked{opacity:.5;background:#f8fafc;}' +
                '.dash-chart-slot.dash-chart-slot--locked select{cursor:not-allowed;}' +
                '.dash-chart-slot-lock{font-weight:400;font-size:12px;color:#64748b;margin-left:.5rem;}' +
                '#dashChartLimitNote{margin:0 .5rem .5rem;font-size:13px;}' +
                '</style>').appendTo('head');
        }
        if (!document.getElementById('dashChartLimitNote')) {
            $('<div id="dashChartLimitNote" class="alert alert-info py-2 px-3 d-none" role="status"></div>')
                .insertBefore('#dashChartSlots');
        }
    }

    /* Lock the empty positions once the layout's limit is reached. */
    function enforce() {
        ensureUi();
        var limit = layoutLimit();
        var limited = limit < $slots().length;
        var used = 0;
        $slots().each(function () {
            if (isUsed(slotIndex($(this)))) used++;
        });
        var full = limited && used >= limit;

        $slots().each(function () {
            var $slot = $(this);
            var lock = full && !isUsed(slotIndex($slot));
            $slot.toggleClass('dash-chart-slot--locked', lock);
            $slot.find('select').prop('disabled', lock);
            var $title = $slot.find('.dash-chart-slot-title');
            $title.find('.dash-chart-slot-lock').remove();
            if (lock) {
                $title.append('<span class="dash-chart-slot-lock">(not available: 2 charts already chosen)</span>');
            }
        });

        $('#dashChartLimitNote')
            .toggleClass('d-none', !limited)
            .text('This layout shows 2 charts. Choose any 2 Chart Positions (' + used + ' of 2 chosen). ' +
                'To use a different position, first set one of the chosen positions to "None".');
        $('#dashHeroChartsMax').text(limit);
    }

    function stashAndClear(i) {
        var $slot = $('#dashChartSlots .dash-chart-slot[data-slot-index="' + i + '"]');
        $slot.data('dashStash', {
            module: $('#dashChartModule' + i).val(),
            filter: $('#dashChartFilter' + i).val(),
            duration: $('#dashChartDuration' + i).val(),
            chart_type: $('#dashChartType' + i).val()
        });
        $('#dashChartModule' + i).val('').trigger('change');
    }

    function restore(i) {
        var $slot = $('#dashChartSlots .dash-chart-slot[data-slot-index="' + i + '"]');
        var stash = $slot.data('dashStash');
        $slot.removeData('dashStash');
        if (!stash || isUsed(i)) return;
        $('#dashChartModule' + i).val(stash.module).trigger('change');
        $('#dashChartDuration' + i).val(stash.duration);
        $('#dashChartType' + i).val(stash.chart_type);
        var $filter = $('#dashChartFilter' + i);
        if ($filter.find('option[value="' + stash.filter + '"]').length) {
            $filter.val(stash.filter).trigger('change');
        }
    }

    /* Keep the first `limit` charts, clear (and remember) the others. */
    function trimToLimit() {
        var limit = layoutLimit();
        var kept = 0;
        $slots().each(function () {
            var i = slotIndex($(this));
            if (!isUsed(i)) return;
            kept++;
            if (kept > limit) stashAndClear(i);
        });
    }

    $(function () {
        if (!document.getElementById('dashChartLayout')) return;

        $(document).on('change', '#dashChartLayout', function () {
            // Unlock first so the cleared/restored selects can change.
            $slots().find('select').prop('disabled', false);
            if ($(this).val() === LIMITED_LAYOUT) {
                trimToLimit();
            } else {
                $slots().each(function () { restore(slotIndex($(this))); });
            }
            enforce();
        });

        $(document).on('change', '.dash-chart-module', function () {
            enforce();
        });

        // Saving or resetting reloads the positions from the server's answer.
        $(document).ajaxComplete(function () {
            setTimeout(function () {
                $slots().find('select').prop('disabled', false);
                if (layoutLimit() < $slots().length) trimToLimit();
                enforce();
            }, 0);
        });

        if (layoutLimit() < $slots().length) trimToLimit();
        enforce();
    });
})(jQuery);
