<?php

namespace App\Support;

use App\Models\User;

/**
 * Referral codes: 8 characters from A-Z and 0-9 (about 2.8 trillion combinations), unique across all
 * accounts (subscribers and affiliates share one pool). The users.referral column also has a unique
 * index, so a duplicate can never be saved even if two sign-ups draw the same code at the same moment.
 *
 * Staff users have no code of their own: they share their consultancy owner's code, which pages read
 * from the owner (the subscriber), so commission always goes to the owner.
 */
class ReferralCode
{
    private const CHARS = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const LENGTH = 8;

    /** A new code that no account has yet. */
    public static function generate(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::CHARS[random_int(0, strlen(self::CHARS) - 1)];
            }
        } while (User::where('referral', $code)->exists());

        return $code;
    }
}
