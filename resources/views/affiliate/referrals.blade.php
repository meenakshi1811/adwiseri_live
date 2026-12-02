@extends('affiliate.layout.main')
@php

use App\Models\User;
@endphp
@section('main-section')
    <div class="col-lg-10 column-client">
        <div class="client-dashboard">
            <div class="client-btn d-flex mb-2">
                <h3 class="text-primary">Referrals</h3>
                {{-- <form class="form-inline">
                <input class="form-control mr-sm-2" type="search" placeholder="Search" aria-label="Search">
              </form>
              <i class="fa-solid fa-magnifying-glass"></i> --}}
            </div>
            <div class="profile-detail">
                <div class="col-12 profile-data module-summary-box">
                    {{-- <div class="row">
                    <div class="col-11"></div>
                    <div class="col-1 editss">
                        <img style="cursor: pointer;" onclick="document.getElementById('update_box').style.display='flex';" src="{{ asset('web_assets/images/edit.png') }}"width="20" height="20" alt="">
                    </div>
                </div> --}}
                    {{-- Name : value, centred on the ":" like the Subscription module. --}}
                    <div class="detail-pairs">
                        <div class="detail-pair">
                            <span class="detail-pair-label">Referral Code</span>
                            <span class="detail-pair-sep">:</span>
                            <span class="detail-pair-value">{{ $user->referral }}</span>
                        </div>
                        <div class="detail-pair">
                            <span class="detail-pair-label">Referral Link</span>
                            <span class="detail-pair-sep">:</span>
                            <span class="detail-pair-value">{{ route('user_register', $user->referral) }}</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="table-wrapper mt-3">
                {{-- <table class="fl-table table table-hover p-0 m-0" id="userTable">
                    <thead>
                        <tr>
                            <th class="p-1 text-center">Sr.No.</th>
                            <th class="p-1 text-start">Referral Code</th>
                            <th class="p-1 text-start">Subscriber Name</th>
                            <th class="p-1 text-start"> Amount_Paid</th>

                            <th class="p-1 text-start"> DOS </th>
                            <th class="p-1 text-start">Commission</th>
                            <th class="p-1 text-start">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($referrals as $key => $ref)
                            <tr>
                                <td class="p-1 text-center">{{ $key + 1 }}</td>
                                <td class="p-1">{{ $ref->referral_code }}</td>
                                <td class="p-1">{{ $ref->user_name }}</td>
                                <td class="p-1">{{ $ref->amount_added }}</td>
                                <td class="p-1">{{ date('d-m-Y H:i:s', strtotime($ref->created_at)) }}</td>
                            </tr>
                        @endforeach
                    <tbody>
                </table> --}}
                {{-- One row per subscriber who signed up with this referral code (purchase commission or not). --}}
                @php
                    $refTotalCommission = array_sum(array_column($referralRows, 'commission'));
                    $refActive = count(array_filter($referralRows, fn ($r) => $r['status'] === 'Active'));
                    $refStatusClass = ['Active' => 'bg-success', 'Lapsed' => 'bg-warning text-dark', 'Deactivated' => 'bg-secondary'];
                @endphp
                <p class="aff-ref-summary">
                    <b>{{ number_format(count($referralRows)) }}</b> referred {{ count($referralRows) === 1 ? 'subscriber' : 'subscribers' }}
                    &middot; <b>{{ number_format($refActive) }}</b> active
                    &middot; <b>$ {{ number_format($refTotalCommission, 2) }}</b> commission earned
                </p>
                <table class="fl-table table table-hover p-0 m-0" id="affReferralsTable" width="100%">
                    <thead>
                    <tr>
                        <th class="p-1 text-center">Sr.No.</th>
                        <th class="p-1 text-center">Subscriber (ID)</th>
                        <th class="p-1 text-center">Email</th>
                        <th class="p-1 text-center">Plan_Name</th>
                        <th class="p-1 text-center">DOS</th>
                        <th class="p-1 text-center">Purchase (USD)</th>
                        <th class="p-1 text-center">Commission (USD)</th>
                        <th class="p-1 text-center">Status</th>
                        <th class="p-1 text-center">ReferredDate</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($referralRows as $i => $ref)
                    <tr>
                        <td class="p-1 text-center">{{ $i + 1 }}</td>
                        <td class="p-1 text-center">{{ $ref['name'] }} ({{ $ref['id'] }})</td>
                        <td class="p-1 text-center">{{ $ref['email'] }}</td>
                        <td class="p-1 text-center">{{ $ref['plan'] }}</td>
                        <td class="p-1 text-center">{{ $ref['years'] }}</td>
                        <td class="p-1 text-center" data-order="{{ $ref['purchase'] }}">{{ number_format($ref['purchase'], 2) }}</td>
                        <td class="p-1 text-center" data-order="{{ $ref['commission'] }}">{{ number_format($ref['commission'], 2) }}</td>
                        <td class="p-1 text-center"><span class="badge {{ $refStatusClass[$ref['status']] ?? 'bg-light text-dark' }}">{{ $ref['status'] }}</span></td>
                        <td class="p-1 text-center" data-order="{{ $ref['referred_at'] ? $ref['referred_at']->timestamp : 0 }}">{{ $ref['referred_at'] ? $ref['referred_at']->format('d-m-Y') : '-' }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="6" class="p-1 text-end"><strong>Total Commission:</strong></td>
                        <td class="p-1 text-center"><strong>{{ number_format($refTotalCommission, 2) }}</strong></td>
                        <td colspan="2"></td>
                    </tr>
                    </tfoot>
                </table>
                @if(empty($referralRows))
                    <p class="p-3 text-center text-muted m-0">No referrals yet. Share your referral link above; subscribers who sign up with it appear here.</p>
                @endif

            </div>

        </div>
    </div>



</div>


</div>











    @push('css')
    <style>
        .aff-ref-summary { text-align: center; margin: 4px 0 10px; font-size: 14px; color: var(--ds-ink-2, #3F4463); }
        .aff-ref-summary b { color: var(--ds-ink, #1F2240); }
        #affReferralsTable td { vertical-align: middle; }
    </style>
    @endpush
    @push('other-scripts')
        <script>
            // Show X entries + Search, like the other module tables (newest referral first).
            if (window.jQuery && jQuery.fn.DataTable && document.querySelectorAll('#affReferralsTable tbody tr').length) {
                jQuery('#affReferralsTable').DataTable({ order: [[8, 'desc']], pageLength: 10 });
            }
        </script>
    @endpush
@stop
