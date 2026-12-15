{{--
    Email verification for subscribers who skipped it at sign-up:
    - any element with [data-email-verify] (the red "Verify" link on User Profile) starts it;
    - from day {{ \App\Services\EmailVerificationService::GRACE_DAYS }} after registration a reminder pops up, once a day, until verified.
--}}
@php
    $emailVerifyService = app(\App\Services\EmailVerificationService::class);
    $emailVerifyUser = auth()->user();
@endphp
@if ($emailVerifyService->needsVerification($emailVerifyUser))
<script>
(function () {
    var cfg = {
        sendUrl: @json(route('email_verification_send')),
        confirmUrl: @json(route('email_verification_confirm')),
        email: @json($emailVerifyUser->email),
        overdue: @json($emailVerifyService->isOverdue($emailVerifyUser)),
        reminderKey: 'adwiseri_email_verify_reminder_{{ $emailVerifyUser->id }}'
    };
    var brand = '#695EEE';

    function post(url, data) {
        var token = document.querySelector('meta[name="csrf-token"]');
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': token ? token.getAttribute('content') : ''
            },
            body: JSON.stringify(data || {})
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (body) {
                if (res.status === 429) {
                    body = { ok: false, message: 'Too many requests. Please wait a minute and try again.' };
                }
                body.httpOk = res.ok;
                return body;
            });
        });
    }

    function askForCode(message) {
        return Swal.fire({
            title: 'Enter verification code',
            text: message,
            input: 'text',
            inputPlaceholder: '6-digit code',
            inputAttributes: { maxlength: 6, inputmode: 'numeric', autocomplete: 'one-time-code', 'aria-label': 'Verification code' },
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: 'Verify',
            denyButtonText: 'Resend code',
            cancelButtonText: 'Later',
            confirmButtonColor: brand,
            denyButtonColor: '#6B7185',
            allowOutsideClick: false,
            showLoaderOnConfirm: true,
            preConfirm: function (code) {
                code = String(code || '').replace(/\s+/g, '');
                if (!/^\d{6}$/.test(code)) {
                    Swal.showValidationMessage('Please enter the 6-digit code from the email.');
                    return false;
                }
                return post(cfg.confirmUrl, { code: code }).then(function (body) {
                    if (!body.ok) {
                        Swal.showValidationMessage(body.message || 'That code could not be checked.');
                        return false;
                    }
                    return body;
                }).catch(function () {
                    Swal.showValidationMessage('Network problem. Please try again.');
                    return false;
                });
            }
        }).then(function (result) {
            if (result.isConfirmed) {
                // Verified: the "Verify" link goes at once (the page reload confirms it).
                document.querySelectorAll('[data-email-verify]').forEach(function (link) { link.remove(); });
                Swal.fire({ icon: 'success', title: 'Email verified', text: result.value.message, confirmButtonColor: brand })
                    .then(function () { window.location.reload(); });
            } else if (result.isDenied) {
                sendCode();
            }
        });
    }

    function sendCode() {
        Swal.fire({
            title: 'Sending code…',
            text: 'To ' + cfg.email,
            allowOutsideClick: false,
            didOpen: function () { Swal.showLoading(); }
        });
        post(cfg.sendUrl).then(function (body) {
            if (body.verified) {
                window.location.reload();
                return;
            }
            if (!body.ok) {
                if (body.retry) {
                    // Sending failed: offer an immediate resend instead of asking the user to come back later.
                    Swal.fire({
                        icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: 'Oops!',
                        text: body.message || 'We could not send the code.',
                        showCancelButton: true, confirmButtonText: 'Try Again', cancelButtonText: 'Close',
                        confirmButtonColor: brand
                    }).then(function (r) {
                        if (r.isConfirmed) {
                            sendCode();
                        }
                    });
                    return;
                }
                Swal.fire({ icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: 'Oops!', text: body.message || 'We could not send the code.', confirmButtonColor: brand });
                return;
            }
            askForCode(body.message);
        }).catch(function () {
            Swal.fire({ icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: 'Oops!', text: 'Network problem. Please try again.', confirmButtonColor: brand });
        });
    }

    window.adwiseriVerifyEmail = sendCode;

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest && event.target.closest('[data-email-verify]');
        if (!trigger) {
            return;
        }
        event.preventDefault();
        sendCode();
    });

    // Reminder from day 7: at most once a day, like the feedback prompt.
    if (cfg.overdue) {
        var today = new Date().toISOString().slice(0, 10);
        var shown = null;
        try { shown = localStorage.getItem(cfg.reminderKey); } catch (e) {}
        if (shown !== today) {
            // The feedback pop-up waits while this one is open.
            window.adwiseriEmailVerifyPromptOpen = true;
            var open = function () {
                try { localStorage.setItem(cfg.reminderKey, today); } catch (e) {}
                Swal.fire({
                    icon: 'info',
                    title: 'Please verify your email address',
                    html: 'We use <b>' + cfg.email.replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }) +
                        '</b> for important account updates, invoices and support replies, but it has not been verified yet.' +
                        '<br><br>It takes less than a minute: we email you a code and you enter it here.',
                    showCancelButton: true,
                    confirmButtonText: 'Verify now',
                    cancelButtonText: 'Remind me later',
                    confirmButtonColor: brand
                }).then(function (result) {
                    window.adwiseriEmailVerifyPromptOpen = false;
                    if (result.isConfirmed) {
                        sendCode();
                    }
                });
            };
            if (document.readyState === 'complete') {
                setTimeout(open, 600);
            } else {
                window.addEventListener('load', function () { setTimeout(open, 600); });
            }
        }
    }
})();
</script>
@endif
