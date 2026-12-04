<?php

use App\Support\BroadcastEmailTemplates;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the default New Visa Category, Promotions and Anniversary Offer templates (subscriber
 * audience). A default that is already there is left as it is, so running this again never
 * overwrites wording the admin has changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_templates')) {
            return;
        }

        $now = now();
        foreach (BroadcastEmailTemplates::defaults() as $template) {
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

    public function down(): void
    {
        if (!Schema::hasTable('email_templates')) {
            return;
        }

        DB::table('email_templates')
            ->whereNull('owner_user_id')
            ->where('audience', 'subscriber')
            ->whereIn('template_key', BroadcastEmailTemplates::KEYS)
            ->delete();
    }
};
