<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Team Meeting Reply</title>
    <style>
        body { margin: 0; font-family: 'Lato', Arial, sans-serif; background: #F0F3FF; color: #1f2937; }
        .wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; }
        .card { width: 100%; max-width: 560px; background: #fff; border-radius: 14px; box-shadow: 0 10px 30px rgba(17, 24, 39, 0.08); padding: 28px 30px; box-sizing: border-box; }
        h1 { margin: 0 0 6px; font-size: 24px; color: #695EEE; text-align: center; }
        .sub { margin: 0 0 18px; text-align: center; color: #5A6275; }
        .details { background: #F0F3FF; border-radius: 10px; padding: 12px 16px; margin-bottom: 18px; line-height: 1.7; font-size: 15px; }
        .details strong { display: inline-block; min-width: 92px; }
        .details a { color: #695EEE; word-break: break-all; }
        .choices { display: flex; gap: 12px; margin-bottom: 14px; }
        .choice { flex: 1; position: relative; }
        .choice input { position: absolute; opacity: 0; }
        .choice span { display: block; text-align: center; padding: 12px; border: 2px solid #E2E6F0; border-radius: 10px; font-weight: 700; cursor: pointer; }
        .choice input:checked + span.yes { border-color: #695EEE; background: #695EEE; color: #fff; }
        .choice input:checked + span.no { border-color: #dc2626; background: #dc2626; color: #fff; }
        .choice input:focus-visible + span { outline: 2px solid #1f2937; outline-offset: 2px; }
        label.remarks { display: block; font-weight: 600; margin-bottom: 6px; }
        textarea { width: 100%; box-sizing: border-box; min-height: 90px; border: 1px solid #ced4da; border-radius: 8px; padding: 10px; font: inherit; }
        .btn { display: block; width: 100%; margin-top: 16px; background: #695EEE; color: #fff; border: 0; border-radius: 8px; padding: 12px; font-size: 16px; font-weight: 700; cursor: pointer; }
        .notice { border-radius: 10px; padding: 12px 14px; margin-bottom: 16px; text-align: center; font-weight: 600; }
        .notice.ok { background: #E6F6EE; color: #047857; }
        .notice.closed { background: #EEF0F6; color: #5A6275; }
        .error { color: #dc2626; font-size: 14px; margin: 4px 0 8px; }
        .join { text-align: center; margin-top: 16px; }
        .join a { color: #695EEE; font-weight: 700; }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <h1>Team Meeting</h1>
        <p class="sub">Invitation from <strong>{{ optional($organiser)->name }}</strong> for {{ optional($invitee->user)->name }}</p>

        <div class="details">
            <div><strong>Meeting:</strong> {{ $meeting->title }}</div>
            <div><strong>Date:</strong> {{ $meeting->dateLabel() }}</div>
            <div><strong>Time:</strong> {{ $meeting->timeLabel() }} ({{ $meeting->duration_minutes }} minutes)</div>
            @if($meeting->agenda)<div><strong>Agenda:</strong> {!! nl2br(e($meeting->agenda)) !!}</div>@endif
            <div><strong>Join online:</strong> <a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener">{{ $meeting->meeting_link }}</a></div>
        </div>

        @if($saved)
            <div class="notice ok">
                Thank you! Your reply ({{ $invitee->response === 'yes' ? 'Yes' : 'No' }}) has been sent to {{ optional($organiser)->name }}.
            </div>
        @endif

        @if($closed)
            <div class="notice closed">
                @if($meeting->status === \App\Models\TeamMeeting::STATUS_CANCELLED)
                    This meeting has been cancelled.
                @else
                    This meeting has already started, so replies are closed.
                @endif
                @if($invitee->response !== 'pending')
                    <br>Your reply: {{ $invitee->responseLabel() }}{{ $invitee->remarks ? ' — ' . $invitee->remarks : '' }}
                @endif
            </div>
        @else
            <form method="POST" action="{{ $saveUrl }}">
                @csrf
                <div class="choices" role="radiogroup" aria-label="Will you attend?">
                    <label class="choice">
                        <input type="radio" name="response" value="yes" {{ old('response', $choice) === 'yes' ? 'checked' : '' }}>
                        <span class="yes">YES, I will attend</span>
                    </label>
                    <label class="choice">
                        <input type="radio" name="response" value="no" {{ old('response', $choice) === 'no' ? 'checked' : '' }}>
                        <span class="no">NO, I cannot attend</span>
                    </label>
                </div>
                @error('response')<div class="error">{{ $message }}</div>@enderror

                <label class="remarks" for="remarks">Remarks</label>
                <textarea id="remarks" name="remarks" maxlength="1000" placeholder="Optional: e.g. I may join 10 minutes late">{{ old('remarks', $invitee->remarks) }}</textarea>
                @error('remarks')<div class="error">{{ $message }}</div>@enderror

                <button type="submit" class="btn">{{ $invitee->response === 'pending' ? 'Send Reply' : 'Update Reply' }}</button>
            </form>
        @endif

        @if($meeting->status !== \App\Models\TeamMeeting::STATUS_CANCELLED)
            <div class="join"><a href="{{ $meeting->meeting_link }}" target="_blank" rel="noopener">Open the online meeting</a></div>
        @endif
    </div>
</div>
</body>
</html>
