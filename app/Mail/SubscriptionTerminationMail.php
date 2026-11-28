<?php

namespace App\Mail;

use App\Services\EmailTemplateService;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when adwiseri deactivates a subscriber (Admin > Subscribers), with the reason the admin gave.
 * Uses adwiseri's "Subscription Termination" template (Admin > Settings > Email Templates).
 */
class SubscriptionTerminationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $subscriberName, public string $reason)
    {
    }

    public function build()
    {
        $template = app(EmailTemplateService::class)->platformTemplate('subscription_termination');
        $data = [
            'name' => $this->subscriberName,
            'reason' => e($this->reason),
        ];
        $defaultSubject = 'Your adwiseri subscription has been deactivated';

        if ($template && trim((string) $template->body) !== '') {
            $content = BrandedMail::replacePlaceholders($template->body, $data);
            $subject = BrandedMail::replacePlaceholders($template->subject ?: $defaultSubject, $data);
        } else {
            $content = '<p>Hello ' . e($this->subscriberName) . ',</p>'
                . '<p>adwiseri has decided to deactivate your subscription.</p>'
                . '<p><strong>Reason:</strong> ' . e($this->reason) . '</p>'
                . '<p>If you would like to discuss this, please reply to this email or contact care@adwiseri.com.</p>'
                . '<p>' . BrandedMail::emailSignatureHtml() . '</p>';
            $subject = $defaultSubject;
        }

        $headerTitle = 'Subscription Deactivated';

        return BrandedMail::applyPlatformEnvelope(
            $this->subject($subject)->view(BrandedMail::LAYOUT, compact('content', 'headerTitle'))
        );
    }
}
