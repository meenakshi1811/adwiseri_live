<?php

namespace App\Providers;

use App\Support\BrandedMail;
use App\Support\EmailAddress;
use App\Support\PhoneNumber;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        View::share('copyrightYears', BrandedMail::copyrightYears());
        View::share('supportEmail', BrandedMail::supportEmail());

        $this->countDeletedRecordsTowardsLimits();

        // Ensure platform default Reply-To is registered even when MAIL_REPLY_TO_ADDRESS is blank in .env
        Mail::alwaysReplyTo(BrandedMail::supportEmail(), BrandedMail::supportName());

        // Safety net: if an outbound message somehow has no Reply-To, force care@adwiseri.com
        Event::listen(MessageSending::class, function (MessageSending $event) {
            $message = $event->message;
            if (!is_object($message) || !method_exists($message, 'getReplyTo')) {
                return;
            }

            $existing = $message->getReplyTo();
            if (empty($existing)) {
                $address = BrandedMail::supportEmail();
                $name = BrandedMail::supportName();
                if (method_exists($message, 'setReplyTo')) {
                    $message->setReplyTo([$address => $name]);
                }
            }

            // Ensure invoice / platform auto-emails always Bcc the alerts archive mailbox.
            $fromAddresses = [];
            if (method_exists($message, 'getFrom')) {
                foreach ($message->getFrom() ?? [] as $fromAddress) {
                    if (is_object($fromAddress) && method_exists($fromAddress, 'getAddress')) {
                        $fromAddresses[] = strtolower(trim((string) $fromAddress->getAddress()));
                    }
                }
            }

            $subject = method_exists($message, 'getSubject') ? (string) $message->getSubject() : '';
            $isInvoiceEmail = stripos($subject, 'invoice') !== false;

            $alertsFrom = strtolower(trim(BrandedMail::alertsFromAddress()));
            if (!$isInvoiceEmail && $alertsFrom !== '' && in_array($alertsFrom, $fromAddresses, true)) {
                BrandedMail::ensureAlertsBccOnMessage($message);
            }

            BrandedMail::ensureAttachmentDispositionOnMessage($message);
        });

        Validator::extend('phone_intl', function ($attribute, $value) {
            return PhoneNumber::isValid($value);
        });

        Validator::replacer('phone_intl', function ($message, $attribute) {
            return 'Please enter a valid contact number (digits only, up to 10 digits after country code).';
        });

        // Stricter than Laravel's "email": the address must be one the mailer can actually send to
        // (no spaces, no "name@gmail" without a domain ending), so auto-emails don't fail later.
        Validator::extend('valid_email', function ($attribute, $value) {
            return is_string($value) && EmailAddress::isValidRecipient($value);
        });

        Validator::replacer('valid_email', function ($message, $attribute) {
            return 'Please enter a valid email address, e.g. name@example.com.';
        });

        // Public sign-up boxes (newsletter): no placeholder, throwaway, dummy or non-existent addresses.
        // Used on every form that saves an address, so fake entries / enquiries are refused. An empty value
        // passes here: "required" or "nullable" on the same field decides whether it may be left blank.
        Validator::extendImplicit('real_email', function ($attribute, $value, $parameters, $validator) {
            if ($value === null || (is_string($value) && trim($value) === '')) {
                return true;
            }
            $check = EmailAddress::checkReal(is_string($value) ? $value : '', (bool) config('mail.verify_email_domains', true));
            if (!$check['valid']) {
                $validator->setCustomMessages([$attribute . '.real_email' => $check['message']]);
            }

            return $check['valid'];
        });
    }

    /**
     * Clients, staff users, associates and messages count towards the plan's limits once created or
     * sent, even if they are deleted later: each deletion is recorded (UsageLedgerService) and added
     * to the usage OfferBenefitService checks.
     */
    private function countDeletedRecordsTowardsLimits(): void
    {
        $ledger = fn () => app(\App\Services\UsageLedgerService::class);

        \App\Models\Clients::deleted(function ($client) use ($ledger) {
            $ledger()->recordDeletion((int) $client->subscriber_id, 'clients', (int) $client->id, $client->created_at);
        });

        \App\Models\User::deleted(function ($user) use ($ledger) {
            // Only staff users of a subscriber count (not subscribers, admins or affiliates themselves).
            if (!empty($user->added_by) && !in_array(strtolower((string) $user->user_type), ['subscriber', 'admin', 'affiliate'], true)) {
                $ledger()->recordDeletion((int) $user->added_by, 'users', (int) $user->id, $user->created_at);
            }
        });

        \App\Models\Associate::deleted(function ($associate) use ($ledger) {
            $ledger()->recordDeletion((int) $associate->added_by, 'associates', (int) $associate->id, $associate->created_at);
        });

        \App\Models\Internal_communications::deleted(function ($message) use ($ledger) {
            $ledger()->recordDeletion((int) $message->subscriber_id, 'messages', (int) $message->id, $message->created_at);
        });
    }
}
