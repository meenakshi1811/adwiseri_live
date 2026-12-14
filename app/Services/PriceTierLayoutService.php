<?php

namespace App\Services;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Admin Settings > Price Tiers: how the price plans are laid out on the homepage and the Price Plans page.
 *
 * - tables: the 5 plan tables side by side (the current layout).
 * - boxes:  the 4 paid plans as 4 boxes, with the free plan on a slim strip above them.
 *
 * The switch is offered only where PRICE_TIER_LAYOUT_SWITCH=true is set in .env (the demo server first).
 * Everywhere else the tables layout is used and the Price Tiers tab is not shown.
 */
class PriceTierLayoutService
{
    public const LAYOUT_TABLES = 'tables';
    public const LAYOUT_BOXES = 'boxes';

    public const LAYOUTS = [
        self::LAYOUT_TABLES => '5 Tables',
        self::LAYOUT_BOXES => '4 Boxes',
    ];

    private const TABLE = 'site_settings';
    private const KEY = 'price_tier_layout';

    public function switchEnabled(): bool
    {
        return (bool) config('services.price_tiers.layout_switch', false);
    }

    /** The layout the price plans are shown in. */
    public function current(): string
    {
        if (!$this->switchEnabled()) {
            return self::LAYOUT_TABLES;
        }

        try {
            if (!Schema::hasTable(self::TABLE)) {
                return self::LAYOUT_TABLES;
            }
            $value = DB::table(self::TABLE)->where('key', self::KEY)->value('value');
        } catch (\Throwable $e) {
            return self::LAYOUT_TABLES;
        }

        return isset(self::LAYOUTS[$value]) ? $value : self::LAYOUT_TABLES;
    }

    public function save(string $layout, ?string $updatedBy = null): void
    {
        self::ensureTableExists();

        DB::table(self::TABLE)->updateOrInsert(
            ['key' => self::KEY],
            ['value' => $layout, 'updated_by' => $updatedBy, 'updated_at' => now(), 'created_at' => now()]
        );
    }

    public static function ensureTableExists(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        try {
            Schema::create(self::TABLE, function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('updated_by')->nullable();
                $table->timestamps();
            });
        } catch (\Throwable $e) {
            Log::warning('Could not create the site_settings table: ' . $e->getMessage());
            throw $e;
        }
    }
}
