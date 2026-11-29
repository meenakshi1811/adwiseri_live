<?php

namespace App\Support;

class EmailAddress
{
    /**
     * Simple recipient check: valid format and domain contains a dot.
     */
    public static function isValidRecipient(?string $email): bool
    {
        $email = trim((string) $email);

        if ($email === '' || strpos($email, '@') === false) {
            return false;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $domain = substr(strrchr($email, '@'), 1);

        return is_string($domain) && $domain !== '' && strpos($domain, '.') !== false;
    }

    /** Placeholder and throwaway mail domains: an address there is not a real subscriber. */
    private const FAKE_DOMAINS = [
        'example.com', 'example.org', 'example.net', 'test.com', 'test.test', 'domain.com', 'email.test', 'sample.com',
        'mailinator.com', 'yopmail.com', 'guerrillamail.com', 'guerrillamail.net', '10minutemail.com', 'tempmail.com',
        'temp-mail.org', 'trashmail.com', 'sharklasers.com', 'dispostable.com', 'fakeinbox.com', 'maildrop.cc',
        'getnada.com', 'throwawaymail.com', 'mailnesia.com', 'mintemail.com', 'spamgourmet.com', 'tempail.com',
    ];

    /** Names that are only typed to get past a form. */
    private const FAKE_NAMES = ['test', 'testing', 'tester', 'dummy', 'fake', 'asdf', 'asd', 'qwerty', 'xxx', 'xyz', 'abc', 'aaa', 'noemail', 'none', 'nomail', 'null', 'na'];

    /** Common slips in popular domains => what was meant. */
    private const DOMAIN_TYPOS = [
        'gmial.com' => 'gmail.com', 'gmai.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gmail.co' => 'gmail.com',
        'gmail.con' => 'gmail.com', 'gmail.cm' => 'gmail.com', 'yahoo.con' => 'yahoo.com', 'yaho.com' => 'yahoo.com',
        'hotmail.con' => 'hotmail.com', 'hotmal.com' => 'hotmail.com', 'outlook.con' => 'outlook.com', 'outlok.com' => 'outlook.com',
    ];

    /**
     * A stricter check for addresses people type into public forms (newsletter): format, no placeholder
     * or throwaway domain, no obvious dummy name, no typo of a popular domain, and a domain that can
     * receive email (it has mail or address records in DNS).
     *
     * @return array{valid: bool, message: ?string}
     */
    public static function checkReal(?string $email, bool $checkDns = true): array
    {
        $email = self::normalize($email);
        if (!self::isValidRecipient($email)) {
            return ['valid' => false, 'message' => 'Please enter a valid email address, e.g. name@example.com.'];
        }

        [$name, $domain] = explode('@', $email, 2);

        if (isset(self::DOMAIN_TYPOS[$domain])) {
            return ['valid' => false, 'message' => 'Did you mean ' . $name . '@' . self::DOMAIN_TYPOS[$domain] . '?'];
        }
        if (preg_match('/\.(con|cmo|comm|cm|om)$/', $domain)) {
            return ['valid' => false, 'message' => 'Please check the end of the email address (did you mean .com?).'];
        }
        if (in_array($domain, self::FAKE_DOMAINS, true)) {
            return ['valid' => false, 'message' => 'Please use your real email address, not a temporary or example one.'];
        }
        if (in_array(preg_replace('/[0-9._-]+$/', '', $name), self::FAKE_NAMES, true)) {
            return ['valid' => false, 'message' => 'Please enter your real email address.'];
        }
        if ($checkDns && function_exists('checkdnsrr') && !(@checkdnsrr($domain, 'MX') || @checkdnsrr($domain, 'A'))) {
            return ['valid' => false, 'message' => 'This email domain does not seem to exist. Please check the address.'];
        }

        return ['valid' => true, 'message' => null];
    }

    public static function normalize(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    public static function domain(?string $email): string
    {
        $email = self::normalize($email);

        if ($email === '' || strpos($email, '@') === false) {
            return '';
        }

        return substr(strrchr($email, '@'), 1) ?: '';
    }

    /**
     * True when the address belongs to an internal Adwiseri mailbox domain.
     */
    public static function isInternalDomain(?string $email, ?array $internalDomains = null): bool
    {
        $domain = self::domain($email);

        if ($domain === '') {
            return false;
        }

        $internalDomains = $internalDomains ?? config('email_auto_replies.internal_domains', ['adwiseri.com']);

        foreach ($internalDomains as $internalDomain) {
            $internalDomain = strtolower(trim((string) $internalDomain));
            if ($internalDomain === '') {
                continue;
            }

            if ($domain === $internalDomain || substr($domain, -strlen('.' . $internalDomain)) === '.' . $internalDomain) {
                return true;
            }
        }

        return false;
    }

    public static function extractFromHeader(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if (preg_match('/<([^>]+)>/', $value, $matches)) {
            return self::normalize($matches[1]);
        }

        if (preg_match('/[A-Z0-9._%+\'-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $value, $matches)) {
            return self::normalize($matches[0]);
        }

        return self::normalize($value);
    }
}
