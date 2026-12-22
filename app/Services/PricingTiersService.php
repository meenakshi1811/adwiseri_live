<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\PricingSetting;
use App\Models\User;
use App\Support\BrandedMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Admin > Pricing Tiers: every plan's customer-facing name, price, limits and features, which plans
 * are offered, features added by the admin, and the last "Custom" pricing box, all on one page.
 *
 * The plan's internal name (membership.plan_name) never changes here: subscribers, offers and
 * reports are linked by it. What customers see is the display name.
 *
 * Boxes shown at the same time: at most 5 (1 free plan, the paid plans and the Custom box when it is on),
 * so 4 paid plans without the Custom box, or 3 paid plans with it.
 */
class PricingTiersService
{
    public const MAX_FREE_PLANS = 1;
    /** Most plan boxes on the Price Plans page: free + paid + the Custom box when switched on. */
    public const MAX_BOXES = 5;

    /** Limits stored on the plan and used by the app to enforce them (label, column, kind). */
    public const LIMIT_FIELDS = [
        'client_limit' => ['label' => 'Client limit', 'kind' => 'number'],
        'no_of_users' => ['label' => 'User licenses', 'kind' => 'number'],
        'no_of_associates' => ['label' => 'Associates', 'kind' => 'number'],
        'no_of_branches' => ['label' => 'Branches', 'kind' => 'number'],
        'messaging' => ['label' => 'Messages', 'kind' => 'number_or_unlimited'],
        'email_broadcast_limit' => ['label' => 'Email broadcasts / year', 'kind' => 'number'],
        'reports' => ['label' => 'Reports', 'kind' => 'text'],
        'data_limit' => ['label' => 'Data limit', 'kind' => 'text'],
    ];

    /** Included / not included features stored on the plan ("Yes" / "No"). */
    public const YES_NO_FIELDS = [
        'invoicing' => 'Invoicing',
        'analytics' => 'Analytics',
        'multi_device_support' => 'Multi-Device',
        'secure_environment' => 'Secure Environment',
        'free_data_migration' => 'Free Data Migration',
        'multi_currency_support' => 'Multi-Currency',
    ];

    public const FEATURE_TYPES = [
        'yes_no' => 'Included / Not included',
        'text' => 'Value (text or number)',
    ];

    public function ready(): bool
    {
        return Membership::hasTierColumns() && Schema::hasTable('pricing_settings');
    }

    /** @return \Illuminate\Support\Collection<int, Membership> every plan, in card order */
    public function plans()
    {
        $query = Membership::query();
        if (Membership::hasTierColumns()) {
            $query->orderBy('sort_order');
        }

        return $query->orderBy('price_per_year')->orderBy('id')->get();
    }

    public function settingsRow(): ?PricingSetting
    {
        return Schema::hasTable('pricing_settings') ? PricingSetting::first() : null;
    }

    /** @return list<array{key: string, label: string, type: string}> */
    public function features(): array
    {
        $features = [];
        foreach ((array) optional($this->settingsRow())->features as $feature) {
            if (!is_array($feature) || empty($feature['key']) || trim((string) ($feature['label'] ?? '')) === '') {
                continue;
            }
            $features[] = [
                'key' => (string) $feature['key'],
                'label' => trim((string) $feature['label']),
                'type' => isset(self::FEATURE_TYPES[$feature['type'] ?? '']) ? $feature['type'] : 'yes_no',
            ];
        }

        return $features;
    }

    /** @return array{enabled: bool, title: string, price_label: string, tagline: string, points: list<string>, email: string, button_label: string} */
    public function customPlan(): array
    {
        $saved = (array) optional($this->settingsRow())->custom_plan;
        $defaults = [
            'enabled' => false,
            'title' => 'Custom',
            'price_label' => "Let's talk",
            'tagline' => 'For larger firms and networks with specific needs.',
            'points' => [
                'Clients, users and branches sized to your firm',
                'Help moving your data across',
                'A dedicated account manager',
            ],
            'email' => BrandedMail::supportEmail(),
            'button_label' => 'Contact Us',
        ];

        $custom = array_merge($defaults, array_intersect_key($saved, $defaults));
        $custom['enabled'] = (bool) $custom['enabled'];
        $custom['points'] = array_values(array_filter(array_map('trim', (array) $custom['points']), 'strlen'));

        return $custom;
    }

    /** Today's data migration charges (USD), used until the admin saves their own. */
    public const DEFAULT_MIGRATION_STANDARD = 299;
    public const DEFAULT_MIGRATION_LARGER = 499;

    /** @return array{standard: float, larger: float, larger_note: string, show_on_price_plans: bool, saved: bool} */
    public function dataMigrationCharges(): array
    {
        $saved = Schema::hasTable('pricing_settings') && Schema::hasColumn('pricing_settings', 'data_migration')
            ? (array) optional($this->settingsRow())->data_migration
            : [];

        return [
            'standard' => (float) ($saved['standard'] ?? self::DEFAULT_MIGRATION_STANDARD),
            'larger' => (float) ($saved['larger'] ?? self::DEFAULT_MIGRATION_LARGER),
            'larger_note' => (string) ($saved['larger_note'] ?? ''),
            'show_on_price_plans' => (bool) ($saved['show_on_price_plans'] ?? false),
            'saved' => $saved !== [],
        ];
    }

    /** Checks and saves the data migration charges. Returns an error message, or null when saved. */
    public function saveDataMigrationCharges(array $input, ?User $by): ?string
    {
        foreach (['standard' => 'standard', 'larger' => 'larger clients'] as $field => $label) {
            $value = $input[$field] ?? null;
            if (!is_numeric($value) || $value < 0 || $value > 999999) {
                return "Enter the {$label} data migration charge in USD (0 or more).";
            }
        }

        $settings = PricingSetting::first() ?? new PricingSetting();
        $settings->data_migration = [
            'standard' => round((float) $input['standard'], 2),
            'larger' => round((float) $input['larger'], 2),
            'larger_note' => Str::limit(trim((string) ($input['larger_note'] ?? '')), 120, ''),
            'show_on_price_plans' => !empty($input['show_on_price_plans']),
        ];
        $settings->updated_by = $by?->id;
        $settings->updated_by_name = $by?->name;
        $settings->save();

        return null;
    }

    /** A plan's value for an added feature: bool for yes_no, string for text. */
    public static function featureValue(Membership $plan, array $feature)
    {
        $value = ((array) ($plan->extra_features ?? []))[$feature['key']] ?? null;

        return $feature['type'] === 'yes_no' ? $value === 'Yes' || $value === true : trim((string) $value);
    }

    /**
     * Checks and saves the whole page. Returns an error message, or null when saved.
     *
     * @param  array<int|string, array<string, mixed>>  $plansInput  keyed by plan id
     * @param  list<array<string, mixed>>  $featuresInput
     * @param  array<string, mixed>  $customInput
     */
    public function save(array $plansInput, array $featuresInput, array $customInput, ?User $by): ?string
    {
        $plans = Membership::whereIn('id', array_keys($plansInput))->get()->keyBy('id');
        if ($plans->isEmpty()) {
            return 'No plans to save.';
        }

        // Added features: keep the key of an existing one, make one for a new one.
        $features = [];
        foreach ($featuresInput as $feature) {
            $label = trim((string) ($feature['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = preg_match('/^f_[a-z0-9]{6,20}$/', (string) ($feature['key'] ?? '')) ? $feature['key'] : 'f_' . Str::lower(Str::random(8));
            $features[] = [
                'key' => $key,
                'label' => Str::limit($label, 80, ''),
                'type' => isset(self::FEATURE_TYPES[$feature['type'] ?? '']) ? $feature['type'] : 'yes_no',
                'client_key' => (string) ($feature['client_key'] ?? $key),
            ];
        }

        $rows = [];
        $freeOn = 0;
        $paidOn = 0;
        $popularOn = 0;
        $displayNames = [];
        foreach ($plansInput as $id => $input) {
            $plan = $plans->get((int) $id);
            if (!$plan) {
                continue;
            }
            $name = $plan->plan_name;
            $displayName = trim((string) ($input['display_name'] ?? ''));
            if ($displayName === '') {
                return "Enter a plan name for \"{$name}\".";
            }
            $lower = Str::lower($displayName);
            if (in_array($lower, $displayNames, true)) {
                return "Two plans are called \"{$displayName}\". Give each plan its own name.";
            }
            $displayNames[] = $lower;

            $price = $input['price_per_year'] ?? null;
            if (!is_numeric($price) || $price < 0 || $price > 99999999) {
                return "Enter a price of 0 or more for \"{$displayName}\".";
            }
            $price = round((float) $price, 2);
            $isFree = $price == 0.0;

            $forever = $isFree && !empty($input['forever']);
            $validity = $forever ? Membership::FOREVER_DAYS : (int) ($input['validity'] ?? 0);
            if (!$forever && ($validity < 1 || $validity > 3650)) {
                return "Enter the validity in days (1 to 3650) for \"{$displayName}\".";
            }

            $active = !empty($input['is_active']);
            if ($active) {
                $isFree ? $freeOn++ : $paidOn++;
            }
            $popular = !empty($input['is_popular']) && $active && !$isFree;
            $popularOn += $popular ? 1 : 0;

            $row = [
                'display_name' => Str::limit($displayName, 100, ''),
                'tagline' => Str::limit(trim((string) ($input['tagline'] ?? '')), 255, '') ?: null,
                'is_active' => $active ? 1 : 0,
                'is_popular' => $popular ? 1 : 0,
                'sort_order' => max(0, min(999, (int) ($input['sort_order'] ?? 0))),
                'price_per_year' => $price,
                'validity' => $validity,
            ];

            foreach (self::LIMIT_FIELDS as $column => $meta) {
                if (!Schema::hasColumn('membership', $column)) {
                    continue;
                }
                $value = trim((string) ($input[$column] ?? ''));
                if ($meta['kind'] === 'number_or_unlimited' && strcasecmp($value, 'Unlimited') === 0) {
                    $row[$column] = 'Unlimited';
                } elseif ($meta['kind'] !== 'text') {
                    if ($value === '' || !ctype_digit($value) || strlen($value) > 9) {
                        return "Enter a whole number" . ($meta['kind'] === 'number_or_unlimited' ? ' or "Unlimited"' : '')
                            . " for \"{$meta['label']}\" on \"{$displayName}\".";
                    }
                    $row[$column] = (int) $value;
                } else {
                    if ($value === '') {
                        return "Enter a value for \"{$meta['label']}\" on \"{$displayName}\".";
                    }
                    $row[$column] = Str::limit($value, 100, '');
                }
            }
            foreach (self::YES_NO_FIELDS as $column => $label) {
                if (Schema::hasColumn('membership', $column)) {
                    $row[$column] = ($input[$column] ?? 'No') === 'Yes' ? 'Yes' : 'No';
                }
            }

            $extra = [];
            $extraInput = (array) ($input['extra'] ?? []);
            foreach ($features as $feature) {
                $raw = $extraInput[$feature['client_key']] ?? null;
                $extra[$feature['key']] = $feature['type'] === 'yes_no'
                    ? (($raw === 'Yes') ? 'Yes' : 'No')
                    : Str::limit(trim((string) $raw), 60, '');
            }
            $row['extra_features'] = $extra;

            $rows[$plan->id] = $row;
        }

        if ($freeOn > self::MAX_FREE_PLANS) {
            return 'Only one free plan can be switched on.';
        }
        if ($freeOn + $paidOn === 0) {
            return 'Switch on at least one plan, or nobody will be able to subscribe.';
        }
        if ($popularOn > 1) {
            return 'Choose one "Most Popular" plan only.';
        }

        $custom = [
            'enabled' => !empty($customInput['enabled']),
            'title' => Str::limit(trim((string) ($customInput['title'] ?? '')), 60, ''),
            'price_label' => Str::limit(trim((string) ($customInput['price_label'] ?? '')), 40, ''),
            'tagline' => Str::limit(trim((string) ($customInput['tagline'] ?? '')), 160, ''),
            'points' => array_slice(array_values(array_filter(array_map(
                fn ($line) => Str::limit(trim((string) $line), 120, ''),
                preg_split('/\r\n|\r|\n/', (string) ($customInput['points'] ?? ''))
            ), 'strlen')), 0, 8),
            'email' => trim((string) ($customInput['email'] ?? '')),
            'button_label' => Str::limit(trim((string) ($customInput['button_label'] ?? '')), 40, ''),
        ];
        if ($custom['enabled']) {
            if ($custom['title'] === '') {
                return 'Enter a title for the Custom box.';
            }
            if (!filter_var($custom['email'], FILTER_VALIDATE_EMAIL)) {
                return 'Enter a valid contact email for the Custom box.';
            }
        }
        // At most 5 boxes: 4 paid plans + Free without the Custom box, 3 paid plans + Free + Custom with it.
        $maxPaid = self::MAX_BOXES - self::MAX_FREE_PLANS - ($custom['enabled'] ? 1 : 0);
        if ($paidOn > $maxPaid) {
            return $custom['enabled']
                ? 'With the Custom box shown, switch on at most ' . $maxPaid . ' paid plans (1 Free plan + ' . $maxPaid . ' paid plans + the Custom box). Switch one paid plan off, or hide the Custom box.'
                : 'Switch on at most ' . $maxPaid . ' paid plans (1 Free plan + ' . $maxPaid . ' paid plans).';
        }
        $custom['title'] = $custom['title'] ?: 'Custom';
        $custom['button_label'] = $custom['button_label'] ?: 'Contact Us';

        DB::transaction(function () use ($rows, $features, $custom, $by) {
            foreach ($rows as $id => $row) {
                Membership::where('id', $id)->update(array_merge($row, [
                    'extra_features' => json_encode($row['extra_features']),
                ]));
            }
            $settings = PricingSetting::first() ?? new PricingSetting();
            $settings->features = array_map(fn ($f) => array_intersect_key($f, array_flip(['key', 'label', 'type'])), $features);
            $settings->custom_plan = $custom;
            $settings->updated_by = $by?->id;
            $settings->updated_by_name = $by?->name;
            $settings->save();
        });

        return null;
    }
}
