<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Membership extends Model
{
    use HasFactory;
    protected $table = "membership";
    protected $primaryKey = "id";

    /** Free plan validity meaning "forever" (Admin > Pricing Tiers): about 100 years. */
    public const FOREVER_DAYS = 36500;

    protected $fillable = [
        'plan_name',
        'display_name',
        'tagline',
        'is_active',
        'is_popular',
        'sort_order',
        'extra_features',
        'data_limit',
        'client_limit',
        'reports',
        'analytics',
        'no_of_users',
        'no_of_associates',
        'no_of_branches',
        'price_per_year',
        'validity',
        'messaging',
        'email_broadcast_limit',
        'invoicing',
        'multi_device_support',
        'secure_environment',
        'free_data_migration',
        'multi_currency_support',
    ];

    protected $casts = [
        'extra_features' => 'array',
    ];

    private static ?bool $hasTierColumns = null;

    /** True once the Pricing Tiers migration has run (is_active, sort_order, ...). */
    public static function hasTierColumns(): bool
    {
        if (self::$hasTierColumns === null) {
            try {
                self::$hasTierColumns = Schema::hasColumn('membership', 'is_active');
            } catch (\Throwable $e) {
                self::$hasTierColumns = false;
            }
        }

        return self::$hasTierColumns;
    }

    /**
     * Plans offered to customers (switched on in Admin > Pricing Tiers), in card order.
     * $alsoInclude keeps one plan by name even when it is switched off (a subscriber's own plan).
     */
    public function scopeOffered(Builder $query, ?string $alsoInclude = null): Builder
    {
        if (!self::hasTierColumns()) {
            return $query->orderBy('price_per_year')->orderBy('id');
        }

        return $query
            ->where(function (Builder $inner) use ($alsoInclude) {
                $inner->where('is_active', 1);
                if ($alsoInclude !== null && $alsoInclude !== '') {
                    $inner->orWhere('plan_name', $alsoInclude);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('price_per_year')
            ->orderBy('id');
    }

    /** The name customers see. */
    public function getDisplayNameTextAttribute(): string
    {
        $display = trim((string) ($this->attributes['display_name'] ?? ''));

        return $display !== '' ? $display : (string) $this->plan_name;
    }

    public function isFreePlan(): bool
    {
        return (float) $this->price_per_year == 0.0 || in_array($this->plan_name, ['Free', 'Free Plan'], true);
    }

    public function isForever(): bool
    {
        return (int) $this->validity >= self::FOREVER_DAYS;
    }

    /** The plan's length for display: "forever" for a free-forever plan, otherwise "N days". */
    public function validityText(): string
    {
        if ($this->isForever()) {
            return 'forever';
        }

        $days = (int) $this->validity;

        return $days . ($days === 1 ? ' day' : ' days');
    }

    /** Whether new customers can choose this plan (sign-up, upgrade). */
    public function isOffered(): bool
    {
        return !self::hasTierColumns() || (bool) ($this->attributes['is_active'] ?? true);
    }

    /** Customer-facing name for a stored plan name (users.membership), e.g. in emails and pages. */
    public static function displayNameFor(?string $planName): string
    {
        $planName = (string) $planName;
        if ($planName === '' || !self::hasTierColumns()) {
            return $planName;
        }
        static $cache = [];
        if (!array_key_exists($planName, $cache)) {
            $display = trim((string) static::where('plan_name', $planName)->value('display_name'));
            $cache[$planName] = $display !== '' ? $display : $planName;
        }

        return $cache[$planName];
    }
}
