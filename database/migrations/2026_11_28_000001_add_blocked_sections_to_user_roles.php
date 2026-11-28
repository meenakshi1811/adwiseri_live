<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Users > UAR: sections of a module a staff user is blocked from even when the module itself is
 * allowed (e.g. Communication: YES, Email Broadcast: blocked). JSON list of section keys per
 * module row; see App\Services\SectionAccessService.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('user_roles') && !Schema::hasColumn('user_roles', 'blocked_sections')) {
            Schema::table('user_roles', function (Blueprint $table) {
                $table->text('blocked_sections')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('user_roles') && Schema::hasColumn('user_roles', 'blocked_sections')) {
            Schema::table('user_roles', function (Blueprint $table) {
                $table->dropColumn('blocked_sections');
            });
        }
    }
};
