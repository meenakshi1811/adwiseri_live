<?php

namespace App\Services;

use App\Mail\WalletAlertMail;
use App\Models\User;
use App\Support\EmailAddress;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends the Wallet Credit Alert / Wallet Debit Alert emails (adwiseri's templates, edited under
 * Admin > Settings > Email Templates) when a subscriber's wallet changes outside the offer emails:
 * a referral commission credited, unused plan credit moved to the wallet, or wallet credit spent on
 * a subscription. Offers and admin credits keep their own offer email.
 *
 * A failed email never stops the payment or credit that triggered it.
 */
class WalletAlertService
{
    public function credit(User $subscriber, float $amount, string $description): bool
    {
        return $this->send($subscriber, 'credit', $amount, $description);
    }

    public function debit(User $subscriber, float $amount, string $description): bool
    {
        return $this->send($subscriber, 'debit', $amount, $description);
    }

    /** Wallet credit forfeited at the end of the lapse term ("Your Adwiseri wallet credit has been removed."). */
    public function removed(User $subscriber, float $amount, string $description): bool
    {
        return $this->send($subscriber, 'removed', $amount, $description);
    }

    private function send(User $subscriber, string $type, float $amount, string $description): bool
    {
        $amount = round($amount, 2);
        if ($amount <= 0 || strtolower((string) $subscriber->user_type) !== 'subscriber'
            || !EmailAddress::isValidRecipient((string) $subscriber->email)) {
            return false;
        }

        try {
            Mail::to($subscriber->email)->send(new WalletAlertMail([
                'name' => $subscriber->name,
                'credit_amount' => number_format($amount, 2),
                'amount' => number_format($amount, 2),
                'description' => $description,
                'wallet_balance' => number_format((float) $subscriber->wallet, 2),
                // Older wording of the credit template uses these two.
                'offer_label' => $description,
                'offer_description' => 'USD ' . number_format($amount, 2) . ' added to your wallet.',
            ], $type));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Wallet alert email failed', ['user_id' => $subscriber->id, 'type' => $type, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
