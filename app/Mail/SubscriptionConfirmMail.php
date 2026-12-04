<?php

namespace App\Mail;

use App\Support\BrandedMail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Newsletter double opt-in: the link the owner of an email clicks to join the subscribers list. */
class SubscriptionConfirmMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $confirmUrl, public int $validDays = 7)
    {
    }

    public function build()
    {
        $content = BrandedMail::renderBody('emails.bodies.newsletter_confirm_link', [
            'confirmUrl' => $this->confirmUrl,
            'validDays' => $this->validDays,
        ]);
        $headerTitle = 'Confirm Your Subscription';

        return BrandedMail::applyPlatformEnvelope(
            $this->subject('Please confirm your subscription to adwiseri updates')
                ->view(BrandedMail::LAYOUT, compact('content', 'headerTitle'))
        );
    }
}
