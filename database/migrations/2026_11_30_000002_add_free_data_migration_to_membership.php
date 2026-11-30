<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plan feature "Free Data Migration": included with the top two tiers (Adwiseri+ and Enterprise).
 * Admins can change it per plan under Admin > Membership Plans.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('membership')) {
            return;
        }

        if (!Schema::hasColumn('membership', 'free_data_migration')) {
            Schema::table('membership', function (Blueprint $table) {
                $table->string('free_data_migration', 10)->default('No');
            });
        }

        DB::table('membership')->update(['free_data_migration' => 'No']);
        DB::table('membership')
            ->whereRaw('LOWER(TRIM(plan_name)) IN (?, ?, ?)', ['adwiseri+', 'enterprise', 'enterprises'])
            ->update(['free_data_migration' => 'Yes']);
    }

    public function down(): void
    {
        if (Schema::hasTable('membership') && Schema::hasColumn('membership', 'free_data_migration')) {
            Schema::table('membership', function (Blueprint $table) {
                $table->dropColumn('free_data_migration');
            });
        }
    }
};
