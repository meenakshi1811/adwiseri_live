<?php

namespace App\Exceptions;

/**
 * The newsletter confirmation email could not be sent. $reason is short and plain
 * (App\Support\MailErrorMessage), for showing to the visitor.
 */
class SubscriptionEmailNotSent extends \RuntimeException
{
    public function __construct(public string $reason, ?\Throwable $previous = null)
    {
        parent::__construct('Newsletter confirmation email not sent: ' . $reason, 0, $previous);
    }
}
