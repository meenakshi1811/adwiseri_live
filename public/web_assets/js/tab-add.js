/*
 * "+" buttons inside module tab titles (.tab-add): the quick "Add ..." action of that section.
 * A tab is itself clickable (it opens its section), so a click on its "+" must not also run the tab's
 * own onclick. The "+" keeps its own handlers (direct and delegated), only the tab's handler is skipped.
 * A "+" that is a <span role="button"> (inside a <button> tab) also works from the keyboard.
 */
(function () {
    function guardTab(tab) {
        if (!tab || tab.__adwiseriTabAddGuard) {
            return;
        }
        tab.__adwiseriTabAddGuard = true;
        var original = tab.onclick;
        if (typeof original === 'function') {
            tab.onclick = function (event) {
                if (event && event.target && event.target.closest && event.target.closest('.tab-add')) {
                    return undefined;
                }
                return original.call(this, event);
            };
        }
    }

    function init() {
        document.querySelectorAll('.tab-add').forEach(function (button) {
            guardTab(button.closest('.tab-anchor, .comm-nav-tab'));
        });
    }

    document.addEventListener('keydown', function (event) {
        var button = event.target && event.target.closest ? event.target.closest('span.tab-add[role="button"]') : null;
        if (button && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            event.stopPropagation();
            button.click();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
