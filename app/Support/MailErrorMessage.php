<?php

namespace App\Support;

/**
 * Turns a mail server / transport error (SMTP codes, "Expected response code 354 but got 503 ...")
 * into a short reason a non-technical user understands. The full error still goes to the log
 * where it is caught; only this short reason is shown on screen.
 */
class MailErrorMessage
{
    public const INVALID = 'the email address is not valid';
    public const NOT_FOUND = 'this email address does not exist or cannot receive emails';
    public const MAILBOX_FULL = "the recipient's mailbox is full";
    public const TOO_LARGE = "the attachment is too large for the recipient's mail server";
    public const SERVICE = 'our email service needs attention, please contact support';
    public const UNREACHABLE = 'our mail server could not be reached, please try again later';
    public const BUSY = "the recipient's mail server is busy, please try again later";
    public const UNKNOWN = 'the email could not be delivered';

    /**
     * @param  \Throwable|string|null  $error
     */
    public static function reason($error): string
    {
        $text = $error instanceof \Throwable ? $error->getMessage() : (string) $error;
        $text = strtolower(trim($text));

        if ($text === '') {
            return self::UNKNOWN;
        }

        $has = static function (array $needles) use ($text): bool {
            foreach ($needles as $needle) {
                if (str_contains($text, $needle)) {
                    return true;
                }
            }

            return false;
        };

        // Badly formed address, rejected before anything was sent.
        if ($has(['does not comply with addr-spec', 'rfc 2822', 'rfc 5322', 'invalid address', 'is not a valid email', 'invalid email'])) {
            return self::INVALID;
        }
        if ($has(['message size', 'too large', 'size limit', 'exceeds the maximum'])) {
            return self::TOO_LARGE;
        }
        if ($has(['over quota', 'quota exceeded', 'mailbox full', 'mailbox is full', 'insufficient storage'])) {
            return self::MAILBOX_FULL;
        }
        // Our own SMTP login / setup.
        if ($has(['535', 'authentication', 'username and password', 'auth login', 'not authenticated', 'sender address rejected'])) {
            return self::SERVICE;
        }
        if ($has(['connection could not be established', 'connection refused', 'timed out', 'unable to connect', 'getaddrinfo', 'network is unreachable', 'connection reset'])) {
            return self::UNREACHABLE;
        }
        // The recipient's server refused the address (unknown user, no such domain, all RCPT rejected).
        if ($has(['rcpt', 'user unknown', 'unknown user', 'no such user', 'does not exist', 'mailbox unavailable', 'recipient address rejected',
            'domain may not exist', 'unrouteable', 'host or domain name not found', 'domain not found', 'address rejected', ' 550', '"550', ' 551', ' 553', '"553'])) {
            return self::NOT_FOUND;
        }
        if ($has(['421', '450', '451', '452', 'try again later', 'rate limit', 'too many'])) {
            return self::BUSY;
        }

        return self::UNKNOWN;
    }
}
