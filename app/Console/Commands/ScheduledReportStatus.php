<?php

namespace App\Console\Commands;

use App\Models\Affiliates;
use App\Models\ReportDispatchLog;
use App\Models\User;
use App\Services\AffiliateReportSettingService;
use App\Services\ScheduledReportService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Read-only check of the Auto Reports schedule: is the scheduler (cron) running, and for each affiliate
 * (or one, with --email) the saved schedule, time zone, recipients, next send time, whether a report is
 * due right now, and the last send results.
 */
class ScheduledReportStatus extends Command
{
    protected $signature = 'reports:status {--email= : Only this affiliate (email)}';

    protected $description = 'Show whether scheduled (Auto) reports are running and when each affiliate report is due.';

    public function handle(ScheduledReportService $reports, AffiliateReportSettingService $affiliates)
    {
        $lastRun = Cache::get(SendScheduledReports::HEARTBEAT_KEY);
        $this->line('Server time: ' . now()->toDateTimeString() . ' (' . config('app.timezone') . ')');
        if ($lastRun) {
            $ago = Carbon::parse($lastRun)->diffForHumans();
            $this->line('Scheduler: reports:dispatch-scheduled last ran ' . $ago . ' (' . $lastRun . ')');
            if (Carbon::parse($lastRun)->lt(now()->subMinutes(5))) {
                $this->warn('  It should run every minute: check the server cron entry for "php artisan schedule:run".');
            }
        } else {
            $this->warn('Scheduler: no run recorded. The server cron for "php artisan schedule:run" may not be set up,'
                . ' or it has not run since this version was deployed.');
        }
        $this->newLine();

        $email = strtolower(trim((string) $this->option('email')));
        $users = $affiliates->activeAffiliateUsers()
            ->filter(fn ($u) => $email === '' || strtolower(trim((string) $u->email)) === $email);

        // Active affiliate logins with no matching affiliate user row never get a report.
        $accounts = Affiliates::where('status', 1)->get(['email'])
            ->filter(fn ($a) => $email === '' || strtolower(trim((string) $a->email)) === $email);
        foreach ($accounts as $account) {
            $match = User::whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim((string) $account->email))])->get(['id', 'user_type']);
            if (!$match->contains(fn ($u) => strtolower((string) $u->user_type) === 'affiliate')) {
                $this->warn('Affiliate login ' . $account->email . ' has no user row of type Affiliate'
                    . ($match->isEmpty() ? '' : ' (found: ' . $match->pluck('user_type')->implode(', ') . ')') . ', so no Auto Report is sent.');
            }
        }

        if ($users->isEmpty()) {
            $this->warn('No active affiliate found' . ($email !== '' ? ' for ' . $email : '') . '.');
            return Command::SUCCESS;
        }

        foreach ($users as $user) {
            $setting = $affiliates->ensureReportSetting($user);
            $tz = $reports->timezoneFor($setting);
            $now = now($tz);
            $latest = $reports->latestScheduledMoment($setting, $now);
            $next = $reports->nextScheduledMoment($setting, $now);

            $this->info($user->name . ' <' . $user->email . '> (user ' . $user->id . ')');
            $this->line('  Frequency: ' . $setting->frequency . ' | delivery: ' . $setting->delivery_mode . ' | time zone: ' . $tz . ' (now ' . $now->format('D d M Y H:i') . ')');
            $this->line('  Recipients: ' . ($setting->emails ?: $user->email));
            $this->line('  Last send time: ' . ($latest ? $latest->format('D d M Y H:i') : '-') . ' | next: ' . ($next ? $next->format('D d M Y H:i') : '-'));
            $this->line('  Due now: ' . ($reports->shouldRunForSetting($setting) ? 'YES (will be sent on the next scheduler run)' : 'no'));
            $this->line('  Last result: ' . ($setting->last_sent_status ?: '-') . ($setting->last_sent_at ? ' at ' . $setting->last_sent_at : '')
                . ($setting->last_sent_message ? ' - ' . $setting->last_sent_message : ''));
            $logs = ReportDispatchLog::where('report_setting_id', $setting->id)->orderByDesc('updated_at')->limit(3)->get();
            foreach ($logs as $log) {
                $this->line('    ' . $log->period_start . ' to ' . $log->period_end . ': ' . $log->status
                    . ' (' . ($log->triggered_by ?: '-') . ', ' . $log->updated_at . ')'
                    . (isset($log->attempts) && $log->status === 'failed' ? ' attempts ' . $log->attempts : '')
                    . ($log->error_message ? ' - ' . mb_substr($log->error_message, 0, 160) : ''));
            }
            $this->newLine();
        }

        return Command::SUCCESS;
    }
}
