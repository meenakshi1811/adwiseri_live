/*
 * User/Advisor check-box list on the application assignment forms.
 * Delegated, so it also works for the list the admin form loads after a client is picked.
 */
(function () {
    function boxes(field) {
        return Array.prototype.slice.call(field.querySelectorAll('input[name="user_ids[]"]'));
    }

    function refresh(field) {
        var all = boxes(field);
        var ticked = all.filter(function (b) { return b.checked; }).length;
        var allBox = field.querySelector('[data-assign-all]');
        if (allBox) {
            allBox.checked = all.length > 0 && ticked === all.length;
            allBox.indeterminate = ticked > 0 && ticked < all.length;
        }
        var count = field.querySelector('[data-assign-count]');
        if (count) {
            count.textContent = ticked ? ticked + ' selected' : '';
        }
        if (ticked) {
            field.classList.remove('is-invalid');
        }
    }

    function init(root) {
        (root || document).querySelectorAll('[data-assign-users]').forEach(refresh);
    }

    document.addEventListener('change', function (event) {
        var field = event.target.closest && event.target.closest('[data-assign-users]');
        if (!field) {
            return;
        }
        if (event.target.matches('[data-assign-all]')) {
            boxes(field).forEach(function (b) { b.checked = event.target.checked; });
        }
        refresh(field);
    });

    document.addEventListener('submit', function (event) {
        var field = event.target.querySelector && event.target.querySelector('[data-assign-users]');
        if (!field || boxes(field).some(function (b) { return b.checked; })) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        field.classList.add('is-invalid');
        field.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }, true);

    window.initAssignmentUserChecklist = init;
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { init(); });
    } else {
        init();
    }
})();
