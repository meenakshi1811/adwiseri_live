<p style="margin:0 0 12px 0;">Dear {{ $data['client_first_name'] ?? $data['client_name'] ?? 'Client' }},</p>

@if(!empty($data['subscriber_footer']))
    <p style="margin:0 0 16px 0;font-size:16px;font-weight:700;color:#111827;">Documents Checklist</p>
@endif

@php
    $applicationLabel = trim(($data['country'] ?? '') . ' ' . ($data['category'] ?? ''));
    $applicationRef = trim((string) ($data['application_id'] ?? ''));
    $uploadUrl = trim((string) ($data['upload_url'] ?? ''));
    $fileName = trim((string) ($data['attachment_name'] ?? ''));
@endphp

<p style="margin:0 0 12px 0;">
    Please find attached the documents checklist for your
    <strong>{{ $applicationLabel }}</strong> application{{ $applicationRef !== '' ? ' (' . $applicationRef . ')' : '' }}.
</p>

@if(!empty($data['custom_message']))
    <p style="margin:0 0 12px 0;">{!! nl2br(e($data['custom_message'])) !!}</p>
@endif

{{-- The checklist itself, as a folder tree like the PDF: section (folder, bold) then its documents. --}}
@php
    $emailSections = collect($data['sections'] ?? [])->map(function ($section) {
        $labels = collect($section['items'] ?? [])->pluck('label')->map(fn ($l) => trim((string) $l))->filter()->values();
        return ['title' => trim((string) ($section['title'] ?? '')) ?: 'Documents', 'labels' => $labels];
    })->filter(fn ($s) => $s['labels']->isNotEmpty())->values();
@endphp
@if($emailSections->isNotEmpty())
    <p style="margin:0 0 6px 0;font-weight:700;color:#111827;">Documents required:</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;border-collapse:collapse;margin:0 0 12px 0;">
        @foreach($emailSections as $section)
            <tr>
                <td style="padding:8px 0 3px 0;font-size:14px;font-weight:700;color:#111827;">&#128193;&nbsp;{{ $section['title'] }} <span style="font-weight:400;color:#6B7280;">({{ $section['labels']->count() }})</span></td>
            </tr>
            <tr>
                <td style="padding:0 0 2px 8px;">
                    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
                        <tr>
                            <td style="border-left:1px solid #C7CBD8;padding:0 0 0 14px;">
                                @foreach($section['labels'] as $label)
                                    <div style="padding:2px 0;font-size:14px;line-height:1.5;color:#374151;">&#128196;&nbsp;{{ $label }}</div>
                                @endforeach
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        @endforeach
    </table>
@endif

@if($uploadUrl !== '')
    @include('emails.partials.document_checklist_upload', [
        'uploadUrl' => $uploadUrl,
        'fileName' => $fileName,
    ])
@else
    <p style="margin:0 0 12px 0;">
        The full checklist is attached as a PDF for your records. Please review it and send us the required documents at your earliest convenience.
    </p>
@endif

<p style="margin:16px 0 12px 0;">If you prefer, you may also reply to this email with your documents attached, or contact us if anything on the checklist is unclear.</p>

<p style="margin:0;">Regards,<br>{{ $data['subscriber_name'] ?? '' }}</p>
