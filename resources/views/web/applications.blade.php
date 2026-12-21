@extends('web.layout.main')

@section('main-section')

@php

use App\Models\UserRoles;
$client_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Clients')->first();
$application_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Applications')->first();
$communication_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Communication')->first();
$invoice_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Invoices')->first();
$payment_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Payments')->first();
$report_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Reports')->first();
$subscription_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Subscription')->first();
$setting_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Settings')->first();
$support_roles = UserRoles::where('user_id','=',$user->id)->where('module','=','Support')->first();
@endphp
@php
    use App\Support\ApplicationStatuses;
    $defaultStatusFlow = $defaultStatusFlow ?? ApplicationStatuses::FLOW;
    $statusFlowsByCategory = $statusFlowsByCategory ?? [];
    $resolveApplicationStatusFlow = function ($applicationName, $currentStatus = null) use ($statusFlowsByCategory, $defaultStatusFlow, $subscriber) {
        $key = trim((string) $applicationName);
        $flow = ($key !== '' && !empty($statusFlowsByCategory[$key]))
            ? $statusFlowsByCategory[$key]
            : $defaultStatusFlow;

        if (!empty($subscriber)) {
            return app(\App\Services\ApplicationStatusSettingsService::class)
                ->flowForApplication((int) $subscriber->id, $key !== '' ? $key : null, $currentStatus);
        }

        $currentStatus = ApplicationStatuses::normalize($currentStatus);
        if ($currentStatus !== '' && !in_array($currentStatus, $flow, true)) {
            return array_merge([$currentStatus], $flow);
        }

        return $flow;
    };
@endphp




        <div class="col-lg-10 column-client">
            <div class="client-dashboard">
                @include('partials.application_module_header', [
                    'activeTab' => 'applications',
                    'application_roles' => $application_roles,
                    'user' => $user,
                    'clients' => $clients,
                    'applications' => $applications,
                ])
                {{-- <div class="col-12 d-flex justify-content-between mb-2 ">
                        <h3 class="text-primary">Applications</h3>

                </div> --}}

                @include('partials.table_filter_toolbar', [
                    'filterItems' => $applicationTypeFilters ?? [],
                    'tableId' => 'clientTable',
                    'toolbarTitle' => 'Application Type',
                    'totalCount' => count($applications),
                ])
                <div class="table-wrapper">
                    <table class="table table-hover table-bordered fl-table" id="clientTable">
                        <thead>
                        <tr >
                            <th class="p-1 text-center">Sr No.</th>
                            <th class="p-1 text-center" data-id-hover>Client</th>
                            <th class="p-1 text-center" data-id-hover>Application</th>
                            <th class="p-1 text-center">Visa Country</th>
                            <th class="p-1 text-center">Home Country</th>
                            <th class="p-1 text-center">Status</th>
                            <th class="p-1 text-center">Start Date</th>
                            <th class="p-1 text-center">End Date</th>
                            <th class="p-1 text-center">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($applications as $key=>$app)
                        @php
                            $applicationType = trim((string) ($app->application_name ?? '')) ?: 'Unspecified';
                            $applicationFilterKey = \App\Services\TableFilterCountService::keyFor($applicationType);
                        @endphp
                        <tr data-filter-value="{{ $applicationFilterKey }}">
                            <td class="p-1 text-center">{{ $key+1}}</td>
                            <td class="p-1 text-center">{{ $app->client ? $app->client->name .' ('.$app->client_id.')' :  '' }}</td>
                            <td class="p-1 text-center">{{  $app->application_name  .' ('.$app->application_id.')'}}</td>
                            <td class="p-1 text-center">{{ $app->visa_country ?: ($app->client->visa_country ?? '') }}</td>
                            <td class="p-1 text-center">{{ $app->application_country }}</td>
                            @php
                                $currentStatus = ApplicationStatuses::normalize($app->application_status);
                                $statusFlow = $resolveApplicationStatusFlow($app->application_name, $currentStatus);
                                $currentIndex = array_search($currentStatus, $statusFlow, true);
                                $currentIndex = $currentIndex === false ? 0 : $currentIndex;
                                $isTerminalStatus = ApplicationStatuses::isTerminal($currentStatus);
                            @endphp
                            <td class="p-1 text-center">
                                <select class="form-control form-select application-status-select"
                                        data-application-id="{{ $app->id }}"
                                        @if(!($application_roles->update_only == 1 || $application_roles->read_write_only == 1)) disabled @endif>
                                    {{-- Only the current status and the later ones in this visa category's list:
                                         past statuses are left out, and a closed/withdrawn/cancelled one offers only itself. --}}
                                    @foreach($statusFlow as $optionIndex => $statusOption)
                                        @continue($optionIndex < $currentIndex || ($isTerminalStatus && $statusOption !== $currentStatus))
                                        <option value="{{ $statusOption }}" @if($currentStatus === $statusOption) selected @endif>
                                            {{ $statusOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-1 text-center">{{ $app->formatted_start_date }}</td>
                            <td class="p-1 text-center">@if($app->end_date != null){{ $app->formatted_end_date }}@endif</td>
                            <td class="p-1 text-center action-icon">
                                <a style="background:transparent;border:none;" class="p-0 m-0 text-dark" @if($application_roles->read_only == 1 or $application_roles->read_write_only == 1) href="{{ route('view_application', $app->id)}}" @else href="#" @endif><i class="fa-solid fa-eye btn text-info p-1 m-0"></i></a>
                                <a style="background:transparent;border:none;" class=" p-0 m-0 text-dark" @if($application_roles->update_only == 1) href="{{ route('update_application', $app->id)}}" @else href="#" @endif><i class="fa-solid fa-edit btn text-primary p-1 m-0"></i></a>
                                <i class="fa-solid fa-trash btn p-1 text-danger" style="font-size:14px;" @if($application_roles->delete_only == 1) onclick="deleteapplication({{ $app->id }})" @endif></i>
                            </td>
                            {{-- <td>
                                <a class="p-1 text-dark" href=""><i class="fa-solid fa-eye"></i></a>
                                <i class="fa-solid fa-trash btn p-1 text-danger" style="font-size:14px;" onclick="deleteapplication({{ $app->id }})"></i>
                            </td> --}}
                        </tr>
                        @endforeach

                        <tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

  </div>

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js">
  </script>
  <script>
    function deleteapplication(id){
        var conf = confirm('Are you sure you want to delete this application?');
        if(conf == true){
            window.location.href = "delete_application/"+id+"";
        }
    }
  </script>
  @include('partials.application_closed_confirm_script')
  <script>
      $(document).ready(() => {
        $('.application-status-select').on('change', function () {
            const selectEl = $(this);
            const applicationId = selectEl.data('application-id');
            const selectedStatus = selectEl.val();
            const previousStatus = selectEl.data('previous-status') || selectEl.find('option:selected').data('previous') || selectEl.data('initial-status');

            const submitStatusChange = function (closedConfirmed) {
                $.ajax({
                    url: "{{ route('applications.update_status') }}",
                    method: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        application_id: applicationId,
                        status: selectedStatus,
                        closed_confirmed: closedConfirmed ? 1 : 0
                    },
                    success: function(response) {
                        Swal.fire({ icon: 'success', title: 'Success', text: response.message || 'Status updated successfully.' })
                            .then(() => window.location.reload());
                    },
                    error: function(xhr) {
                        const message = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to update status.';
                        Swal.fire({ icon: 'error', title: 'Oops!', text: message });
                        window.location.reload();
                    }
                });
            };

            if (selectedStatus === 'Closed') {
                window.adwiseriConfirmApplicationClosed().then(function (confirmed) {
                    if (!confirmed) {
                        selectEl.val(selectEl.data('initial-status'));
                        return;
                    }

                    submitStatusChange(true);
                });
                return;
            }

            submitStatusChange(false);
        });

        $('.application-status-select').each(function () {
            $(this).data('initial-status', this.value);
        });

        $("#add_new_zero").click(function(){
            Swal.fire({
            icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' },
            title: 'Oops!',
            text: 'No applications have been created yet.'
            });
        });

        $("#new_assign_zero").click(function(){
            Swal.fire({
            icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' },
            title: 'Oops!',
            text: 'No applications have been created yet.'
            });
        });

        $("#app_tracking_zero").click(function(){
            Swal.fire({
            icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' },
            title: 'Oops!',
            text: 'No applications have been created yet.'
            });
        });
      })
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
@if(session()->has('application_added'))
  <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: @json(session('application_added'))
    })
  </script>

@endif
@if(session()->has('application_updated'))
  <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Application updated successfully.'
    })
  </script>

@endif
@endsection()
