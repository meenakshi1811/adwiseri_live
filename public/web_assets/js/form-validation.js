(function (window, document) {
    'use strict';

    // Matches what the server's "valid_email" rule accepts (EmailAddress::isValidRecipient): no spaces or
    // commas, no leading/trailing/double dots, and a domain with a proper ending such as ".com".
    var EMAIL_PATTERN = /^[A-Za-z0-9!#$%&'*+\/=?^_`{|}~-]+(?:\.[A-Za-z0-9!#$%&'*+\/=?^_`{|}~-]+)*@(?:[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?\.)+(?:[A-Za-z]{2,63}|xn--[A-Za-z0-9-]{1,59})$/;
    var EMAIL_FIELD_NAME = /(^|_)email$/;
    var EMAIL_MESSAGE = 'Please enter a valid email address, e.g. name@example.com.';
    var NAME_PATTERN = /^[A-Za-z\s'\-.]{3,}$/;
    var POSTCODE_PATTERN = /^[A-Za-z0-9\s\-]{3,10}$/;
    var PASSPORT_PATTERN = /^[A-Z0-9]{6,14}$/;

    // Real-address check (the server's "real_email" rule, via /check-email): no temporary or example
    // domains, no dummy names such as test@ or asdf@, no typos like gmial.com, and a domain that can
    // receive mail. Answers are kept per address so each one is asked about once.
    var realEmailResults = {};
    var realEmailPending = {};
    var allowRemoteCheck = false;

    function realEmailCheckApplies(input) {
        if (!window.AdwiseriEmailCheckUrl || !window.fetch || input.multiple) {
            return false;
        }
        // Login and password reset fields look up an existing account, so they are never refused here.
        if (input.getAttribute('data-email-check') === 'off') {
            return false;
        }
        var form = input.form;
        if (form && form.getAttribute('data-email-check') === 'off') {
            return false;
        }
        // Search and filter boxes (GET forms) don't save anything.
        return !form || (form.getAttribute('method') || 'get').toLowerCase() === 'post';
    }

    function requestRealEmailCheck(input, value) {
        var key = value.toLowerCase();
        if (realEmailResults[key] || realEmailPending[key]) {
            return;
        }
        realEmailPending[key] = true;

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var tokenInput = input.form ? input.form.querySelector('input[name="_token"]') : null;
        var token = tokenMeta ? tokenMeta.getAttribute('content') : (tokenInput ? tokenInput.value : '');

        window.fetch(window.AdwiseriEmailCheckUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token
            },
            body: JSON.stringify({ email: value })
        }).then(function (response) {
            return response.ok ? response.json() : null;
        }).then(function (result) {
            delete realEmailPending[key];
            // No answer (offline, too many checks): the server still checks the address on save.
            if (!result || typeof result.valid !== 'boolean') {
                return;
            }
            realEmailResults[key] = result;
            if ((input.value || '').trim().toLowerCase() === key) {
                validateInput(input);
            }
        }).catch(function () {
            delete realEmailPending[key];
        });
    }

    function clearFieldError(input) {
        input.classList.remove('form-validation-error');

        var group = input.closest('.mb-3, .col-md-6, .col-md-4, .col-md-8, .p-1, .form-group, .form-box');
        if (!group) {
            group = input.parentNode;
        }

        if (!group) {
            return;
        }

        var existing = group.querySelector('[data-form-validation-error="1"]');
        if (existing) {
            existing.remove();
        }
    }

    function showFieldError(input, message) {
        clearFieldError(input);
        input.classList.add('form-validation-error');

        var group = input.closest('.mb-3, .col-md-6, .col-md-4, .col-md-8, .p-1, .form-group, .form-box');
        if (!group) {
            group = input.parentNode;
        }

        if (!group) {
            return;
        }

        var error = document.createElement('div');
        error.className = 'form-validation-message';
        error.setAttribute('data-form-validation-error', '1');
        error.textContent = message;
        group.appendChild(error);
    }

    function isValidEmail(value) {
        value = String(value || '').trim();
        var at = value.lastIndexOf('@');

        return value.length <= 254 && at > 0 && at <= 64 && EMAIL_PATTERN.test(value);
    }

    function isEmailField(input) {
        return (input.type || '').toLowerCase() === 'email' || EMAIL_FIELD_NAME.test(input.name || '');
    }

    function isVisible(input) {
        return !!(input.offsetWidth || input.offsetHeight || input.getClientRects().length);
    }

    function validateInput(input) {
        if (!isVisible(input) || input.disabled || input.readOnly) {
            clearFieldError(input);
            return true;
        }

        var value = (input.value || '').trim();
        var name = input.name || '';
        var isRequired = input.required || input.hasAttribute('required');
        var type = (input.type || '').toLowerCase();

        clearFieldError(input);

        if (isRequired && !value && type !== 'checkbox' && type !== 'radio' && input.tagName !== 'SELECT') {
            showFieldError(input, 'This field is required.');
            return false;
        }

        if (isRequired && input.tagName === 'SELECT' && !value) {
            showFieldError(input, 'Please select a value.');
            return false;
        }

        if (!value) {
            return true;
        }

        if (isEmailField(input)) {
            // <input type="email" multiple> takes a comma-separated list; each address must be valid.
            var addresses = input.multiple ? value.split(',') : [value];
            var allValid = addresses.every(function (address) {
                return address.trim() === '' ? input.multiple : isValidEmail(address);
            });

            if (!allValid) {
                showFieldError(input, EMAIL_MESSAGE);
                return false;
            }

            if (realEmailCheckApplies(input)) {
                var realResult = realEmailResults[value.toLowerCase()];
                if (realResult && !realResult.valid) {
                    showFieldError(input, realResult.message || EMAIL_MESSAGE);
                    return false;
                }
                // Asked when the field is left or the form is sent, not on every key press.
                if (!realResult && allowRemoteCheck) {
                    requestRealEmailCheck(input, value);
                }
            }
        }

        if (name === 'name' || name === 'full_name') {
            if (!NAME_PATTERN.test(value)) {
                showFieldError(input, 'Name must be at least 3 characters and contain only letters.');
                return false;
            }
        }

        if (name === 'postcode' || name === 'pincode') {
            if (!POSTCODE_PATTERN.test(value)) {
                showFieldError(input, 'Please enter a valid postcode (3-10 letters/numbers).');
                return false;
            }
        }

        if (name === 'passport_no') {
            var passportValue = value.toUpperCase();
            input.value = passportValue;

            if (!PASSPORT_PATTERN.test(passportValue)) {
                showFieldError(input, 'Passport number must be 6-14 uppercase letters or numbers.');
                return false;
            }
        }

        if (input.classList.contains('datepicker') || input.classList.contains('date')) {
            var datePattern = /^\d{2}-\d{2}-\d{4}$/;
            if (!datePattern.test(value)) {
                showFieldError(input, 'Please enter a valid date in DD-MM-YYYY format.');
                return false;
            }
        }

        if (input.minLength > 0 && value.length < input.minLength) {
            showFieldError(input, 'Please enter at least ' + input.minLength + ' characters.');
            return false;
        }

        if (input.maxLength > 0 && value.length > input.maxLength) {
            showFieldError(input, 'Please enter no more than ' + input.maxLength + ' characters.');
            return false;
        }

        return true;
    }

    function validateForm(form) {
        var valid = true;
        var firstInvalid = null;

        form.querySelectorAll('input, select, textarea').forEach(function (input) {
            if (input.type === 'hidden' || input.type === 'submit' || input.type === 'button') {
                return;
            }

            if (!validateInput(input)) {
                valid = false;
                if (!firstInvalid) {
                    firstInvalid = input;
                }
            }
        });

        if (!valid && firstInvalid) {
            firstInvalid.focus();
        }

        return valid;
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (!form || form.tagName !== 'FORM' || form.dataset.skipValidation === '1') {
            return;
        }

        allowRemoteCheck = true;
        var formValid = validateForm(form);
        allowRemoteCheck = false;

        if (!formValid) {
            event.preventDefault();
            event.stopPropagation();
        }
    }, true);

    document.addEventListener('blur', function (event) {
        var input = event.target;

        if (!input || !input.matches || !input.matches('input, select, textarea')) {
            return;
        }

        // Opening the file picker blurs the input before a file is chosen, which flagged it as empty.
        // File inputs are checked on change and on submit instead.
        if ((input.type || '').toLowerCase() === 'file') {
            return;
        }

        allowRemoteCheck = true;
        validateInput(input);
        allowRemoteCheck = false;
    }, true);

    // Re-check a field that is showing an error once its value changes (a file picked, an option chosen),
    // so the message clears as soon as the field is fixed.
    document.addEventListener('change', function (event) {
        var input = event.target;

        if (!input || !input.classList || !input.classList.contains('form-validation-error')) {
            return;
        }

        validateInput(input);
    }, true);

    // While a field shows an error, re-check it as the user types so the message goes as soon as it's fixed.
    document.addEventListener('input', function (event) {
        var input = event.target;

        if (!input || !input.classList || !input.classList.contains('form-validation-error')) {
            return;
        }

        validateInput(input);
    }, true);

    window.AdwiseriFormValidation = {
        validate: validateForm,
        validateInput: validateInput,
        isValidEmail: isValidEmail
    };
})(window, document);
