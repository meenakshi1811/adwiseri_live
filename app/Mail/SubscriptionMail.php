<?php

namespace App\Mail;

use App\Services\EmailTemplateService;
use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SubscriptionMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?string $email = null)
    {
    }

    public function build()
    {
        $template = app(EmailTemplateService::class)->getTemplateForUser(null, 'subscriber', 'newsletter');
        $defaultSubject = 'Adwiseri - Newsletter Subscription Confirmed';
        $headerTitle = 'Newsletter Subscription';

        if ($template && !empty(trim((string) $template->body))) {
            $payload = [
                'name' => 'there',
                'email' => $this->email ?? '',
                'message' => 'Your email has been added to our Subscribers list.',
            ];
            $content = BrandedMail::replacePlaceholders($template->body, $payload);
            $templateSubject = trim((string) $template->subject);
            // The bare "Newsletter" subject reads like a broadcast, not a sign-up confirmation.
            $subject = ($templateSubject === '' || strcasecmp($templateSubject, 'Newsletter') === 0)
                ? $defaultSubject
                : BrandedMail::replacePlaceholders($templateSubject, $payload);
        } else {
            $content = BrandedMail::renderBody('emails.bodies.newsletter_confirm');
            $subject = $defaultSubject;
        }

        return BrandedMail::applyPlatformEnvelope(
            $this->subject($subject)->view(BrandedMail::LAYOUT, compact('content', 'headerTitle'))
        );
    }
}
