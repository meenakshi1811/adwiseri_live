<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserRoles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Section-level blocks on top of a staff user's module access rights (Users > UAR).
 *
 * A user can have a module (e.g. Communication: YES) and still be kept out of one of its sections
 * (e.g. Email Broadcast: blocked). Blocked sections are stored per module on the user's
 * user_roles row (blocked_sections, a JSON list of section keys), hidden from the menus and tabs,
 * and refused on the server for every route listed for that section (EnsureSectionAccess), so a
 * typed URL or an old bookmark does not get through either.
 *
 * Only staff users are affected; the subscriber (account owner) and adwiseri admins never are.
 */
class SectionAccessService
{
    /**
     * module => section key => [label, routes (named routes of that section), entry (its page route), tab (Settings tab id)]
     */
    public const SECTIONS = [
        'Clients' => [
            'clients' => ['label' => 'Clients', 'entry' => 'client', 'routes' => ['client', 'clientDatatable', 'add_client', 'client_update', 'update_client', 'delete_client', 'delete_clients']],
            'dependents' => ['label' => 'Spouse/Dependants', 'entry' => 'subscriber_dependents', 'routes' => ['subscriber_dependents', 'addClientDependent', 'update_dependant', 'delete_dependant']],
            'enquiries' => ['label' => 'Enquiries (Leads)', 'entry' => 'enquiries', 'routes' => ['enquiries', 'enquiries.create', 'enquiries.store', 'enquiries.follow_up_history', 'enquiries.lead_follow_up', 'convert.enquiry.client', 'createLead', 'visa_enquiries.view', 'visa_enquiries.edit', 'visa_enquiries.update', 'visa_enquiries.delete']],
            'accounts' => ['label' => 'Accounts', 'entry' => 'client_accounts', 'routes' => ['client_accounts', 'client_accounts_pdf', 'client_account_balance', 'add_client_account', 'store_client_account', 'edit_client_account', 'update_client_account', 'view_client_account', 'delete_client_account']],
        ],
        'Applications' => [
            'applications' => ['label' => 'Applications', 'entry' => 'applications', 'routes' => ['applications']],
            'documents' => ['label' => 'Documents', 'entry' => 'client_documents', 'routes' => ['client_documents', 'upload_client_document', 'client_document_update', 'delete_client_document']],
            'management' => ['label' => 'Application Management', 'entry' => 'user_applications', 'routes' => ['user_applications', 'user_app_assignment', 'new_app_assignment', 'post_app_assignment', 'app_assignment_update', 'update_application_assignment', 'delete_app_assignment']],
            'tracking' => ['label' => 'Application Tracking', 'entry' => 'user_application_tracking', 'routes' => ['user_application_tracking']],
        ],
        'Communication' => [
            'messaging' => ['label' => 'Messaging', 'entry' => 'messaging', 'routes' => ['messaging', 'send_message', 'view_message', 'messages_delete', 'messages_mark_read', 'messages_mark_all_read']],
            'meeting_notes' => ['label' => 'Meeting Notes', 'entry' => 'client_discussion', 'routes' => ['client_discussion', 'post_client_discussion']],
            'communication' => ['label' => 'Communication', 'entry' => 'communications', 'routes' => ['communications', 'communicate', 'view_communication']],
            'team_meetings' => ['label' => 'Team Meetings', 'entry' => 'team_meetings', 'routes' => ['team_meetings', 'team_meetings.store']],
            'email_broadcast' => ['label' => 'Email Broadcast', 'entry' => 'email_broadcast', 'routes' => ['email_broadcast', 'send_email_broadcast', 'upload_email_broadcast_image', 'email_broadcast_log_data', 'email_broadcast_log_recipients']],
        ],
        'Associates' => [
            'associates' => ['label' => 'Associates (B2B)', 'entry' => 'associates', 'routes' => ['associates', 'add_associate', 'store_associate', 'edit_associate', 'update_associate', 'delete_associate']],
            'business' => ['label' => 'Referrals', 'entry' => 'associate_business', 'routes' => ['associate_business', 'add_associate_business', 'store_associate_business', 'edit_associate_business', 'update_associate_business', 'view_associate_business', 'delete_associate_business']],
            'invoices' => ['label' => 'Invoices', 'entry' => 'associate_invoices', 'routes' => ['associate_invoices', 'associate_invoice_details', 'create_associate_invoice', 'store_associate_invoice', 'edit_associate_invoice', 'update_associate_invoice', 'view_associate_invoice', 'print_associate_invoice', 'resend_associate_invoice_email', 'delete_associate_invoice']],
            'payments' => ['label' => 'Payments', 'entry' => 'associate_payments', 'routes' => ['associate_payments', 'add_associate_payment', 'store_associate_payment', 'view_associate_payment', 'delete_associate_payment', 'send_associate_payment_reminder']],
        ],
        'Reports' => [
            'reports' => ['label' => 'Reports', 'entry' => 'sub_reports', 'routes' => ['sub_reports', 'sub_reports_activity_log', 'sub_reports_support_tickets']],
            // Analytics is its own module now (Users > UAR row "Analytics"), not a section of Reports.
        ],
        'Settings' => [
            'general' => ['label' => 'General', 'tab' => 'general', 'routes' => ['update_my_currency']],
            'invoice' => ['label' => 'Invoice', 'tab' => 'invoice', 'routes' => ['invoice_settings']],
            'reports' => ['label' => 'Reports', 'tab' => 'reports', 'routes' => ['save_report_settings']],
            'services' => ['label' => 'Services', 'tab' => 'service', 'routes' => ['add_service', 'services_delete']],
            'countries_categories' => ['label' => 'Countries & Categories', 'tab' => 'cc', 'routes' => ['save_cc_settings']],
            'dashboard' => ['label' => 'Dashboard', 'tab' => 'dashboard-settings', 'routes' => ['save_dashboard_settings']],
            'enquiry_form' => ['label' => 'Enquiry Form', 'tab' => 'enquiry-form-settings', 'routes' => ['save_enquiry_form_settings']],
            'application_status' => ['label' => 'Application Status', 'tab' => 'application-status', 'routes' => ['save_application_status_settings']],
            'reminders' => ['label' => 'Reminders', 'tab' => 'payment-reminder', 'routes' => ['save_payment_reminder_settings', 'save_application_reminder', 'delete_application_reminder']],
            'documents_checklist' => ['label' => 'Documents Checklist', 'tab' => 'documents-list-settings', 'routes' => ['save_cc_document_lists', 'save_cc_document_checklist_auto_send', 'share_cc_document_list']],
            'email_templates' => ['label' => 'Email Templates', 'tab' => 'email-template', 'routes' => ['save_email_template', 'request_email_template']],
            'appointment_scheduler' => ['label' => 'Appointment Scheduler', 'tab' => 'appointment', 'routes' => ['save_appointment', 'get_appointment_records', 'appointment_records']],
            'notifications' => ['label' => 'Notifications', 'tab' => 'notifications', 'routes' => ['save_notification_preferences']],
        ],
    ];

    /** @var array<int, array<string, string[]>> per-request cache of blocks by user id */
    private static array $cache = [];

    private static ?bool $columnExists = null;

    public static function sectionsFor(string $module): array
    {
        return self::SECTIONS[$module] ?? [];
    }

    public function columnExists(): bool
    {
        if (self::$columnExists === null) {
            try {
                self::$columnExists = Schema::hasColumn('user_roles', 'blocked_sections');
            } catch (\Throwable $e) {
                self::$columnExists = false;
            }
        }

        return self::$columnExists;
    }

    /** Staff users only: the subscriber and admins are never restricted by section. */
    public function appliesTo(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return !in_array(strtolower((string) $user->user_type), ['subscriber', 'admin', 'affiliate'], true)
            && !empty($user->added_by);
    }

    /** @return array<string, string[]> module => blocked section keys */
    public function blockedFor(?User $user): array
    {
        if (!$this->appliesTo($user) || !$this->columnExists()) {
            return [];
        }

        if (!array_key_exists($user->id, self::$cache)) {
            $blocked = [];
            foreach (UserRoles::where('user_id', $user->id)->get(['module', 'blocked_sections']) as $role) {
                $keys = $this->decode($role->blocked_sections);
                $valid = array_keys(self::sectionsFor((string) $role->module));
                $keys = array_values(array_intersect($keys, $valid));
                if ($keys) {
                    $blocked[(string) $role->module] = $keys;
                }
            }
            self::$cache[$user->id] = $blocked;
        }

        return self::$cache[$user->id];
    }

    public function isBlocked(?User $user, string $module, string $section): bool
    {
        return in_array($section, $this->blockedFor($user)[$module] ?? [], true);
    }

    /** [module, section] that a named route belongs to, or null. */
    public function sectionForRoute(?string $routeName): ?array
    {
        if (!$routeName) {
            return null;
        }

        foreach (self::SECTIONS as $module => $sections) {
            foreach ($sections as $key => $section) {
                if (in_array($routeName, $section['routes'], true)) {
                    return [$module, $key];
                }
            }
        }

        return null;
    }

    /** The first section page of a module the user may open (for menus and redirects). */
    public function firstAllowedEntry(?User $user, string $module): ?string
    {
        foreach (self::sectionsFor($module) as $key => $section) {
            if (!empty($section['entry']) && !$this->isBlocked($user, $module, $key)) {
                return $section['entry'];
            }
        }

        return null;
    }

    /** True when every page section of the module is blocked (the menu entry is then hidden). */
    public function moduleFullyBlocked(?User $user, string $module): bool
    {
        $sections = self::sectionsFor($module);

        return $sections !== [] && count($this->blockedFor($user)[$module] ?? []) >= count($sections);
    }

    /** Settings tab ids the user may not see. */
    public function blockedSettingsTabs(?User $user): array
    {
        $tabs = [];
        foreach ($this->blockedFor($user)['Settings'] ?? [] as $key) {
            $tabs[] = self::SECTIONS['Settings'][$key]['tab'];
        }

        return $tabs;
    }

    /** Saves the "Block sections" ticks from the UAR form onto the user's module rows. */
    public function saveFromRequest(User $staff, Request $request): void
    {
        if (!$this->columnExists()) {
            return;
        }

        // Only Customised Access has section blocks; the presets are fixed, so they clear any blocks.
        $input = $request->input('access_type') === 'limited_access'
            ? (array) $request->input('blocked_sections', [])
            : [];
        foreach (array_keys(self::SECTIONS) as $module) {
            $valid = array_keys(self::sectionsFor($module));
            $keys = array_values(array_intersect((array) ($input[$module] ?? []), $valid));

            UserRoles::where('user_id', $staff->id)
                ->where('module', $module)
                ->update(['blocked_sections' => $keys ? json_encode($keys) : null]);
        }

        unset(self::$cache[$staff->id]);
    }

    /** @return array<string, string[]> module => blocked keys, for showing ticks on the UAR form */
    public function blockedForForm(?User $staff): array
    {
        if (!$staff || !$this->columnExists()) {
            return [];
        }

        $blocked = [];
        foreach (UserRoles::where('user_id', $staff->id)->get(['module', 'blocked_sections']) as $role) {
            $blocked[(string) $role->module] = $this->decode($role->blocked_sections);
        }

        return $blocked;
    }

    private function decode($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}
