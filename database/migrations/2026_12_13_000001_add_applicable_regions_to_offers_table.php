<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discounts & Offers: "Applicable in (Region)" for dual pricing (All, Regular-Priced,
 * Discounted-Priced). Null on older offers, which means All.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            if (!Schema::hasColumn('offers', 'applicable_regions')) {
                $table->json('applicable_regions')->nullable()->after('applicable_plans');
            }
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            if (Schema::hasColumn('offers', 'applicable_regions')) {
                $table->dropColumn('applicable_regions');
            }
        });
    }
};
