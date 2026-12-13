<p style="margin:0 0 12px 0;">Dear {{ $organiser->name }},</p>
<p style="margin:0 0 16px 0;">
    <strong>{{ $member->name }}</strong> replied <strong>{{ $yes ? 'YES' : 'NO' }}</strong> to your team meeting invitation:
    {{ $yes ? 'they will attend.' : 'they cannot attend.' }}
</p>
<p style="margin:0 0 8px 0;"><strong>Meeting:</strong> {{ $meeting->title }}</p>
<p style="margin:0 0 8px 0;"><strong>Date:</strong> {{ $meeting->dateLabel() }}</p>
<p style="margin:0 0 8px 0;"><strong>Time:</strong> {{ $meeting->timeLabel() }}</p>
<p style="margin:0 0 20px 0;"><strong>Remarks:</strong> {!! $invitee->remarks ? nl2br(e($invitee->remarks)) : 'None' !!}</p>

<p style="margin:0 0 16px 0;">
    You can see every member's reply under
    <a href="{{ route('team_meetings') }}">Communications &gt; Team Meetings</a>.
</p>

<p style="margin:0;">Best regards,<br><strong>Adwiseri</strong></p>
