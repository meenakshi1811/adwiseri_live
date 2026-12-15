@extends('web.layout.main')

@section('main-section')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/3.3.7/css/bootstrap.min.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
    <style>
        body {
            background-color: #F5F5F5;
        }
    </style>
    <div class="container mt-5 pt-5 mb-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6 col-md-offset-3">
                    <div class="panel panel-default credit-card-box">
                        <div class="panel-heading display-table" >
                                <h3 class="panel-title" >Payment Details</h3>
                        </div>
                        <div class="panel-body">

                            @if (!empty($data))
                            <div class="well well-sm" style="margin-bottom: 20px;">
                                <p class="mb-1"><strong>Plan:</strong> {{ $data['plan_name'] ?? '' }}</p>
                                <p class="mb-1"><strong>Term:</strong> {{ \App\Services\SubscriptionTermPricing::label((int) ($data['plan_duration'] ?? 1)) }}</p>
                                @php $q = $data['quote'] ?? []; @endphp
                                @if(($q['credit_amount'] ?? 0) > 0 || ($q['wallet_applied'] ?? 0) > 0 || ($q['adjustment_fee'] ?? 0) > 0)
                                    <p class="mb-1"><strong>Plan price:</strong> ${{ number_format((float) $q['plan_amount'], 2) }} USD</p>
                                    @if(($q['adjustment_fee'] ?? 0) > 0)
                                        <p class="mb-1"><strong>Adjustment fee (mid-term upgrade):</strong> + ${{ number_format((float) $q['adjustment_fee'], 2) }}</p>
                                    @endif
                                    @if(($q['credit_amount'] ?? 0) > 0)
                                        <p class="mb-1"><strong>Unused plan credit:</strong> - ${{ number_format((float) $q['credit_amount'], 2) }} ({{ (int) $q['credit_days'] }} day(s) of {{ strtoupper((string) $q['credit_plan']) }})</p>
                                    @endif
                                    @if(($q['wallet_applied'] ?? 0) > 0)
                                        <p class="mb-1"><strong>Wallet credit:</strong> - ${{ number_format((float) $q['wallet_applied'], 2) }}</p>
                                    @endif
                                @endif
                                <p class="mb-0"><strong>Amount due:</strong> ${{ number_format($amount, 2) }} USD</p>
                            </div>
                            @endif
            
                            @if (Session::has('success'))
                                <div class="alert alert-success text-center">
                                    <a href="#" class="close" data-dismiss="alert" aria-label="close">×</a>
                                    <p>{{ Session::get('success') }}</p>
                                </div>
                            @endif
            
                            <form onsubmit="document.getElementById('pay_btn').style.display = 'none';" 
                                    role="form" 
                                    action="{{ route('stripe.post') }}" 
                                    method="post" 
                                    class="require-validation"
                                    data-cc-on-file="false"
                                    data-stripe-publishable-key="{{ env('STRIPE_KEY') }}"
                                    id="payment-form">
                                @csrf
            
                                <div class='form-row row'>
                                    <div class='col-xs-12 form-group required'>
                                        <label class='control-label'>Name on Card</label> <input
                                            class='form-control' size='4' type='text' maxlength="100">
                                    </div>
                                </div>
            
                                <div class='form-row row'>
                                    <div class='col-xs-12 form-group required'>
                                        <label class='control-label'>Card Number</label> <input
                                            autocomplete='off' class='form-control card-number' size='20' maxlength="16" minlength="16"
                                            type='text'>
                                    </div>
                                </div>
            
                                <div class='form-row row'>
                                    <div class='col-xs-12 col-md-4 form-group cvc required'>
                                        <label class='control-label'>CVC</label> <input autocomplete='off'
                                            class='form-control card-cvc' placeholder='ex. 311' size='4' maxlength="3" minlength="3"
                                            type='text'>
                                    </div>
                                    <div class='col-xs-12 col-md-4 form-group expiration required'>
                                        <label class='control-label'>Expiration Month</label> <input
                                            class='form-control card-expiry-month' placeholder='MM' size='2' maxlength="2" minlength="2"
                                            type='text' pattern="\d*">
                                    </div>
                                    <div class='col-xs-12 col-md-4 form-group expiration required'>
                                        <label class='control-label'>Expiration Year</label> <input
                                            class='form-control card-expiry-year' placeholder='YYYY' size='4' maxlength="4" minlength="4"
                                            type='text' pattern="\d*">
                                    </div>
                                </div>
            
                                <div class='form-row row'>
                                    <div class='col-md-12 error form-group hide'>
                                        <div class='alert-danger alert'>Please correct the errors and try
                                            again.</div>
                                    </div>
                                </div>
            
                                <div class="row">
                                    <div class="col-xs-12">
                                        <button class="btn btn-primary btn-lg btn-block" type="submit" id="pay_btn">Pay Now (${{ number_format($amount, 2) }})</button>
                                    </div>
                                </div>
                                    
                            </form>
                        </div>
                    </div>        
                </div>
            </div>
        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js"></script>
    <script>
        @if (isset($user))
            function upgrade_plan(name) {
                var myformData = new FormData();
                myformData.append('id', "{{ $user->id }}");
                myformData.append('plan_name', name);
                myformData.append('_token', "{{ csrf_token() }}");
                console.log(myformData);
                $.ajax({
                    url: "{{ route('upgrade_membership') }}",
                    method: 'POST',
                    data: myformData,
                    cache: false,
                    contentType: false,
                    processData: false,
                    success: function(data) {
                        if (data == "success") {
                            window.location.reload();
                        }
                    }
                });
            }
        @endif
    </script>
    <script type="text/javascript" src="https://js.stripe.com/v2/"></script>
    
    <script type="text/javascript">
      
    $(function() {
      
        /*------------------------------------------
        --------------------------------------------
        Stripe Payment Code
        --------------------------------------------
        --------------------------------------------*/
        
        var $form = $(".require-validation");
         
        $('form.require-validation').bind('submit', function(e) {
            var $form = $(".require-validation"),
            inputSelector = ['input[type=email]', 'input[type=password]',
                             'input[type=text]', 'input[type=file]',
                             'textarea'].join(', '),
            $inputs = $form.find('.required').find(inputSelector),
            $errorMessage = $form.find('div.error'),
            valid = true;
            $errorMessage.addClass('hide');
        
            $('.has-error').removeClass('has-error');
            $inputs.each(function(i, el) {
              var $input = $(el);
              if ($input.val() === '') {
                $input.parent().addClass('has-error');
                $errorMessage.removeClass('hide');
                e.preventDefault();
              }
            });
         
            if (!$form.data('cc-on-file')) {
              e.preventDefault();
              Stripe.setPublishableKey($form.data('stripe-publishable-key'));
              Stripe.createToken({
                number: $('.card-number').val(),
                cvc: $('.card-cvc').val(),
                exp_month: $('.card-expiry-month').val(),
                exp_year: $('.card-expiry-year').val()
              }, stripeResponseHandler);
            }
        
        });
          
        /*------------------------------------------
        --------------------------------------------
        Stripe Response Handler
        --------------------------------------------
        --------------------------------------------*/
        function stripeResponseHandler(status, response) {
            if (response.error) {
                document.getElementById('pay_btn').style.display = 'block';
                $('.error')
                    .removeClass('hide')
                    .find('.alert')
                    .text(response.error.message);
            } else {
                /* token contains id, last4, and card type */
                var token = response['id'];
                     
                $form.find('input[type=text]').empty();
                $form.append("<input type='hidden' name='stripeToken' value='" + token + "'/>");
                $form.get(0).submit();
            }
        }
         
    });
    </script>

    @if (session()->has('errors'))
        <script>
        Swal.fire({
            icon: 'error',
            title: 'Payment failed',
            text: @json(session('errors'))
        });
        </script>
    @endif

@endsection()
