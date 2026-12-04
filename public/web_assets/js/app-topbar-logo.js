/*
 * App top bar: centre the adwiseri logo (brand name + mark) over the module menu (the sidebar box)
 * below it, on desktop, so the two read as one column. The sidebar's position depends
 * on page margins and screen width, so it is measured rather than guessed; on tablets and phones the
 * sidebar stacks below the content and the logo keeps its CSS spot.
 */
(function () {
    'use strict';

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

        // Centre over the visible menu box (.dash-box), which sits inside the column's gutter padding.
        var menu = side.querySelector('.dash-box') || side;
        var menuRect = menu.getBoundingClientRect();

        brand.style.marginLeft = '0px';
        var brandRect = brand.getBoundingClientRect();
        var offset = (menuRect.left + menuRect.width / 2) - (brandRect.left + brandRect.width / 2);
        brand.style.marginLeft = Math.max(0, Math.round(offset)) + 'px';
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', align);
    } else {
        align();
    }
    // The logo image's width is known only once it has loaded.
    window.addEventListener('load', align);
    window.addEventListener('resize', align);
})();
