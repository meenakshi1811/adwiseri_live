<?php

namespace App\Services;

use App\Models\ApplicationReminder;
use App\Models\Clients;
use App\Models\Countries;
use App\Models\Currency;
use App\Models\Invoice_settings;
use App\Models\PaymentReminderSetting;
use App\Models\ReportSetting;
use App\Models\User;
use App\Models\UserRoles;
use DateTimeZone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class MySettingsPageService
{
    public function buildViewData(User $user): array
    {
        $subscriber = $this->safe(
            fn () => app(CountryCategorySettingsService::class)->resolveSubscriber($user),
            $user
        );
        $subscriberId = empty($user->added_by) ? (int) $user->id : (int) $user->added_by;

        $invSetting = $this->safe(fn () => Invoice_settings::forUser((int) $user->id, Invoice_settings::RECIPIENT_CLIENTS));
        $invSettingAssociates = $this->safe(fn () => Invoice_settings::forUser((int) $user->id, Invoice_settings::RECIPIENT_ASSOCIATES));

        $paymentReminderSetting = $this->safe(fn () => PaymentReminderSetting::forUserPayments((int) $user->id));
        $documentsReminderSetting = $this->safe(fn () => PaymentReminderSetting::forUserDocuments((int) $user->id));

        $reminderViewState = $this->resolvePaymentReminderViewState($paymentReminderSetting, $documentsReminderSetting);

        $ccService = app(CountryCategorySettingsService::class);
        $dashboardService = app(DashboardPreferenceService::class);
        $enquiryFormService = app(EnquiryFormSettingsService::class);
        $applicationStatusService = app(ApplicationStatusSettingsService::class);

        $ccDocumentLists = $this->safe(fn () => $ccService->getDocumentLists($subscriber), []);
        $ccDocumentLists = $this->sanitizeForJson(is_array($ccDocumentLists) ? $ccDocumentLists : []);

        $applicationStatusSettings = $this->safe(
            fn () => $applicationStatusService->getSettingsPayload($subscriber),
            [
                'default' => [
                    'statuses' => \App\Support\ApplicationStatuses::FLOW,
                    'end_date_required' => \App\Support\ApplicationStatuses::END_DATE_REQUIRED,
                    'has_custom' => false,
                ],
                'by_category' => [],
                'visa_categories' => [],
                'system_default_statuses' => \App\Support\ApplicationStatuses::FLOW,
                'system_default_end_date_required' => \App\Support\ApplicationStatuses::END_DATE_REQUIRED,
            ]
        );
        $applicationStatusSettings = $this->sanitizeForJson(
            is_array($applicationStatusSettings) ? $applicationStatusSettings : []
        );

        $invoiceSettingsByRecipient = $this->safe(
            fn () => [
                Invoice_settings::RECIPIENT_CLIENTS => $invSetting
                    ? $invSetting->toSettingsArray()
                    : $this->emptyInvoiceSettings(),
                Invoice_settings::RECIPIENT_ASSOCIATES => $invSettingAssociates
                    ? $invSettingAssociates->toSettingsArray()
                    : $this->emptyInvoiceSettings(),
            ],
            [
                Invoice_settings::RECIPIENT_CLIENTS => $this->emptyInvoiceSettings(),
                Invoice_settings::RECIPIENT_ASSOCIATES => $this->emptyInvoiceSettings(),
            ]
        );

        return [
            'tzlist' => $this->safe(fn () => DateTimeZone::listIdentifiers(DateTimeZone::ALL), ['UTC']),
            'roles' => $this->safe(fn () => UserRoles::where('user_id', '=', $user->id)->first()),
            'user' => $user,
            'page' => 'settings',
            'currencies' => $this->safe(fn () => Currency::orderBy('currency_code')->get(), collect()),
            'inv_setting' => $invSetting,
            'inv_setting_associates' => $invSettingAssociates,
            'invoiceSettingsByRecipient' => $invoiceSettingsByRecipient,
            'clients' => $this->safe(
                fn () => Clients::where('subscriber_id', '=', $subscriber->id)->orderBy('created_at', 'desc')->get(),
                collect()
            ),
            'reportSetting' => $this->safe(fn () => ReportSetting::where('user_id', $user->id)->first()),
            'paymentReminderSetting' => $paymentReminderSetting,
            'documentsReminderSetting' => $documentsReminderSetting,
            'selectedRemindersTo' => $reminderViewState['selectedRemindersTo'],
            'remindClients' => $reminderViewState['remindClients'],
            'remindAssociates' => $reminderViewState['remindAssociates'],
            'selectedEmailTo' => $reminderViewState['selectedEmailTo'],
            'selectedEmailToAssociates' => $reminderViewState['selectedEmailToAssociates'],
            'selectedDocumentsEmailTo' => $reminderViewState['selectedDocumentsEmailTo'],
            'applicationReminders' => $this->loadApplicationReminders((int) $user->id),
            'reportModules' => $this->reportModulesFor($user),
            'emailTemplates' => $this->safe(
                fn () => app(EmailTemplateService::class)->getTemplatesForSettings($user),
                ['admin' => collect(), 'subscriber' => collect()]
            ),
            'emailTemplateAudience' => strtolower($user->user_type) === 'admin' ? 'admin' : 'subscriber',
            'subscriber' => $subscriber,
            'allCountries' => $this->safe(fn () => Countries::orderBy('country_name', 'asc')->get(), collect()),
            'allVisaCategories' => $this->safe(fn () => $ccService->getSelectableVisaCategoryNames($subscriber), collect()),
            'defaultCountries' => $this->safe(fn () => $ccService->getDefaultCountryNames($subscriber), collect()),
            'defaultVisaCategories' => $this->safe(fn () => $ccService->getDefaultVisaCategoryNames($subscriber), collect()),
            'selectedCountries' => $this->safe(fn () => $ccService->resolveCountryNames($subscriber), collect()),
            'selectedVisaCategories' => $this->safe(fn () => $ccService->resolveVisaCategoryNames($subscriber), collect()),
            'ccSetting' => $this->safe(fn () => $ccService->getSetting($subscriber)),
            'ccUsingDefaults' => $this->safe(fn () => !$ccService->hasSavedCcSelection($subscriber), true),
            'documentTypes' => $ccService->getDocumentTypes(),
            'ccDocumentLists' => $ccDocumentLists,
            'studyVisaLists' => $this->safe(
                fn () => $ccService->resolveStudyVisaLists($subscriber),
                $ccService->emptyStudyVisaLists()
            ),
            'autoSendDocumentChecklist' => $this->safe(
                fn () => $ccService->autoSendDocumentChecklistEnabled($subscriber),
                false
            ),
            'staffMembers' => $this->safe(
                fn () => app(ReportShareService::class)->staffMembersForSubscriber($subscriber),
                collect()
            ),
            'ccCommonDocuments' => $ccService->getCommonDocumentSet(),
            'notificationTypes' => $this->safe(
                fn () => app(NotificationService::class)->typeDefinitionsForUser($user),
                []
            ),
            'notificationPreferences' => $this->safe(
                fn () => app(NotificationService::class)->getPreferences($user),
                []
            ),
            'dashboardHeaderOptions' => $dashboardService->headerOptions(),
            'dashboardChartModules' => $dashboardService->chartModules(),
            'dashboardChartTypes' => $dashboardService->chartTypes(),
            'dashboardDurations' => $dashboardService->durations(),
            'dashboardHeaders' => $this->safe(fn () => $dashboardService->resolveHeaders($subscriber), array_fill(0, DashboardPreferenceService::HEADER_SLOTS, '')),
            'dashboardCharts' => $this->safe(fn () => $dashboardService->resolveCharts($subscriber), array_fill(0, DashboardPreferenceService::CHART_SLOTS, null)),
            'dashboardChartCount' => $this->safe(fn () => $dashboardService->resolveChartCount($subscriber), DashboardPreferenceService::DEFAULT_CHART_COUNT),
            'dashboardChartAvailability' => [],
            'dashboardUsingDefaults' => $this->safe(fn () => !$dashboardService->hasSavedPreferences($subscriber), true),
            'dashboardHeaderSlots' => DashboardPreferenceService::HEADER_SLOTS,
            'dashboardChartSlots' => DashboardPreferenceService::CHART_SLOTS,
            'dashboardChartCountOptions' => DashboardPreferenceService::CHART_COUNT_OPTIONS,
            'dashboardChartLayout' => $this->safe(fn () => $dashboardService->resolveChartLayout($subscriber), DashboardPreferenceService::DEFAULT_CHART_LAYOUT),
            'dashboardChartLayouts' => DashboardPreferenceService::CHART_LAYOUTS,
            'enquiryFormSectionOptions' => $enquiryFormService->sectionOptions(),
            'enquiryFormSections' => $this->safe(fn () => $enquiryFormService->resolveSections($subscriber), $enquiryFormService->defaultSections()),
            'enquiryFormUsingDefaults' => $this->safe(fn () => !$enquiryFormService->hasSavedSettings($subscriber), true),
            'serviceCountryOptions' => $this->safe(fn () => $ccService->resolveServiceCountryOptions($subscriber), collect()),
            'serviceNameOptions' => $this->safe(fn () => $ccService->resolveServiceNameOptions($subscriber), collect()),
            'appointments' => $this->loadAppointments($subscriberId),
            'applicationStatusSettings' => $applicationStatusSettings,
            'applicationStatusUsingDefaults' => $this->safe(
                fn () => !$applicationStatusService->hasSavedSettings($subscriber),
                true
            ),
        ];
    }

    private function loadApplicationReminders(int $userId): Collection
    {
        return $this->safe(function () use ($userId) {
            if (!Schema::hasTable('application_reminders')) {
                return collect();
            }

            return ApplicationReminder::where('user_id', $userId)
                ->with(['client', 'application'])
                ->orderByDesc('deadline')
                ->get();
        }, collect());
    }

    private function loadAppointments(int $subscriberId): Collection
    {
        return $this->safe(
            fn () => app(AppointmentService::class)->loadForSubscriber($subscriberId),
            collect()
        );
    }

    private function reportModulesFor(User $user): array
    {
        $modules = [
            'clients' => 'Clients',
            'users' => 'Users',
            'applications' => 'Applications',
            'invoices' => 'Invoices',
            'payments' => 'Payments',
            'associates' => 'Associates',
            'referrals' => 'Referrals',
            'wallets' => 'Wallets',
        ];

        if (strtolower($user->user_type) === 'admin') {
            $modules['subscribers'] = 'Subscribers';
            $modules['affiliates'] = 'Affiliates';
        }

        return $modules;
    }

    private function emptyInvoiceSettings(): array
    {
        return [
            'tax' => '',
            'tax_label' => 'Tax',
            'discount' => '',
            'payment_link' => '',
            'payment_qr_code' => '',
            'payment_qr_url' => '',
            'invoice_note' => '',
        ];
    }

    /**
     * @return array{
     *     selectedRemindersTo: string,
     *     remindClients: bool,
     *     remindAssociates: bool,
     *     selectedEmailTo: string,
     *     selectedEmailToAssociates: string,
     *     selectedDocumentsEmailTo: string
     * }
     */
    private function resolvePaymentReminderViewState(
        ?PaymentReminderSetting $paymentReminderSetting,
        ?PaymentReminderSetting $documentsReminderSetting
    ): array {
        return $this->safe(function () use ($paymentReminderSetting, $documentsReminderSetting) {
            $selectedRemindersTo = PaymentReminderSetting::normalizeRemindersTo(
                optional($paymentReminderSetting)->reminders_to,
                optional($paymentReminderSetting)->email_to
            );
            $audienceFlags = PaymentReminderSetting::audienceFlagsFromRemindersTo($selectedRemindersTo);

            $selectedEmailTo = $paymentReminderSetting
                ? $paymentReminderSetting->emailToForClients()
                : PaymentReminderSetting::EMAIL_TO_CLIENT_ONLY;
            $selectedEmailToAssociates = $paymentReminderSetting
                ? $paymentReminderSetting->emailToForAssociates()
                : PaymentReminderSetting::EMAIL_TO_ASSOCIATE_ONLY;

            $selectedDocumentsEmailTo = PaymentReminderSetting::normalizeEmailTo(
                optional($documentsReminderSetting)->email_to
            );
            if (!in_array(
                $selectedDocumentsEmailTo,
                PaymentReminderSetting::allowedEmailToValuesForRemindersTo(PaymentReminderSetting::REMINDERS_TO_CLIENTS),
                true
            )) {
                $selectedDocumentsEmailTo = PaymentReminderSetting::EMAIL_TO_CLIENT_ONLY;
            }

            return [
                'selectedRemindersTo' => $selectedRemindersTo,
                'remindClients' => $audienceFlags['remind_clients'],
                'remindAssociates' => $audienceFlags['remind_associates'],
                'selectedEmailTo' => $selectedEmailTo,
                'selectedEmailToAssociates' => $selectedEmailToAssociates,
                'selectedDocumentsEmailTo' => $selectedDocumentsEmailTo,
            ];
        }, [
            'selectedRemindersTo' => PaymentReminderSetting::REMINDERS_TO_CLIENTS,
            'remindClients' => true,
            'remindAssociates' => false,
            'selectedEmailTo' => PaymentReminderSetting::EMAIL_TO_CLIENT_ONLY,
            'selectedEmailToAssociates' => PaymentReminderSetting::EMAIL_TO_ASSOCIATE_ONLY,
            'selectedDocumentsEmailTo' => PaymentReminderSetting::EMAIL_TO_CLIENT_ONLY,
        ]);
    }

    /**
     * Strip invalid UTF-8 so @json() in the settings Blade templates cannot throw.
     *
     * @param  mixed  $value
     * @return mixed
     */
    private function sanitizeForJson($value)
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $item) {
                $clean[$key] = $this->sanitizeForJson($item);
            }

            return $clean;
        }

        if (is_string($value)) {
            if (mb_check_encoding($value, 'UTF-8')) {
                return $value;
            }

            $converted = @iconv('UTF-8', 'UTF-8//IGNORE', $value);

            return $converted === false ? '' : $converted;
        }

        return $value;
    }

    /**
     * @template T
     * @param  callable(): T  $callback
     * @param  T|null  $default
     * @return T|null
     */
    private function safe(callable $callback, $default = null)
    {
        try {
            return $callback();
        } catch (\Throwable $e) {
            Log::warning('my_settings data load failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return $default;
        }
    }
}
