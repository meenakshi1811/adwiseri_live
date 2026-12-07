<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SubscriptionLapseService;
use Illuminate\Console\Command;

/**
 * Daily: subscribers more than 30 days past expiry lose their wallet credit and offers, and those
 * more than 60 days past expiry are marked as lost business. See SubscriptionLapseService.
 */
class ProcessSubscriptionLapses extends Command
{
    protected $signature = 'subscriptions:process-lapses {--any-hour : Process now instead of waiting for 9am local time}';

    protected $description = 'Apply the 30-day lapse term (wallet and offers cleared) and mark lost business after 60 days';

    public function handle(SubscriptionLapseService $lapses, \App\Services\ReminderScheduleService $schedule): int
    {
        $cutoff = now()->startOfDay()->subDays(SubscriptionLapseService::LAPSE_TERM_DAYS);
        $forfeited = 0;
        $lost = 0;

        User::where('user_type', 'Subscriber')
            ->whereNotNull('membership_expiry_date')
            ->whereDate('membership_expiry_date', '<', $cutoff->toDateString())
            ->orderBy('id')
            ->chunkById(200, function ($subscribers) use ($lapses, $schedule, &$forfeited, &$lost) {
                foreach ($subscribers as $subscriber) {
                    // Hourly; the "wallet credit has been removed" email goes from 9am the subscriber's time.
                    // process() is a no-op once done for this expiry, so later hours change nothing.
                    if (!$this->option('any-hour') && !$schedule->shouldRunAtScheduledTime($subscriber)) {
                        continue;
                    }
                    try {
                        $result = $lapses->process($subscriber);
                        $forfeited += $result['forfeited'] ? 1 : 0;
                        $lost += $result['lost_business'] ? 1 : 0;
                    } catch (\Throwable $e) {
                        $this->error('Subscriber ' . $subscriber->id . ': ' . $e->getMessage());
                    }
                }
            });

        $this->info("Lapse term ended for {$forfeited} subscriber(s); {$lost} marked as lost business.");

        return self::SUCCESS;
    }
}
