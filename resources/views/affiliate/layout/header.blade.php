<?php
date_default_timezone_set("Asia/Kolkata");
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Adwiseri</title>
  @include('partials.favicon')
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-0evHe/X+R7YkIZDRvuzKMRqM+OrBnVFBL6DOitfPri4tjfHxaWutUpFmBp4vmVor" crossorigin="anonymous">
  <link rel="stylesheet" href="{{ asset('web_assets/css/style.css') }}?v=20261213b">
  <link rel="stylesheet" href="{{ asset('web_assets/css/adwiseri-responsive.css') }}?v=20261208a">
  <link rel="stylesheet" href="{{ asset('web_assets/css/adwiseri-tabs.css') }}?v=20261213a">
  <link rel="stylesheet" href="{{ asset('web_assets/css/adwiseri-alerts.css') }}">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@100;200;300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@200;300;400;600;700;900&display=swap"
    rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
    integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  {{-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" /> --}}
  <link rel="stylesheet" href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css">
  {{-- <script src="https://kit.fontawesome.com/b140011afa.js" crossorigin="anonymous"></script> --}}
  <link rel="stylesheet" href="{{ asset('web_assets/css/owl.carousel.css') }}">
  <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
  <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="{{ asset('web_assets/js/adwiseri-alerts.js') }}"></script>
  <script src="https://cdn.anychart.com/releases/8.0.1/js/anychart-core.min.js"></script>
  <script src="https://cdn.anychart.com/releases/8.0.1/js/anychart-pie.min.js"></script>


      <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
      <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
            body {
                font-family: 'Lato', sans-serif!important;
            }
        </style>

  <style>
       body{
          background: #F5F5F5;
          /* font-family: 'Lato'; */
      }

      .form-control,
     .form-control:focus,
     select.form-control {
        font-family: 'Lato'  !important;
     }   */
     /* * {
    font-family: 'Lato', sans-serif !important;
} */

/* Ensure inputs, selects, and buttons also use Lato */
body, input, button, select, textarea {
    font-family: 'Lato', sans-serif !important;
}

/* Override Bootstrap (if applicable) */
.form-control,
.form-control:focus,
select.form-control {
    font-family: 'Lato', sans-serif !important;
}

/* Ensures Lato applies even inside Bootstrap components */
.bootstrap-3-container, 
.bootstrap-3-container * {
    font-family: 'Lato', sans-serif !important;
}
      .daterangepicker .drp-calendar
      {
        max-width: 400px !important;
      }
      canvas {
    max-width: 200px !important;
    max-height: 200px !important;
    margin: 0 auto;
    display: block;
}

  </style>

  @include('partials.intl_phone_assets')

  {{-- Design system (loaded after legacy styles) --}}
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Lato:wght@300;400;700;900&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('web_assets/css/adwiseri-theme.css') }}?v=20261215c">
  <link rel="stylesheet" href="{{ asset('web_assets/css/adwiseri-forms.css') }}?v=20261214a">
  <style>
    /* Affiliate portal tables: every column title and value sits in the centre of its column
       (cells marked text-start/text-end included); a totals row keeps its own alignment. */
    .dashboard-box table.fl-table > thead > tr > th,
    .dashboard-box table.fl-table > tbody > tr > td,
    .dashboard-box table.dataTable > thead > tr > th,
    .dashboard-box table.dataTable > tbody > tr > td {
      text-align: center !important;
      vertical-align: middle !important;
    }
    /* Wallet amounts: credits green, debits red. */
    .wallet-amount-credit { color: #15803D; font-weight: 700; }
    .wallet-amount-debit { color: #B91C1C; font-weight: 700; }
  </style>
  @stack('css')
  @include('partials.no_back_cache')
</head>

<body>
