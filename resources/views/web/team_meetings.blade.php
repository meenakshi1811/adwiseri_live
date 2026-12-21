@extends('web.layout.main')

@section('main-section')
@push('css')
<style>
  .team-meeting-panel {
    max-width: 920px;
    margin: 16px auto 0;
    padding: 20px 26px 22px;
    background: var(--section-panel-bg, var(--ds-bg-soft, #F0F3FF));
    border-radius: 14px;
  }
  .team-meeting-panel .tm-row { display: flex; flex-wrap: wrap; align-items: flex-start; margin-bottom: 0.85rem; }
  .team-meeting-panel .tm-label { flex: 0 0 210px; max-width: 210px; text-align: right; padding: 0.45rem 14px 0 0; font-weight: 600; }
  .team-meeting-panel .tm-field { flex: 1 1 0; min-width: 0; }
  .team-meeting-panel .form-control,
  .team-meeting-panel .form-select { background-color: #fff; }
  .team-meeting-panel .tm-inline { display: flex; gap: 0.75rem; flex-wrap: wrap; }
  .team-meeting-panel .tm-inline > * { flex: 1 1 140px; }
  .tm-members {
    background: #fff;
    border: 1px solid #ced4da;
    border-radius: 0.375rem;
    padding: 0.5rem 0.75rem;
    max-height: 190px;
    overflow-y: auto;
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 0.25rem 1rem;
  }
  .tm-members .tm-select-all { grid-column: 1 / -1; border-bottom: 1px solid #eef0f6; padding-bottom: 0.3rem; margin-bottom: 0.2rem; font-weight: 600; }
  .tm-form-disabled { opacity: 0.6; }
  .tm-members label { display: flex; align-items: center; gap: 0.45rem; margin: 0; cursor: pointer; font-size: 0.93rem; }
  .tm-members .tm-member-role { color: #8B9BB8; font-size: 0.8rem; }
  .tm-hint { color: #6b7280; font-size: 0.82rem; margin-top: 0.3rem; }
  .tm-section-title { margin: 1.75rem 0 0.6rem; text-align: center; }
  .tm-reply { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.15rem 0.55rem; border-radius: 999px; font-size: 0.8rem; font-weight: 600; margin: 0.1rem; white-space: nowrap; }
  .tm-reply.yes { background: #E6F6EE; color: #047857; }
  .tm-reply.no { background: #FDECEC; color: #B91C1C; }
  .tm-reply.pending { background: #EEF0F6; color: #5A6275; }
  .tm-remarks { display: block; font-size: 0.78rem; color: #5A6275; font-style: italic; }
  @media (max-width: 767.98px) {
    .team-meeting-panel .tm-label { flex: 0 0 100%; max-width: 100%; text-align: left; padding: 0 0 0.3rem; }
  }
</style>
@endpush

<div class="col-lg-10 column-client">
  <div class="client-dashboard">
    <div class="client-btn d-flex justify-content-between align-items-center mb-4">
      <h3 class="text-primary text-center flex-grow-1 m-0">Communications</h3>
    </div>
    @include('partials.communication_tabs', ['activeTab' => 'team_meetings'])

    <div class="team-meeting-panel">
      <h4 class="text-primary text-center pb-1">Arrange Team Meeting</h4>
      <p class="text-muted text-center small mb-3">
        Pick the members: each gets an email and a notification with the online meeting link, and replies Yes or No with remarks.
        You are told each reply as it comes in.
      </p>

      @php $noMeetingMembers = $members->isEmpty(); @endphp
      @if($noMeetingMembers)
        {{-- The form stays on screen, greyed out, so it is clear what will be available once staff are added. --}}
        <div class="alert alert-warning d-flex align-items-center gap-2 py-2 mb-3" role="alert">
          <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
          <span>There is no User (Staff member) added to invite to a meeting yet.</span>
        </div>
      @endif
      <form method="POST" action="{{ route('team_meetings.store') }}" id="team-meeting-form" @if($noMeetingMembers) aria-disabled="true" @endif>
        @csrf
        <fieldset @if($noMeetingMembers) disabled class="tm-form-disabled" @endif>
        <div class="tm-row">
          <label class="tm-label" for="tm-title">Meeting Title</label>
          <div class="tm-field">
            <input type="text" id="tm-title" name="title" class="form-control" maxlength="150" required value="{{ old('title') }}" placeholder="e.g. Weekly team catch-up">
            @error('title')<span class="text-danger small">{{ $message }}</span>@enderror
          </div>
        </div>

        <div class="tm-row">
          <span class="tm-label">Members</span>
          <div class="tm-field">
            @php
                $oldMembers = array_map('intval', (array) old('members', []));
                // Only one member (e.g. a Solo plan with one staff member): no Select All, and that member is ticked already.
                if ($members->count() === 1 && !old('members')) {
                    $oldMembers = [(int) $members->first()->id];
                }
            @endphp
            <div class="tm-members">
              @if($members->count() >= 2)
              <label class="tm-select-all"><input type="checkbox" class="form-check-input m-0" id="tm-select-all"> Select All</label>
              @endif
              @if($noMeetingMembers)
                <span class="text-muted">No members to invite yet.</span>
              @endif
              @foreach($members as $member)
                <label>
                  <input type="checkbox" class="form-check-input m-0 tm-member" name="members[]" value="{{ $member->id }}" {{ in_array((int) $member->id, $oldMembers, true) ? 'checked' : '' }}>
                  <span>{{ $member->name }} <span class="tm-member-role">({{ empty($member->added_by) ? 'Subscriber' : 'User' }})</span></span>
                </label>
              @endforeach
            </div>
            @error('members')<span class="text-danger small">{{ $message }}</span>@enderror
          </div>
        </div>

        <div class="tm-row">
          <span class="tm-label">Date &amp; Time</span>
          <div class="tm-field">
            <div class="tm-inline">
              <input type="date" name="meeting_date" class="form-control" min="{{ now()->toDateString() }}" required value="{{ old('meeting_date') }}" aria-label="Meeting date">
              <input type="time" name="meeting_time" class="form-control" required value="{{ old('meeting_time') }}" aria-label="Meeting time">
              <select name="duration_minutes" class="form-select" aria-label="Duration">
                @foreach([15, 30, 45, 60, 90, 120] as $minutes)
                  <option value="{{ $minutes }}" {{ (int) old('duration_minutes', 30) === $minutes ? 'selected' : '' }}>{{ $minutes }} minutes</option>
                @endforeach
              </select>
            </div>
            @error('meeting_date')<span class="text-danger small d-block">{{ $message }}</span>@enderror
            @error('meeting_time')<span class="text-danger small d-block">{{ $message }}</span>@enderror
          </div>
        </div>

        <div class="tm-row">
          <label class="tm-label" for="tm-agenda">Agenda</label>
          <div class="tm-field">
            <textarea id="tm-agenda" name="agenda" class="form-control" rows="3" maxlength="2000" placeholder="Optional: what the meeting is about">{{ old('agenda') }}</textarea>
            <div class="tm-hint"><i class="fa-solid fa-video me-1"></i>An online meeting link (Jitsi Meet, free, works in the browser) is created and sent with the invitation.</div>
          </div>
        </div>

        <div class="text-center">
          <button type="submit" class="btn btn-primary px-4" id="tm-submit">Send Invitations</button>
        </div>
        </fieldset>
      </form>
    </div>

    <h5 class="text-primary tm-section-title">Meetings I Arranged</h5>
    <div class="table-wrapper">
      <table class="fl-table table table-hover p-0 m-0 w-100">
        <thead>
          <tr>
            <th class="p-1 text-center">Date</th>
            <th class="p-1 text-center">Time</th>
            <th class="p-1 text-center">Meeting</th>
            <th class="p-1 text-center">Members &amp; Replies</th>
            <th class="p-1 text-center">Online Meeting</th>
          </tr>
        </thead>
        <tbody>
          @forelse($arranged as $meeting)
            <tr>
              <td class="p-1 text-center">{{ $meeting->dateLabel() }}</td>
              <td class="p-1 text-center">{{ $meeting->timeLabel() }}<span class="d-block small text-muted">{{ $meeting->duration_minutes }} min</span></td>
              <td class="p-1 text-center">{{ $meeting->title }}</td>
              <td class="p-1 text-start">
                @foreach($meeting->invitees as $invitee)
                  <div class="mb-1">
                    <span class="tm-reply {{ $invitee->response }}">{{ optional($invitee->user)->name ?? 'User' }}: {{ $invitee->responseLabel() }}</span>
                    @if($invitee->remarks)<span class="tm-remarks">“{{ $invitee->remarks }}”</span>@endif
                  </div>
                @endforeach
              </td>
              <td class="p-1 text-center">
                @if($meeting->status === \App\Models\TeamMeeting::STATUS_CANCELLED)
                  <span class="text-muted small">Cancelled</span>
                @else
                  <a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">Join</a>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="p-2 text-center text-muted">No meetings arranged yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <h5 class="text-primary tm-section-title">My Invitations</h5>
    <div class="table-wrapper mb-3">
      <table class="fl-table table table-hover p-0 m-0 w-100">
        <thead>
          <tr>
            <th class="p-1 text-center">Date</th>
            <th class="p-1 text-center">Time</th>
            <th class="p-1 text-center">Meeting</th>
            <th class="p-1 text-center">Arranged By</th>
            <th class="p-1 text-center">My Reply</th>
            <th class="p-1 text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($invitations as $invitation)
            @php $m = $invitation->meeting; @endphp
            <tr>
              <td class="p-1 text-center">{{ $m->dateLabel() }}</td>
              <td class="p-1 text-center">{{ $m->timeLabel() }}<span class="d-block small text-muted">{{ $m->duration_minutes }} min</span></td>
              <td class="p-1 text-center">{{ $m->title }}</td>
              <td class="p-1 text-center">{{ optional($m->organiser)->name }}</td>
              <td class="p-1 text-center">
                <span class="tm-reply {{ $invitation->response }}">{{ $invitation->responseLabel() }}</span>
                @if($invitation->remarks)<span class="tm-remarks">“{{ $invitation->remarks }}”</span>@endif
              </td>
              <td class="p-1 text-center">
                @if(!$m->hasStarted() && $m->status !== \App\Models\TeamMeeting::STATUS_CANCELLED)
                  <a href="{{ $replyUrls[$invitation->id] }}" class="btn btn-sm btn-outline-primary">{{ $invitation->response === 'pending' ? 'Reply' : 'Change Reply' }}</a>
                @endif
                @if($m->status !== \App\Models\TeamMeeting::STATUS_CANCELLED)
                  <a href="{{ $m->meeting_link }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">Join</a>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="p-2 text-center text-muted">No meeting invitations yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var all = document.getElementById('tm-select-all');
  var boxes = Array.prototype.slice.call(document.querySelectorAll('.tm-member'));
  function syncAll() {
    if (!all) { return; }
    var checked = boxes.filter(function (b) { return b.checked; }).length;
    all.checked = checked > 0 && checked === boxes.length;
    all.indeterminate = checked > 0 && checked < boxes.length;
  }
  if (all) {
    all.addEventListener('change', function () {
      boxes.forEach(function (b) { b.checked = all.checked; });
    });
    boxes.forEach(function (b) { b.addEventListener('change', syncAll); });
    syncAll();
  }

  var form = document.getElementById('team-meeting-form');
  if (form) {
    form.addEventListener('submit', function (e) {
      if (!boxes.some(function (b) { return b.checked; })) {
        e.preventDefault();
        Swal.fire({ icon: 'warning', title: 'No members selected', text: 'Please choose at least one member.' });
        return;
      }
      var btn = document.getElementById('tm-submit');
      btn.disabled = true;
      btn.textContent = 'Sending…';
    });
  }

  @if(session('team_meeting_success'))
    Swal.fire({ icon: 'success', title: 'Invitations sent', text: @json(session('team_meeting_success')) });
  @elseif(session('team_meeting_warning'))
    Swal.fire({ icon: 'warning', customClass: { icon: 'adwiseri-oops-icon' }, title: 'Oops!', text: @json(session('team_meeting_warning')) });
  @endif
});
</script>
@endpush
@endsection
