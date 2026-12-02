/*
 * Module menu on the DASHBOARD only: the dashboard fits the browser window, so when the menu is
 * taller than the window its items get shorter (never below a comfortable 30px) and the whole
 * menu fits without scrolling. On a tall screen nothing changes. Module pages keep the normal
 * menu, which stretches to the height of the page beside it. Phones and tablets (below 992px)
 * keep the normal menu.
 *
 * Fires "adwiseri:sidebar-fitted" on window afterwards (the dashboard sizes itself after the menu).
 */
(function (global) {
  'use strict';

  var MIN_ITEM = 30;
  var GAP = 4;
  var BOTTOM_SPACE = 16;
  var timer = null;

  function visible(el) {
    return el.offsetParent !== null && el.getBoundingClientRect().height > 0;
  }

  function fit() {
    var box = document.querySelector('.dashboard-box .client-row.dashboard-equal-cols > .column-dashbox .dash-box');
    if (!box) {
      return;
    }
    box.classList.remove('is-fitted');
    box.style.removeProperty('--menu-item-h');

    if (global.matchMedia('(max-width: 991.98px)').matches) {
      notify();
      return;
    }

    var items = Array.prototype.filter.call(box.querySelectorAll('.sidebar-menu-item'), visible);
    if (!items.length) {
      notify();
      return;
    }

    var top = box.getBoundingClientRect().top + (global.scrollY || global.pageYOffset || 0);
    var footer = document.querySelector('.last-footer');
    var footerSpace = footer ? footer.getBoundingClientRect().height : 0;
    var available = global.innerHeight - top - footerSpace - BOTTOM_SPACE;
    var natural = box.scrollHeight;
    if (natural <= available) {
      notify();
      return;
    }

    var itemsTotal = 0;
    items.forEach(function (item) {
      var cs = global.getComputedStyle(item);
      itemsTotal += item.offsetHeight + (parseFloat(cs.marginTop) || 0) + (parseFloat(cs.marginBottom) || 0);
    });
    var fixed = natural - itemsTotal;
    var perItem = Math.floor((available - fixed) / items.length) - GAP;
    var current = Math.round(items[0].offsetHeight);
    var height = Math.max(MIN_ITEM, Math.min(current, perItem));

    box.style.setProperty('--menu-item-h', height + 'px');
    box.classList.add('is-fitted');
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
