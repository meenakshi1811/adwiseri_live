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


<style>
.tracking-card {
    border: 0;
    border-radius: 12px;
    padding: 14px 16px;
    background: var(--ds-bg-soft, #F0F3FF);
}

/* The form sits straight on the panel (no white box of its own). */
.tracking-card .login-box {
    background: transparent !important;
    border: 0 !important;
    box-shadow: none !important;
    padding: 0 !important;
    margin: 0 !important;
    width: 100% !important;
    max-width: none !important;
}

/* Client, Application and the buttons on one line (two lines on tablets, stacked on phones),
   so the status flow below is visible without scrolling. */
.tracking-filters { --bs-gutter-x: 16px; --bs-gutter-y: 10px; }
.tracking-label {
    display: block;
    margin-bottom: 4px;
    font-weight: 600;
    color: #2f4f8f;
}

/* Caption on the same line as its select; the hint sits under the select. */
.tracking-field {
    display: flex;
    align-items: flex-start;
    gap: 10px;
}
.tracking-field .tracking-label {
    flex: 0 0 auto;
    margin: 0;
    padding-top: 7px;
    white-space: nowrap;
}
.tracking-input {
    flex: 1 1 auto;
    min-width: 0;
}
@media (max-width: 400px) {
    .tracking-field { flex-direction: column; gap: 4px; }
    .tracking-field .tracking-label { padding-top: 0; }
    .tracking-input { width: 100%; }
}

.tracking-hint {
    font-size: 12px;
    color: #6c757d;
    margin-top: 4px;
}

.tracking-action-row {
    display: flex;
    gap: 10px;
    justify-content: center;
    flex-wrap: wrap;
}
@media (min-width: 1200px) {
    .tracking-action-row { justify-content: flex-start; align-items: flex-start; }
}
.tracking-action-btn { display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
.tracking-action-btn i { font-size: 0.95em; }

.tracking-action-btn.active {
    background-color: #695EEE !important;
    color: #fff !important;
    border-color: #695EEE !important;
    box-shadow: 0 4px 10px rgba(13, 110, 253, 0.25);
}
</style>

<style id="journey-styles">
.journey {
    border: 1px solid #E3E6FA;
    border-radius: 12px;
    padding: 20px 18px 16px;
    background: #fff;
    color: #1f2a44;
    font-family: inherit;
}
.journey-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 24px;
}
.journey-summary > div {
    background: #F7F8FF;
    border: 1px solid #E3E6FA;
    border-radius: 10px;
    padding: 10px 14px;
    min-width: 0;
}
.journey-summary small {
    display: block;
    color: #7a839b;
    font-size: 12px;
    margin-bottom: 2px;
}
.journey-summary b {
    font-size: 15px;
    color: #1f2a44;
    overflow-wrap: anywhere;
}
.journey-badge {
    display: inline-block;
    border-radius: 20px;
    padding: 2px 10px;
    font-size: 13px;
    font-weight: 600;
    color: #fff;
    background: #695EEE;
}
.journey-badge.is-final { background: #22B07D; }
.journey-badge.is-stopped { background: #dc3545; }
.journey-steps {
    display: grid;
    grid-template-columns: repeat(var(--journey-cols, 7), minmax(0, 1fr));
    row-gap: 26px;
    list-style: none;
    margin: 0 auto;
    padding: 0;
    /* A short journey keeps its steps close together instead of spreading across the width. */
    max-width: calc(var(--journey-cols, 7) * 190px);
}
.journey-step {
    position: relative;
    text-align: center;
    padding: 0 6px;
    min-width: 0;
    break-inside: avoid;
    page-break-inside: avoid;
}
/* The line into each step from the one before it (not for the first step of a row). */
.journey-step::before {
    content: "";
    position: absolute;
    top: 19px;
    left: -50%;
    width: 100%;
    height: 4px;
    background: #D9DCEB;
    z-index: 0;
}
.journey-step.row-start::before { display: none; }
.journey-step.is-done::before,
.journey-step.is-current::before { background: #22B07D; }
.journey-dot {
    position: relative;
    z-index: 1;
    width: 42px;
    height: 42px;
    margin: 0 auto 10px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 15px;
    background: #fff;
    border: 3px dashed #C5CADB;
    color: #A3A9BD;
    box-sizing: border-box;
}
.journey-dot svg { width: 18px; height: 18px; display: block; }
.journey-step.is-done .journey-dot { background: #22B07D; border: 3px solid #22B07D; color: #fff; }
.journey-step.is-current .journey-dot { background: #695EEE; border: 3px solid #695EEE; color: #fff; box-shadow: 0 0 0 6px rgba(105, 94, 238, 0.22); }
.journey-step.is-current.is-final .journey-dot { background: #22B07D; border-color: #22B07D; box-shadow: 0 0 0 6px rgba(34, 176, 125, 0.22); }
.journey-step.is-current.is-stopped .journey-dot { background: #dc3545; border-color: #dc3545; box-shadow: 0 0 0 6px rgba(220, 53, 69, 0.2); }
.journey-name {
    font-weight: 700;
    font-size: 13.5px;
    line-height: 1.25;
    min-height: 34px;
    overflow-wrap: anywhere;
}
.journey-step.is-upcoming .journey-name { color: #A3A9BD; font-weight: 600; }
.journey-meta {
    font-size: 12px;
    color: #55607a;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
.journey-step.is-upcoming .journey-meta { color: #A3A9BD; }
.journey-dur {
    display: inline-block;
    margin-top: 6px;
    font-size: 11.5px;
    font-weight: 600;
    border-radius: 20px;
    padding: 2px 9px;
    background: #E7F7F0;
    color: #178a60;
}
.journey-step.is-current .journey-dur { background: #EEECFD; color: #5a4fe0; }
.journey-step.is-current.is-final .journey-dur { background: #E7F7F0; color: #178a60; }
.journey-step.is-current.is-stopped .journey-dur { background: #FCE8EA; color: #b02a37; }
.journey-note {
    margin-top: 18px;
    border-top: 1px dashed #D9DCEB;
    padding-top: 12px;
    text-align: center;
    font-size: 12.5px;
    color: #6b7590;
}
.journey-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    justify-content: center;
    font-size: 12px;
    color: #6b7590;
    margin-top: 10px;
}
.journey-legend span::before {
    content: "";
    display: inline-block;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    margin-right: 5px;
    vertical-align: -1px;
    box-sizing: border-box;
}
.journey-legend .lg-done::before { background: #22B07D; }
.journey-legend .lg-current::before { background: #695EEE; }
.journey-legend .lg-upcoming::before { border: 2px dashed #A3A9BD; }

/* Phones: the same journey as a vertical timeline. */
@media screen and (max-width: 767px) {
    .journey { padding: 16px 14px; }
    .journey-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-bottom: 18px; }
    .journey-steps { grid-template-columns: 1fr; row-gap: 0; }
    .journey-step {
        display: grid;
        grid-template-columns: 42px minmax(0, 1fr);
        column-gap: 12px;
        text-align: left;
        padding: 0 0 18px;
    }
    .journey-step::before { display: none; }
    .journey-step:not(:last-child)::after {
        content: "";
        position: absolute;
        left: 19px;
        top: 42px;
        bottom: 0;
        width: 4px;
        background: #D9DCEB;
    }
    .journey-step.next-reached::after { background: #22B07D; }
    .journey-dot { margin: 0; }
    .journey-name { min-height: 0; padding-top: 10px; }
}
@media print {
    * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
    .journey { border: 0; padding: 0; }
    .journey-name { font-size: 12px; }
    .journey-meta { font-size: 10.5px; }
    .journey-dur { font-size: 10.5px; }
}
</style>

        <div class="col-lg-10 column-client">
            <div class="client-dashboard">
                @include('partials.application_module_header', [
                    'activeTab' => 'tracking',
                    'application_roles' => $application_roles,
                    'user' => $user,
                    'clients' => $clients,
                    'applications' => $applications,
                ])


                <div class="col tracking-card">
                    <form id="registration_form" class="register-box login-box" method="POST" action="{{ route('admin_new_invoice_post') }}" onsubmit="document.getElementById('invoice_submit').setAttribute('disabled','true');">
                        @csrf
                        {{-- The page title above already says "Application Tracking". --}}
                        <div class="row tracking-filters">
                            <div class="col-12 col-md-6 col-xl tracking-field">
                                <label class="tracking-label" for="client">Client<span class="text-danger required-mark">*</span></label>
                                <div class="tracking-input">
                                <select name="client_id" id="client" required class="form-control form-select @error('client') is-invalid @enderror">
                                    <option value="">Select Client</option>
                                    {{-- Options will be loaded via AJAX --}}
                                </select>
                                <div class="tracking-hint">Only clients with applications are shown in this list.</div>
                                @error('client')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                                </div>
                            </div>
                            <!-- APPLICATION DROPDOWN -->
                            <div class="col-12 col-md-6 col-xl tracking-field">
                                <label class="tracking-label" for="application">Application<span class="text-danger required-mark">*</span></label>
                                <div class="tracking-input">
                                <select name="application" id="application" required class="form-control form-select @error('client') is-invalid @enderror">
                                    <option value="">Select Application</option>
                                </select>
                                <div class="tracking-hint">All applications related to the selected client are listed here.</div>
                                @error('client')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                                </div>
                            </div>
                            <div class="col-12 col-xl-auto tracking-action-row">
                                <button type="button" id="view_status" class="btn btn-outline-primary tracking-action-btn" onclick="viewChart(); verifyDropDowns();"><i class="fa-solid fa-diagram-project" aria-hidden="true"></i><span>View Status</span></button>
                                <button type="button" id="download_status" class="btn btn-outline-primary tracking-action-btn" onclick="downloadStatus(); verifyDropDowns();"><i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i><span>Download Status</span></button>
                                <button type="button" id="view_report" class="btn btn-outline-primary tracking-action-btn" onclick="viewReport(); verifyDropDowns();"><i class="fa-solid fa-table" aria-hidden="true"></i><span>View Table</span></button>
                            </div>
                        </div>
                    </form>
                </div>
                <center>
                    <h4 style="color:#0D6EFD" class=" text-center flex-grow-1 text-center m-0 mt-3" id="tracking_id"></h4>
                </center>
                <div class="table-wrapper" id="report_section" style="display: none;">
                    <table class="table table-hover table-bordered fl-table" id="clientTable">
                        <thead>
                        <tr>
                           <th class="text-center">Sr No.</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Dates</th>
                            <th class="text-center" data-id-hover>User</th>
                        </tr>
                        </thead>
                        <tbody id="application_table_body">

                        <tbody>
                    </table>
                </div>
                <div class="table-wrapper" id="chart_section" style="display: none;">
                    <div id="application_flow_chart" class="flow-container mt-3"></div>

                </div>
                {{-- <div class="table-btn">
                    <button>Previous</button>
                    <button>1</button>
                    <button>Next</button>
                </div> --}}
            </div>
        </div>
    </div>

  </div>

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.1/jquery.min.js">
  </script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    const STATUS_DISPLAY_MAP = {
        'Preparation': 'App. Preparation',
        'Applied': 'Applied (waiting for decision)',
        'Decision': 'Decision Made'
    };

    function getDisplayStatus(status) {
        return STATUS_DISPLAY_MAP[status] || status || '--';
    }

    function setActiveActionButton(activeButtonId) {
        $('.tracking-action-btn').removeClass('active');
        if (activeButtonId) {
            $('#' + activeButtonId).addClass('active');
        }
    }

    function viewReport() {
        setActiveActionButton('view_report');
        // Toggle buttons
        $('#view_report').prop('disabled', true);
        $('#view_status').prop('disabled', false);

        // Toggle divs
        $('#report_section').show();
        $('#chart_section').hide();
    }

    function viewChart() {
        setActiveActionButton('view_status');
        // Toggle buttons
        $('#view_status').prop('disabled', true);
        $('#view_report').prop('disabled', false);

        // Toggle divs
        $('#chart_section').show();
        $('#report_section').hide();
    }

    function getOptionNameWithoutId(optionText, optionId) {
        const trimmedText = (optionText || '').trim();
        if (!optionId) {
            return trimmedText;
        }

        return trimmedText.replace(new RegExp(`\\s*\\(${optionId}\\)\\s*$`), '').trim();
    }

    function sanitizePrintTitle(title) {
        return title.replace(/[\/:*?"<>|]/g, '').trim() || 'Application Tracking';
    }

    function downloadStatus() {
        setActiveActionButton('download_status');
        const chartContent = document.getElementById('application_flow_chart').innerHTML;
        if (!chartContent.trim()) {
            return;
        }

        const clientText = $('#client').find('option:selected').text() || '--';
        const applicationText = $('#application').find('option:selected').text() || '--';
        const selectedApplicationId = $('#application').val() || '';
        const selectedApplicationName = getOptionNameWithoutId(applicationText, selectedApplicationId) || 'Application';
        const applicationNameWithId = `${selectedApplicationName}${selectedApplicationId ? ` (${selectedApplicationId})` : ''}`;
        const trackingPdfTitle = `Application Tracking - ${applicationNameWithId}`;
        const trackingFileTitle = `${sanitizePrintTitle(trackingPdfTitle)}.PDF`;
        const trackingDisplayTitle = trackingPdfTitle;

        const journeyStyles = document.getElementById('journey-styles');
        const journeyCss = journeyStyles ? journeyStyles.textContent : '';

        const printableWindow = window.open('', '_blank');
        printableWindow.document.write(`
            <html>
                <head>
                    <title>${trackingFileTitle}</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
                        .tracking-summary { margin-bottom: 28px; text-align: center; }
                        .tracking-title { color: #163c76; font-size: 24px; font-weight: 700; margin: 0 0 10px; }
                        .summary-row { color: #222; font-size: 16px; font-weight: 600; margin-bottom: 8px; text-align: center; }
                        @page { margin: 12mm; }
                        .tracking-summary { break-inside: avoid; page-break-inside: avoid; }
                        ${journeyCss}
                    </style>
                </head>
                <body>
                    <div class="tracking-summary">
                        <h2 class="tracking-title">${trackingDisplayTitle}</h2>
                        <div class="summary-row">Client :- ${clientText}</div>
                        <div class="summary-row">Application :- ${applicationNameWithId}</div>
                    </div>
                    <div>${chartContent}</div>
                </body>
            </html>
        `);
        printableWindow.document.close();
        printableWindow.focus();
        printableWindow.print();
    }

    function formatDateRange(item) {
        const startDate = item.start_date || '--';
        const endDate = item.end_date || '';
        if (!endDate || endDate === '--') {
            return `${startDate} - `;
        }

        if (startDate === endDate) {
            return startDate;
        }

        return `${startDate} - ${endDate}`;
    }


    // Application journey: the statuses the application went through (from its history), then the
    // usual stages still to come, as one line of steps.
    const JOURNEY_MAIN_PATH = ['Client Registered', 'Client Counselled', 'Preparation', 'Appointment Booked', 'Applied', 'Decision', 'Closed'];
    const JOURNEY_NEXT_AFTER = {
        'Appeal Lodged': ['Appeal Decision', 'Closed'],
        'Appeal Decision': ['Closed'],
        'AR / JR Lodged': ['AR / JR Decision', 'Closed'],
        'AR / JR Decision': ['Closed']
    };
    const JOURNEY_STOPPED = ['Withdrawn', 'Cancelled'];
    const JOURNEY_MAX_COLS = 7;
    const JOURNEY_ICONS = {
        check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="5 12.5 10 17.5 19 7"/></svg>',
        flag: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/></svg>',
        stop: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" aria-hidden="true"><line x1="7" y1="7" x2="17" y2="17"/><line x1="17" y1="7" x2="7" y2="17"/></svg>'
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function normalizeStatus(status) {
        const value = (status || '').trim();
        return value === 'Apointment Booked' ? 'Appointment Booked' : (value || 'Client Registered');
    }

    // Dates come as dd/mm/yyyy or dd/mm/yyyy hh:mm:ss.
    function parseTrackDate(value) {
        const match = String(value || '').trim().match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?$/);
        if (!match) {
            return null;
        }
        const date = new Date(+match[3], +match[2] - 1, +match[1], +(match[4] || 0), +(match[5] || 0), +(match[6] || 0));
        return isNaN(date.getTime()) ? null : date;
    }

    function shortTrackDate(value) {
        const text = String(value || '').trim();
        if (!text || text === '--') {
            return '--';
        }
        return text.replace(/^(\d{1,2}\/\d{1,2}\/\d{4}\s+\d{1,2}:\d{2}):\d{2}$/, '$1');
    }

    function formatSpan(fromDate, toDate) {
        if (!fromDate || !toDate) {
            return '';
        }
        const ms = toDate.getTime() - fromDate.getTime();
        if (ms < 0) {
            return '';
        }
        const hours = ms / 3600000;
        if (hours < 1) {
            return 'Less than 1 hour';
        }
        if (hours < 24) {
            const h = Math.floor(hours);
            return h + (h === 1 ? ' hour' : ' hours');
        }
        const days = Math.floor(hours / 24);
        return days + (days === 1 ? ' day' : ' days');
    }

    function upcomingStagesAfter(status) {
        if (status === 'Closed' || JOURNEY_STOPPED.includes(status)) {
            return [];
        }
        if (JOURNEY_NEXT_AFTER[status]) {
            return JOURNEY_NEXT_AFTER[status].slice();
        }
        const position = JOURNEY_MAIN_PATH.indexOf(status);
        return position >= 0 ? JOURNEY_MAIN_PATH.slice(position + 1) : [];
    }

    function renderFlowChart(statuses) {
        const history = (statuses || []).map(item => Object.assign({}, item, {
            status: normalizeStatus(item.status),
            startAt: parseTrackDate(item.start_date)
        }));

        if (!history.length) {
            $('#application_flow_chart').html('');
            return;
        }

        const now = new Date();
        const first = history[0];
        const last = history[history.length - 1];
        const isFinal = last.status === 'Closed';
        const isStopped = JOURNEY_STOPPED.includes(last.status);
        const isEnded = isFinal || isStopped;

        const steps = history.map((item, index) => {
            const isCurrent = index === history.length - 1;
            let duration = '';
            if (!isCurrent) {
                duration = formatSpan(item.startAt, history[index + 1].startAt);
            } else if (!isEnded) {
                const soFar = formatSpan(item.startAt, now);
                duration = soFar ? soFar + ' so far' : '';
            } else {
                duration = isFinal ? 'Completed' : '';
            }

            return {
                state: isCurrent ? 'current' : 'done',
                status: item.status,
                date: shortTrackDate(item.start_date),
                user: item.user && item.user !== '--' ? item.user : '',
                duration: duration
            };
        });

        upcomingStagesAfter(last.status).forEach(status => {
            steps.push({ state: 'upcoming', status: status });
        });

        const cols = Math.min(steps.length, JOURNEY_MAX_COLS);
        let stepsHtml = '';
        steps.forEach((step, index) => {
            const classes = ['journey-step', 'is-' + step.state];
            if (index % cols === 0) {
                classes.push('row-start');
            }
            if (steps[index + 1] && steps[index + 1].state !== 'upcoming') {
                classes.push('next-reached');
            }
            let dot = String(index + 1);
            if (step.state === 'done') {
                dot = JOURNEY_ICONS.check;
            } else if (step.state === 'current' && isFinal) {
                classes.push('is-final');
                dot = JOURNEY_ICONS.flag;
            } else if (step.state === 'current' && isStopped) {
                classes.push('is-stopped');
                dot = JOURNEY_ICONS.stop;
            }

            let body = `<div class="journey-name">${escapeHtml(getDisplayStatus(step.status))}</div>`;
            if (step.state === 'upcoming') {
                body += '<div class="journey-meta">Pending</div>';
            } else {
                body += `<div class="journey-meta">${escapeHtml(step.date)}</div>`;
                if (step.user) {
                    body += `<div class="journey-meta">by ${escapeHtml(step.user)}</div>`;
                }
                if (step.duration) {
                    body += `<span class="journey-dur">${escapeHtml(step.duration)}</span>`;
                }
            }

            stepsHtml += `<li class="${classes.join(' ')}"${step.state === 'current' ? ' aria-current="step"' : ''}><span class="journey-dot">${dot}</span><div class="journey-body">${body}</div></li>`;
        });

        const badgeClass = isFinal ? ' is-final' : (isStopped ? ' is-stopped' : '');
        const lastEventAt = isEnded ? last.startAt : now;
        const totalTime = formatSpan(first.startAt, lastEventAt) || '--';
        const startedOn = String(first.start_date || '--').split(' ')[0] || '--';
        const lastUser = last.user && last.user !== '--' ? last.user : '--';

        const html = `
            <div class="journey">
                <div class="journey-summary">
                    <div><small>Current status</small><span class="journey-badge${badgeClass}">${escapeHtml(getDisplayStatus(last.status))}</span></div>
                    <div><small>Started on</small><b>${escapeHtml(startedOn)}</b></div>
                    <div><small>${isEnded ? 'Total time taken' : 'Total time so far'}</small><b>${escapeHtml(totalTime)}</b></div>
                    <div><small>Last updated by</small><b>${escapeHtml(lastUser)}</b></div>
                </div>
                <ol class="journey-steps" style="--journey-cols: ${cols};">${stepsHtml}</ol>
                <div class="journey-note">Appeal, AR / JR, Withdrawn and Cancelled appear on the line only if the application goes through them.</div>
                <div class="journey-legend"><span class="lg-done">Completed</span><span class="lg-current">Current stage</span>${isEnded ? '' : '<span class="lg-upcoming">Still to come</span>'}</div>
            </div>`;

        $('#application_flow_chart').html(html);
    }


    // Optional: Load "Report" view by default
    $(document).ready(function () {
        // viewReport(); // or viewChart();
    });
    $(document).ready(function () {
        // Load Clients by Subscriber
        // $('#subscriber').on('change', function () {
            document.getElementById("application").disabled = true;

            $('#client').empty().append('<option value="">Loading...</option>');
            $('#application').empty().append('<option value="">Select Application</option>');
        
            if (1==1) {
                $.ajax({
                    url: '{{ route('clients.bySubscriber', '') }}',
                    type: 'GET',
                    success: function (data) {
                        $('#client').empty().append('<option value="">Select Client</option>');
                        $.each(data, function (key, client) {
                            $('#client').append('<option value="' + client.id + '">' + client.name + ' (' + client.id + ')' + '</option>');
                        });
                    }
                });
            } else {
                $('#client').empty().append('<option value="">Select Client</option>');
            }
        // });

        // Load Applications by Client
        $('#client').on('change', function () {
            var clientId = $(this).val();
            $('#application').empty().append('<option value="">Loading...</option>');

            if (clientId) {
                $.ajax({
                    url: '{{ route('applications.byClient', '') }}/' + clientId,
                    type: 'GET',
                    success: function (data) {
                        $('#application').empty().append('<option value="">Select Application</option>');
                        $.each(data, function (key, app) {
                            $('#application').append($('<option>').val(app.id).text(app.label || (app.application_name + ' (' + app.id + ')')));
                        });
                        document.getElementById("application").disabled = false;
                    }
                });
            } else {
                $('#application').empty().append('<option value="">Select Application</option>');
            }
        });
    });
    </script>
    <script>
        function verifyDropDowns () {
            // const subscriber = $('#subscriber').val();
            const client = $('#client').val();
            const application = $('#application').val();

            if (!client || !application) {
                $('#tracking_id').text("No data found. Please select both Client and Application."); 
                $('#tracking_id').css("color", "red"); 
                $('#report_section').hide();
                $('#chart_section').hide();
                $('#view_report').prop('disabled', false);
                $('#view_status').prop('disabled', false);
                setActiveActionButton(null);
            } else {
                
                $('#tracking_id').css("color", "#0D6EFD"); 
                // You can trigger form submission or another action here
            }
        }

    </script>
    <script>
      $(document).ready(function () {
          $('#application').on('change', function () {
              const applicationId = $(this).val();
              const applicationText = $(this).find('option:selected').text();  // This gets the text of the selected option
              if (applicationId) {
                          $.ajax({
                      url: '{{ route('application.data', '') }}/' + applicationId,
                      type: 'GET',
                      success: function (data) {
                          let rows = '';

                          if (Array.isArray(data) && data.length > 0) {
                            $('#tracking_id').text(applicationText);
                            viewReport();
                            verifyDropDowns();
                          } else {
                              rows = `<tr><td colspan="4" class="text-center">No status data available for this application.</td></tr>`;
                              $('#tracking_id').text(applicationText);
                              $('#report_section').hide();
                              $('#chart_section').hide();
                          }

                          const trackedStatuses = data || [];
                          trackedStatuses.forEach(item => {
                                  rows += `
                                      <tr>
                                          <td class="text-center">${item.index}</td>
                                          <td class="text-center">${getDisplayStatus(item.status)}</td>
                                          <td class="text-center">${formatDateRange(item)}</td>
                                          <td class="text-center">${item.user}</td>
                                      </tr>
                                  `;
                              });

                          $('#application_table_body').html(rows);
                          renderFlowChart(trackedStatuses);
                      },
                      error: function () {
                          AdwiseriAlert.error('Failed to fetch application data. Please try again.');
                          $('#application_table_body').html('');
                          $('#tracking_id').text('Error loading application data');  // Fallback text in case of error
                      }
                  });
              } else {
                  $('#application_table_body').html('');
                  $('#tracking_id').text('Please select an application');
              }
          });
      });
  </script>

  <script>
    function deleteapplication(id){
        var conf = confirm('Are you sure you want to delete this application?');
        if(conf == true){
            window.location.href = "delete_application/"+id+"";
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
@if(session()->has('application_added'))
  <script>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: 'Application added successfully.'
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
