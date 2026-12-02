<?php

namespace App\Console\Commands;

use App\Models\ReportSetting;
use App\Models\User;
use App\Services\AffiliateReportSettingService;
use App\Services\ScheduledReportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SendScheduledReports extends Command
{
    protected $signature = 'reports:dispatch-scheduled';

    protected $description = 'Generate and send scheduled report PDFs as attachment or link based on report settings.';

    /** Cache key holding the time of the last run (shown by reports:status). */
    public const HEARTBEAT_KEY = 'reports:dispatch-scheduled:last-run';

    public function handle(
        ScheduledReportService $scheduledReportService,
        AffiliateReportSettingService $affiliateReportSettingService
    ) {
        Cache::put(self::HEARTBEAT_KEY, now()->toIso8601String(), now()->addDays(30));

        try {
            $backfilled = $affiliateReportSettingService->backfillMissingSettings();
            if ($backfilled > 0) {
                Log::info('[scheduled-reports] Created default affiliate report settings.', ['count' => $backfilled]);
            }
        } catch (\Throwable $e) {
            Log::error('[scheduled-reports] Could not create default affiliate report settings: ' . $e->getMessage());
        }

        $settings = ReportSetting::query()
            ->whereIn('user_id', function ($query) {
                $query->select('id')
                    ->from('users')
                    ->where('status', 'true');
            })
            ->get();

        foreach ($settings as $setting) {
            $owner = User::find($setting->user_id);
            if ($affiliateReportSettingService->isAffiliateUser($owner)) {
                continue;
            }

            $this->dispatchOne($scheduledReportService, $setting, 'user_id ' . $setting->user_id);
        }

        foreach ($affiliateReportSettingService->activeAffiliateUsers() as $affiliateUser) {
            try {
                $setting = $affiliateReportSettingService->ensureReportSetting($affiliateUser);
            } catch (\Throwable $e) {
                Log::error('[scheduled-reports] affiliate user_id ' . $affiliateUser->id . ': report setting unavailable: ' . $e->getMessage());
                continue;
            }

            $this->dispatchOne($scheduledReportService, $setting, 'affiliate user_id ' . $affiliateUser->id);
        }

        return Command::SUCCESS;
    }

    /**
     * Sends one report if it is due. An error in one report (bad data, PDF, mail) is logged and the
     * run carries on: it used to stop the whole run, so every report after it (all the affiliate
     * reports come after the subscriber ones) was never sent.
     */
    private function dispatchOne(ScheduledReportService $service, ReportSetting $setting, string $label): void
    {
        try {
            if (!$service->shouldRunForSetting($setting)) {
                return;
            }

            $result = $service->dispatchForSetting($setting, 'scheduled');
            $message = $label . ': ' . $result['message'];
            $this->info($message);
            Log::info('[scheduled-reports] ' . $message);
        } catch (\Throwable $e) {
            report($e);
            $message = $label . ': report failed: ' . $e->getMessage();
            $this->error($message);
            Log::error('[scheduled-reports] ' . $message);
            try {
                $service->recordScheduledFailure($setting, 'Report failed: ' . $e->getMessage());
            } catch (\Throwable $ignored) {
            }
        }
    }
}
