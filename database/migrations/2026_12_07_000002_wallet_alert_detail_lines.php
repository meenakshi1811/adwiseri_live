<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Wallet Update emails (credit and debit): each key detail on its own line with a gap between them,
 * labelled "Amount (USD) :", "Description :" and "New Wallet Credit :". Only those lines change, so
 * anything else the admin has reworded stays. Also adds the "Wallet Credit Removed" template used when
 * the 30-day lapse term ends.
 */
return new class extends Migration
{
    public const KEYS = ['wallet_credit_alert', 'wallet_debit_alert'];

    public static function reshape(string $body): string
    {
        $body = preg_replace('/<strong>\s*Amount\s*:\s*<\/strong>\s*USD\s*/i', '<strong>Amount (USD) :</strong> ', $body);
        $body = preg_replace('/<strong>\s*Description\s*:\s*<\/strong>/i', '<strong>Description :</strong>', $body);
        $body = preg_replace('/<strong>\s*Wallet balance\s*:\s*<\/strong>/i', '<strong>New Wallet Credit :</strong>', $body);
        // A line break before Description / New Wallet Credit becomes a new paragraph (a blank line between).
        $body = preg_replace('/\s*<br\s*\/?>\s*(?=<strong>(?:Description :|New Wallet Credit :))/i', '</p><p>', $body);

        return $body;
    }

    public function up(): void
    {
        if (!Schema::hasTable('email_templates')) {
            return;
        }

        $rows = DB::table('email_templates')->whereNull('owner_user_id')->whereIn('template_key', self::KEYS)->get();
        foreach ($rows as $row) {
            $body = self::reshape((string) $row->body);
            if ($body !== (string) $row->body) {
                DB::table('email_templates')->where('id', $row->id)->update(['body' => $body, 'updated_at' => now()]);
            }
        }

        // "Your Adwiseri wallet credit has been removed." for the end of the lapse term (was a plain debit alert).
        $removed = \App\Support\WalletRemovedTemplate::defaults();
        $exists = DB::table('email_templates')->whereNull('owner_user_id')->where('template_key', $removed['template_key'])->exists();
        if (!$exists) {
            DB::table('email_templates')->insert(array_merge($removed, [
                'owner_user_id' => null,
                'custom_name' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_templates')) {
            DB::table('email_templates')->whereNull('owner_user_id')
                ->where('template_key', \App\Support\WalletRemovedTemplate::KEY)->delete();
        }
    }
};
