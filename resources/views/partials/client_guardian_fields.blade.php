{{--
    Parent / Guardian details for a client under 18. Shown (and Parent / Guardian required) only while
    the form's Date of Birth makes the client a minor. Email and phone may be left blank when they are
    the same as the client's own above; the client's are saved then (App\Support\ClientGuardian).
    $guardianClient: the client being edited (optional); $guardianColClass: column class per field
    (default three across; 'col-12' stacks them in a narrow form).
--}}
@php
    $guardianClient = $guardianClient ?? null;
    $guardianColClass = $guardianColClass ?? 'col-md-4';
    $guardianIsMinor = \App\Support\ClientGuardian::isMinor(old('dob', $guardianClient->dob ?? null));
@endphp
<div class="row client-guardian-fields" data-guardian-fields @unless($guardianIsMinor) style="display:none;" @endunless>
    <div class="col-12">
        <p class="client-guardian-note mb-2"><i class="fa-solid fa-child me-1"></i>The client is under 18: please add their parent / guardian.</p>
    </div>
    <div class="{{ $guardianColClass }}">
        <div class="mb-3">
            <label for="guardian_name" class="form-label">Parent / Guardian<span class="text-danger required-mark">*</span></label>
            <input name="guardian_name" id="guardian_name" type="text" maxlength="255"
                class="form-control @error('guardian_name') is-invalid @enderror"
                value="{{ old('guardian_name', $guardianClient->guardian_name ?? '') }}" placeholder="Parent / Guardian Name"
                @if($guardianIsMinor) required @endif>
            @error('guardian_name')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
    </div>
    <div class="{{ $guardianColClass }}">
        <div class="mb-3">
            <label for="guardian_email" class="form-label">Email<span class="text-danger required-mark">*</span> <small class="text-muted">(enter if different from above)</small></label>
            <input name="guardian_email" id="guardian_email" type="email" maxlength="255"
                class="form-control @error('guardian_email') is-invalid @enderror"
                value="{{ old('guardian_email', $guardianClient->guardian_email ?? '') }}" placeholder="Same as client email if blank">
            @error('guardian_email')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
    </div>
    <div class="{{ $guardianColClass }}">
        <div class="mb-3">
            <label for="guardian_phone" class="form-label">Phone No<span class="text-danger required-mark">*</span> <small class="text-muted">(enter if different from above)</small></label>
            <input name="guardian_phone" id="guardian_phone" type="tel"
                class="form-control @error('guardian_phone') is-invalid @enderror"
                value="{{ old('guardian_phone', $guardianClient->guardian_phone ?? '') }}" placeholder="Same as client phone if blank">
            @error('guardian_phone')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
    </div>
</div>

@once
<style>
    .client-guardian-note { color: var(--adwiseri-primary, #695EEE); font-weight: 600; font-size: 0.9rem; }
</style>
<script>
    // Show the guardian fields while the form's Date of Birth is under 18 years ago.
    (function () {
        function isMinor(value) {
            if (!value) { return false; }
            var dob = new Date(value);
            if (isNaN(dob.getTime())) { return false; }
            var adult = new Date(dob.getFullYear() + 18, dob.getMonth(), dob.getDate());
            return adult > new Date();
        }
        function sync(form) {
            var box = form.querySelector('[data-guardian-fields]');
            var dob = form.querySelector('input[name="dob"]');
            if (!box || !dob) { return; }
            var minor = isMinor(dob.value);
            box.style.display = minor ? '' : 'none';
            var name = box.querySelector('input[name="guardian_name"]');
            if (name) { name.required = minor; }
        }
        function init() {
            document.querySelectorAll('[data-guardian-fields]').forEach(function (box) {
                var form = box.closest('form');
                if (!form) { return; }
                var dob = form.querySelector('input[name="dob"]');
                if (dob) {
                    dob.addEventListener('change', function () { sync(form); });
                    dob.addEventListener('input', function () { sync(form); });
                }
                sync(form);
            });
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    })();
</script>
@endonce
