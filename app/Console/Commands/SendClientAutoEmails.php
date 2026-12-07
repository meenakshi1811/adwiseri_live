<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ClientAutoEmailService;
use Illuminate\Console\Command;

/**
 * Birthday Greeting and Visa Renewal Reminder emails to subscribers' clients. Runs hourly; each
 * subscriber is processed once a day, from 9am in their own time zone.
 */
class SendClientAutoEmails extends Command
{
    protected $signature = 'clients:send-auto-emails {--subscriber= : Only this subscriber id} {--force : Ignore the 9am / once-a-day checks}';

    protected $description = 'Send automatic Birthday Greeting and Visa Renewal Reminder emails to clients.';

    public function handle(ClientAutoEmailService $service): int
    {
        if (!ClientAutoEmailService::isInstalled()) {
            $this->warn('Run the migrations first (client_auto_email_* tables are missing).');
            return Command::SUCCESS;
        }

        $subscribers = User::where('user_type', 'Subscriber')
            ->when($this->option('subscriber'), fn ($q, $id) => $q->where('id', (int) $id))
            ->get();

        foreach ($subscribers as $subscriber) {
            // Lapsed or expired plans send nothing on the subscriber's behalf.
            if (function_exists('membership_access_blocked') && membership_access_blocked($subscriber)) {
                continue;
            }
            $sent = $service->runForSubscriber($subscriber, (bool) $this->option('force'));
            if ($sent['birthday'] || $sent['visa_renewal']) {
                $this->info("Subscriber {$subscriber->id}: {$sent['birthday']} birthday, {$sent['visa_renewal']} visa renewal email(s).");
            }
        }

        return Command::SUCCESS;
    }
}
