<?php

use App\Support\ClientAutoEmailTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Automatic Birthday Greeting and Visa Renewal Reminder emails to subscribers' clients:
 * - applications.visa_expiry_date, entered on Edit Application once a visa is granted;
 * - client_auto_email_settings, one row per subscriber (no row = both on, 90 days before expiry);
 * - client_auto_email_logs, so each email goes once (per birthday year / per expiry date);
 * - the two default templates (subscriber audience). A default already there is left as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('applications') && !Schema::hasColumn('applications', 'visa_expiry_date')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->date('visa_expiry_date')->nullable()->index();
            });
        }

        if (!Schema::hasTable('client_auto_email_settings')) {
            Schema::create('client_auto_email_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->boolean('birthday_enabled')->default(true);
                $table->boolean('visa_renewal_enabled')->default(true);
                $table->unsignedSmallInteger('visa_renewal_days_before')->default(90);
                $table->boolean('bcc_subscriber')->default(false);
                $table->date('last_run_on')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('client_auto_email_logs')) {
            Schema::create('client_auto_email_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscriber_id')->index();
                $table->unsignedBigInteger('client_id');
                // 0 for emails not tied to an application (birthday), so the unique key works in MySQL.
                $table->unsignedBigInteger('application_id')->default(0);
                $table->string('type', 40);
                // Birthday: the year; visa renewal: the expiry date it was sent for.
                $table->string('period_key', 20);
                $table->string('sent_to')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
                $table->unique(['type', 'client_id', 'application_id', 'period_key'], 'client_auto_email_once');
            });
        }

        if (Schema::hasTable('email_templates')) {
            $now = now();
            foreach (ClientAutoEmailTemplates::defaults() as $template) {
                $exists = DB::table('email_templates')
                    ->whereNull('owner_user_id')
                    ->where('audience', 'subscriber')
                    ->where('template_key', $template['template_key'])
                    ->exists();
                if ($exists) {
                    continue;
                }
                DB::table('email_templates')->insert(array_merge($template, [
                    'owner_user_id' => null,
                    'audience' => 'subscriber',
                    'custom_name' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_templates')) {
            DB::table('email_templates')
                ->whereNull('owner_user_id')
                ->where('audience', 'subscriber')
                ->whereIn('template_key', ClientAutoEmailTemplates::KEYS)
                ->delete();
        }
        Schema::dropIfExists('client_auto_email_logs');
        Schema::dropIfExists('client_auto_email_settings');
        if (Schema::hasTable('applications') && Schema::hasColumn('applications', 'visa_expiry_date')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropIndex(['visa_expiry_date']);
                $table->dropColumn('visa_expiry_date');
            });
        }
    }
};
