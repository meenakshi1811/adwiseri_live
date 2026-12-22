<?php

namespace App\Support;

/**
 * Partly hides business-critical contact details in lists (Admin > Subscribers): enough to recognise
 * the subscriber, not enough to copy. The full details stay on the subscriber's own page.
 */
class Mask
{
    /** "law1@adwiseri.com" -> "la••@adwiseri.com" */
    public static function email(?string $email): string
    {
        $email = trim((string) $email);
        if ($email === '' || !str_contains($email, '@')) {
            return $email === '' ? '' : self::middle($email, 2, 0);
        }
        [$local, $domain] = explode('@', $email, 2);
        $keep = mb_strlen($local) > 3 ? 2 : 1;

        return mb_substr($local, 0, $keep) . str_repeat('•', max(2, mb_strlen($local) - $keep)) . '@' . $domain;
    }

    /** "+44 3456 437855" -> "+44 •••• ••7855": dial code and last 4 digits only. */
    public static function phone(?string $phone): string
    {
        $phone = trim((string) $phone);
        if ($phone === '') {
            return '';
        }
        $digitsSeen = 0;
        $totalDigits = preg_match_all('/\d/', $phone);
        $keepStart = str_starts_with($phone, '+') ? min(3, max(0, $totalDigits - 4)) : 0;
        $out = '';
        foreach (preg_split('//u', $phone, -1, PREG_SPLIT_NO_EMPTY) as $char) {
            if (ctype_digit($char)) {
                $digitsSeen++;
                $out .= ($digitsSeen <= $keepStart || $digitsSeen > $totalDigits - 4) ? $char : '•';
            } else {
                $out .= $char;
            }
        }

        return $out;
    }

    private static function middle(string $text, int $keepStart, int $keepEnd): string
    {
        $length = mb_strlen($text);
        if ($length <= $keepStart + $keepEnd) {
            return $text;
        }

        return mb_substr($text, 0, $keepStart) . str_repeat('•', $length - $keepStart - $keepEnd) . ($keepEnd ? mb_substr($text, -$keepEnd) : '');
    }
}
