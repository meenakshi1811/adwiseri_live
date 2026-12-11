/*
 * App top bar: line the adwiseri logo up with the module menu below it, on desktop. The logo's left
 * edge starts at the horizontal centre of the menu's first icon (the Dashboard / Home icon).
 * Without a visible icon it falls back to the left edge of the menu panel: the inner .dash-box on
 * the Dashboard or the .column-dashbox column on module pages, whichever one is drawn.
 * The sidebar's position depends on page margins and screen width, so it is measured rather than
 * guessed; on tablets and phones the sidebar stacks below the content and the logo keeps its CSS spot.
 */
(function () {
    'use strict';

    // True when the element paints a box of its own (a background colour or a shadow).
    function isDrawn(el) {
        var cs = window.getComputedStyle(el);
        var bg = cs.backgroundColor;
        var hasBg = bg && bg !== 'transparent' && !/rgba\([^)]*,\s*0\)$/.test(bg);
        return hasBg || (cs.boxShadow && cs.boxShadow !== 'none');
    }

    function firstVisible(root, selector) {
        var list = root.querySelectorAll(selector);
        for (var i = 0; i < list.length; i++) {
            var r = list[i].getBoundingClientRect();
            if (r.width > 0 && r.height > 0) {
                return list[i];
            }
        }
        return null;
    }

    function align() {
        var bar = document.querySelector('.navbar.app-topbar');
        var brand = bar && bar.querySelector('.navbar-brand');
        if (!brand) {
            return;
        }

        var side = document.querySelector('.column-dashbox');
        var sideRect = side ? side.getBoundingClientRect() : null;
        var sidebarBeside = sideRect && sideRect.width > 0
            && window.innerWidth >= 992
            && sideRect.width < window.innerWidth * 0.5;

        if (!sidebarBeside) {
            brand.style.marginLeft = '';
            return;
        }

        // Target: the centre of the first menu icon (Dashboard / Home); else the menu panel's left edge.
        var target;
        var icon = firstVisible(side, '.sidebar-menu-icon');
        if (icon) {
            var ir = icon.getBoundingClientRect();
            target = ir.left + ir.width / 2;
        } else {
            var panel = side;
            if (!isDrawn(side)) {
                panel = side.querySelector('.dash-box') || side;
            }
            target = panel.getBoundingClientRect().left;
        }

        brand.style.marginLeft = '0px';
        var offset = target - brand.getBoundingClientRect().left;
        brand.style.marginLeft = Math.round(offset) + 'px';
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', align);
    } else {
        align();
    }
    window.addEventListener('load', align);
    window.addEventListener('resize', align);
    // The dashboard re-sizes its menu after load; a page scrollbar appearing later also moves the menu.
    window.addEventListener('adwiseri:sidebar-fitted', align);
    if (window.ResizeObserver) {
        new ResizeObserver(align).observe(document.documentElement);
    }
})();
