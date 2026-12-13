<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Two records behind the plan limits (OfferBenefitService):
 *
 * 1. usage_deletions: every client, staff user, associate and message that is deleted. What has been
 *    created or sent counts towards the plan's limits even after it is deleted, so a subscriber cannot
 *    delete and re-add to get round a limit. Usage = what exists + what was deleted (each counted from
 *    the start of the current term).
 *
 * 2. subscription_terms: each paid term bought (start, expiry, years). A renewal bought before expiry
 *    runs on from the old expiry date; its allowance starts then, and what was left of the old term's
 *    allowance is not carried over (leftover features end at expiry, with no 30-day grace).
 */
class UsageLedgerService
{
    public const FEATURE_CLIENTS = 'clients';
    public const FEATURE_USERS = 'users';
    public const FEATURE_ASSOCIATES = 'associates';
    public const FEATURE_MESSAGES = 'messages';

    private static ?bool $ready = null;

    public function ensureTablesExist(): bool
    {
        if (self::$ready !== null) {
            return self::$ready;
        }

        try {
            if (!Schema::hasTable('usage_deletions')) {
                Schema::create('usage_deletions', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('subscriber_id');
                    $table->string('feature', 20);
                    $table->unsignedBigInteger('record_id')->nullable();
                    $table->timestamp('record_created_at')->nullable();
                    $table->timestamp('deleted_at')->nullable();
                    $table->index(['subscriber_id', 'feature', 'record_created_at'], 'usage_deletions_lookup');
                });
            }
            if (!Schema::hasTable('subscription_terms')) {
                Schema::create('subscription_terms', function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('subscriber_id')->index();
                    $table->string('plan')->nullable();
                    $table->dateTime('starts_at');
                    $table->dateTime('expires_at');
                    $table->unsignedTinyInteger('years')->default(1);
                    $table->timestamps();
                });
            }
            self::$ready = true;
        } catch (\Throwable $e) {
            Log::warning('Usage ledger tables unavailable: ' . $e->getMessage());
            self::$ready = false;
        }

        return self::$ready;
    }

    /** Called when a counted record is deleted (model events, see AppServiceProvider). */
    public function recordDeletion(?int $subscriberId, string $feature, ?int $recordId, $recordCreatedAt): void
    {
        if (!$subscriberId || !$this->ensureTablesExist()) {
            return;
        }

        try {
            DB::table('usage_deletions')->insert([
                'subscriber_id' => $subscriberId,
                'feature' => $feature,
                'record_id' => $recordId,
                'record_created_at' => $recordCreatedAt ? Carbon::parse($recordCreatedAt) : now(),
                'deleted_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Usage deletion not recorded (' . $feature . ' ' . $recordId . '): ' . $e->getMessage());
        }
    }

    /** Deleted records of a feature that were created on or after $since (all of them when null). */
    public function deletedCount(int $subscriberId, string $feature, ?Carbon $since): int
    {
        if (!$this->ensureTablesExist()) {
            return 0;
        }

        $query = DB::table('usage_deletions')->where('subscriber_id', $subscriberId)->where('feature', $feature);
        if ($since) {
            $query->where('record_created_at', '>=', $since);
        }

        return (int) $query->count();
    }

    /** Called after a subscription purchase sets the subscriber's dates (SubscriptionCheckout). */
    public function recordTerm(User $subscriber, Carbon $startsAt, Carbon $expiresAt, int $years, ?string $plan): void
    {
        if (!$this->ensureTablesExist()) {
            return;
        }

        // Never let this break a purchase that has already been paid for.
        try {
            DB::table('subscription_terms')->insert([
                'subscriber_id' => $subscriber->id,
                'plan' => $plan,
                'starts_at' => $startsAt,
                'expires_at' => $expiresAt,
                'years' => max(1, $years),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Subscription term not recorded for subscriber ' . $subscriber->id . ': ' . $e->getMessage());
        }
    }

    /**
     * The term whose allowance applies now: ['start' => Carbon, 'years' => int], or null to use the
     * subscriber's own start / expiry dates (no recorded terms, or dates changed by hand since).
     */
    public function currentTerm(User $subscriber): ?array
    {
        if (!$this->ensureTablesExist() || empty($subscriber->membership_expiry_date)) {
            return null;
        }

        $terms = DB::table('subscription_terms')
            ->where('subscriber_id', $subscriber->id)
            ->orderByDesc('starts_at')->orderByDesc('id')
            ->get();
        if ($terms->isEmpty()) {
            return null;
        }

        // The last term bought must end on the subscriber's expiry date; otherwise the dates were
        // edited by hand and the recorded terms no longer describe the subscription.
        $latest = $terms->first();
        if (!Carbon::parse($latest->expires_at)->isSameDay(Carbon::parse($subscriber->membership_expiry_date))) {
            return null;
        }

        $now = now();
        foreach ($terms as $term) {
            if (Carbon::parse($term->starts_at)->lte($now)) {
                return ['start' => Carbon::parse($term->starts_at), 'years' => max(1, (int) $term->years)];
            }
        }

        // Every recorded term starts later (a renewal bought early): the term running now is the one
        // before it, from the subscription start to the renewal's start.
        $earliest = $terms->last();
        $nextStart = Carbon::parse($earliest->starts_at);
        $start = !empty($subscriber->membership_start_date) ? Carbon::parse($subscriber->membership_start_date) : null;
        if (!$start || $start->gte($nextStart)) {
            return null;
        }

        return ['start' => $start, 'years' => max(1, (int) round($start->floatDiffInYears($nextStart)))];
    }
}
