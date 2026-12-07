<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auto-email wording and key details:
 * - Subscription Expiry Reminder says "expires today" / "expires tomorrow" instead of "expires in 0 days"
 *   and gains the Renew Now button the win-back reminders already have.
 * - The subscription reminders list their key details (plan, expiry date, renew-by date, wallet credit) as
 *   "Label : value" lines, which the email layout shows as a table (App\Support\EmailDetailsTable).
 * - Support ticket labels become bold "Label :" lines, so they are shown as a table too.
 * - Newsletter sign-up confirmation gets a proper subject instead of the bare "Newsletter".
 * Only default wording is touched; templates that were reworded stay as they are.
 */
return new class extends Migration
{
    private const PLAN = '<p><strong>Subscription Plan :</strong> {{planName}}</p>';

    private const BUTTON = '<p><a href="{{renewalLink}}" class="email-cta" style="background:#695EEE;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;display:inline-block;">Renew Now</a></p>';

    /** template_key => [old text, new text] pairs, applied in order. */
    private function replacements(): array
    {
        $expiryLine = '<p>Your Adwiseri subscription <strong>{{expiryText}}</strong>.</p>';
        $winbackLine = '<p>Your Adwiseri subscription expired <strong>{{daysExpired}} days ago</strong>.</p>';
        $finalLine = '<p>Your Adwiseri subscription expired <strong>30 days ago</strong>. This is your <strong>final reminder</strong>.</p>';

        return [
            'subscription_expiry_reminder' => [
                [
                    '<p>Your subscription expires in {{daysRemaining}} days.</p>',
                    $expiryLine . self::PLAN . '<p><strong>Expiry Date :</strong> {{expiryDate}}</p>'
                        . '<p>Please renew your subscription to avoid interruptions to your account.</p>' . self::BUTTON,
                ],
            ],
            'subscription_winback_reminder' => [
                [$winbackLine, $winbackLine . self::PLAN . '<p><strong>Expired On :</strong> {{expiryDate}}</p><p><strong>Renew By :</strong> {{renewByDate}}</p>'],
            ],
            'subscription_winback_final_reminder' => [
                [$finalLine, $finalLine . self::PLAN . '<p><strong>Expired On :</strong> {{expiryDate}}</p><p><strong>Wallet Credit :</strong> USD {{walletAmount}}</p>'],
            ],
            'support_ticket_notification_email' => [
                ['<p>Ticket Raiser: {{ticket_raiser}}</p>', '<p><strong>Ticket Raiser :</strong> {{ticket_raiser}}</p>'],
                ['<p>Ticket ID: {{ticket_id}}</p>', '<p><strong>Ticket ID :</strong> {{ticket_id}}</p>'],
                ['<p>Department: {{department}}</p>', '<p><strong>Department :</strong> {{department}}</p>'],
                ['<p>Issue: {{issue}}</p>', '<p><strong>Issue :</strong> {{issue}}</p>'],
            ],
        ];
    }

    private const SUBJECTS = [
        'subscription_expiry_reminder' => ['Subscription Expiry Reminder', 'Renew Your Subscription - {{expirySubject}}'],
        'newsletter' => ['Newsletter', 'Adwiseri - Newsletter Subscription Confirmed'],
    ];

    public function up(): void
    {
        $this->apply(false);
    }

    public function down(): void
    {
        $this->apply(true);
    }

    private function apply(bool $reverse): void
    {
        if (!Schema::hasTable('email_templates')) {
            return;
        }

        $replacements = $this->replacements();
        $keys = array_unique(array_merge(array_keys($replacements), array_keys(self::SUBJECTS)));

        foreach (DB::table('email_templates')->whereIn('template_key', $keys)->get() as $row) {
            $body = (string) $row->body;
            foreach ($replacements[$row->template_key] ?? [] as [$old, $new]) {
                [$from, $to] = $reverse ? [$new, $old] : [$old, $new];
                // Skip when already applied (the new text contains the old line for the win-back reminders).
                if (str_contains($body, $from) && ($reverse || !str_contains($body, $to))) {
                    $body = str_replace($from, $to, $body);
                }
            }

            $update = [];
            if ($body !== (string) $row->body) {
                $update['body'] = $body;
            }

            if (isset(self::SUBJECTS[$row->template_key])) {
                [$old, $new] = self::SUBJECTS[$row->template_key];
                [$from, $to] = $reverse ? [$new, $old] : [$old, $new];
                if (trim((string) $row->subject) === $from) {
                    $update['subject'] = $to;
                }
            }

            if ($update) {
                DB::table('email_templates')->where('id', $row->id)->update($update + ['updated_at' => now()]);
            }
        }
    }
};
