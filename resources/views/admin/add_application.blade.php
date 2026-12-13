@extends('admin.layout.main')

@section('main-section')

        <div class="col-lg-10 column-client">
            @if(isset($application))
            <div class="client-dashboard">
                <div class="client-btn d-flex mb-2 ">
                    <form class="form-inline d-flex justify-content-between w-100">
                        <h3 class="text-primary entry-form-title">Update Application</h3>
                    </form>
                </div>
                <div class="col">
                    <form id="registration_form" class="register-box login-box entry-form" method="POST" action="{{ route('register_new_application') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ $application->id }}" />
                        <div class="row">
                            <div class="col-md-4 p-1">
                                <label>Client (ID)<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <input type="text" name="client" id="client" required readonly value="{{ ($application->client->name ?? 'N/A') . ' (' . $application->client_id . ')' }}" class="form-control @error('client') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp">
                                <input type="hidden" name="client_id" value="{{ $application->client_id }}">
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Application (ID)<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <input type="text" readonly value="{{ $application->application_name }} ({{ $application->id }})" class="form-control">
                                <input type="hidden" name="job_role" value="{{ $application->application_name }}">
                                @error('job_role')
                                    <span class="invalid-feedback" role="alert">
                                        {{ $message }}
                                    </span>
                                @enderror
                            </div>
                            @include('web.partials.application_visa_detail_fields', ['application' => $application])
                            <div class="col-md-4 p-1">
                                <label>Visa Country<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                            @php
                                $selectedVisaCountry = old('visa_country')
                                    ?: ($application->visa_country ?: ($application->client->visa_country ?? $application->application_country));
                                if (is_numeric($selectedVisaCountry)) {
                                    $selectedVisaCountry = optional($countries->firstWhere('id', (int) $selectedVisaCountry))->country_name;
                                }
                            @endphp
                            <select name="visa_country" id="visa_country" class="form-control form-select @error('visa_country') is-invalid @enderror" style="background-color: #fff; color:#000 !important;" aria-describedby="emailHelp" required>
                                    <option value="">Select Visa Country</option>
                                    @foreach($countries as $country)
                                    <option {{ (string) $selectedVisaCountry === (string) $country->country_name ? 'selected':'' }} value="{{ $country->country_name }}">{{ $country->country_name }}</option>
                                    @endforeach
                                </select>
                                @error('visa_country')
                                    <span class="invalid-feedback" role="alert">
                                        {{ $message }}
                                    </span>
                                @enderror
                                <!-- <select name="visa_country" id="visa_country" class="form-control form-select @error('visa_country') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" required>
                                    <option value="">Select Visa Country</option>
                                    @foreach($countries as $country)
                                    <option {{ ($country->country_name == $application->visa_country) ? 'selected' : '' }} value="{{ $country->country_name }}">{{ $country->country_name }}</option>
                                    @endforeach
                                </select>
                                @error('country')
                                    <span class="invalid-feedback" role="alert">
                                        {{ $message }}
                                    </span>
                                @enderror -->
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Application Start Date<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <input name="job_open_date_display" min="{{ $application->start_date_input ?: date('Y-m-d') }}" max="{{ date('Y-m-d') }}" type="date" class="form-control date @error('job_open_date') is-invalid @enderror" id="app_start_date" onchange="document.getElementById('app_end_date').setAttribute('min',this.value);" aria-describedby="emailHelp" value="{{ $application->start_date_input ?: '' }}" readonly style="background-color: #fff;" placeholder="Application Start Date" autocomplete="job_open_date">
                                <input type="hidden" name="job_open_date" value="{{ $application->start_date_input ?: '' }}">
                            @error('job_open_date')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Application Status<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <select name="job_status" class="form-control form-select @error('job_status') is-invalid @enderror" id="edit_job_status" style="background-color: #fff; color:#000 !important;" aria-describedby="emailHelp" required>
                                    <option value="">Select Application Status</option>
                                    {{-- The subscriber's own list for this visa category, from the current status on
                                         (past statuses are not offered; a closed one offers only itself). --}}
                                    @php
                                        $adminStatusOptions = isset($subscriber) && $subscriber
                                            ? app(\App\Services\ApplicationStatusSettingsService::class)->selectableStatuses(
                                                (int) $subscriber->id,
                                                (string) ($application->application_name ?? ''),
                                                (string) ($application->application_status ?? '')
                                            )
                                            : \App\Support\ApplicationStatuses::FLOW;
                                        $adminCurrentStatus = \App\Support\ApplicationStatuses::normalize($application->application_status);
                                    @endphp
                                    @foreach($adminStatusOptions as $statusOption)
                                        <option {{ ($adminCurrentStatus == $statusOption) ? 'selected' : '' }} value="{{ $statusOption }}">{{ $statusOption }}</option>
                                    @endforeach
                                </select>
                            @error('job_status')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Application End Date</label>
                            </div>
                            <div class="col-md-8 p-1">
                                <input name="job_completion_date" type="date" class="form-control date @error('job_completion_date') is-invalid @enderror" id="app_end_date" aria-describedby="emailHelp" min="{{ $application->start_date_input ?: date('Y-m-d') }}" max="{{ date('Y-m-d') }}" value="{{ $application->end_date_input ?: '' }}" placeholder="Application End Date" autocomplete="job_completion_date" readonly>
                            @error('job_completion_date')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Remarks</label>
                            </div>
                            <div class="col-md-8 p-1">
                                <textarea name="job_detail" type="text" maxlength="255" class="form-control @error('job_detail') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" value="{{ $application->application_detail }}" rows="3" placeholder="Additional Information">{{ $application->application_detail }}</textarea>
                            @error('job_detail')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-12 p-1 adwiseri-form-actions text-center">
                                <button type="submit" class="btn btn-primary">Submit</button>
                                <!-- <button type="submit" class="form-control btn btn-primary" style="width: fit-content;">Submit</button> -->
                            </div>
                        </div>
                    </form>
                </div>

            </div>
            @else
            <div class="client-dashboard">
                <div class="client-btn d-flex mb-2 ">
                    <form class="form-inline d-flex justify-content-between w-100">
                        <h3 class="text-primary entry-form-title">Add New Application</h3>
                    </form>
                </div>
                <div class="col">
                    <form id="registration_form" class="register-box login-box entry-form" method="POST" action="{{ route('register_new_application') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-4 p-1">
                                <label>Client<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <select name="client" id="client" required class="form-control form-select @error('client') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp">
                                    <option value="">Select Client</option>
                                    @foreach($clients as $clint)
                                    <option {{ (old('client') == $clint->id) ? 'selected':'' }} value="{{ $clint->id }}">{{ $clint->name." (".$clint->id.")" }}</option>
                                    @endforeach
                                </select>
                                @error('client')
                                    <span class="invalid-feedback" role="alert">
                                        {{ $message }}
                                    </span>
                                @enderror
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Visa Country<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                @php
                                    $defaultVisaCountry = old('visa_country');
                                    if (!$defaultVisaCountry && $countries->count() === 1) {
                                        $defaultVisaCountry = $countries->first()->country_name;
                                    }
                                @endphp
                                <select name="visa_country" id="visa_country" class="form-control form-select @error('visa_country') is-invalid @enderror" aria-describedby="emailHelp" required>
                                    <option value="">Select Visa Country</option>
                                    @foreach($countries as $country)
                                    <option {{ ($defaultVisaCountry == $country->country_name) ? 'selected':'' }} value="{{ $country->country_name }}">{{ $country->country_name }}</option>
                                    @endforeach
                                </select>
                                @error('visa_country')
                                    <span class="invalid-feedback" role="alert">
                                        {{ $message }}
                                    </span>
                                @enderror
                                <!-- <select name="visa_country" id="visa_country" class="form-control form-select @error('visa_country') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" required>
                                    <option value="">Select Visa Country</option>
                                    @foreach($countries as $country)
                                    <option {{ (old('visa_country') == $country->country_name) ? 'selected':'' }} value="{{ $country->country_name }}">{{ $country->country_name }}</option>
                                    @endforeach
                                </select>
                                @error('country')
                                    <span class="invalid-feedback" role="alert">
                                        {{ $message }}
                                    </span>
                                @enderror -->
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Application Type<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <select name="job_role" id="job_role" class="form-control form-select @error('job_role') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" required>
                                    <option value="">Select Application Type</option>
                                    @if(old('job_role'))
                                    <option value="{{old('job_role')}}" selected>{{old('job_role')}}</option>
                                    @endif
                                </select>
                                @error('job_role')
                                    <span class="invalid-feedback" role="alert">
                                        {{ $message }}
                                    </span>
                                @enderror
                            </div>
                            @include('web.partials.application_visa_detail_fields', ['studyEmptyInstitutions' => 'Select a client first'])
                            <div class="col-md-4 p-1">
                                <label>Application Start Date<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <input name="job_open_date" type="date"
                                                    class="form-control date @error('job_open_date') is-invalid @enderror"
                                                    id="job_open_date"
                                                    aria-describedby="emailHelp"
                                                    value="{{ old('job_open_date') ? date('Y-m-d', strtotime(old('job_open_date'))) : null }}"
                                                    placeholder="Application Start Date"
                                                    autocomplete="job_open_date"
                                                    {{-- max={{ date('Y-m-d')}} --}}
                                                      max="{{date('Y-m-d')}}" required/>
                            @error('job_open_date')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Application Status<span class="text-danger required-mark">*</span></label>
                            </div>
                            <div class="col-md-8 p-1">
                                <select name="job_status" class="form-control form-select @error('job_status') is-invalid @enderror" id="add_job_status" aria-describedby="emailHelp" value="{{ old('job_status') }}" required>
                                    <option value="">Select Application Status</option>
                                    @foreach(\App\Support\ApplicationStatuses::FLOW as $statusOption)
                                        <option {{ (old('job_status', 'Client Registered') == $statusOption) ? 'selected':'' }} value="{{ $statusOption }}">{{ $statusOption }}</option>
                                    @endforeach
                                </select>
                            @error('job_status')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Application End Date</label>
                            </div>
                            <div class="col-md-8 p-1">
                                <input name="job_completion_date" type="date"
                        class="form-control date @error('job_completion_date') is-invalid @enderror"
                        id="job_completion_date"
                        aria-describedby="emailHelp"
                        value="{{ old('job_completion_date') ? date('Y-m-d', strtotime(old('job_completion_date'))) : null }}"
                        placeholder="Application End Date"
                        autocomplete="job_completion_date"
                          max="{{date('Y-m-d')}}"
                        readonly
                        />
                            @error('job_completion_date')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-md-4 p-1">
                                <label>Remarks</label>
                            </div>
                            <div class="col-md-8 p-1">
                                <textarea name="job_detail" maxlength="255" class="form-control @error('job_detail') is-invalid @enderror" id="exampleInputEmail1" aria-describedby="emailHelp" placeholder="Additional Information" rows="3">{{old('job_detail')}}</textarea>
                            @error('job_detail')
                                <span class="invalid-feedback" role="alert">
                                    {{ $message }}
                                </span>
                            @enderror
                            </div>
                            <div class="col-12 p-1 adwiseri-form-actions text-center">
                                <button type="submit" class="btn btn-primary">Submit</button>
                            </div>
                        </div>
                    </form>
                </div>

            </div>
            @endif
        </div>
    </div>

  </div>
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js">
  </script>
  @include('partials.application_closed_confirm_script')
  @if (\Illuminate\Support\Facades\Route::has('check_duplicate_application'))
  @include('partials.application_duplicate_confirm_script')
  @endif
  <script>
      $(document).ready(() => {
        var id = document.getElementById('client').value;
        // if(id != ''){
        //     $.ajax({
        //         url: '/fetch_visa_country/' + id,
        //         method: 'GET',
        //         data: {
        //             "_token": "{{ csrf_token() }}",
        //             // id: id,
        //         },
        //         cache:false,
        //         success: function(data){
        //           console.log(data);
        //             $("#visa_country").val(data);
        //         }
        //     });
        // }
          //
        // alert(document.getElementById('client').value);
          $("#country").change(function(){
            var country = $(this).val();
            // console.log(counrty);
            $.ajax({
                url: 'get_states',
                method: 'POST',
                data: {
                    "_token": "{{ csrf_token() }}",
                    country: country,
                },
                cache:false,
                success: function(data){
                  console.log(data);
                    $("#state").html(data);
                }
            });
          });
          const clientEl = document.getElementById('client');
          const isClientSelect = clientEl && clientEl.tagName === 'SELECT';

          // Institution / Course / Duration / Intake lists belong to the client's subscriber.
          function loadStudyVisaCatalog(clientId, keepSavedValues) {
              $.getJSON("{{ route('get_study_visa_catalog') }}", { client_id: clientId }, function (data) {
                  if (typeof window.setStudyVisaCatalog === 'function') {
                      window.setStudyVisaCatalog((data && data.institutions) || [], keepSavedValues);
                  }
              });
          }

          $("#client").change(function(){
            var id = $(this).val();

            if (!id) {
                $("#job_role").html('<option value="">Select Application Type</option>');
                $("#visa_country").html('<option value="">Select Visa Country</option>');
                if (typeof window.setStudyVisaCatalog === 'function') {
                    window.setStudyVisaCatalog([], false, 'Select a client first');
                }
                return;
            }

            loadStudyVisaCatalog(id, false);

            $.ajax({
                url: 'fetch_visa_country/' + id,
                method: 'GET',
                cache:false,
                success: function(data){
                    $.post("{{ route('get_cc_countries') }}", {
                        _token: "{{ csrf_token() }}",
                        client_id: id,
                        selected: data || ''
                    }, function (html) {
                        $("#visa_country").html(html);
                    });
                }
            });

            $.ajax({
                url: 'get_job_role',
                method: 'POST',
                data: {
                    "_token": "{{ csrf_token() }}",
                    id: id,
                },
                cache:false,
                success: function(data){
                    $("#job_role").html(data);
                    if (typeof window.syncApplicationVisaDetailFields === 'function') {
                        window.syncApplicationVisaDetailFields();
                    }
                }
            });
          });

          if (isClientSelect && clientEl.value) {
            loadStudyVisaCatalog(clientEl.value, true);
            $.ajax({
                url: 'fetch_visa_country/' + clientEl.value,
                method: 'GET',
                cache:false,
                success: function(data){
                    $.post("{{ route('get_cc_countries') }}", {
                        _token: "{{ csrf_token() }}",
                        client_id: clientEl.value,
                        selected: data || ''
                    }, function (html) {
                        $("#visa_country").html(html);
                    });
                }
            });
          }

          const endDateEditableStatuses = @json(\App\Support\ApplicationStatuses::END_DATE_REQUIRED);
          window.adwiseriBindClosedStatusFormConfirm('#registration_form', '[name="job_status"]');
          @if(!isset($application) && \Illuminate\Support\Facades\Route::has('check_duplicate_application'))
          window.bindApplicationDuplicateConfirm('#registration_form', {
              clientField: '#client',
              applicationField: '#job_role, #add_job_status'
          });
          @endif

          function toggleEndDateField(statusSelector, endDateSelector) {
            const statusValue = $(statusSelector).val();
            const isEditable = endDateEditableStatuses.includes(statusValue);
            $(endDateSelector).prop('readonly', !isEditable);
          }

          $("#edit_job_status").on("change", function () {
            toggleEndDateField("#edit_job_status", "#app_end_date");
          });

          $("#add_job_status").on("change", function () {
            toggleEndDateField("#add_job_status", "#job_completion_date");
          });

          toggleEndDateField("#edit_job_status", "#app_end_date");
          toggleEndDateField("#add_job_status", "#job_completion_date");
      });
  </script>
  @include('web.partials.application_visa_detail_fields_script')
  <script>
      function deleteuser(id){
          var conf = confirm('Are you sure you want to delete this application?');
          if(conf == true){
              window.location.href = "delete_user/"+id+"";
          }
      }
  </script>

  @if(session()->has('deleted'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Application deleted successfully.'
      })
    </script>

  @endif

@endsection()
