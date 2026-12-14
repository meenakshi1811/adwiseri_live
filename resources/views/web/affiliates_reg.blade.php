@extends('web.layout.main')

@push('css')
<style>
    /* Affiliate registration: illustration on the left, the form on the right, the pair centred on the
       screen. The columns keep the 520 : 680 ratio of their full sizes, so on wide screens the form sits
       about 15% of the screen width to the right of centre. */
    .affiliate-reg-page { max-width: 1320px; }
    .affiliate-reg-layout { display: grid; grid-template-columns: minmax(0, 13fr) minmax(0, 17fr); gap: 56px; align-items: center; width: 100%; max-width: 1256px; margin: 0 auto; }
    .affiliate-reg-art { flex-direction: column; align-items: center; text-align: center; }
    .affiliate-reg-art h2 { font-family: var(--ds-font-head); font-weight: 800; font-size: clamp(26px, 2.4vw, 36px); line-height: 1.2; letter-spacing: -.03em; color: var(--ds-primary-700); margin: 0 0 18px; }
    .affiliate-reg-art > div { width: 100%; display: flex; justify-content: center; }
    .affiliate-reg-art svg { width: 100%; max-width: 520px; height: auto; display: block; }
    .affiliate-reg-card { width: 100%; max-width: 680px; justify-self: end; }
    /* Below desktop width the illustration sits above the form, smaller; it is hidden on phones. */
    @media (max-width: 991.98px) {
        .affiliate-reg-layout { grid-template-columns: minmax(0, 680px); justify-content: center; gap: 24px; }
        .affiliate-reg-art svg { max-width: 380px; }
        .affiliate-reg-card { justify-self: stretch; }
    }
</style>
@endpush

@section('main-section')
    @if (session()->has('password_changed'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Password Changed',
                text: 'You can now log in with your new password.'
            })
        </script>
    @endif
    {{-- Illustration and form side by side (like Request A Demo), centred vertically in the space under the menu. --}}
    <main>
    <div class="container form-page affiliate-reg-page">
        <div class="affiliate-reg-layout">
            <div class="d-none d-sm-flex affiliate-reg-art">
                <h2>Become Adwiseri Partner</h2>
                {{-- Drawn into the page (not loaded as a separate file), so no server setting for .svg files or a
                     cached copy can leave it out. --}}
                <div aria-hidden="true">{!! @file_get_contents(public_path('web_assets/images/affiliate-illustration.svg')) ?: '' !!}</div>
            </div>
            <div class="loginouter-box affiliate-reg-card">
                <form id="loginform" class="login-box" method="POST" action="{{ route('Affiliates.store') }}">
                    @csrf
                    <input type="hidden" name="local_time" class="localtime" />
                    <h3 class="mb-3 text-center">Affiliate - Registration</h3>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <input type="text" name="name" required
                                class="form-control @error('name') is-invalid @enderror" placeholder="Name"
                                value="{{ old('name') }}">
                            @error('name')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-2">
                            <input type="tel" name="phone" required
                                class="form-control @error('phone') is-invalid @enderror" placeholder="Phone"
                                value="{{ old('phone') }}">
                            @error('phone')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <input type="email" name="email" required
                                class="form-control @error('email') is-invalid @enderror" placeholder="Email"
                                value="{{ old('email') }}">
                            @error('email')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-2">
                            <input type="password" name="password" required
                                class="form-control @error('password') is-invalid @enderror" placeholder="Password"
                                value="{{ old('password') }}">
                            @error('password')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <select name="type" class="form-select">
                                <option value="" {{ old('type') == '' ? 'selected' : '' }}>Select Type</option>
                                <option value="Individual" {{ old('type') == 'Individual' ? 'selected' : '' }}>Individual
                                </option>
                                <option value="Agency" {{ old('type') == 'Agency' ? 'selected' : '' }}>Agency</option>
                                <option value="Corporate" {{ old('type') == 'Corporate' ? 'selected' : '' }}>Corporate
                                </option>
                            </select>
                            @error('type')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-2">
                            <select name="country" id="country" required class="form-select">
                                <option value="" {{ old('country') == '' ? 'selected' : '' }}>Country</option>
                                @include('partials.country_select_options_by_name', [
                                    'countries' => $countries,
                                    'phoneForPrefill' => old('phone'),
                                ])
                            </select>
                            @error('country')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12 mb-2">
                            <input type="text" name="city" required
                                class="form-control @error('city') is-invalid @enderror" placeholder="City/Town"
                                value="{{ old('city') }}">
                            @error('city')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-12 mb-2">
                            {!! NoCaptcha::renderJs() !!}
                            {!! NoCaptcha::display() !!}
                            {{-- @error('g-recaptcha-response') --}}
                                {{-- <span class="invalid-feedback d-block" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                        @enderror --}}
                            </div>
                        </div>

                        <div class="form-check mb-4">
                            <input class="form-check-input @error('terms') is-invalid @enderror" name="terms" type="checkbox"
                                data-error="Please check this box to proceed." id="flexCheckDefault">
                            {{-- <label class="form-check-label" for="flexCheckDefault">
                        I agree to the <a href="{{route('terms_use')}}" target="_blank">Terms and Conditions</a>
                        and <a href="{{ route('privacy_policy')}}" target="_blank">Privacy Policy</a>
                    </label> --}}
                            <p class=" register-box t small text-dark">
                                Yes, I understand and agree to the
                                <a href="{{ route('terms_use') }}" target="_blank">Adwiseri Terms of Service</a>,
                                including the <a href="{{ route('terms_use') }}" target="_blank">User Agreement</a> and
                                <a href="{{ route('privacy_policy') }}" target="_blank">Privacy Policy</a>.
                            </p>

                            @error('terms')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="row justify-content-center">
                            <div class="col-lg-6 d-flex justify-content-center mb-4">
                                <button type="submit" class="btn btn-sm btn-primary btn-fit btn-fit-sm-full">Submit</button>
                            </div>
                        </div>
                        {{-- <div class="row">
                            <div class="col-lg-6 offset-lg-6 d-flex justify-content-end">
                                <button type="submit" class="btn btn-sm btn-primary">Submit</button>
                            </div>
                        </div> --}}
                        {{-- <button type="submit" class="btn btn-primary form-control mt-2">Submit</button> --}}
                    </form>
                </div>
            </div>
        </div>
        </main>
        @if (session()->has('password_changed'))
            <script>
                Swal.fire({
                    icon: 'success',
                    title: 'Password Changed',
                    text: 'You can now log in with your new password.'
                })
            </script>
        @endif
        @if (session()->has('deactivated'))
            <script>
                Swal.fire({
                    icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' },
                    title: 'Account Deactivated',
                    text: 'Your account has been deactivated. Please contact your branch manager.'
                })
            </script>
        @endif
        @if (session()->has('g-recaptcha-response'))
            <script>
                Swal.fire({
                    icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' },
                    title: 'Oops!',
                    text: 'Please complete the reCAPTCHA to proceed.',
                });
            </script>
        @endif

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const checkbox = document.querySelector('#flexCheckDefault');
                const form = document.querySelector('#loginform');

                form.addEventListener('submit', function(event) {
                    console.log('Checkbox checked:', checkbox.checked); // Always log the checkbox state
                    const recaptchaResponse = grecaptcha.getResponse(); // Get the reCAPTCHA response
                    if (!checkbox.checked) {
                        event.preventDefault(); // Prevent form submission
                        checkbox.setCustomValidity(checkbox.getAttribute('data-error')); // Set error message
                        checkbox.reportValidity(); // Display the error message
                    } else if (!recaptchaResponse) {
                        event.preventDefault(); // Prevent form submission
                        Swal.fire({
                            icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' },
                            title: 'Oops!',
                            text: 'Please complete the reCAPTCHA to proceed.',
                        });
                        return false; // Stop form submission
                    } else {
                        checkbox.setCustomValidity(''); // Clear the error message
                        checkbox.reportValidity(); // Ensure no residual error message
                    }
                });

                // Reset custom validity whenever the checkbox is toggled
                checkbox.addEventListener('change', function() {
                    if (checkbox.checked) {
                        checkbox.setCustomValidity(''); // Clear error
                    }
                });
            });
        </script>
    @endsection
