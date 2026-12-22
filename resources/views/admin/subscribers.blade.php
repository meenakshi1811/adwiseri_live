@extends('admin.layout.main')

@push('css')
<style>
    /* Admin > Subscribers: City/Town kept narrow (long names end in "…", full name on hover). */
    #userTable th.subscribers-col-city,
    #userTable td.subscribers-col-city { max-width: 110px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; text-align: center !important; }
    #userTable td.subscribers-col-category { white-space: nowrap; cursor: help; }
</style>
@endpush
@section('main-section')

        <div class="col-lg-10 column-client">
            <div class="client-dashboard">
                <ul class="nav nav-tabs module-tabs mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="subscribers-list-tab" data-bs-toggle="tab" data-bs-target="#subscribers-list" type="button" role="tab">All Subscribers</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="subscriber-journey-tab" data-bs-toggle="tab" data-bs-target="#subscriber-journey" type="button" role="tab">Journey Log</button>
                    </li>
                </ul>

                <div class="tab-content">
                <div class="tab-pane fade show active" id="subscribers-list" role="tabpanel">
                <div class="client-btn d-flex mb-2 ">

                    {{-- <form class="form-inline justify-content-between align-items-center mt-3 w-100"> --}}
                        <h3 class="text-primary text-center flex-grow-1 text-center m-0">Subscribers</h3>
                        @if(!$user->is_support)
                        <p>

                          {{-- <a href="{{ route('subscribers_export') }}" class="m-0">Export</a> --}}
                          <a href="{{ route('new_subscriber') }}" class="m-0">Add New</a>
                        </p>
                        @endif
                        {{-- <div class="d-flex ">
                            <select name="filters" id="filter" class="form-control m-0">
                                <option value="">Filter</option>
                                <option value="">Name</option>
                                <option value="">Country</option>
                                <option value="">City</option>
                                <option value="">Pincode</option>
                                <option value="">Status</option>
                            </select>
                            <input class="form-control mr-sm-2" type="search" placeholder="Search" aria-label="Search">
                        </div> --}}
                      {{-- </form> --}}
                      {{-- <i class="fa-solid fa-magnifying-glass"></i> --}}
                </div>
                {{-- <div class="col px-2 d-flex justify-content-between">
                    <div>
                        View
                        <select class="p-1" name="show_data" id="show_data">
                            <option value="10">10</option>
                            <option value="20">20</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                    <div><p>
                        Displaying {{$subscribers->count()}} of {{ $subscribers->total() }} subscriber(s).
                    </p></div>
                </div> --}}
                @include('partials.multi_table_filter_toolbar', [
                    'filterGroups' => [
                        [
                            'key' => 'plan',
                            'label' => 'By Plan',
                            'rowAttribute' => 'data-plan',
                            'items' => $subscriberFilters['plans'] ?? [],
                            'totalCount' => $subscribers->count(),
                        ],
                        [
                            'key' => 'duration',
                            'label' => 'By Duration',
                            'rowAttribute' => 'data-duration',
                            'items' => $subscriberFilters['durations'] ?? [],
                        ],
                        [
                            'key' => 'expiry',
                            'label' => 'By Expiry',
                            'rowAttribute' => 'data-expiry-days',
                            'match' => 'threshold',
                            'thresholds' => [
                                '1_day' => 1,
                                '1_week' => 7,
                                '1_month' => 30,
                                '1_quarter' => 90,
                            ],
                            'items' => $subscriberFilters['expiries'] ?? [],
                        ],
                    ],
                    'tableId' => 'subscriberTable',
                ])
                <div class="table-wrapper">
                    <table class="fl-table table table-hover p-0 m-0" id="subscriberTable" width="100%">
                    {{-- <table class="table table-hover table-bordered fl-table" id="subscriberTable" width="100%"> --}}
                        <thead>
                        <tr>
                            <th class="text-center">Sr No.</th>
                            <th class="text-center">Subscriber</th>
                            <th class="text-center">Email</th>
                            <th class="text-center">Phone</th>
                            {{-- Category on the row; hover shows Category and Sub-category. --}}
                            <th class="text-center">Category</th>
                            <th class="text-center">Country</th>
                            <th class="text-center subscribers-col-city">City/Town</th>
                            <th class="text-center">Plan</th>
                            <th class="text-center">StartDate</th>
                            <th class="text-center">EndDate</th>
                            <th class="text-center">LOA</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                            @foreach($subscribers as $key => $subscriber)
                            @php
                                $filterPlan = $subscriberFilterService->planKey($subscriber->membership);
                                $filterDuration = $subscriberFilterService->durationKey($subscriber) ?? '';
                                $filterExpiryDays = $subscriberFilterService->expiryDaysUntil($subscriber);
                            @endphp
                            <tr data-plan="{{ $filterPlan }}" data-duration="{{ $filterDuration }}" data-expiry-days="{{ $filterExpiryDays ?? '' }}">
                                <td class="text-center">{{ $key+1 }}</td>
                                <td  data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $subscriber->name }}" class="text-center" style="position: relative;">@if(strlen($subscriber->name) > 10){{ substr($subscriber->name, 0, 22) }}... <span onmouseover="this.style.opacity='1';" onmouseout="this.style.opacity='0';" style="display:flex;opacity:0;align-items:center;padding:5px;position: absolute;left:0px;top:25px;height:100%;background:lightgrey;min-width:100%; width:fit-content;">{{$subscriber->name}}</span> @else {{$subscriber->name}} @endif</td>
                                {{-- Email and phone are masked here (business-critical); the full details are on the subscriber's page (eye icon). --}}
                                <td class="text-center text-nowrap">{{ \App\Support\Mask::email($subscriber->email) }}</td>
                                <td class="text-center text-nowrap">{{ \App\Support\Mask::phone(\App\Support\PhoneNumber::displayWithDialCode($subscriber->phone)) ?: '—' }}</td>
                                @php
                                    $subCategory = trim((string) $subscriber->sub_category);
                                    if ($subCategory === 'Other' && trim((string) ($subscriber->oter_subcategory ?? '')) !== '') {
                                        $subCategory .= ' (' . trim((string) $subscriber->oter_subcategory) . ')';
                                    }
                                @endphp
                                <td class="text-center subscribers-col-category" data-bs-toggle="tooltip" data-bs-placement="top"
                                    title="Category: {{ $subscriber->category ?: '—' }} | Sub-category: {{ $subCategory !== '' ? $subCategory : '—' }}">{{ $subscriber->category ?: '—' }}</td>
                                <td class="text-center">{{ $subscriber->country }}</td>
                                <td class="text-center subscribers-col-city" title="{{ $subscriber->city }}">{{ $subscriber->city }}</td>
                                <td class="text-center">{{ $subscriber->membership }}</td>
                                <td class="text-center">{{  \Carbon\Carbon::parse($subscriber->membership_start_date)->format('d-m-Y') }}</td>
                                <td class="text-center">{{  \Carbon\Carbon::parse($subscriber->membership_expiry_date)->format('d-m-Y') }}</td>
                                <td class="text-center">
                                    @if($subscriber->membership_start_date)
                                        @php
                                            $years = \Carbon\Carbon::parse($subscriber->membership_start_date)->diffInYears(\Carbon\Carbon::parse($subscriber->membership_expiry_date));
                                        @endphp

                                        @if($years > 0)
                                            {{ $years }} {{ $years == 1 ? 'year' : 'years' }}
                                        {{-- @else
                                            Less than a year --}}
                                        @endif
                                    {{-- @else
                                        N/A --}}
                                    @endif
                                                                </td>
                                <td class="text-center">@if($subscriber->status == 'true') <a style="background:green;border-color:green;" @if(!$user->is_support) href="javascript:void(0)" data-url="{{ route('subscriber_status', $subscriber->id) }}" data-name="{{ $subscriber->name }}" onclick="deactivateSubscriber(this.dataset.url, this.dataset.name)" @endif class="p-0 px-1">Active</a> @else <a style="background:red;border-color:red;" @if(!$user->is_support) href="javascript:void(0)" data-url="{{ route('subscriber_status', $subscriber->id) }}" data-name="{{ $subscriber->name }}" onclick="reactivateSubscriber(this.dataset.url, this.dataset.name)" @endif class="p-0 px-1">Deactivated</a> @endif</td>
                                <td class="text-center">
                                    <a style="background:transparent;border:none;" class=" p-0 m-0 text-dark" href="{{ route('view_user', $subscriber->id)}}"><i class="fa-solid fa-eye btn text-info p-1 m-0"></i></a>
                                    @if(!$user->is_support)
                                    <i class="fa-solid fa-edit btn text-primary p-1 m-0" style="font-size:14px;" onclick="updateuser({{ $subscriber->id }})"></i>
                                    <i class="fa-solid fa-trash btn p-1 text-danger" style="font-size:14px;" onclick="deleteuser({{ $subscriber->id }})"></i>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        <tbody>
                    </table>
                    {{-- <div class="table-btn col-12 text-end">
                        {{ $subscribers->links('pagination::bootstrap-4') }}
                        <button>Previous</button>
                        <button>1</button>
                        <button>Next</button>
                    </div> --}}
                </div>
                </div>{{-- end subscribers-list tab --}}

                <div class="tab-pane fade" id="subscriber-journey" role="tabpanel">
                    <div class="client-btn d-flex mb-2">
                        <h3 class="text-primary text-center flex-grow-1 text-center m-0">Subscriber Journey Log</h3>
                    </div>
                    @include('admin.partials.journey_log_panel', [
                        'panelId' => 'subscriberJourneyPanel',
                        'entityFilterId' => 'subscriberJourneyEntity',
                        'durationFilterId' => 'subscriberJourneyDuration',
                        'tableId' => 'subscriberJourneyTable',
                        'chartId' => 'subscriberJourneyChart',
                        'dataUrl' => route('admin_subscriber_journey_log_data'),
                        'entityParam' => 'subscriber_id',
                        'entityLabel' => 'Select Subscriber',
                        'entities' => $subscriberOptions ?? collect(),
                        'panelTitle' => 'Subscriber Journey Log',
                    ])
                </div>
                </div>{{-- end tab-content --}}
        </div>
    </div>

  </div>

  <script>
     document.addEventListener("DOMContentLoaded", function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    var journeyTab = document.getElementById('subscriber-journey-tab');
    if (journeyTab) {
        journeyTab.addEventListener('shown.bs.tab', function () {
            if (typeof initsubscriberJourneyPanel === 'function') {
                initsubscriberJourneyPanel();
            }
        });
    }
});
    // Deactivation needs a reason: it is sent to the subscriber in the Subscription Termination email.
    function deactivateSubscriber(url, name) {
      Swal.fire({
        titleText: 'Deactivate ' + name + '?',
        input: 'textarea',
        inputLabel: 'Reason (sent to the subscriber by email)',
        inputPlaceholder: 'e.g. Repeated breach of the Terms of Use.',
        inputAttributes: { maxlength: 1000 },
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Deactivate',
        inputValidator: function (value) {
          if (!value || value.trim().length < 5) {
            return 'Please give the reason (at least 5 characters).';
          }
        }
      }).then(function (result) {
        if (result.isConfirmed) {
          window.location.href = url + '?set_status=false&reason=' + encodeURIComponent(result.value.trim());
        }
      });
    }
    function reactivateSubscriber(url, name) {
      Swal.fire({
        titleText: 'Reactivate ' + name + '?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#695EEE',
        confirmButtonText: 'Reactivate'
      }).then(function (result) {
        if (result.isConfirmed) {
          window.location.href = url + '?set_status=true';
        }
      });
    }
    function deleteuser(id){
      Swal.fire({
        title: 'Are you sure?',
        text: "This action cannot be undone.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#695EEE',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
      }).then((result) => {
        if (result.isConfirmed) {
          window.location.href = "delete_user/"+id+"";
        }
      })
    }
      function updateuser(id){
        Swal.fire({
          title: 'Are you sure?',
          text: "Do you want to update this record?",
          icon: 'warning',
          showCancelButton: true,
          confirmButtonColor: '#695EEE',
          cancelButtonColor: '#d33',
          confirmButtonText: 'Yes, continue'
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = "update_subscriber/"+id+"";
          }
        })
      }
  </script>

  @if(session()->has('deleted'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Subscriber deleted successfully.'
      })
    </script>

  @endif
  @if(session()->has('status_updated'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: @json(session('status_updated') === 'Status updated successfully.' ? 'Subscriber status changed successfully.' : session('status_updated'))
      })
    </script>

  @endif
  @if($errors->has('message'))
    <script>
      Swal.fire({ icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: 'Oops!', text: @json($errors->first('message')) });
    </script>
  @endif
  @if(session()->has('user_updated'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Subscriber updated successfully.'
      })
    </script>

  @endif
  @if(session()->has('user_added'))
    <script>
      Swal.fire({
        icon: 'success',
        title: 'Success',
        text: 'Subscriber added successfully.'
      })
    </script>

  @endif

@endsection()
