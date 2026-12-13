<p style="margin:0 0 12px 0;">Dear {{ $member->name }},</p>
<p style="margin:0 0 16px 0;">
    <strong>{{ $organiser->name }}</strong> has invited you to an online team meeting.
    Please let them know whether you can attend.
</p>
<p style="margin:0 0 8px 0;"><strong>Meeting:</strong> {{ $meeting->title }}</p>
<p style="margin:0 0 8px 0;"><strong>Date:</strong> {{ $meeting->dateLabel() }}</p>
<p style="margin:0 0 8px 0;"><strong>Time:</strong> {{ $meeting->timeLabel() }} ({{ $meeting->duration_minutes }} minutes)</p>
@if(!empty($meeting->agenda))
<p style="margin:0 0 8px 0;"><strong>Agenda:</strong> {!! nl2br(e($meeting->agenda)) !!}</p>
@endif
<p style="margin:0 0 20px 0;"><strong>Join online:</strong> <a href="{{ $meeting->meeting_link }}">{{ $meeting->meeting_link }}</a></p>

<p style="margin:0 0 10px 0;"><strong>Will you attend?</strong></p>
<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px 0;">
    <tr>
        <td style="padding-right:14px;">
            <a href="{{ $yesUrl }}" style="background:#695EEE;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;display:inline-block;">Yes, I will attend</a>
        </td>
        <td>
            <a href="{{ $noUrl }}" style="background:#dc3545;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none;display:inline-block;">No, I cannot attend</a>
        </td>
    </tr>
</table>

<p style="margin:0 0 16px 0;">You can add remarks with your reply. {{ $organiser->name }} will be told your answer straight away.</p>
<p style="margin:0 0 16px 0;">At meeting time, open the <strong>Join online</strong> link in your browser; no download or account is needed.</p>
<p style="margin:0;">Best regards,<br><strong>{{ $organiser->name }}</strong></p>
