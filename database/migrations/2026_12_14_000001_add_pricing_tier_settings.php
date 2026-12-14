<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin > Pricing Tiers: plans edited from one page.
 *
 * membership (one row per plan; plan_name stays the internal name subscribers are linked by):
 * - display_name: the name customers see (empty = plan_name);
 * - tagline: the "who it's for" line on the plan card;
 * - is_active: switched off = not offered for new sign-ups or upgrades (current subscribers keep it);
 * - is_popular: the "Most Popular" ribbon;
 * - sort_order: card order;
 * - extra_features: this plan's values for the features added on the Pricing Tiers page.
 *
 * pricing_settings (one row): the added features' names and types, the last "Custom" box and the
 * data migration charges (Admin Settings > Price Tiers).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership', function (Blueprint $table) {
            if (!Schema::hasColumn('membership', 'display_name')) {
                $table->string('display_name', 100)->nullable()->after('plan_name');
            }
            if (!Schema::hasColumn('membership', 'tagline')) {
                $table->string('tagline', 255)->nullable()->after('display_name');
            }
            if (!Schema::hasColumn('membership', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('tagline');
            }
            if (!Schema::hasColumn('membership', 'is_popular')) {
                $table->boolean('is_popular')->default(false)->after('is_active');
            }
            if (!Schema::hasColumn('membership', 'sort_order')) {
                $table->unsignedSmallInteger('sort_order')->default(0)->after('is_popular');
            }
            if (!Schema::hasColumn('membership', 'extra_features')) {
                $table->json('extra_features')->nullable()->after('sort_order');
            }
        });

        // Keep today's look: the cards in price order, "Most Popular" on Adwiseri+, the existing taglines.
        $taglines = [
            'free' => 'Explore adwiseri with your first clients.',
            'solo' => 'For independent advisors and consultants.',
            'adwiseri' => 'For small teams growing their caseload.',
            'adwiseri+' => 'For established consultancies and multi-advisor teams.',
            'enterprise' => 'For law firms and multi-branch networks.',
            'enterprises' => 'For law firms and multi-branch networks.',
        ];
        $order = 0;
        foreach (DB::table('membership')->orderBy('price_per_year')->orderBy('id')->get() as $plan) {
            $key = strtolower(trim((string) $plan->plan_name));
            DB::table('membership')->where('id', $plan->id)->update([
                'sort_order' => ++$order,
                'is_popular' => $key === 'adwiseri+' ? 1 : 0,
                'tagline' => $plan->tagline ?? ($taglines[$key] ?? null),
            ]);
        }

        if (!Schema::hasTable('pricing_settings')) {
            Schema::create('pricing_settings', function (Blueprint $table) {
                $table->id();
                // [{"key": "f_ab12cd", "label": "WhatsApp messaging", "type": "yes_no" | "text"}]
                $table->json('features')->nullable();
                // {"enabled": false, "title": "Custom", "price_label": "...", "tagline": "...", "points": [...], "email": "...", "button_label": "..."}
                $table->json('custom_plan')->nullable();
                // {"standard": 299, "larger": 499, "larger_note": "...", "show_on_price_plans": false}
                $table->json('data_migration')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->string('updated_by_name')->nullable();
                $table->timestamps();
            });
        } elseif (!Schema::hasColumn('pricing_settings', 'data_migration')) {
            Schema::table('pricing_settings', function (Blueprint $table) {
                $table->json('data_migration')->nullable()->after('custom_plan');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pricing_settings');
        Schema::table('membership', function (Blueprint $table) {
            foreach (['extra_features', 'sort_order', 'is_popular', 'is_active', 'tagline', 'display_name'] as $column) {
                if (Schema::hasColumn('membership', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
