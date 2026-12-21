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
    <div class="col-lg-10 column-client">
        {{-- Same module header as the other modules (title with the separating line, actions below it). --}}
        <div class="client-btn d-flex mb-2">
            <h3 class="text-primary text-center flex-grow-1 text-center m-0">Support</h3>
        </div>
        @include('partials.support_faqs', ['faqs' => $faqs, 'askUrl' => route('ask_support'), 'canAsk' => ($user->user_type === 'admin' || ($support_roles && ($support_roles->write_only == 1 || $support_roles->read_write_only == 1)))])

    </div>

    </div>

    </div>


    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js"></script>
    <script>
        $(document).ready(() => {

        });
    </script>
    @if (session()->has('success'))
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Thank you',
                text: 'Your message was sent to support. Our team will contact you shortly.',
            });
        </script>
    @endif
@endsection()
