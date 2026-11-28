@extends('affiliate.layout.main')
@section('main-section')

<div class="col-lg-10 column-client">
    <div class="client-dashboard">
        <div class="client-btn d-flex justify-content-between mb-3 px-2">
            <h3 class="text-primary">Wallet</h3>
            {{-- <a onclick="document.getElementById('update_box').style.display='flex';" class="btn btn-primary p-2 px-4 m-0">Add Amount</a> --}}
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
                        <span class="detail-pair-label">Wallet Balance</span>
                        <span class="detail-pair-sep">:</span>
                        <span class="detail-pair-value">
                            @if($expiry != null)
                                Upgrade or Renew membership to View Balance.
                            @else
                                ${{ $user->wallet > 0 ? $user->wallet:0 }}
                            @endif
                        </span>
                    </div>
                    <div class="detail-pair">
                        <span class="detail-pair-label">Referral Code</span>
                        <span class="detail-pair-sep">:</span>
                        <span class="detail-pair-value">{{ $user->referral }}</span>
                    </div>
                </div>
            </div>
            {{-- <div class="col-lg-4 profile-pic" style="border: 1px solid lightgrey;">
                <div class="row">
                    <div class="col-10"></div>
                    <div class="col-2">
                        <img onclick="document.getElementById('update_img_box').style.display='flex';" src="{{ asset('web_assets/images/edit.png') }}"width="20" height="20" alt="">
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-7 profilepic-row">
                        @if($user->profile_img != "")
                        <img src="{{ asset('web_assets/users/user'.$siteuser->id.'/'.$siteuser->profile_img) }}" width="200" height="200" alt="">
                        @else
                        <img src="{{ asset('web_assets/images/profile.jpg') }}" width="200" height="200" alt="">
                        @endif
                    </div>
                    <div class="col-lg-5"></div>
                </div>
            </div> --}}
        </div>
        <div class="table-wrapper mt-3">
            <table class="fl-table table table-hover p-0 m-0" id="userTable">
                <thead>
                <tr>
                    {{-- <th class="p-1 text-center">Sr.No.</th>
                    <th class="p-1 text-start">Subscriber Name</th>
                    <th class="p-1 text-start">Purchase Amount</th>
                    <th class="p-1 text-start">Credit Added</th>
                    <th class="p-1 text-start">Date</th>
                    <th class="p-1 text-start">Previous Balance</th>
                    <th class="p-1 text-start">New Balance</th> --}}
                    <th class="p-1 text-center">Sr.No.</th>
                    <th class="p-1 text-center">Wallet_TransID</th>
                    <th class="p-1 text-center">Transaction Amount (Cr/Dr)</th>
                    <th class="p-1 text-center">Description</th>
                    <th class="p-1 text-center">Previous Balance (USD)</th>
                    <th class="p-1 text-center">New Balance (USD)</th>
                    <th class="p-1 text-center">Transaction Date</th>
                </tr>
                </thead>
                <tbody>
                @foreach($referrals as $key => $ref)
                <tr>
                    <td class="p-1 text-center">{{ $key+1 }}</td>
                    <td class="p-1" style="position: relative;">{{$ref->id}}</td>
                    <td class="p-1">
                        @php
                        $wallet_balance = $ref->wallet_balance ?? 0;
                        $previous_balance = $ref->previous_balance ?? 0;
                    @endphp

                    @if ($wallet_balance > 0 && $wallet_balance > $previous_balance)
                        <span class="wallet-amount-credit">+ {{ number_format($wallet_balance - $previous_balance, 2) }}</span>
                    @elseif ($previous_balance > 0 && $wallet_balance < $previous_balance)
                        <span class="wallet-amount-debit">- {{ number_format($previous_balance - $wallet_balance, 2) }}</span>
                    @else
                        0.00
                    @endif
                    </td>

                    </td>
                    <td class="p-1">{{ $ref->type ?: \App\Services\AffiliateCommissionLedger::SIGNUP_BONUS_TYPE }}</td>
                    <td class="p-1">{{ $ref->previous_balance }}</td>
                    <td class="p-1">{{ $ref->wallet_balance }}</td>
                    <td class="p-1">{{ date("d-m-Y H:i:s", strtotime($ref->created_at)) }}</td>
                </tr>
                @endforeach
                <tbody>
            </table>
        </div>
        <hr>
        {{-- @if($transactions)
        <h4>Wallet Transactions</h4>
        <div class="table-wrapper mt-3">
            <table class="fl-table table table-hover p-0 m-0" id="usersTable">
                <thead>
                <tr>
                    <th class="p-1 text-center">Sr.No.</th>
                    <th class="p-1 text-start">Subscriber Name</th>
                    <th class="p-1 text-start">Purchase Amount</th>
                    <th class="p-1 text-start">Debit Amount</th>
                    <th class="p-1 text-start">Date</th>
                    <th class="p-1 text-start">Previous Balance</th>
                    <th class="p-1 text-start">New Balance</th>
                </tr>
                </thead>
                <tbody>
                @foreach($transactions as $key => $ref)
                <tr>
                    <td class="p-1 text-center">{{ $key+1 }}</td>
                    <td class="p-1" style="position: relative;">@if(strlen($ref->user_name) > 15){{ substr($ref->user_name, 0, 15) }}... <span onmouseover="this.style.opacity='1';" onmouseout="this.style.opacity='0';" style="display:flex;opacity:0;align-items:center;padding:5px;position: absolute;left:0px;top:25px;height:100%;background:lightgrey;min-width:100%; width:fit-content;">{{$ref->user_name}}</span> @else {{$ref->user_name}} @endif</td>
                    <td class="p-1">{{ $ref->total_amount }}</td>
                    <td class="p-1">{{ $ref->debit_amount }}</td>
                    <td class="p-1">{{ date("d-m-Y H:i:s", strtotime($ref->created_at)) }}</td>
                    <td class="p-1">{{ $ref->previous_balance }}</td>
                    <td class="p-1">{{ $ref->wallet_balance }}</td>
                </tr>
                @endforeach
                <tbody>
            </table>
        </div>
        @endif --}}

        {{-- <div class="table-btn">
            <button>Previous</button>
            <button>1</button>
            <button>2</button>
            <button>3</button>
            <button>Next</button>
        </div> --}}
    </div>
</div>

</div>

</div>
{{-- The "Add Amount" box was removed: it credited the wallet with any amount, with no payment. --}}



@push('other-scripts')
<script>

</script>
@endpush
@stop
