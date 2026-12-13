<?php

namespace App\Services;

use App\Models\CommissionSetting;
use App\Models\Referrals;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * Admin Settings > Commissions: the referral commission paid to subscribers and to affiliates.
 *
 * - Flat: one percentage of every payment a referred subscriber makes.
 * - Tiered: the percentage depends on the revenue the referrer has brought in so far (the total
 *   paid by the subscribers they referred, before the payment being rewarded). Each tier is
 *   stored with its upper limit; the last tier has none ("and above").
 *
 * Until the admin saves an audience, rateFor() returns null and the built-in rates in
 * commission_amount() keep applying.
 */
class CommissionSettingsService
{
    public const AUDIENCES = [
        'subscriber' => 'Subscribers',
        'affiliate' => 'Affiliates',
    ];

    public const STRUCTURES = [
        'flat' => 'Flat',
        'tiered' => 'Tiered',
    ];

    /** Revenue tiers offered when nothing is saved yet (USD, upper limits). */
    public const DEFAULT_TIER_LIMITS = [25000, 100000, 250000, null];

    /** Commission types whose payments count towards a referrer's revenue. */
    public const REVENUE_TYPES = [
        ReferralCommissionService::TYPE,
        RenewalCommissionService::TYPE,
    ];

    public function tableReady(): bool
    {
        return Schema::hasTable('commission_settings');
    }

    public function saved(string $audience): ?CommissionSetting
    {
        if (!$this->tableReady() || !isset(self::AUDIENCES[$audience])) {
            return null;
        }

        return CommissionSetting::where('audience', $audience)->first();
    }

    public static function audienceFor(User $referrer): string
    {
        return $referrer->user_type === 'Subscriber' ? 'subscriber' : 'affiliate';
    }

    /**
     * What the settings form shows for an audience: the saved values, or the built-in starting
     * point (Subscribers: flat 15%, as today; Affiliates: tiered, percentages still to be set).
     *
     * @return array{structure: string, flat_rate: float|null, tiers: list<array{up_to: float|null, rate: float|null}>, saved: bool, updated_by_name: string|null, updated_at: string|null}
     */
    public function formState(string $audience): array
    {
        $setting = $this->saved($audience);
        $defaultTiers = array_map(fn ($limit) => ['up_to' => $limit, 'rate' => null], self::DEFAULT_TIER_LIMITS);

        if (!$setting) {
            return [
                'structure' => $audience === 'subscriber' ? 'flat' : 'tiered',
                'flat_rate' => $audience === 'subscriber' ? 15.0 : null,
                'tiers' => $defaultTiers,
                'saved' => false,
                'updated_by_name' => null,
                'updated_at' => null,
            ];
        }

        $tiers = $this->normalizeTiers($setting->tiers ?? []);

        return [
            'structure' => $setting->structure,
            'flat_rate' => $setting->flat_rate,
            'tiers' => $tiers !== [] ? $tiers : $defaultTiers,
            'saved' => true,
            'updated_by_name' => $setting->updated_by_name,
            'updated_at' => optional($setting->updated_at)->format('d-m-Y H:i'),
        ];
    }

    /**
     * Tiers sorted by upper limit, the open-ended tier last.
     *
     * @return list<array{up_to: float|null, rate: float|null}>
     */
    public function normalizeTiers(array $tiers): array
    {
        $rows = [];
        foreach ($tiers as $tier) {
            if (!is_array($tier)) {
                continue;
            }
            $upTo = $tier['up_to'] ?? null;
            $rate = $tier['rate'] ?? null;
            $rows[] = [
                'up_to' => ($upTo === null || $upTo === '') ? null : round((float) $upTo, 2),
                'rate' => ($rate === null || $rate === '') ? null : round((float) $rate, 2),
            ];
        }

        usort($rows, function ($a, $b) {
            if ($a['up_to'] === null) {
                return 1;
            }
            if ($b['up_to'] === null) {
                return -1;
            }
            return $a['up_to'] <=> $b['up_to'];
        });

        return $rows;
    }

    /**
     * Checks a tier list from the form. Returns an error message, or null when it is valid:
     * at least one tier, every tier has a percentage from 0 to 100, upper limits rise, and only
     * the last tier is open-ended.
     */
    public function tierError(array $tiers): ?string
    {
        if ($tiers === []) {
            return 'Add at least one tier.';
        }

        $previous = 0.0;
        $last = count($tiers) - 1;
        foreach (array_values($tiers) as $index => $tier) {
            $number = $index + 1;
            if ($tier['rate'] === null || $tier['rate'] < 0 || $tier['rate'] > 100) {
                return "Enter a commission from 0 to 100% for tier {$number}.";
            }
            if ($index === $last) {
                if ($tier['up_to'] !== null) {
                    return 'Leave "Revenue To" empty on the last tier, so it covers everything above the tier before it.';
                }
                continue;
            }
            if ($tier['up_to'] === null || $tier['up_to'] <= $previous) {
                return "Tier {$number}: \"Revenue To\" must be higher than the tier before it.";
            }
            $previous = $tier['up_to'];
        }

        return null;
    }

    /** @param  list<array{up_to: float|null, rate: float|null}>  $tiers */
    public function save(string $audience, string $structure, ?float $flatRate, array $tiers, ?User $by): CommissionSetting
    {
        return CommissionSetting::updateOrCreate(
            ['audience' => $audience],
            [
                'structure' => $structure,
                'flat_rate' => $structure === 'flat' ? round((float) $flatRate, 2) : null,
                'tiers' => $structure === 'tiered' ? $tiers : null,
                'updated_by' => $by?->id,
                'updated_by_name' => $by?->name,
            ]
        );
    }

    /** Total paid so far by the subscribers this referrer brought in (USD). */
    public function referredRevenue(User $referrer): float
    {
        $code = trim((string) $referrer->referral);
        if ($code === '') {
            return 0.0;
        }

        return round((float) Referrals::where('referral_code', $code)
            ->whereIn('type', self::REVENUE_TYPES)
            ->sum('total_amount'), 2);
    }

    /**
     * The commission percentage for this referrer under the saved settings, or null when the
     * admin has not saved settings for their audience.
     */
    public function rateFor(User $referrer): ?float
    {
        $setting = $this->saved(self::audienceFor($referrer));
        if (!$setting) {
            return null;
        }

        if ($setting->structure === 'flat') {
            return $setting->flat_rate !== null ? (float) $setting->flat_rate : null;
        }

        return $this->tierRate($this->normalizeTiers($setting->tiers ?? []), $this->referredRevenue($referrer));
    }

    /** @param  list<array{up_to: float|null, rate: float|null}>  $tiers */
    public function tierRate(array $tiers, float $revenue): ?float
    {
        foreach ($tiers as $tier) {
            if ($tier['up_to'] === null || $revenue <= $tier['up_to']) {
                return $tier['rate'];
            }
        }

        return null;
    }
}
