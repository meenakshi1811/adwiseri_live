<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Support\BrandedMail;
use App\Support\BroadcastEmailTemplates;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $signature = '<p style="margin:16px 0 0 0;">' . BrandedMail::emailSignatureHtml() . '</p>';
        $welcomeSignature = '<p style="margin:16px 0 24px 0;">' . BrandedMail::emailSignatureHtml() . '</p>';

        $templates = [
            ['audience' => 'admin', 'template_key' => 'otp_email', 'template_name' => 'OTP Email', 'subject' => 'adwiseri OTP', 'body' => '<p><strong>Hello {{name}}</strong></p><p>Your OTP is <strong>{{otp}}</strong>.</p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'forgot_password_email', 'template_name' => 'Forgot Password Email', 'subject' => 'adwiseri Password Recovery OTP', 'body' => '<p><strong>Hello {{name}}</strong></p><p>Your password recovery OTP is <strong>{{otp}}</strong>.</p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'welcome_email_admin_to_subscriber', 'template_name' => 'Welcome Email (Admin to Subscriber version)', 'subject' => 'Welcome to adwiseri', 'body' => '<p style="margin-bottom:16px;line-height:1.9;"><strong>Hello {{name}},</strong></p><p style="margin-bottom:16px;line-height:1.9;">Welcome to adwiseri. Your registration is successful.</p><p style="margin-bottom:16px;line-height:1.9;"><strong>{{plan_name}}</strong> plan is activated on your account.</p><p style="margin-bottom:16px;line-height:1.9;">Subscription details are as follows:</p><p style="margin-bottom:16px;line-height:1.9;"><strong>Plan Name</strong> : {{plan_name}}<br><strong>Duration</strong> : {{duration}}<br><strong>Paid Amount</strong> : USD {{paid_amount}}</p><p style="margin-bottom:16px;line-height:1.9;">You can contact support team via email <a href="mailto:care@adwiseri.com">care@adwiseri.com</a> or by raising ticket.</p>' . $welcomeSignature],
            ['audience' => 'admin', 'template_key' => 'demo_request_notification_email', 'template_name' => 'Demo Request Email Notification Email', 'subject' => 'Demo Request from adwiseri.com — {{name}}', 'body' => '<p style="margin:0 0 12px 0;">A new demo request was submitted on adwiseri.com.</p><p style="margin:0 0 6px 0;"><strong>Name:</strong> {{name}}</p><p style="margin:0 0 6px 0;"><strong>Email:</strong> {{email}}</p><p style="margin:0 0 6px 0;"><strong>Phone:</strong> {{phone}}</p><p style="margin:0 0 6px 0;"><strong>Country:</strong> {{country}}</p><p style="margin:0 0 6px 0;"><strong>City:</strong> {{city}}</p><p style="margin:0 0 6px 0;"><strong>Company:</strong> {{company_name}}</p><p style="margin:0 0 6px 0;"><strong>Job title:</strong> {{job_title}}</p><p style="margin:0;"><strong>How they heard about us:</strong> {{how_did_hear}}</p>'],
            ['audience' => 'admin', 'template_key' => 'contact_us_notification_email', 'template_name' => 'Contact Us Form Data Notification Email', 'subject' => 'New Contact Us Submission from {{name}}', 'body' => '<p style="margin-bottom:12px;">A new Contact Us message has been submitted.</p><p style="margin-bottom:6px;"><strong>Name:</strong> {{name}}</p><p style="margin-bottom:6px;"><strong>Email:</strong> {{email}}</p><p style="margin-bottom:6px;"><strong>Phone:</strong> {{phone}}</p><p style="margin-bottom:6px;"><strong>Country:</strong> {{country}}</p><p style="margin-bottom:12px;"><strong>City:</strong> {{city}}</p><p style="margin-bottom:0;"><strong>Message:</strong><br>{{message}}</p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'support_ticket_notification_email', 'template_name' => 'Support Ticket Notification Email', 'subject' => 'New Support Ticket Raised ({{ticket_id}})', 'body' => '<p>A new support ticket has been raised.</p><p><strong>Ticket Raiser :</strong> {{ticket_raiser}}</p><p><strong>Ticket ID :</strong> {{ticket_id}}</p><p><strong>Department :</strong> {{department}}</p><p><strong>Issue :</strong> {{issue}}</p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'newsletter', 'template_name' => 'Newsletter', 'subject' => 'Adwiseri - Newsletter Subscription Confirmed', 'body' => '<p>Hello {{name}},</p><p>{{message}}</p>' . $signature],
            ['audience' => 'subscriber', 'template_key' => 'payment_reminder', 'template_name' => 'Payment Reminder', 'subject' => 'Outstanding Payment Reminder - {{client_name}} (Invoice {{invoice_no}})', 'body' => '<p>Dear {{client_name}},</p><p>This is a friendly reminder for outstanding payment for the invoice {{invoice_id}}.</p><p><strong>Application/Service :</strong> {{application_service}}<br><strong>Outstanding Amount :</strong> {{currency_symbol}} {{outstanding_amount}}<br><strong>Due Date :</strong> {{due_date}}</p>{{payment_link_section}}<p>Please clear the outstanding amount to avoid delays in service and/or late payment charges.</p><p>Sincerely,<br>{{subscriber_name}}</p>'],
            ['audience' => 'subscriber', 'template_key' => 'document_reminder', 'template_name' => 'Documents Reminder', 'subject' => 'Documents Required - {{client_name}} ({{application_name}})', 'body' => '<p>Hello {{client_name}},</p><p>Kindly send below listed documents which are needed to prepare your application.</p>{{missing_documents_list}}<p>Sincerely,<br>{{subscriber_name}}</p>'],
            ['audience' => 'subscriber', 'template_key' => 'application_reminder', 'template_name' => 'Application Reminder', 'subject' => 'Application Reminder - {{subject}} (Deadline: {{deadline}})', 'body' => '<p>Hello {{user_name}},</p><p>This is a reminder for the following application task:</p><p><strong>Client:</strong> {{client_name}}<br><strong>Application:</strong> {{application_name}}<br><strong>Subject:</strong> {{subject}}<br><strong>Deadline:</strong> {{deadline}}</p><p><strong>Description:</strong><br>{{description}}</p><p>Sincerely,<br>{{subscriber_name}}</p>'],
            ['audience' => 'admin', 'template_key' => 'subscription_expiry_reminder', 'template_name' => 'Subscription Expiry Reminder', 'subject' => 'Renew Your Subscription - {{expirySubject}}', 'body' => '<p>Hello {{name}},</p><p>Your Adwiseri subscription <strong>{{expiryText}}</strong>.</p><p><strong>Subscription Plan :</strong> {{planName}}</p><p><strong>Expiry Date :</strong> {{expiryDate}}</p><p>Please renew your subscription to avoid interruptions to your account.</p><p><a href="{{renewalLink}}" class="email-cta" style="background:#695EEE;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;display:inline-block;">Renew Now</a></p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'subscription_winback_reminder', 'template_name' => 'Subscription Win-back Reminder', 'subject' => 'Renew Your Subscription - Expired {{daysExpired}} Days Ago', 'body' => '<p>Hello {{name}},</p><p>Your Adwiseri subscription expired <strong>{{daysExpired}} days ago</strong>.</p><p><strong>Subscription Plan :</strong> {{planName}}</p><p><strong>Expired On :</strong> {{expiryDate}}</p><p><strong>Renew By :</strong> {{renewByDate}}</p><p>You are still in the 30-day win-back period. Please renew within <strong>{{daysLeft}} days</strong> to keep your account active.</p><p><a href="{{renewalLink}}" class="email-cta" style="background:#695EEE;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;display:inline-block;">Renew Now</a></p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'subscription_winback_final_reminder', 'template_name' => 'Subscription Win-back Final Reminder', 'subject' => 'Final Reminder - Renew Today Before Wallet Credit Expires', 'body' => '<p>Hello {{name}},</p><p>Your Adwiseri subscription expired <strong>30 days ago</strong>. This is your <strong>final reminder</strong>.</p><p><strong>Subscription Plan :</strong> {{planName}}</p><p><strong>Expired On :</strong> {{expiryDate}}</p><p><strong>Wallet Credit :</strong> USD {{walletAmount}}</p><p>Today is the last day of your 30-day win-back period. After today, your account will lapse.</p><p>Your <strong>wallet credit of USD {{walletAmount}}</strong> will also expire if you do not renew today.</p><p>Please renew now to keep your subscription and wallet credit.</p><p><a href="{{renewalLink}}" class="email-cta" style="background:#695EEE;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;display:inline-block;">Renew Now</a></p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'subscription_termination', 'template_name' => 'Subscription Termination', 'subject' => 'Your adwiseri subscription has been deactivated', 'body' => '<p>Hello {{name}},</p><p>Adwiseri has decided to deactivate your subscription.</p><p><strong>Reason:</strong> {{reason}}</p><p>If you would like to discuss this, please reply to this email or contact care@adwiseri.com.</p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'wallet_credit_alert', 'template_name' => 'Wallet Credit Alert', 'subject' => 'Wallet Credit Alert', 'body' => '<p><strong>Dear {{name}},</strong></p><p>Your Adwiseri wallet has been credited.</p><p><strong>Amount (USD) :</strong> {{credit_amount}}</p><p><strong>Description :</strong> {{description}}</p><p><strong>New Wallet Credit :</strong> USD {{wallet_balance}}</p><p>Your wallet credit is used automatically towards your next subscription payment.</p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'wallet_debit_alert', 'template_name' => 'Wallet Debit Alert', 'subject' => 'Wallet Debit Alert', 'body' => '<p><strong>Dear {{name}},</strong></p><p>Your Adwiseri wallet was debited.</p><p><strong>Amount (USD) :</strong> {{credit_amount}}</p><p><strong>Description :</strong> {{description}}</p><p><strong>New Wallet Credit :</strong> USD {{wallet_balance}}</p>' . $signature],
            ['audience' => 'admin', 'template_key' => 'reports', 'template_name' => 'Reports', 'subject' => 'Adwiseri Reports', 'body' => '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:100%;"><tr><td style="padding:0;word-wrap:break-word;overflow-wrap:break-word;word-break:break-word;"><p style="margin:0 0 14px 0;font-size:14px;line-height:1.7;color:#1f2937;"><strong>Hello {{name}},</strong></p></td></tr><tr><td style="padding:0;word-wrap:break-word;overflow-wrap:break-word;word-break:break-word;"><p style="margin:0 0 14px 0;font-size:14px;line-height:1.7;color:#1f2937;">{{consultancy_name}}\'s Report(s) are ready.</p><p style="margin:0 0 14px 0;font-size:14px;line-height:1.7;color:#1f2937;">Please find attached Report (PDF) file, or use the secure download link below.</p></td></tr><tr><td style="padding:0;">' . $signature . '</td></tr></table>'],
        ];

        // Wallet credit forfeited at the end of the 30-day lapse term.
        $templates[] = \App\Support\WalletRemovedTemplate::defaults();

        // Marketing emails a subscriber sends from Email Broadcast (New Visa Category, Promotions, Anniversary Offer).
        foreach (BroadcastEmailTemplates::defaults() as $broadcastTemplate) {
            $templates[] = array_merge(['audience' => 'subscriber'], $broadcastTemplate);
        }

        // Automatic emails to clients (Birthday Greeting, Visa Renewal Reminder).
        foreach (\App\Support\ClientAutoEmailTemplates::defaults() as $autoTemplate) {
            $templates[] = array_merge(['audience' => 'subscriber'], $autoTemplate);
        }

        foreach ($templates as $template) {
            EmailTemplate::updateOrCreate(
                [
                    'owner_user_id' => null,
                    'audience' => $template['audience'],
                    'template_key' => $template['template_key'],
                ],
                $template
            );
        }
    }
}
