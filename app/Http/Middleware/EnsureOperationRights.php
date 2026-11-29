<?php

namespace App\Http\Middleware;

use App\Models\UserRoles;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Enforces a staff user's module rights from Users > UAR on the server: Read, Insert, Update and
 * Delete. Until now most of these were only applied by hiding buttons and menu items, so a staff
 * user with, say, no Delete right could still delete by opening the delete link directly.
 *
 * The rights are read the same way the screens read them:
 *   Read   = Read or Read/Write
 *   Insert = Insert or Read/Write
 *   Update = Update or Read/Write
 *   Delete = Delete
 * Only staff users (added by a subscriber) are checked; the subscriber and admins have every right.
 */
class EnsureOperationRights
{
    /** module => operation => route names */
    public const MAP = [
        'Clients' => [
            'read' => ['client', 'clientDatatable', 'client_profile', 'subscriber_dependents', 'enquiries', 'client_accounts', 'view_client_account', 'visa_enquiries.view', 'enquiries.follow_up_history'],
            'insert' => ['add_client', 'add_new_client', 'addClientDependent', 'add_client_account', 'store_client_account', 'enquiries.create', 'enquiries.store', 'convert.enquiry.client'],
            'update' => ['client_update', 'update_client', 'update_dependant', 'edit_client_account', 'update_client_account', 'visa_enquiries.edit', 'visa_enquiries.update', 'enquiries.lead_follow_up'],
            'delete' => ['delete_client', 'delete_dependant', 'delete_client_account', 'visa_enquiries.delete'],
        ],
        'Applications' => [
            'read' => ['applications', 'view_application', 'client_documents', 'user_applications', 'user_application_tracking', 'application.data'],
            'insert' => ['add_application', 'add_new_application', 'addClientApplication', 'upload_client_document', 'post_app_assignment', 'user_app_assignment', 'new_app_assignment'],
            'update' => ['update_application', 'applications.update_status', 'client_document_update', 'update_application_assignment', 'app_assignment_update'],
            'delete' => ['delete_client_document'],
        ],
        'Invoices' => [
            'read' => ['invoices', 'view_invoice', 'print_invoice'],
            'insert' => ['new_invoice', 'new_invoice_ap', 'create_new_invoice', 'create_new_invoice_ap'],
            'update' => ['edit_invoice', 'edit_invoice_ap', 'update_invoice', 'update_invoice_ap', 'invoice_status'],
            'delete' => ['delete_invoice'],
        ],
        'Payments' => [
            'read' => ['my_payments', 'view_payment', 'print_payment'],
            'insert' => ['add_ar_payments', 'add_ap_payments', 'payment_received', 'advance_payment'],
            'delete' => ['delete_payment'],
        ],
        'Communication' => [
            'read' => ['messaging', 'view_message', 'client_discussion', 'communications', 'view_communication', 'email_broadcast'],
            'insert' => ['send_message', 'post_client_discussion', 'communicate', 'send_email_broadcast'],
            'delete' => ['messages_delete'],
        ],
        'Associates' => [
            'read' => ['associates', 'associate_business', 'associate_invoices', 'associate_payments', 'view_associate_business', 'view_associate_invoice', 'view_associate_payment', 'print_associate_invoice'],
            'insert' => ['add_associate', 'store_associate', 'add_associate_business', 'store_associate_business', 'create_associate_invoice', 'store_associate_invoice', 'add_associate_payment', 'store_associate_payment'],
            'update' => ['edit_associate', 'update_associate', 'edit_associate_business', 'update_associate_business', 'edit_associate_invoice', 'update_associate_invoice'],
            'delete' => ['delete_associate', 'delete_associate_business', 'delete_associate_invoice', 'delete_associate_payment'],
        ],
        'Reports' => [
            'read' => ['sub_reports'],
        ],
        'Analytics' => [
            'read' => ['sub_analytics'],
        ],
        'Settings' => [
            'read' => ['my_settings'],
            'update' => ['update_my_currency', 'invoice_settings', 'save_report_settings', 'add_service', 'services_delete', 'save_cc_settings', 'save_dashboard_settings', 'save_enquiry_form_settings', 'save_application_status_settings', 'save_payment_reminder_settings', 'save_application_reminder', 'delete_application_reminder', 'save_cc_document_lists', 'save_cc_document_checklist_auto_send', 'save_email_template', 'save_appointment'],
        ],
        'Support' => [
            'read' => ['support'],
            'insert' => ['ask_new_question'],
        ],
    ];

    private const LABELS = ['read' => 'view', 'insert' => 'add records in', 'update' => 'edit records in', 'delete' => 'delete records in'];

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $name = $route ? $route->getName() : null;
        $target = $name ? $this->lookup($name) : null;
        if (!$target) {
            return $next($request);
        }

        $user = Auth::user();
        if (!$user || in_array(strtolower((string) $user->user_type), ['subscriber', 'admin', 'affiliate'], true) || empty($user->added_by)) {
            return $next($request);
        }

        [$module, $operation] = $target;
        $role = \App\Services\UserAccessRightsService::roleFor((int) $user->id, $module);
        if ($role && $this->allows($role, $operation)) {
            return $next($request);
        }

        $label = app(\App\Services\UserAccessRightsService::class)->labelForModule($module);
        $message = 'You do not have permission to ' . self::LABELS[$operation] . ' ' . $label . '. Please contact your account administrator.';

        if ($request->expectsJson() || $request->ajax() || !$request->isMethod('GET')) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => $message], 403);
        }

        // Back to where they came from when that is a page they may open, otherwise their profile.
        $previous = url()->previous();
        $target = ($previous && $previous !== $request->fullUrl()) ? $previous : route('userprofile');

        return redirect($target)->with('section_blocked', $message);
    }

    /** [module, operation] for a route name, or null when it is not covered. */
    public function lookup(string $routeName): ?array
    {
        foreach (self::MAP as $module => $operations) {
            foreach ($operations as $operation => $routes) {
                if (in_array($routeName, $routes, true)) {
                    return [$module, $operation];
                }
            }
        }

        return null;
    }

    private function allows(UserRoles $role, string $operation): bool
    {
        $readWrite = (int) $role->read_write_only === 1;

        return match ($operation) {
            'read' => (int) $role->read_only === 1 || $readWrite,
            'insert' => (int) $role->write_only === 1 || $readWrite,
            'update' => (int) $role->update_only === 1 || $readWrite,
            'delete' => (int) $role->delete_only === 1,
            default => true,
        };
    }
}
