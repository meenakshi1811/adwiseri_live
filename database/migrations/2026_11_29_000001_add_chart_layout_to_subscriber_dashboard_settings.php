<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard chart layout (subscriber and admin dashboards): grid_4 (2 x 2, fitted to the module
 * menu's height), grid_2 (one row of 2) or marquee (2 visible at a time, sliding through all).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('subscriber_dashboard_settings') && !Schema::hasColumn('subscriber_dashboard_settings', 'chart_layout')) {
            Schema::table('subscriber_dashboard_settings', function (Blueprint $table) {
                $table->string('chart_layout', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('subscriber_dashboard_settings') && Schema::hasColumn('subscriber_dashboard_settings', 'chart_layout')) {
            Schema::table('subscriber_dashboard_settings', function (Blueprint $table) {
                $table->dropColumn('chart_layout');
            });
        }
    }
};
