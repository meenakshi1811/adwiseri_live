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

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
  .messaging-panel {
    max-width: 920px;
    margin: 16px auto 0;
    padding: 20px 26px 22px;
    background: var(--section-panel-bg, var(--ds-bg-soft, #F0F3FF));
    border: 0;
    border-radius: 14px;
  }
  /* Title centred, message credits at the top right (like Credits on Email Broadcast). */
  .msg-panel-head { position: relative; margin-bottom: 0.75rem; }
  .msg-credits-badge {
    position: absolute; top: 0; right: 0;
    display: inline-flex; align-items: center; gap: 6px;
    padding: 0.25rem 0.75rem; border-radius: 999px;
    background: #fff; border: 1px solid #E2E5EE; color: #4C3BB7;
    font-size: 0.85rem; white-space: nowrap;
  }
  .msg-credits-badge b { font-weight: 800; }
  @media (max-width: 767.98px) {
    .msg-credits-badge { position: static; display: flex; width: max-content; margin: 0 auto 0.5rem; }
  }
  .msg-form-disabled { opacity: 0.6; }
  #message_form {
    border: none !important;
    padding: 0;
    background: transparent !important;
  }
  #message_form .form-select,
  #message_form .form-control:not(#message_form) { background-color: #fff; }
  @media (min-width: 768px) {
    /* Labels in a fixed column, right-aligned, 14px from their field */
    #message_form .msg-row > .msg-label { flex: 0 0 210px !important; max-width: 210px !important; text-align: right; padding-right: 14px !important; }
    #message_form .msg-row > .msg-field { flex: 1 1 0 !important; max-width: none !important; }
  }
  #message_form .msg-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 0.85rem;
  }
  #message_form .msg-label {
    flex: 0 0 50%;
    max-width: 50%;
    padding-right: 0.75rem;
  }
  /* Captions styled like the entry-form labels (e.g. Add Meeting Note): the body font (Lato), 14px,
     semi-bold. They are h6 tags, which the theme otherwise sets in the heading font. */
  #message_form .msg-label h6 {
    margin: 0;
    font-family: var(--ds-font-body, 'Lato', sans-serif) !important;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: normal;
    line-height: 1.4;
    color: var(--ds-ink-2, #1E293B);
  }
  #message_form .msg-field {
    flex: 0 0 50%;
    max-width: 50%;
  }
  #message_form .form-select,
  #message_form .form-control,
  #message_form textarea.form-control {
    border-radius: 0.375rem;
    border: 1px solid #ced4da;
    min-height: 38px;
    font-size: 0.95rem;
  }
  #message_form .select2-container {
    width: 100% !important;
  }
  /* Send To looks like a normal one-line dropdown (same height and arrow as .form-select). Several
     recipients can still be picked: their names show as one comma-separated line (ellipsis when
     long) instead of chips that make the box grow; while the list is open the line is a search box. */
  #message_form .select2-container--default .select2-selection--multiple {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    height: 38px;
    min-height: 38px;
    overflow: hidden;
    padding: 0 3.6rem 0 0.75rem;
    display: flex;
    align-items: center;
    background: #fff url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") no-repeat right 0.75rem center / 16px 12px;
    position: relative;
    cursor: pointer;
  }
  #message_form .select2-selection--multiple .select2-selection__choice { display: none !important; }
  #message_form .select2-selection--multiple .select2-search--inline {
    flex: 1 1 auto;
    min-width: 0;
  }
  #message_form .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
    width: 100% !important;
    height: 24px;
    margin: 0;
    padding: 0;
    line-height: 24px;
    font-size: 0.95rem;
    font-family: inherit;
    resize: none;
    overflow: hidden;
    white-space: nowrap;
  }
  #message_form .msg-recipients-summary {
    flex: 1 1 auto;
    min-width: 0;
    font-size: 0.95rem;
    color: #212529;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: none;
  }
  /* Closed with names chosen: show the summary line. Open, or nothing chosen: show the search / placeholder. */
  #message_form .select2-container.msg-has-recipients:not(.select2-container--open) .msg-recipients-summary { display: block; }
  #message_form .select2-container.msg-has-recipients:not(.select2-container--open) .select2-search--inline { display: none; }
  #message_form .select2-container--default.select2-container--focus .select2-selection--multiple,
  #message_form .form-select:focus,
  #message_form .form-control:focus {
    border-color: #86b7fe;
    outline: 0;
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
  }
  #message_form .select2-container--default .select2-selection--multiple .select2-selection__rendered {
    display: contents;
  }
  #message_form .select2-container--default .select2-selection--multiple .select2-selection__clear {
    position: absolute;
    right: 2.3rem;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: 0;
    color: #6c757d;
    margin: 0;
    z-index: 2;
    font-size: 1rem;
    line-height: 1;
  }
  #message_form .select2-container--default .select2-selection--multiple .select2-selection__choice {
    background-color: #695EEE;
    border: 1px solid #695EEE;
    color: #fff;
    border-radius: 0.25rem;
    padding: 2px 8px 2px 4px;
    margin: 0;
    float: none;
    position: relative;
    display: inline-flex;
    align-items: center;
    line-height: 1.35;
    max-width: 100%;
  }
  #message_form .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    position: static !important;
    left: auto !important;
    top: auto !important;
    color: #fff !important;
    margin: 0 6px 0 0;
    border: none !important;
    border-right: 1px solid rgba(255, 255, 255, 0.4) !important;
    border-radius: 0 !important;
    padding: 0 6px 0 2px !important;
    font-size: 14px;
    font-weight: 700;
    line-height: 1;
    background: transparent !important;
    flex-shrink: 0;
  }
  #message_form .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: #f8f9fa !important;
    background: transparent !important;
  }
  #message_form .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
    padding: 0;
    cursor: default;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  #message_form .select2-dropdown {
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
  }
  #message_form .select2-results__option--highlighted[aria-selected] {
    background-color: #695EEE;
  }
  #message_form .select2-results__option[aria-selected="true"] {
    background-color: #ecebff;
  }
  @media (max-width: 767.98px) {
    #message_form .msg-label,
    #message_form .msg-field {
      flex: 0 0 100%;
      max-width: 100%;
      padding-right: 0;
    }
    #message_form .msg-label {
      margin-bottom: 0.35rem;
    }
  }
</style>
@endpush

        <div class="col-lg-10 column-client">
            <div class="client-dashboard">
                <div class="client-btn d-flex justify-content-between align-items-center mb-4">
                    <h3 class="text-primary text-center flex-grow-1 text-center m-0">Messaging</h3>
                  </div>
              @include('partials.communication_tabs', ['activeTab' => 'messaging'])

              {{-- Same soft panel and label layout as the other entry forms (no bordered box). --}}
              <div class="col mt-3 messaging messaging-panel">
                @php
                    $noMessageRecipients = $user->user_type == "Subscriber" && !($siteusers && $siteusers->count());
                    $staffCount = ($siteusers && $user->user_type == "Subscriber") ? $siteusers->count() : 0;
                    // Select All / All User(Staff) only when there are at least 2 staff to choose from;
                    // with just one, that person is chosen already.
                    $showSelectAll = $staffCount >= 2;
                    $singleRecipientId = $staffCount === 1 ? (string) $siteusers->first()->id : null;
                    $messageUsage = $messageUsage ?? null;
                @endphp
                <div class="msg-panel-head">
                  <h4 class="text-primary text-center pb-2 m-0">Send Message</h4>
                  @if($messageUsage)
                  {{-- Message credits left this term (top right, like Credits on Email Broadcast). --}}
                  <span class="msg-credits-badge" title="Message credits left this subscription term">
                    <i class="fa-solid fa-coins" aria-hidden="true"></i>
                    @if($messageUsage['unlimited'])
                      Credits: <b>Unlimited</b>
                    @else
                      Credits: <b>{{ number_format((int) $messageUsage['remaining']) }}</b> / {{ number_format((int) $messageUsage['limit']) }} left
                    @endif
                  </span>
                  @endif
                </div>
                @if($noMessageRecipients)
                <div class="alert alert-warning d-flex align-items-center gap-2 py-2 mb-3" role="alert">
                  <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                  <span>There is no User (Staff member) added to send message to yet.</span>
                </div>
                @endif
                <form id="message_form" class="form-control" method="POST" action="{{route('communicate')}}" enctype="multipart/form-data" @if($noMessageRecipients) aria-disabled="true" @endif>
                    @csrf
                    {{-- Greyed out (still visible) until there is someone to send to. --}}
                    <fieldset @if($noMessageRecipients) disabled class="msg-form-disabled" @endif>
                    <input type="hidden" name="local_time" class="localtime" />

                    <div class="msg-row">
                      <div class="msg-label">
                          <h6>Send To<span class="text-danger required-mark">*</span></h6>
                      </div>
                      <div class="msg-field">
                        <select id="recipientsId" name="sendto[]" class="form-select" multiple data-placeholder="Select Recipient(s)" @if($noMessageRecipients) disabled @endif>
                            @if($user->user_type == "Subscriber")
                            @if($showSelectAll)
                            <option value="__all__">Select All</option>
                            <option value="all user">All User(Staff)</option>
                            @endif
                            @else
                            <option value="{{$user->added_by}}">Subscriber</option>
                            @endif

                            @if($siteusers)
                            @foreach($siteusers as $suser)
                            <option value="{{$suser->id}}" @if($singleRecipientId === (string) $suser->id) selected @endif>{{$suser->name}}</option>
                            @endforeach
                            @endif
                        </select>
                        @error('sendto')
                        <span class="text-danger">{{$message}}</span>
                        @enderror
                      </div>
                    </div>

                    <div class="msg-row" style="align-items: flex-start;">
                      <div class="msg-label" style="padding-top: 0.5rem;">
                          <h6>Message<span class="text-danger required-mark">*</span></h6>
                      </div>
                      <div class="msg-field">
                        <textarea rows="3" class="form-control" minlength="3" maxlength="500" required name="message" placeholder="Type Message"></textarea>
                        @error('message')
                        <span class="text-danger">{{$message}}</span>
                        @enderror
                      </div>
                    </div>

                    @include('partials.message_attachment_fields')

                    <div class="msg-row msg-row-actions">
                      <div class="msg-field">
                          <input class="btn btn-primary" type="submit" value="Send" @if($noMessageRecipients) disabled title="Add staff first" @endif />
                      </div>
                    </div>
                    </fieldset>
                </form>
            </div>
            </div>
        </div>
    </div>

  </div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function () {
    const $recipients = $('#recipientsId');
    const allOptionValue = '__all__';
    const allStaffValue = 'all user';
    const hasAllStaffOption = $recipients.find('option[value="' + allStaffValue + '"]').length > 0;

    function getAllOptionValues() {
        // "All User(Staff)" already covers every staff member, so Select All picks just that.
        if (hasAllStaffOption) {
            return [allStaffValue];
        }

        const values = [];
        $recipients.find('option').each(function () {
            const val = $(this).val();
            if (val && val !== allOptionValue) {
                values.push(val);
            }
        });
        return values;
    }

    $recipients.select2({
        placeholder: $recipients.data('placeholder') || 'Select Recipient(s)',
        allowClear: true,
        width: '100%',
        closeOnSelect: false
    });

    // While "All User(Staff)" is selected the individual staff names are locked (cleared and greyed out);
    // they open again once it is removed.
    function syncStaffLock() {
        if (!hasAllStaffOption) {
            return;
        }

        const selected = $recipients.val() || [];
        const locked = selected.indexOf(allStaffValue) !== -1;

        $recipients.find('option').each(function () {
            const val = $(this).val();
            if (val !== allOptionValue && val !== allStaffValue) {
                $(this).prop('disabled', locked);
            }
        });

        if (locked && selected.length > 1) {
            $recipients.val([allStaffValue]);
        }

        $recipients.trigger('change.select2');
    }

    $recipients.on('select2:select', function (e) {
        if (e.params.data.id === allOptionValue) {
            $(this).val(getAllOptionValues()).trigger('change');
        }
    });

    // One-line summary of the chosen recipients ("Asha, Ravi, Meera"), shown while the list is closed.
    const $summary = $('<span class="msg-recipients-summary" aria-hidden="true"></span>');
    function renderSummary() {
        const $container = $recipients.next('.select2-container');
        const $selection = $container.find('.select2-selection--multiple');
        if (!$selection.find('.msg-recipients-summary').length) {
            $selection.prepend($summary);
        }
        const names = [];
        $recipients.find('option:selected').each(function () {
            if ($(this).val() !== allOptionValue) {
                names.push($.trim($(this).text()));
            }
        });
        $summary.text(names.join(', ')).attr('title', names.join(', '));
        $container.toggleClass('msg-has-recipients', names.length > 0);
    }

    $recipients.on('change', function () {
        syncStaffLock();
        renderSummary();
    });
    syncStaffLock();
    renderSummary();

    $('#message_form').on('submit', function (e) {
        let selected = $recipients.val() || [];
        selected = selected.filter(function (val) {
            return val !== allOptionValue;
        });
        $recipients.val(selected);

        if (!selected.length) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'No recipients selected',
                text: 'Please choose at least one recipient.'
            });
        }
    });
});
</script>
@endpush

@if(session()->has('deleted'))
  <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Application deleted successfully.'
    })
  </script>
@endif
@if(session()->has('sent'))
  <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Message sent successfully.'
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
