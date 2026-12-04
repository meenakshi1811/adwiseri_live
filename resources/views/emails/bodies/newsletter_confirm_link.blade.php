<p style="margin:0 0 12px 0;"><strong>Hello,</strong></p>
<p style="margin:0 0 16px 0;">Thank you for your interest in adwiseri updates. Please confirm that you would like to receive our news, updates and offers at this email address.</p>
<p style="margin:0 0 16px 0;"><a href="{{ $confirmUrl }}" class="email-cta" style="background:#695EEE;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;display:inline-block;">Confirm My Subscription</a></p>
<p style="margin:0 0 16px 0;font-size:13px;color:#6b7280;">This link works for {{ $validDays }} days. If the button does not work, copy this link into your browser:<br><a href="{{ $confirmUrl }}" style="word-break:break-all;">{{ $confirmUrl }}</a></p>
<p style="margin:0 0 16px 0;">If you did not ask to subscribe, simply ignore this email. You will not be added to our mailing list.</p>
@include('emails.partials.signature')
