<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\ExportCron::class,
        Commands\SendScheduledReports::class,
        Commands\SendPaymentReminderEmails::class,
        Commands\SendSubscriptionRenewalReminders::class,
        Commands\SendTestInvoiceEmail::class,
        Commands\SendTestAppointmentEmail::class,
        Commands\SendTestSubscriptionRenewalEmail::class,
        Commands\SendTestSubscriptionReminderEmail::class,
        Commands\SendTestScheduledReportEmail::class,
        Commands\SendTestDocumentListEmail::class,
        Commands\SendOutstandingPaymentNotifications::class,
        Commands\ProcessSubscriptionLapses::class,
    ];


    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('export:cron')->monthlyOn(date("t"), '23:00:00');
        // withoutOverlapping: a slow run (many PDFs) must not overlap the next minute's run and send twice.
        $schedule->command('reports:dispatch-scheduled')->everyMinute()->withoutOverlapping(30);
        $schedule->command('notifications:outstanding-closed-apps')->everyMinute();
        $schedule->command('subscriptions:send-reminders')->dailyAt('00:00');
        // 30-day lapse term: wallet and offers cleared after 30 days, lost business after 60.
        $schedule->command('subscriptions:process-lapses')->dailyAt('00:15');
        $schedule->command('payments:send-reminders')->everyMinute();
        $schedule->command('queue:work database --queue=email-broadcasts,default --stop-when-empty --max-time=55 --tries=3')
            ->everyMinute()
            ->withoutOverlapping();
        $schedule->command('activate:system-ops')->daily()->when(function () {
            return now()->isSameDay('2025-09-13');
        });
        // $schedule->command('export:cron')->everyMinute();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
