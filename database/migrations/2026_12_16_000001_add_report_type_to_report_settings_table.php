<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Settings > Reports > Report Type: what the scheduled report email contains.
 *   data    - the records themselves (what it sent before this column existed)
 *   summary - only the numbers, grouped counts per module
 *   charts  - the same grouped counts drawn as bar charts
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('report_settings') || Schema::hasColumn('report_settings', 'report_type')) {
            return;
        }

        Schema::table('report_settings', function (Blueprint $table) {
            $table->string('report_type', 20)->default('data')->after('delivery_mode');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('report_settings') && Schema::hasColumn('report_settings', 'report_type')) {
            Schema::table('report_settings', function (Blueprint $table) {
                $table->dropColumn('report_type');
            });
        }
    }
};
