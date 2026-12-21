<?php

namespace App\Mail;

use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Client Profile > Message Panel: a short message from the consultancy to one of its clients, sent to
 * the client's registered email in the subscriber's name, with replies going to the subscriber.
 */
class ClientQuickMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public $subscriber,
        public $client,
        public string $messageText,
        public ?string $senderName = null,
    ) {
    }

    public function build()
    {
        $business = BrandedMail::businessName($this->subscriber);
        $content = BrandedMail::renderBody('emails.bodies.client_quick_message', [
            'clientName' => trim((string) ($this->client->name ?? '')),
            'messageText' => $this->messageText,
            'senderName' => $this->senderName,
            'business' => $business,
        ]);
        $headerTitle = 'Message from ' . $business;
        $footerMode = 'subscriber';
        $subscriberFooter = BrandedMail::subscriberFooterContext($this->subscriber);

        $mail = $this->subject('Message from ' . $business)
            ->from(BrandedMail::alertsFromAddress(), BrandedMail::alertsFromName($business))
            ->view(BrandedMail::LAYOUT, compact('content', 'headerTitle', 'footerMode', 'subscriberFooter'));

        $replyTo = trim((string) ($this->subscriber->email ?? ''));
        if ($replyTo !== '') {
            BrandedMail::applySubscriberReplyTo($mail, $replyTo, trim((string) $this->subscriber->name));
        } else {
            BrandedMail::applyDefaultReplyTo($mail);
        }

        return $mail;
    }
}
