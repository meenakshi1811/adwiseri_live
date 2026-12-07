<?php

namespace App\Console\Commands;

use App\Mail\SubscriptionRenewalReminder;
use App\Models\User;
use App\Support\EmailAddress;
use App\Support\SubscriptionRenewalReminderSchedule;
use App\Services\ReminderScheduleService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendSubscriptionRenewalReminders extends Command
{
    protected $signature = 'subscriptions:send-reminders {--any-hour : Send now instead of waiting for 9am local time}';

    protected $description = 'Send subscription renewal reminders before expiry and weekly win-back reminders after expiry';

    /**
     * Runs hourly. Each subscriber gets the day's reminder from 9am in their own time zone (it used to
     * go at midnight UTC, i.e. the middle of the night or the evening before for many subscribers),
     * and never twice for the same day.
     */
    public function handle(ReminderScheduleService $schedule)
    {
        $maxBefore = max(SubscriptionRenewalReminderSchedule::PRE_EXPIRY_DAYS);
        $maxAfter = max(array_merge(
            SubscriptionRenewalReminderSchedule::POST_EXPIRY_WEEKLY_DAYS,
            [SubscriptionRenewalReminderSchedule::POST_EXPIRY_FINAL_DAY]
        ));

        // Everyone whose expiry is in reach of a reminder, with a day's margin for time zones.
        $subscribers = User::where('user_type', 'Subscriber')
            ->whereNotNull('membership_expiry_date')
            ->whereDate('membership_expiry_date', '>=', now()->subDays($maxAfter + 1)->toDateString())
            ->whereDate('membership_expiry_date', '<=', now()->addDays($maxBefore + 1)->toDateString())
            ->get();

        foreach ($subscribers as $subscriber) {
            $timezone = $schedule->resolveTimezone($subscriber);
            if (!$this->option('any-hour') && !$schedule->shouldRunAtScheduledTime($subscriber)) {
                continue;
            }

            $localToday = now($timezone)->startOfDay();
            $expiry = Carbon::parse(Carbon::parse($subscriber->membership_expiry_date)->toDateString(), $timezone)->startOfDay();
            $daysToExpiry = (int) $localToday->diffInDays($expiry, false);

            if ($daysToExpiry >= 0 && in_array($daysToExpiry, SubscriptionRenewalReminderSchedule::PRE_EXPIRY_DAYS, true)) {
                $this->sendOncePerDay($subscriber, $daysToExpiry, SubscriptionRenewalReminder::PHASE_PRE_EXPIRY, $localToday);
            } elseif ($daysToExpiry < 0 && in_array(-$daysToExpiry, SubscriptionRenewalReminderSchedule::POST_EXPIRY_WEEKLY_DAYS, true)) {
                $this->sendOncePerDay($subscriber, -$daysToExpiry, SubscriptionRenewalReminder::PHASE_WINBACK, $localToday);
            } elseif (-$daysToExpiry === SubscriptionRenewalReminderSchedule::POST_EXPIRY_FINAL_DAY) {
                $this->sendOncePerDay($subscriber, -$daysToExpiry, SubscriptionRenewalReminder::PHASE_WINBACK_FINAL, $localToday);
            }
        }

        return self::SUCCESS;
    }

    private function sendOncePerDay($subscriber, int $days, string $phase, Carbon $localToday): void
    {
        $key = 'subscription_reminder_sent:' . $subscriber->id . ':' . $phase . ':' . $days . ':' . $localToday->toDateString();
        if (!Cache::add($key, true, now()->addHours(36))) {
            return; // already sent today
        }
        if (!$this->sendReminder($subscriber, $days, $phase)) {
            Cache::forget($key); // try again next hour
        }
    }

    private function sendReminder($subscriber, int $days, string $phase): bool
    {
        if (!EmailAddress::isValidRecipient($subscriber->email ?? null)) {
            Log::warning('Skipping subscription reminder; invalid email.', [
                'subscriber_id' => $subscriber->id,
                'phase' => $phase,
            ]);
            return true; // nothing to retry
        }

        try {
            Mail::to($subscriber->email)->send(new SubscriptionRenewalReminder($subscriber, $days, $phase));
            $this->info("Reminder sent to {$subscriber->email} ({$phase}, {$days} days).");
            Log::info('Subscription reminder sent.', [
                'subscriber_id' => $subscriber->id,
                'email' => $subscriber->email,
                'phase' => $phase,
                'days' => $days,
            ]);
            return true;
        } catch (\Throwable $e) {
            $this->error("Failed to send reminder to {$subscriber->email}: {$e->getMessage()}");
            Log::warning('Subscription reminder failed.', [
                'subscriber_id' => $subscriber->id,
                'email' => $subscriber->email,
                'phase' => $phase,
                'days' => $days,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
