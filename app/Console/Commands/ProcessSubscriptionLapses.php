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
    protected $signature = 'subscriptions:process-lapses';

    protected $description = 'Apply the 30-day lapse term (wallet and offers cleared) and mark lost business after 60 days';

    public function handle(SubscriptionLapseService $lapses): int
    {
        $cutoff = now()->startOfDay()->subDays(SubscriptionLapseService::LAPSE_TERM_DAYS);
        $forfeited = 0;
        $lost = 0;

        User::where('user_type', 'Subscriber')
            ->whereNotNull('membership_expiry_date')
            ->whereDate('membership_expiry_date', '<', $cutoff->toDateString())
            ->orderBy('id')
            ->chunkById(200, function ($subscribers) use ($lapses, &$forfeited, &$lost) {
                foreach ($subscribers as $subscriber) {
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
