<?php

namespace App\Mail;

use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells the adwiseri team that a subscriber has asked for a new type of email template. */
class EmailTemplateRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subscriberLabel,
        public string $requestedBy,
        public string $requestedByEmail,
        public string $requestText
    ) {
    }

    public function build()
    {
        $content = '<p>A subscriber has requested a new email template.</p>'
            . '<p><strong>Subscriber:</strong> ' . e($this->subscriberLabel) . '<br>'
            . '<strong>Requested by:</strong> ' . e($this->requestedBy) . ' (' . e($this->requestedByEmail) . ')</p>'
            . '<p><strong>Request:</strong></p>'
            . '<p style="white-space:pre-line;">' . e($this->requestText) . '</p>';
        $headerTitle = 'New Email Template Request';

        $mail = $this->subject('New email template request from ' . $this->subscriberLabel)
            ->view(BrandedMail::LAYOUT, compact('content', 'headerTitle'));

        // Replies go straight to the subscriber who asked.
        if ($this->requestedByEmail !== '') {
            BrandedMail::applyPlatformFrom($mail);

            return $mail->replyTo($this->requestedByEmail, $this->requestedBy);
        }

        return BrandedMail::applyPlatformEnvelope($mail);
    }
}
