<?php

namespace App\Services;

use App\Mail\SubscriptionConfirmMail;
use App\Mail\SubscriptionMail;
use App\Models\EmailSubscriptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Newsletter sign-ups use double opt-in: an email is only added to the subscribers list once its
 * owner clicks the confirmation link we send to it. Until then it waits as "pending".
 */
class EmailSubscriptionService
{
    /** How long a confirmation link works. */
    public const LINK_VALID_DAYS = 7;

    /** A pending email is not sent another link within this many minutes (stops repeat-submit spam). */
    public const RESEND_COOLDOWN_MINUTES = 2;

    public const RESULT_ALREADY_SUBSCRIBED = 'already_subscribed';
    public const RESULT_CONFIRMATION_SENT = 'confirmation_sent';
    public const RESULT_CONFIRMATION_RECENTLY_SENT = 'confirmation_recently_sent';
    /** The server's database is not updated for double opt-in yet: the email went straight onto the list. */
    public const RESULT_SUBSCRIBED_DIRECTLY = 'subscribed_directly';

    public const CONFIRM_OK = 'confirmed';
    public const CONFIRM_ALREADY = 'already_confirmed';
    public const CONFIRM_EXPIRED = 'expired';
    public const CONFIRM_INVALID = 'invalid';

    public function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /**
     * Start a subscription: save the email as pending and send it a confirmation link. Nothing is
     * added to the list here. Returns one of the RESULT_* values.
     */
    public function requestSubscription(string $email): string
    {
        $email = $this->normalizeEmail($email);

        // Without the double opt-in columns (migrations not run on this server) nobody could subscribe:
        // add the email to the list directly instead, so no sign-up is lost.
        if (!$this->hasDoubleOptIn()) {
            report(new \RuntimeException('email_subscriptions is missing the double opt-in columns; run php artisan migrate. Newsletter sign-ups are added without confirmation until then.'));

            return $this->subscribeDirectly($email);
        }

        $subscription = $this->findByEmail($email);
        if ($subscription && $subscription->isSubscribed()) {
            return self::RESULT_ALREADY_SUBSCRIBED;
        }

        if ($subscription && $subscription->isPending() && $subscription->confirmation_sent_at
            && $subscription->confirmation_sent_at->gt(now()->subMinutes(self::RESEND_COOLDOWN_MINUTES))) {
            return self::RESULT_CONFIRMATION_RECENTLY_SENT;
        }

        $token = Str::random(64);
        $subscription = $subscription ?: new EmailSubscriptions(['email' => $email]);
        // An unsubscribed email signing up again also has to confirm again.
        $subscription->status = EmailSubscriptions::STATUS_PENDING;
        $subscription->confirmation_token = hash('sha256', $token);
        $subscription->confirmation_sent_at = now();
        $subscription->save();

        try {
            Mail::to($email)->send(new SubscriptionConfirmMail(
                route('email_subscription_confirm', ['token' => $token]),
                self::LINK_VALID_DAYS
            ));
        } catch (\Throwable $exception) {
            report($exception);
            // Let them try again straight away (no resend wait for a link that never went out).
            $subscription->confirmation_sent_at = null;
            $subscription->save();

            throw new \App\Exceptions\SubscriptionEmailNotSent(\App\Support\MailErrorMessage::reason($exception), $exception);
        }

        return self::RESULT_CONFIRMATION_SENT;
    }

    /**
     * The owner clicked the link: add the email to the list and send the welcome email.
     * Returns one of the CONFIRM_* values.
     */
    public function confirm(string $token): string
    {
        $this->assertSchema();
        if (strlen($token) !== 64) {
            return self::CONFIRM_INVALID;
        }

        $subscription = EmailSubscriptions::query()
            ->where('confirmation_token', hash('sha256', $token))
            ->first();
        if (!$subscription) {
            return self::CONFIRM_INVALID;
        }
        if ($subscription->isSubscribed()) {
            return self::CONFIRM_ALREADY;
        }
        if (!$subscription->confirmation_sent_at
            || $subscription->confirmation_sent_at->lt(now()->subDays(self::LINK_VALID_DAYS))) {
            return self::CONFIRM_EXPIRED;
        }

        $subscription->status = EmailSubscriptions::STATUS_SUBSCRIBED;
        $subscription->confirmed_at = now();
        $subscription->unsubscribed_at = null;
        $subscription->confirmation_token = null;
        $subscription->save();

        try {
            Mail::to($subscription->email)->send(new SubscriptionMail($subscription->email));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return self::CONFIRM_OK;
    }

    private function findByEmail(string $email): ?EmailSubscriptions
    {
        return EmailSubscriptions::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first();
    }

    private function hasDoubleOptIn(): bool
    {
        return Schema::hasTable('email_subscriptions') && Schema::hasColumn('email_subscriptions', 'confirmation_token');
    }

    private function subscribeDirectly(string $email): string
    {
        $subscription = $this->findByEmail($email);
        $hasStatus = Schema::hasColumn('email_subscriptions', 'status');
        if ($subscription && (!$hasStatus || $subscription->status === EmailSubscriptions::STATUS_SUBSCRIBED || $subscription->status === null || $subscription->status === '')) {
            return self::RESULT_ALREADY_SUBSCRIBED;
        }

        $subscription = $subscription ?: new EmailSubscriptions();
        $subscription->email = $email;
        if ($hasStatus) {
            $subscription->status = EmailSubscriptions::STATUS_SUBSCRIBED;
        }
        if (Schema::hasColumn('email_subscriptions', 'unsubscribed_at')) {
            $subscription->unsubscribed_at = null;
        }
        $subscription->save();

        try {
            Mail::to($email)->send(new SubscriptionMail($email));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return self::RESULT_SUBSCRIBED_DIRECTLY;
    }

    private function assertSchema(): void
    {
        if (!Schema::hasColumn('email_subscriptions', 'confirmation_token')) {
            throw new \RuntimeException('Email subscriptions table is missing the confirmation columns. Please run database migrations.');
        }
    }
}
