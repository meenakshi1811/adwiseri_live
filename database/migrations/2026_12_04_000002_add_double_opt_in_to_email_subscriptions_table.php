<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Double opt-in for the newsletter: a new email waits as "pending" until its owner clicks the
 * confirmation link we email them. Only the link's hash is stored. Emails already on the list
 * count as confirmed (on the day they joined), so nobody already subscribed is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_subscriptions')) {
            return;
        }

        Schema::table('email_subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('email_subscriptions', 'confirmation_token')) {
                $table->string('confirmation_token', 64)->nullable()->index();
            }
            if (!Schema::hasColumn('email_subscriptions', 'confirmation_sent_at')) {
                $table->timestamp('confirmation_sent_at')->nullable();
            }
            if (!Schema::hasColumn('email_subscriptions', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable();
            }
        });

        DB::table('email_subscriptions')
            ->whereNull('confirmed_at')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '')->orWhere('status', 'subscribed');
            })
            ->update(['confirmed_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('email_subscriptions')) {
            return;
        }

        Schema::table('email_subscriptions', function (Blueprint $table) {
            foreach (['confirmation_token', 'confirmation_sent_at', 'confirmed_at'] as $column) {
                if (Schema::hasColumn('email_subscriptions', $column)) {
                    if ($column === 'confirmation_token') {
                        $table->dropIndex(['confirmation_token']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};
