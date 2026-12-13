<?php

namespace App\Mail;

use App\Services\EmailTemplateService;
use App\Support\BrandedMail;
use App\Support\ClientAutoEmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Birthday Greeting / Visa Renewal Reminder from a subscriber to one of their clients, in the
 * subscriber's own wording (Settings > Email Templates) with their business name and contact
 * details, replies going to the subscriber.
 */
class ClientAutoEmailMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subscriber;
    public string $templateKey;
    public array $payload;

    public function __construct($subscriber, string $templateKey, array $payload)
    {
        $this->subscriber = $subscriber;
        $this->templateKey = $templateKey;
        $this->payload = $payload;
    }

    public function build()
    {
        $template = app(EmailTemplateService::class)->getTemplateForUser($this->subscriber, 'subscriber', $this->templateKey);
        $default = ClientAutoEmailTemplates::default($this->templateKey) ?? ['subject' => '', 'body' => ''];

        $subjectTemplate = trim((string) ($template?->subject ?? '')) ?: $default['subject'];
        $bodyTemplate = trim((string) ($template?->body ?? '')) ?: $default['body'];

        $subject = html_entity_decode(BrandedMail::replacePlaceholders($subjectTemplate, $this->payload), ENT_QUOTES);
        $content = BrandedMail::replacePlaceholders($bodyTemplate, $this->payload);

        $isBirthday = $this->templateKey === ClientAutoEmailTemplates::BIRTHDAY;
        $headerTitle = $isBirthday ? 'Happy Birthday' : 'Visa Renewal Reminder';
        $footerMode = 'subscriber';
        $subscriberFooter = BrandedMail::subscriberFooterContext($this->subscriber);
        // Birthday Greeting: a picture of a cake, flowers, balloons and gifts under the header, whatever
        // wording the subscriber has saved for the template.
        $heroImageUrl = $isBirthday ? ClientAutoEmailTemplates::birthdayBannerUrl() : null;
        $heroImageAlt = $isBirthday ? 'Birthday cake, flowers, balloons and gifts' : null;

        $mail = $this->subject($subject)
            ->from(
                BrandedMail::alertsFromAddress(),
                BrandedMail::alertsFromName(BrandedMail::businessName($this->subscriber))
            )
            ->view(BrandedMail::LAYOUT, compact('content', 'headerTitle', 'footerMode', 'subscriberFooter', 'heroImageUrl', 'heroImageAlt'));

        $subscriberEmail = trim((string) ($this->subscriber->email ?? ''));
        if ($subscriberEmail !== '') {
            BrandedMail::applySubscriberReplyTo($mail, $subscriberEmail, trim((string) $this->subscriber->name));
        } else {
            BrandedMail::applyDefaultReplyTo($mail);
        }

        return $mail;
    }
}
