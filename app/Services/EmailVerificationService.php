<?php

namespace App\Services;

use App\Mail\EmailVerification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Email verification for signed-in subscribers who skipped (or missed) the OTP step at sign-up.
 * Their email is our main line of communication, so the profile shows a Verify link and, once
 * they are GRACE_DAYS past registration, a reminder pops up until they verify.
 *
 * The code lives in the cache (hashed, short-lived), so the sign-up flow's email_otp is untouched.
 */
class EmailVerificationService
{
    public const GRACE_DAYS = 7;
    public const CODE_TTL_MINUTES = 15;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_ATTEMPTS = 5;
    /** Tries at sending the code email before the user is told it failed. */
    public const SEND_ATTEMPTS = 3;

    public const SENT = 'sent';
    public const COOLDOWN = 'cooldown';
    public const FAILED = 'failed';
    public const ALREADY = 'already';

    public const OK = 'ok';
    public const WRONG = 'wrong';
    public const EXPIRED = 'expired';
    public const TOO_MANY = 'too_many';

    public function needsVerification(?User $user): bool
    {
        return $user !== null
            && strcasecmp((string) $user->user_type, 'Subscriber') === 0
            && empty($user->email_verified_at)
            && !empty($user->email);
    }

    /** Still unverified GRACE_DAYS after registering: time to start reminding. */
    public function isOverdue(?User $user): bool
    {
        if (!$this->needsVerification($user)) {
            return false;
        }
        $registered = $user->created_at ? Carbon::parse($user->created_at) : null;

        return !$registered || $registered->lte(now()->subDays(self::GRACE_DAYS));
    }

    /** @return array{0: string, 1: int} result and, for COOLDOWN, seconds left */
    public function sendCode(User $user): array
    {
        if (!$this->needsVerification($user)) {
            return [self::ALREADY, 0];
        }

        $cooldownKey = $this->key($user, 'cooldown');
        $until = (int) Cache::get($cooldownKey, 0);
        if ($until > time()) {
            return [self::COOLDOWN, $until - time()];
        }

        $code = (string) random_int(100000, 999999);

        $maildata = new \stdClass();
        $maildata->name = $user->name;
        $maildata->email = $user->email;
        $maildata->otp = $code;

        if (!$this->deliver($user, $maildata)) {
            return [self::FAILED, 0];
        }

        Cache::put($this->key($user, 'code'), [
            'hash' => Hash::make($code),
            'email' => strtolower($user->email),
            'attempts' => 0,
        ], now()->addMinutes(self::CODE_TTL_MINUTES));
        Cache::put($cooldownKey, time() + self::RESEND_COOLDOWN_SECONDS, now()->addSeconds(self::RESEND_COOLDOWN_SECONDS));

        return [self::SENT, 0];
    }

    public function confirm(User $user, string $code): string
    {
        if (!$this->needsVerification($user)) {
            return self::ALREADY;
        }

        $key = $this->key($user, 'code');
        $entry = Cache::get($key);
        if (!is_array($entry) || ($entry['email'] ?? '') !== strtolower($user->email)) {
            return self::EXPIRED;
        }
        if (($entry['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget($key);
            return self::TOO_MANY;
        }

        if (!Hash::check(trim($code), $entry['hash'])) {
            $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
            Cache::put($key, $entry, now()->addMinutes(self::CODE_TTL_MINUTES));
            return $entry['attempts'] >= self::MAX_ATTEMPTS ? self::TOO_MANY : self::WRONG;
        }

        $user->email_verified_at = now();
        $user->save();
        Cache::forget($key);
        Cache::forget($this->key($user, 'cooldown'));

        return self::OK;
    }

    /**
     * Send the code email. A mail server hiccup (dropped or timed-out SMTP connection) is retried
     * straight away on a fresh connection, so the user is not told to come back later for a blip.
     * Every failed try is logged with the mail error, so a lasting problem (login, sender address,
     * host) can be found in laravel.log.
     */
    private function deliver(User $user, \stdClass $maildata): bool
    {
        for ($attempt = 1; $attempt <= self::SEND_ATTEMPTS; $attempt++) {
            try {
                Mail::to($user->email)->send(new EmailVerification($maildata));
                return true;
            } catch (\Throwable $e) {
                Log::error('Email verification code failed for user ' . $user->id
                    . ' (try ' . $attempt . ' of ' . self::SEND_ATTEMPTS . '): '
                    . get_class($e) . ': ' . $e->getMessage());
                // Drop the possibly broken SMTP connection so the next try opens a new one.
                try {
                    app('mail.manager')->purge();
                } catch (\Throwable $ignored) {
                }
                if ($attempt < self::SEND_ATTEMPTS) {
                    usleep(400000);
                }
            }
        }

        return false;
    }

    private function key(User $user, string $what): string
    {
        return 'email_verify:' . $what . ':' . $user->id;
    }
}
