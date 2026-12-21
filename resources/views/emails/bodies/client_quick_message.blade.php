{{-- Client Profile > Message Panel: the message a consultancy sends to its client. --}}
<p>Dear {{ $clientName !== '' ? $clientName : 'Client' }},</p>
<div style="margin:0 0 12px;padding:12px 14px;border-left:4px solid #695EEE;background:#f8f9ff;white-space:pre-line;">{{ $messageText }}</div>
<p>You can reply to this email to answer us.</p>
<p>Kind regards,<br>{{ $senderName ? $senderName . ', ' : '' }}{{ $business }}</p>
