<?php

namespace App\Support;

/**
 * adwiseri's "Wallet Credit Removed" email: the subscriber's wallet credit is forfeited because the
 * subscription was not renewed within the 30-day lapse term. Editable in Admin > Settings > Email Templates.
 */
class WalletRemovedTemplate
{
    public const KEY = 'wallet_credit_removed_alert';

    /** @return array{audience: string, template_key: string, template_name: string, subject: string, body: string} */
    public static function defaults(): array
    {
        return [
            'audience' => 'admin',
            'template_key' => self::KEY,
            'template_name' => 'Wallet Credit Removed',
            'subject' => 'Wallet Credit Removed',
            'body' => '<p><strong>Dear {{name}},</strong></p>'
                . '<p>Your Adwiseri wallet credit has been removed.</p>'
                . '<p><strong>Amount (USD) :</strong> {{credit_amount}}</p>'
                . '<p><strong>Description :</strong> {{description}}</p>'
                . '<p><strong>New Wallet Credit :</strong> USD {{wallet_balance}}</p>'
                . '<p style="margin:16px 0 0 0;">' . BrandedMail::emailSignatureHtml() . '</p>',
        ];
    }
}
