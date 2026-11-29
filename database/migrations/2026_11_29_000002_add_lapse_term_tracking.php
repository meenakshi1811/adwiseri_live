<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 30-day lapse term:
 *  - users.lapse_forfeited_at: when the wallet and offers were cleared, 30 days after expiry
 *  - users.lost_business_at: when the subscriber became lost business, 60 days after expiry
 *  - offers.forfeited_at: a subscriber's offer or benefit that ended because the subscription lapsed
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'lapse_forfeited_at')) {
                $table->timestamp('lapse_forfeited_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'lost_business_at')) {
                $table->timestamp('lost_business_at')->nullable();
            }
        });

        if (Schema::hasTable('offers')) {
            Schema::table('offers', function (Blueprint $table) {
                if (!Schema::hasColumn('offers', 'forfeited_at')) {
                    $table->timestamp('forfeited_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['lapse_forfeited_at', 'lost_business_at'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        if (Schema::hasTable('offers') && Schema::hasColumn('offers', 'forfeited_at')) {
            Schema::table('offers', function (Blueprint $table) {
                $table->dropColumn('forfeited_at');
            });
        }
    }
};
