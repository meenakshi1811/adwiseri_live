<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A report period has one dispatch log row (unique index); retries update it. "attempts" counts the
 * failed tries so scheduled sending can stop retrying after a few.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('report_dispatch_logs') && !Schema::hasColumn('report_dispatch_logs', 'attempts')) {
            Schema::table('report_dispatch_logs', function (Blueprint $table) {
                $table->unsignedInteger('attempts')->default(1)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('report_dispatch_logs') && Schema::hasColumn('report_dispatch_logs', 'attempts')) {
            Schema::table('report_dispatch_logs', function (Blueprint $table) {
                $table->dropColumn('attempts');
            });
        }
    }
};
