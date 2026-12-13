<?php

namespace App\Services;

use App\Models\Offers;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * The 30-day lapse term after a subscription expires.
 *
 *   Day 0 to 30 (lapse term)  The subscriber keeps working and can still renew as a renewal.
 *   After day 30 (lapsed)     Wallet credit goes to 0 and their offers and added benefits end
 *                             (double features, extra term, analytics on, ...). They can still log in
 *                             but have no module access: they see a renewal message with a Renew button
 *                             (EnsureMembershipAccess). A purchase now counts as a new sign-up.
 *   After day 60              The subscriber counts as lost business (users.lost_business_at).
 *
 * The daily command subscriptions:process-lapses applies this to everyone; the membership middleware
 * also applies it to a lapsed user when they sign in, so it holds even if the scheduler did not run.
 * A renewal clears the lost business mark (clearOnPurchase).
 */
class SubscriptionLapseService
{
    public const LAPSE_TERM_DAYS = 30;
    public const LOST_BUSINESS_DAYS = 60;

    /** Days after expiry during which the subscriber can still download all their data (data-claim time). */
    public const DATA_CLAIM_DAYS = 60;

    /** Wallet ledger row type for the credit removed when the lapse term ends. */
    public const WALLET_FORFEIT_TYPE = 'Wallet Forfeited (Lapse Term Ended)';

    private static array $columns = [];

    /** Whole days since the subscription expired (negative before expiry), or null with no expiry date. */
    public function daysSinceExpiry(User $subscriber): ?int
    {
        if (empty($subscriber->membership_expiry_date)) {
            return null;
        }

        return (int) Carbon::parse($subscriber->membership_expiry_date)->startOfDay()
            ->diffInDays(Carbon::now()->startOfDay(), false);
    }

    public function isLapsed(User $subscriber): bool
    {
        return SubscriptionTermPricing::isSubscriptionLapsed($subscriber);
    }

    /**
     * True while the subscriber may still claim (download) their data: while the subscription runs and
     * for DATA_CLAIM_DAYS after it expires, lapse term included.
     */
    public function withinDataClaimTime(User $subscriber): bool
    {
        $days = $this->daysSinceExpiry($subscriber);

        return $days === null || $days <= self::DATA_CLAIM_DAYS;
    }

    /** The last day the data can be downloaded (expiry + 60 days), for messages. */
    public function dataClaimEnd(User $subscriber): ?Carbon
    {
        return empty($subscriber->membership_expiry_date)
            ? null
            : Carbon::parse($subscriber->membership_expiry_date)->startOfDay()->addDays(self::DATA_CLAIM_DAYS);
    }

    public function isLostBusiness(User $subscriber): bool
    {
        $days = $this->daysSinceExpiry($subscriber);

        return $days !== null && $days > self::LOST_BUSINESS_DAYS && $this->isPaidSubscriber($subscriber);
    }

    /** The date the lapse term ends (expiry + 30 days), for messages. */
    public function lapseTermEnd(User $subscriber): ?Carbon
    {
        return empty($subscriber->membership_expiry_date)
            ? null
            : Carbon::parse($subscriber->membership_expiry_date)->startOfDay()->addDays(self::LAPSE_TERM_DAYS);
    }

    /** "Active" / "In lapse term" / "Lapsed" / "Lost business" for admin lists. */
    public function statusLabel(User $subscriber): ?string
    {
        $days = $this->daysSinceExpiry($subscriber);
        if ($days === null || $days < 0 || !$this->isPaidSubscriber($subscriber)) {
            return null;
        }
        if ($days > self::LOST_BUSINESS_DAYS) {
            return 'Lost business';
        }
        if ($days > self::LAPSE_TERM_DAYS) {
            return 'Lapsed';
        }

        return 'In lapse term';
    }

    /**
     * Applies the lapse rules to one subscriber. Safe to call again: each step runs once per expiry.
     *
     * @return array{forfeited: bool, wallet_removed: float, offers_ended: int, lost_business: bool}
     */
    public function process(User $subscriber): array
    {
        $result = ['forfeited' => false, 'wallet_removed' => 0.0, 'offers_ended' => 0, 'lost_business' => false];

        if (strtolower((string) $subscriber->user_type) !== 'subscriber' || !$this->isLapsed($subscriber)) {
            return $result;
        }

        if ($this->hasColumn('users', 'lapse_forfeited_at') && !$this->alreadyDoneForThisExpiry($subscriber, 'lapse_forfeited_at')) {
            [$walletRemoved, $offersEnded] = $this->forfeit($subscriber);
            $result['forfeited'] = true;
            $result['wallet_removed'] = $walletRemoved;
            $result['offers_ended'] = $offersEnded;
        }

        if ($this->isLostBusiness($subscriber) && $this->hasColumn('users', 'lost_business_at')
            && !$this->alreadyDoneForThisExpiry($subscriber, 'lost_business_at')) {
            $subscriber->lost_business_at = now();
            $subscriber->save();
            $result['lost_business'] = true;
            $this->journey($subscriber, 'Lost Business', 'Subscription expired on '
                . Carbon::parse($subscriber->membership_expiry_date)->format('d M Y')
                . ' and was not renewed within ' . self::LOST_BUSINESS_DAYS . ' days.');
        }

        return $result;
    }

    /** A new purchase or renewal: the subscriber is no longer lost business. */
    public function clearOnPurchase(User $subscriber): void
    {
        if ($this->hasColumn('users', 'lost_business_at') && !empty($subscriber->lost_business_at)) {
            $subscriber->lost_business_at = null;
        }
    }

    /** @return array{0: float, 1: int} wallet removed, offers ended */
    private function forfeit(User $subscriber): array
    {
        $walletRemoved = 0.0;
        $offersEnded = 0;

        DB::transaction(function () use ($subscriber, &$walletRemoved, &$offersEnded) {
            $previous = round((float) $subscriber->wallet, 2);
            if ($previous > 0) {
                $walletRemoved = $previous;
                app(WalletLedgerService::class)->recordSubscriptionDebit($subscriber, $previous, $previous, 0.0, self::WALLET_FORFEIT_TYPE);
            }
            $subscriber->wallet = 0;
            $subscriber->lapse_forfeited_at = now();
            $subscriber->save();

            // Staff accounts never hold wallet credit, but keep them in step.
            User::where('added_by', $subscriber->id)->where('wallet', '>', 0)->update(['wallet' => 0]);

            if ($this->hasColumn('offers', 'forfeited_at')) {
                $offersEnded = Offers::where('user_id', $subscriber->id)
                    ->whereNull('forfeited_at')
                    ->update(['forfeited_at' => now()]);
            }
        });

        if ($walletRemoved > 0) {
            $subscriber->refresh();
            app(WalletAlertService::class)->removed($subscriber, $walletRemoved,
                "You haven't renewed your subscription within " . self::LAPSE_TERM_DAYS . ' days after expiry.');
        }

        $this->journey($subscriber, 'Lapse Term Ended', 'Not renewed within ' . self::LAPSE_TERM_DAYS
            . ' days of expiry. Wallet credit of USD ' . number_format($walletRemoved, 2) . ' and '
            . $offersEnded . ' offer(s)/benefit(s) removed.');

        return [$walletRemoved, $offersEnded];
    }

    /** True when the step already ran after the current expiry date (a renewal moves the expiry on). */
    private function alreadyDoneForThisExpiry(User $subscriber, string $column): bool
    {
        if (empty($subscriber->{$column})) {
            return false;
        }

        return Carbon::parse($subscriber->{$column})->gte(Carbon::parse($subscriber->membership_expiry_date)->startOfDay());
    }

    private function isPaidSubscriber(User $subscriber): bool
    {
        $plan = strtolower(trim((string) $subscriber->membership));

        return $plan !== '' && !in_array($plan, ['free', 'free plan'], true);
    }

    private function journey(User $subscriber, string $type, string $detail): void
    {
        try {
            app(UserJourneyLogService::class)->logSubscriptionEvent($subscriber, 'Subscription', $type, $detail, (int) $subscriber->id);
        } catch (\Throwable $e) {
            Log::warning('Lapse journey log failed', ['user_id' => $subscriber->id, 'error' => $e->getMessage()]);
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!array_key_exists($key, self::$columns)) {
            try {
                self::$columns[$key] = Schema::hasColumn($table, $column);
            } catch (\Throwable $e) {
                self::$columns[$key] = false;
            }
        }

        return self::$columns[$key];
    }
}
