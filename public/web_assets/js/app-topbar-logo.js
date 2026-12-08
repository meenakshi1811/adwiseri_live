/*
 * App top bar: line the adwiseri logo up with the module menu (the sidebar box) below it, on desktop.
 * The logo's left edge sits on the menu's icon column (the round module icons), so the logo mark reads
 * as the head of that column. Centring the logo over the whole menu card made it look shifted right,
 * because the menu's content (icons + left-aligned labels) sits on the card's left side.
 * The sidebar's position depends on page margins and screen width, so it is measured rather than
 * guessed; on tablets and phones the sidebar stacks below the content and the logo keeps its CSS spot.
 */
(function () {
    'use strict';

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

        // Target: the left edge of the menu's icons; without icons, the menu box's content edge.
        var menu = side.querySelector('.dash-box') || side;
        var icon = firstVisible(menu, '.sidebar-menu-icon');
        var target;
        if (icon) {
            target = icon.getBoundingClientRect().left;
        } else {
            var cs = window.getComputedStyle(menu);
            target = menu.getBoundingClientRect().left + (parseFloat(cs.paddingLeft) || 0);
        }

        brand.style.marginLeft = '0px';
        var offset = target - brand.getBoundingClientRect().left;
        brand.style.marginLeft = Math.max(0, Math.round(offset)) + 'px';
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
