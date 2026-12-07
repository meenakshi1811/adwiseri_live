<?php

namespace App\Services;

use App\Mail\ClientAutoEmailMail;
use App\Models\Applications;
use App\Models\ClientAutoEmailSetting;
use App\Models\Clients;
use App\Models\User;
use App\Support\BrandedMail;
use App\Support\ClientAutoEmailTemplates;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Sends the automatic Birthday Greeting and Visa Renewal Reminder emails for one subscriber,
 * once a day from 9am in the subscriber's time zone. Each email goes once: per client per
 * birthday year, and per application per visa expiry date (client_auto_email_logs).
 */
class ClientAutoEmailService
{
    public function __construct(private ReminderScheduleService $schedule)
    {
    }

    public static function isInstalled(): bool
    {
        return Schema::hasTable('client_auto_email_settings') && Schema::hasTable('client_auto_email_logs');
    }

    /** @return array{birthday: int, visa_renewal: int} emails sent */
    public function runForSubscriber(User $subscriber, bool $force = false): array
    {
        $sent = ['birthday' => 0, 'visa_renewal' => 0];
        $setting = ClientAutoEmailSetting::forUser((int) $subscriber->id);
        $timezone = $this->schedule->resolveTimezone($subscriber);
        $today = now($timezone)->startOfDay();

        if (!$force) {
            if (!$setting->birthday_enabled && !$setting->visa_renewal_enabled) {
                return $sent;
            }
            if (!$this->schedule->shouldRunAtScheduledTime($subscriber)) {
                return $sent;
            }
            if ($setting->last_run_on && Carbon::parse($setting->last_run_on)->isSameDay($today)) {
                return $sent;
            }
        }

        if ($setting->birthday_enabled) {
            $sent['birthday'] = $this->sendBirthdays($subscriber, $setting, $today);
        }
        if ($setting->visa_renewal_enabled) {
            $sent['visa_renewal'] = $this->sendVisaRenewals($subscriber, $setting, $today);
        }

        $setting->last_run_on = $today->toDateString();
        $setting->save();

        return $sent;
    }

    private function sendBirthdays(User $subscriber, ClientAutoEmailSetting $setting, Carbon $today): int
    {
        $count = 0;
        $clients = Clients::where('subscriber_id', $subscriber->id)
            ->whereNotNull('dob')->where('dob', '!=', '')
            ->whereNotNull('email')->where('email', '!=', '')
            ->get(['id', 'name', 'email', 'dob']);

        foreach ($clients as $client) {
            $dob = self::parseDob($client->dob);
            if (!$dob || !self::isBirthday($dob, $today)) {
                continue;
            }
            $sentOk = $this->sendOnce($subscriber, $setting, $client, 0, ClientAutoEmailTemplates::BIRTHDAY, (string) $today->year,
                $this->basePayload($subscriber, $client));
            $count += $sentOk ? 1 : 0;
        }

        return $count;
    }

    private function sendVisaRenewals(User $subscriber, ClientAutoEmailSetting $setting, Carbon $today): int
    {
        if (!Schema::hasColumn('applications', 'visa_expiry_date')) {
            return 0;
        }

        $count = 0;
        $until = $today->copy()->addDays($setting->daysBefore());
        $applications = Applications::where('subscriber_id', $subscriber->id)
            ->whereNotNull('visa_expiry_date')
            ->whereBetween('visa_expiry_date', [$today->toDateString(), $until->toDateString()])
            ->get();

        foreach ($applications as $application) {
            $client = Clients::find($application->client_id);
            if (!$client || trim((string) $client->email) === '' || (int) $client->subscriber_id !== (int) $subscriber->id) {
                continue;
            }
            $expiry = Carbon::parse($application->visa_expiry_date, $today->getTimezone())->startOfDay();
            $payload = array_merge($this->basePayload($subscriber, $client), [
                'visa_type' => trim((string) $application->application_name) ?: 'visa',
                'visa_country' => trim((string) ($application->visa_country ?: $application->application_country)) ?: '-',
                'visa_expiry_date' => $expiry->format('d-m-Y'),
                'days_left' => (string) max(0, (int) $today->diffInDays($expiry, false)),
                'application_id' => (string) $application->application_id,
            ]);
            $sentOk = $this->sendOnce($subscriber, $setting, $client, (int) $application->id,
                ClientAutoEmailTemplates::VISA_RENEWAL, $expiry->toDateString(), $payload);
            $count += $sentOk ? 1 : 0;
        }

        return $count;
    }

    private function sendOnce(User $subscriber, ClientAutoEmailSetting $setting, Clients $client, int $applicationId, string $type, string $periodKey, array $payload): bool
    {
        $key = ['type' => $type, 'client_id' => $client->id, 'application_id' => $applicationId, 'period_key' => $periodKey];
        if (DB::table('client_auto_email_logs')->where($key)->exists()) {
            return false;
        }

        $email = trim((string) $client->email);
        try {
            BrandedMail::sendWithAlertsArchive(
                $email,
                fn () => new ClientAutoEmailMail($subscriber, $type, $payload),
                function ($mail) use ($setting, $subscriber) {
                    if ($setting->bcc_subscriber && !empty($subscriber->email)) {
                        $mail->bcc($subscriber->email);
                    }
                }
            );
        } catch (\Throwable $e) {
            Log::error("Client auto email {$type} to client {$client->id} failed: " . $e->getMessage());
            return false;
        }

        DB::table('client_auto_email_logs')->insertOrIgnore(array_merge($key, [
            'subscriber_id' => $subscriber->id,
            'sent_to' => $email,
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        return true;
    }

    private function basePayload(User $subscriber, Clients $client): array
    {
        $name = trim((string) $client->name) ?: 'Client';
        $business = BrandedMail::businessName($subscriber);

        return [
            'client_name' => $name,
            'name' => $name,
            'client_first_name' => $this->schedule->firstName($name),
            'subscriber_name' => $business,
            'subscriber_display_name' => $business,
            'subscriber_email' => (string) $subscriber->email,
            'subscriber_phone' => (string) ($subscriber->phone ?? ''),
        ];
    }

    /** YYYY-MM-DD, or DD-MM-YYYY / DD/MM/YYYY on older rows. */
    public static function parseDob($value): ?Carbon
    {
        $value = trim((string) $value);
        if ($value === '' || str_starts_with($value, '0000')) {
            return null;
        }
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
            try {
                $date = Carbon::createFromFormat('!' . $format, substr($value, 0, 10));
                if ($date && $date->format($format) === substr($value, 0, 10)) {
                    return $date;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    /** 29 February birthdays are greeted on 28 February in other years. */
    public static function isBirthday(Carbon $dob, Carbon $today): bool
    {
        if ($dob->month === 2 && $dob->day === 29 && !$today->isLeapYear()) {
            return $today->month === 2 && $today->day === 28;
        }

        return $dob->month === $today->month && $dob->day === $today->day;
    }
}
