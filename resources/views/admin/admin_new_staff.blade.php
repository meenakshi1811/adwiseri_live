@extends('admin.layout.main')

@section('main-section')

        <div class="col-lg-10 column-client">
            @php
                $isEdit = isset($staffUser);
            @endphp
            <h3 class="text-primary entry-form-title">{{ $isEdit ? 'Update ADMIN User (Staff)' : 'Add ADMIN User (Staff)' }}</h3>
            <div class="col">
                <form id="registration_form" class="register-box login-box entry-form" method="POST" action="{{ $isEdit ? route('admin_update_staff') : route('admin_new_staff') }}" autocomplete="off">
                    @csrf
                    @if($isEdit)
                        <input type="hidden" name="id" value="{{ $staffUser->id }}">
                    @endif
                    <input type="hidden" name="local_time" class="localtime" />
                    <div class="row">
                        <div class="col-md-4 p-1">
                            <label>Name<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <input name="name" minlength="3" maxlength="100" required type="text" class="form-control @error('name') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" value="{{ old('name', $staffUser->name ?? '') }}" placeholder="Name" autocomplete="name">
                            @error('name')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Phone<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <input name="phone" type="tel" class="form-control @error('phone') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" value="{{ old('phone', isset($staffUser) ? \App\Support\PhoneNumber::displayE164($staffUser->phone) : '') }}" required placeholder="Phone Number" autocomplete="phone">
                            @error('phone')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Email<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <input name="email" minlength="3" maxlength="100" type="email" class="form-control @error('email') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" value="{{ old('email', $staffUser->email ?? '') }}" required placeholder="Email ID" autocomplete="email">
                            @error('email')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Date of Birth<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <input name="dob" type="date" max="{{ date('Y-m-d') }}" class="form-control date @error('dob') is-invalid @enderror" id="exampleInputdob1" aria-describedby="dobHelp" value="{{ old('dob', $staffUser->dob ?? '') }}" required placeholder="Date of Birth" autocomplete="dob">
                            @error('dob')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Designation/Role<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <select name="designation" class="form-control form-select @error('designation') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" required autocomplete="designation">
                                <option value="">Select Designation/Role</option>
                                @php $designationValue = old('designation', $staffUser->designation ?? ''); @endphp
                                <option {{($designationValue == "Branch Manager") ? 'selected':''}} value="Branch Manager">Branch Manager</option>
                                <option {{($designationValue == "Consultant/Advisor") ? 'selected':''}} value="Consultant/Advisor">Consultant/Advisor</option>
                                <option {{($designationValue == "Administrator") ? 'selected':''}} value="Administrator">Administrator</option>
                                <option {{($designationValue == "HR Executive") ? 'selected':''}} value="HR Executive">HR Executive</option>
                                <option {{($designationValue == "Sales Team Member") ? 'selected':''}} value="Sales Team Member">Sales Team Member</option>
                                <option {{($designationValue == "Accounts Team Member") ? 'selected':''}} value="Accounts Team Member">Accounts Team Member</option>
                                <option {{($designationValue == "Support Team Member") ? 'selected':''}} value="Support Team Member">Support Team Member</option>
                                <option {{($designationValue == "Other") ? 'selected':''}} value="Other">Other</option>
                            </select>
                            @error('designation')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Country<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <select name="country" id="country" class="form-control form-select @error('country') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" required>
                                <option value="">Select Country</option>
                                @include('partials.country_select_options', [
                                    'countries' => $countries,
                                    'phoneForPrefill' => old('phone'),
                                    'savedCountry' => $staffUser->country ?? null,
                                    'savedIsCountryName' => true,
                                ])
                            </select>
                            @error('country')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>State/County<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <select name="state" id="state" class="form-control form-select @error('state') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" required>
                                <option value="">Select State/County</option>
                                @if(isset($states) && count($states))
                                    @foreach($states as $state)
                                        <option value="{{ $state->state_name }}" @selected(old('state', $staffUser->state ?? '') == $state->state_name)>{{ $state->state_name }}</option>
                                    @endforeach
                                @elseif(old('state'))
                                    <option value="{{ old('state') }}" selected>{{ old('state') }}</option>
                                @endif
                            </select>
                            @error('state')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>City/Town<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <input name="city" type="city" minlength="3" maxlength="100" class="form-control @error('city') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" value="{{ old('city', $staffUser->city ?? '') }}" required placeholder="City" autocomplete="city">
                            @error('city')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Postcode<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <input name="pincode" minlength="3" maxlength="10" style="text-transform:uppercase" type="text" class="form-control @error('pincode') is-invalid @enderror" id="pincode"  value="{{ old('pincode', $staffUser->pincode ?? '') }}" required placeholder="Postcode" autocomplete="postcode">
                            @error('pincode')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Timezone<span class="text-danger" style="font-size: 18px;">*</span></label>
                        </div>
                        <div class="col-md-8 p-1">
                            <select name="timezone" id="timezone" class="form-control form-select @error('timezone') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" required>
                                <option value="">Select Timezone</option>
                                @foreach($tzlist as $zone)
                                <option @selected($zone == old('timezone', $staffUser->timezone ?? '')) value="{{ $zone }}">{{ $zone }}</option>
                                @endforeach
                            </select>
                            @error('timezone')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        <div class="col-md-4 p-1">
                            <label>Password@if(!$isEdit)<span class="text-danger" style="font-size: 18px;">*</span>@endif</label>
                        </div>
                        <div class="col-md-8 p-1">
                            <input id="password" name="password" value="{{ old('password') }}" type="text" onfocus="this.type ='password'" class="form-control @error('password') is-invalid @enderror" aria-describedby="emailHelp" @if(!$isEdit) required @endif placeholder="{{ $isEdit ? 'Leave blank to keep current password' : 'Password' }}" autocomplete="new-password">
                            @error('password')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>

                        <div class="col text-center p-1 adwiseri-form-actions">
                            <button type="submit" class="form-control btn btn-primary" style="width: fit-content;">Submit</button>
                        </div>
                    </div>
                </form>
            </div>

        </div>

    </div>

  </div>
  @if(session()->has('success'))
  <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Staff member added successfully.'
    })
  </script>

@endif

@endsection()
  @push('scripts')
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js">
</script>
<script>
    $(document).ready(() => {
        $('#registration_form').on('submit', function(e) {
                // Prevent form submission until validation is complete
                e.preventDefault();

                // Get the date of birth value
                const dob = $('input[name="dob"]').val();
                if (!dob) {
                    AdwiseriAlert.oops('Please select your date of birth.');
                    return; // Exit if DOB is not provided
                }

                // Calculate age
                const dobDate = new Date(dob);
                const today = new Date();
                let age = today.getFullYear() - dobDate.getFullYear();
                const monthDiff = today.getMonth() - dobDate.getMonth();

                // Adjust age if the current month is before the birth month or if it's the same month and the day hasn't passed yet
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dobDate.getDate())) {
                    age--;
                }

                // Check if the user is at least 18 years old
                if (age < 18) {
                    Swal.fire({
                        icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, // Warning icon
                        title: 'Oops!',
                        text: 'This staff member appears to be under 18. Do you want to proceed?',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, proceed',
                        cancelButtonText: 'No, cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // User clicked "Yes, proceed"
                            console.log('Proceeding...');
                            $('#registration_form')[0].submit(); // Submit the form programmatically
                        } else {
                            // User clicked "No, cancel"
                            console.log('Cancelled.');
                            return; // Do nothing, form stays on the page
                        }
                    });
                } else {
                    // If the user is 18 or older, allow the form submission
                    $('#registration_form')[0].submit();
                }
            });
        $("#country").change(function(){
            var country = $(this).val();
            // console.log(counrty);
            $.ajax({
                url: "{{route('get_states')}}",
                method: 'POST',
                data: {
                    "_token": "{{ csrf_token() }}",
                    country: country,
                },
                cache:false,
                success: function(data){
                    // console.log(data);
                    $("#state").html(data);
                }
            });
            $.ajax({
                url: "{{route('get_timezone')}}",
                method: 'POST',
                data: {
                    "_token": "{{ csrf_token() }}",
                    country: country,
                },
                cache:false,
                success: function(data){
                    // console.log("zones = "+data);
                    $("#timezone").html(data);
                }
            });
        });
    });
</script>
@endpush

