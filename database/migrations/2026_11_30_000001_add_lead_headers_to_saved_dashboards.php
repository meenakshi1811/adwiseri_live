<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard headers "Leads (Open)" and "Conversion Ratio" go between Users and Invoices, so the
 * second row shows the money (Invoices to Tax Collected).
 *
 * Saved dashboards still on the old default headers get the new default set. Dashboards someone
 * customised keep their choices, with the two lead headers inserted after Users; the last ones
 * drop off to stay within 10. Runs once, so removing the headers later in Settings sticks.
 */
return new class extends Migration
{
    private const SLOTS = 10;

    private const OLD_DEFAULTS_8 = ['clients', 'applications', 'users', 'invoices', 'payments', 'referrals', 'wallet', 'meeting_notes'];

    private const OLD_DEFAULTS_10 = ['clients', 'applications', 'users', 'invoices', 'payments', 'referrals', 'wallet', 'meeting_notes', 'documents', 'support_tickets'];

    private const NEW_DEFAULTS = ['clients', 'applications', 'users', 'leads_open', 'conversion_ratio', 'invoices', 'payments', 'referrals', 'wallet', 'tax_collected'];

    public function up(): void
    {
        if (!Schema::hasTable('subscriber_dashboard_settings') || !Schema::hasColumn('subscriber_dashboard_settings', 'headers')) {
            return;
        }

        DB::table('subscriber_dashboard_settings')->whereNotNull('headers')->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $headers = json_decode((string) $row->headers, true);
                    if (!is_array($headers) || !$headers) {
                        continue;
                    }
                    $updated = $this->withLeadHeaders($headers);
                    if ($updated !== null) {
                        DB::table('subscriber_dashboard_settings')->where('id', $row->id)
                            ->update(['headers' => json_encode($updated)]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Header choices are user settings; nothing to undo.
    }

    /** New header list, or null to leave it as it is. */
    private function withLeadHeaders(array $headers): ?array
    {
        $filled = array_values(array_filter(array_map('strval', $headers), fn ($k) => trim($k) !== ''));

        if ($filled === self::OLD_DEFAULTS_8 || $filled === self::OLD_DEFAULTS_10) {
            return self::NEW_DEFAULTS;
        }
        if (in_array('leads_open', $filled, true) || in_array('conversion_ratio', $filled, true)) {
            return null;
        }

        $at = array_search('users', $filled, true);
        $at = $at === false ? 0 : $at + 1;
        array_splice($filled, $at, 0, ['leads_open', 'conversion_ratio']);
        $filled = array_slice($filled, 0, self::SLOTS);

        return array_pad($filled, self::SLOTS, '');
    }
};
