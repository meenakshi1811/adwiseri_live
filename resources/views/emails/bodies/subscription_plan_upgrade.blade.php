<p style="margin:0 0 12px 0;"><strong>Hello {{ $subscriberName }},</strong></p>
<p style="margin:0 0 16px 0;">We are pleased to confirm that your subscription has been upgraded from {{ strtoupper((string) $oldPlanName) }} to {{ strtoupper((string) $planDetails) }}. The benefits of your new plan are available straight away.</p>
@if(!empty($summary))
{{-- Upgrade summary: the new plan's price, the pro-rated credit for the old plan's unused days, and what was paid. --}}
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin:0 0 16px 0;font-size:14px;line-height:1.6;">
    @foreach($summary as $label => $value)
    <tr>
        <td style="padding:10px 12px;border:1px solid #e5e7eb;background:#f9fafb;font-weight:600;width:38%;vertical-align:top;">{{ $label }}</td>
        <td style="padding:10px 12px;border:1px solid #e5e7eb;vertical-align:top;{{ $label === 'Amount Paid' ? 'font-weight:700;' : '' }}">{{ $value }}</td>
    </tr>
    @endforeach
</table>
@else
<p style="margin:0 0 8px 0;"><strong>Plan:</strong> {{ $planDetails }}</p>
<p style="margin:0 0 8px 0;"><strong>Validity:</strong> {{ $validityDuration }}</p>
@if(isset($paidAmount) && $paidAmount !== null && $paidAmount !== '')
<p style="margin:0 0 16px 0;"><strong>Paid Amount:</strong> USD {{ number_format((float) $paidAmount, 2) }}</p>
@endif
@endif
<p style="margin:0 0 16px 0;">Your invoice is attached to this email. Thank you for growing with Adwiseri.</p>
@include('emails.partials.signature')
