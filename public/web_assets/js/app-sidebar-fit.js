/*
 * Module menu (left panel) on desktop: every module, down to the last one (Support), must be
 * visible in the browser window at 100% zoom without scrolling. When the menu is taller than the
 * window, its items get shorter (down to 22px, with a smaller icon and text below 28px) until the
 * whole menu fits. On a tall screen nothing changes.
 *
 * - Dashboard: the dashboard fits the window, so the footer's height is kept free as well.
 * - Module pages: the menu has to fit the first screen; the panel still stretches to the height
 *   of the page beside it.
 * - Phones and tablets (below 992px) keep the normal menu.
 *
 * Fires "adwiseri:sidebar-fitted" on window afterwards (the dashboard sizes itself after the menu).
 */
(function (global) {
  'use strict';

  var MIN_ITEM = 22;
  var COMPACT_BELOW = 28;
  var GAP = 4;
  var BOTTOM_SPACE = 12;
  var timer = null;

  function visible(el) {
    return el.offsetParent !== null && el.getBoundingClientRect().height > 0;
  }

  function px(value) {
    return parseFloat(value) || 0;
  }

  function fit() {
    var box = document.querySelector('.dashboard-box .client-row > .column-dashbox > .dash-box');
    if (!box) {
      return;
    }
    box.classList.remove('is-fitted', 'is-compact');
    box.style.removeProperty('--menu-item-h');

    if (global.matchMedia('(max-width: 991.98px)').matches) {
      notify();
      return;
    }

    // Top-level modules only: items inside an open sub-menu (admin) keep their size and count as fixed space.
    var items = Array.prototype.filter.call(box.children, function (el) {
      return el.classList.contains('sidebar-menu-item') && visible(el);
    });
    if (!items.length) {
      notify();
      return;
    }

    var isDashboard = !!box.closest('.dashboard-equal-cols');
    var boxRect = box.getBoundingClientRect();
    var top = boxRect.top + (global.scrollY || global.pageYOffset || 0);

    // Space below the menu that must stay in view too: the panel's own bottom padding and border,
    // and on the dashboard the footer.
    var column = box.parentElement;
    var columnStyle = global.getComputedStyle(column);
    var boxStyle = global.getComputedStyle(box);
    var below = px(boxStyle.paddingBottom) + px(boxStyle.borderBottomWidth)
      + px(columnStyle.paddingBottom) + px(columnStyle.borderBottomWidth);
    if (isDashboard) {
      var footer = document.querySelector('.last-footer');
      below += footer ? footer.getBoundingClientRect().height : 0;
    }
    var available = global.innerHeight - top - below - BOTTOM_SPACE;

    // The menu's own height (on module pages the panel is stretched to the page, so measure the items).
    var last = items[items.length - 1];
    var natural = last.getBoundingClientRect().bottom - boxRect.top + px(global.getComputedStyle(last).marginBottom);
    if (natural <= available) {
      notify();
      return;
    }

    var itemsTotal = 0;
    items.forEach(function (item) {
      var cs = global.getComputedStyle(item);
      itemsTotal += item.offsetHeight + px(cs.marginTop) + px(cs.marginBottom);
    });
    var fixed = Math.max(0, natural - itemsTotal);
    var perItem = Math.floor((available - fixed) / items.length) - GAP;
    var current = Math.round(items[0].offsetHeight);
    var height = Math.max(MIN_ITEM, Math.min(current, perItem));

    box.style.setProperty('--menu-item-h', height + 'px');
    box.classList.add('is-fitted');
    if (height < COMPACT_BELOW) {
      box.classList.add('is-compact');
    }
    notify();
  }

  function notify() {
    try {
      global.dispatchEvent(new CustomEvent('adwiseri:sidebar-fitted'));
    } catch (e) {}
  }

  function schedule() {
    clearTimeout(timer);
    timer = setTimeout(fit, 120);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', fit);
  } else {
    fit();
  }
  global.addEventListener('load', fit);
  global.addEventListener('resize', schedule);

  global.AdwiseriSidebarFit = { fit: fit };
})(window);
