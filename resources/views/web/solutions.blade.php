@extends('web.layout.main')

{{-- Solutions page: one row per management area, with a screen of it. The footer's Solutions links open
     each row (#solution-...).
     Screenshots: put them in public/web_assets/images/solutions/ as client-management.png,
     user-management.png, application-management.png, document-management.png and
     associate-management.png. Until a file is there, its frame shows a small illustration instead. --}}
@section('main-section')
@php
    $solutions = [
        [
            'id' => 'solution-clients', 'file' => 'client-management', 'title' => 'Client Management', 'url' => 'clients',
            'line' => 'Manage all your Leads, Clients, Co-applicants and their accounts from one screen',
            'screen' => 'Clients', 'button' => 'Add Client',
            'rows' => [
                ['PS', '#695EEE', 'Priya S.', 'Lead · Student Visa enquiry', 'rev', 'Lead'],
                ['DO', '#D946EF', 'Daniel O.', 'Client · 2 co-applicants', 'ok', 'Active'],
                ['HK', '#06B6D4', 'Hana K.', 'Spouse of Kenji K.', 'sub', 'Co-applicant'],
                ['OF', '#F59E0B', 'Omar F.', 'Account · £1,200 received', 'ok', 'Paid'],
            ],
        ],
        [
            'id' => 'solution-users', 'file' => 'user-management', 'title' => 'User Management', 'url' => 'users',
            'line' => 'Add your team and control exactly what each user can see and do',
            'screen' => 'Users & Access Rights', 'button' => 'Add User',
            'rows' => [
                ['RK', '#695EEE', 'Rahul K.', 'Senior Advisor · All modules', 'ok', 'Full access'],
                ['AJ', '#D946EF', 'Anita J.', 'Case Worker · Clients, Applications', 'rev', 'Custom'],
                ['SM', '#06B6D4', 'Sam M.', 'Accounts · Invoices, Payments', 'rev', 'Custom'],
                ['LT', '#F59E0B', 'Lee T.', 'Front Desk · Enquiries', 'pend', 'Read only'],
            ],
        ],
        [
            'id' => 'solution-applications', 'file' => 'application-management', 'title' => 'Application Management', 'url' => 'applications',
            'line' => 'Open, assign and track every application from the first step to the final decision',
            'screen' => 'Applications', 'button' => 'Add Application',
            'rows' => [
                ['PS', '#695EEE', 'Priya S.', 'Student Visa · UK → 2 advisors', 'rev', 'In review'],
                ['DO', '#D946EF', 'Daniel O.', 'Work Permit · Canada', 'pend', 'Docs pending'],
                ['ML', '#06B6D4', 'Mei L.', 'Visitor Visa · Australia', 'ok', 'Approved'],
                ['OF', '#F59E0B', 'Omar F.', 'CBI Application', 'sub', 'Submitted'],
            ],
        ],
        [
            'id' => 'solution-documents', 'file' => 'document-management', 'title' => 'Document Management', 'url' => 'documents',
            'line' => 'Collect, label and find every client document in seconds, filed against its application',
            'screen' => 'Documents', 'button' => 'Send Checklist',
            'rows' => [
                ['file', '#695EEE', 'Passport.pdf', 'Identity · Priya S.', 'ok', 'Verified'],
                ['file', '#D946EF', 'Bank statement.pdf', 'Financial · Daniel O.', 'pend', 'Requested'],
                ['file', '#06B6D4', 'Offer letter.pdf', 'Education · Priya S.', 'sub', 'Uploaded'],
                ['file', '#F59E0B', 'IELTS result.pdf', 'Education · Mei L.', 'ok', 'Verified'],
            ],
        ],
        [
            'id' => 'solution-associates', 'file' => 'associate-management', 'title' => 'Associate Management', 'url' => 'associates',
            'line' => 'Manage your B2B associates and the business they refer, with their invoices and payments',
            'screen' => 'Business (Referrals)', 'button' => 'Add Business',
            'rows' => [
                ['GE', '#695EEE', 'Global Edu Partners', '3 referrals this month', 'rev', 'Associate'],
                ['GE', '#695EEE', 'Invoice ASC-104', 'Global Edu Partners · $450', 'pend', 'Due'],
                ['BP', '#06B6D4', 'Bright Path Travel', 'Referral · Visit Visa', 'sub', 'New'],
                ['BP', '#06B6D4', 'Payment ASC-098', 'Bright Path Travel · $300', 'ok', 'Paid'],
            ],
        ],
    ];
@endphp

<style>
  .ds .sol-page{padding-top:56px}
  .ds .sol-row{scroll-margin-top:calc(var(--ds-header-h, 76px) + 24px)}
  .ds .sol-row h2{font-size:clamp(24px,2.6vw,32px);line-height:1.25;letter-spacing:-.02em}
  /* Rows alternate: screen on the right, then on the left. */
  .ds .sol-row.reverse .zz-media{order:-1}
  .ds .sol-row .mock{transform:none;border-radius:18px}
  .ds .sol-row .mock-main{min-height:300px}
  .ds .sol-shot{display:block;width:100%;height:auto}
  .ds .sol-row .av .icon{width:14px;height:14px}
  /* The area opened from a footer link gets a glow around its screen. */
  .ds .sol-row:target .mock{box-shadow:0 0 0 4px rgba(105,94,238,.35),var(--ds-shadow-lg)}
  .ds .sol-row:target .ds-eyebrow{color:#fff;background:var(--ds-primary);padding:4px 10px;border-radius:999px}
  .ds .sol-cta{display:flex;justify-content:center;gap:14px;flex-wrap:wrap;margin-top:96px}
  @media (max-width:900px){.ds .sol-row.zz{grid-template-columns:minmax(0,1fr);gap:28px}.ds .sol-row.zz.reverse .zz-media{order:1}}
</style>

<div class="ds">
  <section class="section sol-page">
    <div class="wrap">
      <div class="section-head">
        <span class="ds-eyebrow">Solutions</span>
        <h1 class="ds-h2">One platform, <span class="ds-grad-text">complete practice management</span></h1>
        <p class="ds-lead">Clients, team, applications, documents and partners: each managed in its own place, all connected.</p>
      </div>

      @foreach ($solutions as $i => $solution)
        @php $shot = 'web_assets/images/solutions/' . $solution['file'] . '.png'; @endphp
        <div class="zz sol-row {{ $i % 2 ? 'reverse' : '' }}" id="{{ $solution['id'] }}">
          <div class="zz-copy">
            <span class="ds-eyebrow">{{ $solution['title'] }}</span>
            <h2>{{ $solution['line'] }}</h2>
          </div>
          <div class="zz-media">
            <div class="mock" role="img" aria-label="{{ $solution['title'] }} screen in adwiseri">
              <div class="mock-bar">
                <div class="mock-dots"><i></i><i></i><i></i></div>
                <div class="mock-url"><svg class="icon"><use href="#i-lock"/></svg>adwiseri.com/{{ $solution['url'] }}</div>
                <div style="width:47px"></div>
              </div>
              @if (file_exists(public_path($shot)))
                <img class="sol-shot" src="{{ asset($shot) }}?v={{ filemtime(public_path($shot)) }}" alt="{{ $solution['title'] }} screen" loading="lazy">
              @else
                <div class="mock-main">
                  <div class="mock-head">
                    <div><small>{{ $solution['title'] }}</small><h4>{{ $solution['screen'] }}</h4></div>
                    <span class="mock-btn"><svg class="icon"><use href="#i-plus"/></svg>{{ $solution['button'] }}</span>
                  </div>
                  <div class="panel">
                    <div class="rows">
                      @foreach ($solution['rows'] as [$initials, $colour, $name, $detail, $status, $statusLabel])
                        <div class="mrow">
                          <span class="av" style="background:{{ $colour }}">@if ($initials === 'file')<svg class="icon"><use href="#i-file"/></svg>@else{{ $initials }}@endif</span>
                          <span><b>{{ $name }}</b><small>{{ $detail }}</small></span>
                          <span class="st {{ $status }}">{{ $statusLabel }}</span>
                        </div>
                      @endforeach
                    </div>
                  </div>
                </div>
              @endif
            </div>
          </div>
        </div>
      @endforeach

      <div class="sol-cta">
        <a class="btn btn-primary" href="{{ route('get_demo') }}">Get A Demo <svg class="icon icon-arrow"><use href="#i-arrow"/></svg></a>
        <a class="btn btn-ghost" href="{{ route('membership') }}">View Price Plans</a>
      </div>
    </div>
  </section>
</div>
@endsection
