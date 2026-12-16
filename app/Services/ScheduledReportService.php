<?php

namespace App\Services;

use App\Models\Affiliates;
use App\Models\Applications;
use App\Models\Associate;
use App\Models\Clients;
use App\Models\Internal_Invoices;
use App\Models\PaymentARs;
use App\Models\Referrals;
use App\Models\ReportDispatchLog;
use App\Models\ReportSetting;
use App\Models\Used_referrals;
use App\Mail\ScheduledReportMail;
use App\Models\User;
use App\Services\RenewalCommissionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class ScheduledReportService
{
    /** Settings > Reports > Report Type: records, grouped counts only, or grouped counts as charts. */
    public const REPORT_TYPES = ['data', 'summary', 'charts'];

    public const REPORT_TYPE_LABELS = [
        'data' => 'Report (Data)',
        'summary' => 'Report (Summary)',
        'charts' => 'Report (Charts)',
    ];

    /** The saved Report Type; affiliates and settings saved before the option existed get Data. */
    public function reportTypeFor(ReportSetting $setting, ?User $user = null): string
    {
        if ($user && $this->affiliateReportSettingService->isAffiliateUser($user)) {
            return 'data';
        }

        $type = strtolower(trim((string) ($setting->report_type ?? '')));

        return in_array($type, self::REPORT_TYPES, true) ? $type : 'data';
    }

    public function __construct(
        private AffiliateReportSettingService $affiliateReportSettingService
    ) {
    }

    public function dispatchForSetting(ReportSetting $setting, $trigger = 'manual', ?array $overrideRecipients = null, bool $skipPersistence = false)
    {
        $user = User::find($setting->user_id);

        if (!$user || empty($setting->modules) || empty($setting->frequency) || empty($setting->delivery_mode)) {
            return ['status' => 'skipped', 'message' => 'Invalid report setting configuration.'];
        }

        if ($this->affiliateReportSettingService->isAffiliateUser($user)) {
            $setting->modules = array_values(array_intersect(
                (array) $setting->modules,
                AffiliateReportSettingService::DEFAULT_MODULES
            ));

            if ($setting->modules === []) {
                $setting->modules = AffiliateReportSettingService::DEFAULT_MODULES;
            }
        }

        [$startDate, $endDate] = $this->resolveDateRange($setting->frequency, $setting);
        $reportType = $this->reportTypeFor($setting, $user);
        $normalizedModules = (array) $setting->modules;
        sort($normalizedModules);
        // Data keeps the hash it always had; Summary / Charts count as a different report for the same period.
        $modulesHash = md5(json_encode($normalizedModules) . ($reportType === 'data' ? '' : '|' . $reportType));

        if (!$skipPersistence) {
            $existingSuccess = ReportDispatchLog::where('report_setting_id', $setting->id)
                ->where('period_start', $startDate->toDateString())
                ->where('period_end', $endDate->toDateString())
                ->where('modules_hash', $modulesHash)
                ->where('delivery_mode', $setting->delivery_mode)
                ->where('status', 'sent')
                ->first();

            if ($existingSuccess) {
                return ['status' => 'skipped', 'message' => 'Report already sent for this period.'];
            }
        }

        $subscriberId = $this->resolveReportOwnerId($user);
        $reportData = $reportType === 'data'
            ? $this->buildReportData($setting->modules, $subscriberId, $startDate, $endDate, $user)
            : $this->buildSummaryData((array) $setting->modules, $subscriberId, $startDate, $endDate, $user);

        $storageFileName = 'scheduled_report_' . $setting->user_id . '_' . now()->format('Ymd_His') . '.pdf';
        $attachmentFileName = 'Adwiseri Scheduled Report'
            . ($reportType === 'data' ? '' : ' (' . ucfirst($reportType) . ')')
            . ' ' . ucfirst($setting->frequency) . ' ' . $startDate->format('d M Y');

        if ($setting->frequency !== 'daily') {
            $attachmentFileName .= ' To ' . $endDate->format('d M Y');
        }

        $attachmentFileName .= '.pdf';
        $reportDir = storage_path('app/reports');

        if (!file_exists($reportDir)) {
            mkdir($reportDir, 0755, true);
        }

        $filePath = $reportDir . '/' . $storageFileName;
        $pdf = PDF::loadView('reports.scheduled_report_pdf', [
            'reportData' => $reportData,
            'reportType' => $reportType,
            'reportTypeLabel' => self::REPORT_TYPE_LABELS[$reportType],
            'startDate' => $startDate,
            'endDate' => $endDate,
            'frequency' => $setting->frequency,
            'generatedFor' => $user,
        ])->setPaper('a4', 'portrait')
        ->setOption('isHtml5ParserEnabled', true)
        ->setOption('isPhpEnabled', true);
        $pdf->save($filePath);

        $recipients = $overrideRecipients !== null
            ? array_values(array_filter(array_map('trim', $overrideRecipients)))
            : $this->extractRecipients($setting->emails, $user->email);
        $downloadLink = URL::temporarySignedRoute('scheduled_report_download', now()->addDays(7), ['file' => $storageFileName]);

        $subscriber = User::find($subscriberId) ?? $user;
        $subscriberName = trim((string) ($user->name ?? $subscriber->name ?? 'Subscriber'));
        $consultancyName = trim((string) ($subscriber->organization ?? ''));
        if ($this->affiliateReportSettingService->isAffiliateUser($user)) {
            $consultancyName = $subscriberName !== '' ? $subscriberName : 'Affiliate Partner';
        } elseif ($consultancyName === '') {
            $consultancyName = 'consultancy';
        }

        try {
            $dateFormat = 'd M Y';

            $subjectPrefix = $reportType === 'data' ? 'Reports' : 'Reports (' . ucfirst($reportType) . ')';
            if ($setting->frequency === 'daily') {
                $subject = $subjectPrefix . ' - ' . $startDate->format($dateFormat);
            } else {
                $subject = $subjectPrefix . ' - ' . $startDate->format($dateFormat) . ' - ' . $endDate->format($dateFormat);
            }
            $sentRecipients = [];
            $failedRecipients = [];

            foreach ($recipients as $recipient) {
                $mailData = [
                    'subject' => $subject,
                    'name' => $subscriberName,
                    'recipient_name' => $subscriberName,
                    'consultancy_name' => $consultancyName,
                    'start_date' => $startDate->format('d M Y'),
                    'end_date' => $endDate->format('d M Y'),
                    'frequency' => $setting->frequency,
                    'download_link' => $downloadLink,
                    'file_name' => $attachmentFileName,
                    'modules' => (array) $setting->modules,
                    'report_type' => $reportType,
                    'report_type_label' => self::REPORT_TYPE_LABELS[$reportType],
                ];

                try {
                    Mail::to($recipient)->send(new ScheduledReportMail($mailData, $filePath, $attachmentFileName));
                    $sentRecipients[] = $recipient;
                } catch (\Exception $mailException) {
                    $failedRecipients[] = $recipient;
                }
            }

            if (!empty($sentRecipients)) {
                $statusMessage = 'Report sent successfully.';
                if (!empty($failedRecipients)) {
                    $statusMessage = 'Report sent to some recipients only. Failed recipients: ' . implode(', ', $failedRecipients);
                }

                if (!$skipPersistence) {
                    $log = $this->writeDispatchLog([
                        'report_setting_id' => $setting->id,
                        'user_id' => $setting->user_id,
                        'frequency' => $setting->frequency,
                        'delivery_mode' => $setting->delivery_mode,
                        'modules_hash' => $modulesHash,
                        'period_start' => $startDate->toDateString(),
                        'period_end' => $endDate->toDateString(),
                        'file_name' => $storageFileName,
                        'recipients' => json_encode($recipients),
                        'status' => 'sent',
                        'triggered_by' => $trigger,
                        'sent_at' => now(),
                        'error_message' => empty($failedRecipients) ? null : $statusMessage,
                    ]);

                    $setting->last_sent_at = $log->sent_at;
                    $setting->last_sent_status = empty($failedRecipients) ? 'sent' : 'partial';
                    $setting->last_sent_message = $statusMessage;
                    $setting->last_file_name = $storageFileName;
                    $setting->save();
                }

                return ['status' => empty($failedRecipients) ? 'sent' : 'partial', 'message' => $statusMessage, 'file' => $storageFileName];
            }

            $failedMessage = 'Report could not be sent to recipients. Please verify recipient emails and SMTP configuration.';

            if (!$skipPersistence) {
                $this->writeDispatchLog([
                    'report_setting_id' => $setting->id,
                    'user_id' => $setting->user_id,
                    'frequency' => $setting->frequency,
                    'delivery_mode' => $setting->delivery_mode,
                    'modules_hash' => $modulesHash,
                    'period_start' => $startDate->toDateString(),
                    'period_end' => $endDate->toDateString(),
                    'file_name' => $storageFileName,
                    'recipients' => json_encode($recipients),
                    'status' => 'failed',
                    'triggered_by' => $trigger,
                    'error_message' => $failedMessage,
                ]);

                $setting->last_sent_status = 'failed';
                $setting->last_sent_message = $failedMessage;
                $setting->save();
            }

            return ['status' => 'failed', 'message' => $failedMessage];
        } catch (\Exception $e) {
            if (!$skipPersistence) {
                $this->writeDispatchLog([
                    'report_setting_id' => $setting->id,
                    'user_id' => $setting->user_id,
                    'frequency' => $setting->frequency,
                    'delivery_mode' => $setting->delivery_mode,
                    'modules_hash' => $modulesHash,
                    'period_start' => $startDate->toDateString(),
                    'period_end' => $endDate->toDateString(),
                    'file_name' => $storageFileName,
                    'recipients' => json_encode($recipients),
                    'status' => 'failed',
                    'triggered_by' => $trigger,
                    'error_message' => $e->getMessage(),
                ]);

                $setting->last_sent_status = 'failed';
                $setting->last_sent_message = $e->getMessage();
                $setting->save();
            }

            return ['status' => 'failed', 'message' => 'Report send failed: ' . $e->getMessage()];
        }
    }

    public function sendTestEmail(string $recipient, ?int $userId = null): array
    {
        $recipient = trim($recipient);

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'failed', 'message' => 'Invalid email address: ' . $recipient];
        }

        $setting = null;

        try {
            $query = ReportSetting::query();
            if ($userId) {
                $query->where('user_id', $userId);
            }
            $setting = $query->first();
        } catch (\Throwable $e) {
            $setting = null;
        }

        if ($setting && $this->isSettingReadyForDispatch($setting)) {
            $result = $this->dispatchForSetting($setting, 'test', [$recipient], true);
            if (in_array($result['status'], ['sent', 'partial'], true)) {
                return $result;
            }
        }

        return $this->sendStandaloneTestEmail($recipient);
    }

    private function isSettingReadyForDispatch(ReportSetting $setting): bool
    {
        $user = User::find($setting->user_id);
        $modules = (array) ($setting->modules ?? []);

        return $user
            && count($modules) > 0
            && !empty($setting->frequency)
            && !empty($setting->delivery_mode);
    }

    public function sendStandaloneTestEmail(string $recipient): array
    {
        $recipient = trim($recipient);

        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'failed', 'message' => 'Invalid email address: ' . $recipient];
        }

        try {
            $startDate = now()->copy()->subDay()->startOfDay();
            $endDate = now()->copy()->subDay()->endOfDay();
            $generatedFor = (object) [
                'name' => 'Test Recipient',
                'email' => $recipient,
            ];

            $reportData = [
                ['title' => 'Clients', 'rows' => []],
                ['title' => 'Applications', 'rows' => []],
            ];

            $storageFileName = 'scheduled_report_test_' . now()->format('Ymd_His') . '.pdf';
            $attachmentFileName = 'Adwiseri Scheduled Report Test ' . $startDate->format('d M Y') . '.pdf';
            $reportDir = storage_path('app/reports');

            if (!file_exists($reportDir)) {
                mkdir($reportDir, 0755, true);
            }

            $filePath = $reportDir . '/' . $storageFileName;

            PDF::loadView('reports.scheduled_report_pdf', [
                'reportData' => $reportData,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'frequency' => 'daily',
                'generatedFor' => $generatedFor,
            ])->setPaper('a4', 'portrait')
                ->setOption('isHtml5ParserEnabled', true)
                ->setOption('isPhpEnabled', true)
                ->save($filePath);

            $downloadLink = URL::temporarySignedRoute(
                'scheduled_report_download',
                now()->addDays(7),
                ['file' => $storageFileName]
            );

            $mailData = [
                'subject' => 'Reports - ' . $startDate->format('d M Y') . ' (Test)',
                'name' => 'Test Recipient',
                'recipient_name' => 'Test Recipient',
                'consultancy_name' => 'Demo Consultancy',
                'start_date' => $startDate->format('d M Y'),
                'end_date' => $endDate->format('d M Y'),
                'frequency' => 'daily',
                'download_link' => $downloadLink,
                'file_name' => $attachmentFileName,
                'modules' => ['clients', 'applications'],
            ];

            Mail::to($recipient)->send(new ScheduledReportMail($mailData, $filePath, $attachmentFileName));

            return [
                'status' => 'sent',
                'message' => 'Test report email sent successfully to ' . $recipient . '.',
                'file' => $storageFileName,
            ];
        } catch (\Throwable $e) {
            return ['status' => 'failed', 'message' => 'Report send failed: ' . $e->getMessage()];
        }
    }

    /** Failed sends for one period are retried at most this many times, this many minutes apart. */
    private const MAX_FAILED_ATTEMPTS = 5;

    private const RETRY_AFTER_MINUTES = 15;

    /**
     * Whether a report is due now. Each frequency has a send time (in the owner's time zone):
     * daily 08:00, weekly Monday 08:00, monthly the last day of the month 08:00 (affiliates 23:00),
     * quarterly the first day of the quarter 08:00. A report is due from that moment until the
     * catch-up window closes, so a missed hour (scheduler not running, server busy, a failed send)
     * is made up on the next run instead of the period being skipped. The send log stops a period
     * from being sent twice; failed sends are retried a few times, spaced out.
     */
    public function shouldRunForSetting(ReportSetting $setting)
    {
        $now = now($this->resolveTimezone($setting));
        $moment = $this->latestScheduledMoment($setting, $now);
        if ($moment === null) {
            return false;
        }

        $windowEnd = $setting->frequency === 'daily'
            ? $moment->copy()->endOfDay()
            : $moment->copy()->addDays($setting->frequency === 'weekly' ? 3 : 5);
        if ($now->lt($moment) || $now->gt($windowEnd)) {
            return false;
        }

        [$startDate, $endDate] = $this->resolveDateRange($setting->frequency, $setting);
        $periodLogs = ReportDispatchLog::where('report_setting_id', $setting->id)
            ->where('period_start', $startDate->toDateString())
            ->where('period_end', $endDate->toDateString())
            ->get();

        if ($periodLogs->contains('status', 'sent')) {
            return false;
        }
        foreach ($periodLogs->where('status', 'failed') as $failed) {
            if ((int) ($failed->attempts ?? 1) >= self::MAX_FAILED_ATTEMPTS) {
                return false;
            }
            if ($failed->updated_at && Carbon::parse($failed->updated_at)->gt(now()->subMinutes(self::RETRY_AFTER_MINUTES))) {
                return false;
            }
        }

        return true;
    }

    /**
     * The most recent send time for the setting's frequency, at or before $now (owner's time zone).
     */
    public function latestScheduledMoment(ReportSetting $setting, Carbon $now): ?Carbon
    {
        $owner = User::find($setting->user_id);
        $hour = ($this->affiliateReportSettingService->isAffiliateUser($owner) && $setting->frequency === 'monthly') ? 23 : 8;

        switch ($setting->frequency) {
            case 'daily':
                $moment = $now->copy()->startOfDay()->setTime($hour, 0);
                return $now->lt($moment) ? $moment->subDay() : $moment;
            case 'weekly':
                $moment = $now->copy()->startOfWeek(Carbon::MONDAY)->setTime($hour, 0);
                return $now->lt($moment) ? $moment->subWeek() : $moment;
            case 'monthly':
                $moment = $now->copy()->endOfMonth()->startOfDay()->setTime($hour, 0);
                return $now->lt($moment) ? $now->copy()->startOfMonth()->subDay()->startOfDay()->setTime($hour, 0) : $moment;
            case 'quarterly':
                $moment = $now->copy()->startOfQuarter()->setTime($hour, 0);
                return $now->lt($moment) ? $moment->subMonthsNoOverflow(3) : $moment;
        }

        return null;
    }

    /** The next send time after $now, for the status report. */
    public function nextScheduledMoment(ReportSetting $setting, Carbon $now): ?Carbon
    {
        $latest = $this->latestScheduledMoment($setting, $now);
        if ($latest === null) {
            return null;
        }
        switch ($setting->frequency) {
            case 'daily':
                return $latest->copy()->addDay();
            case 'weekly':
                return $latest->copy()->addWeek();
            case 'monthly':
                return $this->latestScheduledMoment($setting, $latest->copy()->addDays(2)->endOfMonth());
            case 'quarterly':
                return $latest->copy()->addMonthsNoOverflow(3);
        }

        return null;
    }

    /**
     * Logs a scheduled send that failed before it reached the mail step (report data or PDF), so the
     * retry limit applies to it too.
     */
    public function recordScheduledFailure(ReportSetting $setting, string $message): void
    {
        [$startDate, $endDate] = $this->resolveDateRange($setting->frequency, $setting);
        $modules = (array) $setting->modules;
        sort($modules);

        $this->writeDispatchLog([
            'report_setting_id' => $setting->id,
            'user_id' => $setting->user_id,
            'frequency' => $setting->frequency,
            'delivery_mode' => $setting->delivery_mode,
            'modules_hash' => md5(json_encode($modules)),
            'period_start' => $startDate->toDateString(),
            'period_end' => $endDate->toDateString(),
            'file_name' => null,
            'recipients' => json_encode([]),
            'status' => 'failed',
            'triggered_by' => 'scheduled',
            'error_message' => mb_substr($message, 0, 1000),
        ]);
        $setting->last_sent_status = 'failed';
        $setting->last_sent_message = mb_substr($message, 0, 250);
        $setting->save();
    }

    /**
     * Saves the dispatch log for a report period. The table allows one row per period (setting,
     * dates, modules, delivery mode), so a retry updates that row instead of adding one: adding one
     * hit the unique index, and that error stopped the whole scheduled run (and, after a successful
     * retry, left no "sent" record, so the report kept being re-sent). Failed tries are counted.
     */
    private function writeDispatchLog(array $values): ReportDispatchLog
    {
        $keys = [
            'report_setting_id' => $values['report_setting_id'] ?? null,
            'period_start' => $values['period_start'] ?? null,
            'period_end' => $values['period_end'] ?? null,
            'modules_hash' => $values['modules_hash'] ?? null,
            'delivery_mode' => $values['delivery_mode'] ?? null,
        ];
        $log = ReportDispatchLog::firstOrNew($keys);
        $wasFailed = $log->exists && $log->status === 'failed';
        $log->fill($values);
        static $hasAttempts = null;
        $hasAttempts ??= Schema::hasColumn('report_dispatch_logs', 'attempts');
        if (($values['status'] ?? null) === 'failed') {
            if ($hasAttempts) {
                $log->attempts = $wasFailed ? ((int) $log->attempts + 1) : 1;
            }
            $log->sent_at = null;
        } elseif (($values['status'] ?? null) === 'sent') {
            $log->error_message = $values['error_message'] ?? null;
        }
        $log->save();

        return $log;
    }

    public function timezoneFor(ReportSetting $setting): string
    {
        return $this->resolveTimezone($setting);
    }

    private function resolveDateRange($frequency, ReportSetting $setting)
    {
        $timezone = $this->resolveTimezone($setting);
        $now = now($timezone);

        if ($frequency === 'daily') {
            $period = $now->copy()->subDay();
            return [$period->copy()->startOfDay(), $period->copy()->endOfDay()];
        }

        if ($frequency === 'weekly') {
            $period = $now->copy()->subWeek();
            return [
                $period->copy()->startOfWeek(Carbon::MONDAY),
                $period->copy()->endOfWeek(Carbon::SUNDAY),
            ];
        }

        if ($frequency === 'monthly') {
            if ((int) $now->day === (int) $now->daysInMonth) {
                return [$now->copy()->startOfMonth(), $now->copy()->endOfDay()];
            }

            $period = $now->copy()->subMonthNoOverflow();

            return [$period->copy()->startOfMonth(), $period->copy()->endOfMonth()];
        }

        if ($frequency === 'quarterly') {
            $period = $now->copy()->subQuarter();
            return [$period->copy()->startOfQuarter(), $period->copy()->endOfQuarter()];
        }

        return [$now->copy()->startOfDay(), $now->copy()->endOfDay()];
    }

    private function resolveTimezone(ReportSetting $setting): string
    {
        $user = User::find($setting->user_id);
        $timezone = $this->normalizeTimezone($user?->timezone);

        if ($timezone !== null) {
            return $timezone;
        }

        return $this->normalizeTimezone(config('app.timezone', 'UTC')) ?? 'UTC';
    }

    private function normalizeTimezone($timezone): ?string
    {
        $timezone = is_string($timezone) ? trim($timezone) : '';

        if ($timezone === '') {
            return null;
        }

        if ($this->isValidTimezone($timezone)) {
            return $timezone;
        }

        if (preg_match('/\((?:GMT|UTC)\s*([+\-]\d{1,2}:?\d{2})\)/i', $timezone, $offsetMatch)) {
            $normalizedOffset = $this->normalizeOffset($offsetMatch[1]);

            if ($normalizedOffset !== null) {
                return $normalizedOffset;
            }
        }

        if (preg_match('/(Asia\/[A-Za-z_]+|Europe\/[A-Za-z_]+|America\/[A-Za-z_]+|Africa\/[A-Za-z_]+|Australia\/[A-Za-z_]+|Pacific\/[A-Za-z_]+|Atlantic\/[A-Za-z_]+|Indian\/[A-Za-z_]+)/', $timezone, $identifierMatch)) {
            $identifier = $identifierMatch[1];

            if ($this->isValidTimezone($identifier)) {
                return $identifier;
            }
        }

        if (preg_match('/^(?:GMT|UTC)?\s*([+\-]\d{1,2}:?\d{2})$/i', $timezone, $offsetOnlyMatch)) {
            return $this->normalizeOffset($offsetOnlyMatch[1]);
        }

        return null;
    }

    private function normalizeOffset(string $offset): ?string
    {
        $offset = str_replace(' ', '', $offset);

        if (!preg_match('/^([+\-])(\d{1,2}):?(\d{2})$/', $offset, $match)) {
            return null;
        }

        $hours = str_pad($match[2], 2, '0', STR_PAD_LEFT);
        $minutes = $match[3];

        return $match[1] . $hours . ':' . $minutes;
    }

    private function isValidTimezone(string $timezone): bool
    {
        try {
            new DateTimeZone($timezone);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function resolveReportOwnerId(User $user): int
    {
        if ($this->affiliateReportSettingService->isAffiliateUser($user)) {
            return (int) $user->id;
        }

        if (in_array(strtolower((string) $user->user_type), ['subscriber', 'admin'], true)) {
            return (int) $user->id;
        }

        return (int) ($user->added_by ?? $user->id);
    }

    private function buildReportData($modules, $subscriberId, $startDate, $endDate, $user)
    {
        if ($this->affiliateReportSettingService->isAffiliateUser($user)) {
            return $this->buildAffiliateReportData($modules, $user, $startDate, $endDate);
        }

        $userIds = User::where('added_by', $subscriberId)->pluck('id')->toArray();
        $userIds[] = $subscriberId;

        $data = [];

        if (in_array('clients', $modules)) {
            $rows = Clients::where('subscriber_id', $subscriberId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'name', 'email', 'phone', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Clients', 'rows' => $rows];
        }

        if (in_array('users', $modules)) {
            $rows = User::where('added_by', $subscriberId)
                ->where('user_type', 'User')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select($this->resolveReportColumns('users', [
                    'id' => ['id'],
                    'name' => ['name'],
                    'email' => ['email'],
                    'phone' => ['phone'],
                    'designation' => ['designation'],
                    'status' => ['status'],
                    'created_at' => ['created_at'],
                ]))
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Users', 'rows' => $rows];
        }

        if (in_array('applications', $modules)) {
            $rows = Applications::where('subscriber_id', $subscriberId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'application_id', 'application_name', 'client_id', 'application_status as status', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Applications', 'rows' => $rows];
        }

        if (in_array('invoices', $modules)) {
            $rows = Internal_Invoices::where('subscriber_id', $subscriberId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select($this->resolveReportColumns('internal_invoices', [
                    'id' => ['id'],
                    'invoice_no' => ['invoice_no', 'invoice_id'],
                    'client_name' => ['client_name', 'to_name', 'name'],
                    'status' => ['status'],
                    'total' => ['total', 'amount'],
                    'created_at' => ['created_at'],
                ]))
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Invoices', 'rows' => $rows];
        }

        if (in_array('payments', $modules)) {
            $rows = PaymentARs::where('subscriber_id', $subscriberId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'type', 'amount', 'paid_amount', 'payment_mode', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Payments', 'rows' => $rows];
        }

        if (in_array('associates', $modules) && Schema::hasTable('associates')) {
            $rows = Associate::where('added_by', $subscriberId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select($this->resolveReportColumns('associates', [
                    'id' => ['id'],
                    'associate_code' => ['associate_code'],
                    'name' => ['name'],
                    'email' => ['email'],
                    'phone' => ['phone'],
                    'organization' => ['organization'],
                    'country' => ['country'],
                    'created_at' => ['created_at'],
                ]))
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Associates', 'rows' => $rows];
        }

        if (in_array('referrals', $modules)) {
            $referralUserColumn = $this->resolveExistingColumn('referrals', ['userid', 'user_id']) ?? 'userid';

            $rows = Referrals::whereIn($referralUserColumn, $userIds)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select($this->resolveReportColumns('referrals', [
                    'id' => ['id'],
                    'userid' => ['userid', 'user_id'],
                    'type' => ['type'],
                    'commission_earnt' => ['commission_earnt', 'amount_added', 'total_amount'],
                    'wallet_balance' => ['wallet_balance'],
                    'created_at' => ['created_at'],
                ]))
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Referrals', 'rows' => $rows];
        }

        if (in_array('wallets', $modules)) {
            $walletSubscriberColumn = $this->resolveExistingColumn('used_referrals', ['subscriber_id', 'user_id']) ?? 'subscriber_id';

            $rows = Used_referrals::where($walletSubscriberColumn, $subscriberId)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select($this->resolveReportColumns('used_referrals', [
                    'id' => ['id'],
                    'referral_code' => ['referral_code'],
                    'commission_earnt' => ['commission_earnt', 'amount_added', 'total_amount'],
                    'wallet_balance' => ['wallet_balance'],
                    'created_at' => ['created_at'],
                ]))
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Wallets', 'rows' => $rows];
        }

        if (strtolower($user->user_type) === 'admin' && in_array('subscribers', $modules)) {
            $rows = User::where('user_type', 'Subscriber')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'name', 'email', 'status', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Subscribers', 'rows' => $rows];
        }

        if (strtolower($user->user_type) === 'admin' && in_array('affiliates', $modules)) {
            $rows = Affiliates::whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'name', 'email', 'status', 'created_at')
                ->orderBy('created_at', 'desc')
                ->get()->toArray();
            $data[] = ['title' => 'Affiliates', 'rows' => $rows];
        }

        return $data;
    }

    /**
     * Report (Summary) / Report (Charts): per module, the number of records added in the period and
     * those records counted by group (status, country, type, ...). Same modules and scope as
     * buildReportData(); each section is
     *   ['title', 'total', 'amount' (optional), 'groups' => [['label', 'items' => [['name', 'count', 'amount'?]]]]].
     */
    private function buildSummaryData(array $modules, $subscriberId, $startDate, $endDate, $user): array
    {
        $isAdmin = strtolower((string) $user->user_type) === 'admin';
        $userIds = User::where('added_by', $subscriberId)->pluck('id')->toArray();
        $userIds[] = $subscriberId;
        $period = [$startDate, $endDate];
        $sections = [];

        $section = function (string $title, $query, array $groups, ?string $sumColumn = null) use (&$sections) {
            $table = $query->getModel()->getTable();
            $sumColumn = $sumColumn ? $this->resolveExistingColumn($table, [$sumColumn]) : null;
            $entry = ['title' => $title, 'total' => (clone $query)->count(), 'groups' => []];
            if ($sumColumn) {
                $entry['amount'] = (float) (clone $query)->sum($sumColumn);
            }
            foreach ($groups as $label => $candidates) {
                $column = $this->resolveExistingColumn($table, (array) $candidates);
                if ($column === null || $entry['total'] === 0) {
                    continue;
                }
                $entry['groups'][] = ['label' => $label, 'items' => $this->groupCounts($query, $column, $sumColumn)];
            }
            $sections[] = $entry;
        };

        if (in_array('clients', $modules)) {
            $section('Clients', Clients::where('subscriber_id', $subscriberId)->whereBetween('created_at', $period), [
                'By Country' => ['country', 'counntry'],
                'By Nationality' => ['nationality'],
            ]);
        }

        if (in_array('users', $modules)) {
            $section('Users', User::where('added_by', $subscriberId)->where('user_type', 'User')->whereBetween('created_at', $period), [
                'By Designation' => ['designation'],
                'By Status' => ['status'],
            ]);
        }

        if (in_array('applications', $modules)) {
            $section('Applications', Applications::where('subscriber_id', $subscriberId)->whereBetween('created_at', $period), [
                'By Status' => ['application_status'],
                'By Application Type' => ['application_name'],
                'By Visa Country' => ['application_country', 'visa_country'],
            ]);
        }

        if (in_array('invoices', $modules)) {
            $section('Invoices', Internal_Invoices::where('subscriber_id', $subscriberId)->whereBetween('created_at', $period), [
                'By Status' => ['status'],
                'By Type' => ['type'],
            ], 'total');
        }

        if (in_array('payments', $modules)) {
            $section('Payments', PaymentARs::where('subscriber_id', $subscriberId)->whereBetween('created_at', $period), [
                'By Payment Mode' => ['payment_mode'],
                'By Type' => ['type'],
            ], 'paid_amount');
        }

        if (in_array('associates', $modules) && Schema::hasTable('associates')) {
            $section('Associates', Associate::where('added_by', $subscriberId)->whereBetween('created_at', $period), [
                'By Country' => ['country'],
            ]);
        }

        if (in_array('referrals', $modules)) {
            $referralUserColumn = $this->resolveExistingColumn('referrals', ['userid', 'user_id']) ?? 'userid';
            $section('Referrals', Referrals::whereIn($referralUserColumn, $userIds)->whereBetween('created_at', $period), [
                'By Type' => ['type'],
            ], $this->resolveExistingColumn('referrals', ['commission_earnt', 'amount_added', 'total_amount']));
        }

        if (in_array('wallets', $modules)) {
            $walletSubscriberColumn = $this->resolveExistingColumn('used_referrals', ['subscriber_id', 'user_id']) ?? 'subscriber_id';
            $section('Wallets', Used_referrals::where($walletSubscriberColumn, $subscriberId)->whereBetween('created_at', $period), [
                'By Referral Code' => ['referral_code'],
            ], $this->resolveExistingColumn('used_referrals', ['commission_earnt', 'amount_added', 'total_amount']));
        }

        if ($isAdmin && in_array('subscribers', $modules)) {
            $section('Subscribers', User::where('user_type', 'Subscriber')->whereBetween('created_at', $period), [
                'By Plan' => ['membership'],
                'By Country' => ['country'],
                'By Status' => ['status'],
            ]);
        }

        if ($isAdmin && in_array('affiliates', $modules)) {
            $section('Affiliates', Affiliates::whereBetween('created_at', $period), [
                'By Country' => ['country'],
                'By Status' => ['status'],
            ]);
        }

        return $sections;
    }

    /** Records counted by one column (largest first, the top 15), with an amount total when given. */
    private function groupCounts($query, string $column, ?string $sumColumn = null): array
    {
        $select = [DB::raw($column . ' as group_name'), DB::raw('COUNT(*) as group_count')];
        if ($sumColumn) {
            $select[] = DB::raw('SUM(' . $sumColumn . ') as group_amount');
        }

        return (clone $query)
            ->reorder()
            ->select($select)
            ->groupBy($column)
            ->orderByDesc('group_count')
            ->limit(15)
            ->get()
            ->map(function ($row) use ($sumColumn) {
                $name = trim((string) $row->group_name);
                $item = [
                    'name' => $name === '' ? 'Not set' : ucwords(str_replace('_', ' ', $name)),
                    'count' => (int) $row->group_count,
                ];
                if ($sumColumn) {
                    $item['amount'] = (float) $row->group_amount;
                }

                return $item;
            })
            ->all();
    }

    private function buildAffiliateReportData(array $modules, User $affiliateUser, $startDate, $endDate): array
    {
        $referralCode = trim((string) ($affiliateUser->referral ?? ''));
        $data = [];

        if (in_array(AffiliateReportSettingService::MODULE_SUBSCRIBERS, $modules, true)) {
            $query = User::query()
                ->where('user_type', 'Subscriber')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'name', 'email', 'status', 'created_at')
                ->orderByDesc('created_at');

            if ($referralCode !== '') {
                $query->where('referral_code', $referralCode);
            } else {
                $query->whereRaw('1 = 0');
            }

            $data[] = [
                'title' => 'Subscribers Referred',
                'rows' => $query->get()->toArray(),
            ];
        }

        if (in_array(AffiliateReportSettingService::MODULE_COMMISSIONS, $modules, true)) {
            // Same rows as the affiliate's Commissions page (purchase / renewal commissions and sign-up bonuses).
            $commissionQuery = app(AffiliateCommissionLedger::class)->earningsQuery($referralCode)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'user_name', 'type', 'amount_added', 'total_amount', 'created_at')
                ->orderByDesc('created_at');

            if ($referralCode === '') {
                $commissionQuery->whereRaw('1 = 0');
            }

            $data[] = [
                'title' => 'Commissions',
                'rows' => $commissionQuery->get()->toArray(),
            ];
        }

        if (in_array(AffiliateReportSettingService::MODULE_WALLET, $modules, true)) {
            $walletQuery = Referrals::query()
                ->walletTableVisible()
                ->whereBetween('created_at', [$startDate, $endDate])
                ->select('id', 'user_name', 'type', 'amount_added', 'debit_amount', 'wallet_balance', 'created_at')
                ->orderByDesc('created_at');

            if ($referralCode !== '') {
                $walletQuery->where('referral_code', $referralCode);
            } else {
                $walletQuery->whereRaw('1 = 0');
            }

            $walletRows = $walletQuery->get()->map(static function ($row) {
                $payload = $row->toArray();
                $payload['movement'] = !empty($row->amount_added)
                    ? (string) $row->amount_added
                    : (!empty($row->debit_amount) ? (string) $row->debit_amount : '0');

                return $payload;
            })->toArray();

            $data[] = [
                'title' => 'Wallet',
                'rows' => $walletRows,
            ];
        }

        return $data;
    }


    private function resolveExistingColumn(string $table, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (Schema::hasColumn($table, $candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function resolveReportColumns(string $table, array $columnMap): array
    {
        $columns = [];

        foreach ($columnMap as $alias => $candidates) {
            $selectedColumn = null;

            foreach ($candidates as $candidate) {
                if (Schema::hasColumn($table, $candidate)) {
                    $selectedColumn = $candidate;
                    break;
                }
            }

            if ($selectedColumn === null) {
                $columns[] = DB::raw('NULL as ' . $alias);
                continue;
            }

            $columns[] = $selectedColumn === $alias
                ? $selectedColumn
                : DB::raw($selectedColumn . ' as ' . $alias);
        }

        return $columns;
    }

    private function extractRecipients($emails, $fallbackEmail)
    {
        $fallbackEmail = trim((string) $fallbackEmail);
        $raw = trim((string) $emails);

        if ($raw === '') {
            return $fallbackEmail !== '' ? [$fallbackEmail] : [];
        }

        $normalized = str_replace(["\r\n", "\r", "\n", ';'], ',', $raw);
        $items = [];

        foreach (explode(',', $normalized) as $item) {
            $item = trim($item);
            if ($item === '' || !filter_var($item, FILTER_VALIDATE_EMAIL)) {
                continue;
            }

            $items[] = $item;
        }

        $deduped = [];
        $seen = [];
        foreach ($items as $item) {
            $key = strtolower($item);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $deduped[] = $item;
        }

        if ($fallbackEmail !== '' && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) {
            array_unshift($deduped, $fallbackEmail);
            $seen = [];
            $final = [];
            foreach ($deduped as $item) {
                $key = strtolower($item);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $final[] = $item;
            }

            return $final;
        }

        return $deduped;
    }
}
