<?php

use App\Support\BrandedMail;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - email_template_requests: "Request For a New Email Template" from the subscriber's Settings >
 *   Email Templates (it replaces the unused "Other" template).
 * - New default wording for Wallet Credit Alert / Wallet Debit Alert (amount, description and
 *   balance; the credit one was written for offers) and Subscription Termination (adwiseri has
 *   decided to deactivate the subscription, with the reason). A default is only replaced while it
 *   still has its original text, so an admin's own wording is kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('email_template_requests')) {
            Schema::create('email_template_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subscriber_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('requested_by')->nullable();
                $table->string('requested_by_email')->nullable();
                $table->text('request');
                $table->string('status', 30)->default('new');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('email_templates')) {
            return;
        }

        $signature = '<p style="margin:16px 0 0 0;">' . BrandedMail::emailSignatureHtml() . '</p>';
        $updates = [
            'wallet_credit_alert' => [
                'old' => 'You have been rewarded with',
                'subject' => 'Wallet Credit Alert',
                'body' => '<p><strong>Dear {{name}},</strong></p><p>Your Adwiseri wallet has been credited.</p><p><strong>Amount:</strong> USD {{credit_amount}}<br><strong>Description:</strong> {{description}}<br><strong>Wallet balance:</strong> USD {{wallet_balance}}</p><p>Your wallet credit is used automatically towards your next subscription payment.</p>' . $signature,
            ],
            'wallet_debit_alert' => [
                'old' => 'Your Adwiseri wallet was debited.',
                'subject' => 'Wallet Debit Alert',
                'body' => '<p><strong>Dear {{name}},</strong></p><p>Your Adwiseri wallet was debited.</p><p><strong>Amount:</strong> USD {{credit_amount}}<br><strong>Description:</strong> {{description}}<br><strong>Wallet balance:</strong> USD {{wallet_balance}}</p>' . $signature,
            ],
            'subscription_termination' => [
                'old' => 'Your subscription has been terminated.',
                'subject' => 'Your adwiseri subscription has been deactivated',
                'body' => '<p>Hello {{name}},</p><p>Adwiseri has decided to deactivate your subscription.</p><p><strong>Reason:</strong> {{reason}}</p><p>If you would like to discuss this, please reply to this email or contact care@adwiseri.com.</p>' . $signature,
            ],
        ];

        foreach ($updates as $key => $update) {
            $row = DB::table('email_templates')->whereNull('owner_user_id')->where('template_key', $key)->first();
            if (!$row) {
                continue;
            }
            $body = (string) $row->body;
            if (!str_contains($body, $update['old'])) {
                continue; // edited by the admin
            }
            if ($key === 'wallet_debit_alert' && str_contains($body, 'wallet_balance')) {
                continue;
            }
            DB::table('email_templates')->where('id', $row->id)->update([
                'subject' => $update['subject'],
                'body' => $update['body'],
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_template_requests');
    }
};
