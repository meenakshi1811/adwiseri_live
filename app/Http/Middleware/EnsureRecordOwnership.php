<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Subscriber-side routes that open, change or delete one record by its ID must only reach records
 * of the user's own consultancy. Several did a plain find($id) and acted on whatever ID was in the
 * link, so changing the number could show, edit or delete another consultancy's client, invoice,
 * payment, application, document or enquiry. A record belongs to the consultancy when its owner
 * column holds the subscriber's ID or one of their staff members' IDs.
 *
 * Admin users are not restricted here (they use their own admin routes).
 */
class EnsureRecordOwnership
{
    /**
     * route name => [model class, route parameter, owner columns] or, for a record owned through
     * another one, [model class, route parameter, [], [link column, parent model, parent owner columns]].
     */
    private const MAP = [
        // Clients
        'client_profile' => [\App\Models\Clients::class, 'id', ['subscriber_id']],
        'delete_client' => [\App\Models\Clients::class, 'id', ['subscriber_id']],
        // Spouse / dependants
        'update_dependant' => [\App\Models\Dependants::class, 'id', ['subscriber_id']],
        'delete_dependant' => [\App\Models\Dependants::class, 'id', ['subscriber_id']],
        // Enquiries (leads)
        'visa_enquiries.view' => [\App\Models\VisaEnquiry::class, 'id', ['subscriber_id']],
        'visa_enquiries.edit' => [\App\Models\VisaEnquiry::class, 'id', ['subscriber_id']],
        'visa_enquiries.update' => [\App\Models\VisaEnquiry::class, 'id', ['subscriber_id']],
        'visa_enquiries.delete' => [\App\Models\VisaEnquiry::class, 'id', ['subscriber_id']],
        'enquiries.lead_follow_up' => [\App\Models\VisaEnquiry::class, 'id', ['subscriber_id']],
        'enquiries.follow_up_history' => [\App\Models\VisaEnquiry::class, 'id', ['subscriber_id']],
        // Applications, documents and assignments
        'update_application' => [\App\Models\Applications::class, 'id', ['subscriber_id']],
        'view_application' => [\App\Models\Applications::class, 'id', ['subscriber_id']],
        'application.data' => [\App\Models\Applications::class, 'id', ['subscriber_id']],
        'generate_application_document_list' => [\App\Models\Applications::class, 'id', ['subscriber_id']],
        'download_application_document_list' => [\App\Models\Applications::class, 'id', ['subscriber_id']],
        'send_application_document_list' => [\App\Models\Applications::class, 'id', ['subscriber_id']],
        'client_document_update' => [\App\Models\Client_Docs::class, 'id', ['user_id']],
        'delete_client_document' => [\App\Models\Client_Docs::class, 'id', ['user_id']],
        'update_application_assignment' => [\App\Models\Application_assignments::class, 'id', [], ['client_id', \App\Models\Clients::class, ['subscriber_id']]],
        // Invoices (to clients) and payments
        'edit_invoice' => [\App\Models\Internal_Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'update_invoice' => [\App\Models\Internal_Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'edit_invoice_ap' => [\App\Models\Internal_Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'update_invoice_ap' => [\App\Models\Internal_Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'view_invoice' => [\App\Models\Internal_Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'print_invoice' => [\App\Models\Internal_Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'resend_invoice_email' => [\App\Models\Internal_Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'delete_invoice' => [\App\Models\Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'view_payment' => [\App\Models\Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'print_payment' => [\App\Models\Invoices::class, 'id', ['subscriber_id', 'user_id']],
        'delete_payment' => [\App\Models\Invoices::class, 'id', ['subscriber_id', 'user_id']],
        // Messages, settings records
        'view_message' => [\App\Models\Internal_communications::class, 'id', ['subscriber_id', 'user_id']],
        'job_role' => [\App\Models\Job_roles::class, 'id', ['user_id']],
        'delete_job_role' => [\App\Models\Job_roles::class, 'id', ['user_id']],
        'services_delete' => [\App\Models\Services::class, 'id', ['subscriber_id']],
        'delete_user_role' => [\App\Models\UserRoles::class, 'id', ['user_id', 'subscriber_id']],
    ];

    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $rule = $route ? (self::MAP[$route->getName()] ?? null) : null;
        if (!$rule) {
            return $next($request);
        }

        [$modelClass, $param, $ownerColumns] = $rule;
        $id = $route->parameter($param);
        if ($id === null || $id === '') {
            return $next($request);
        }

        $user = Auth::user();
        if (!$user) {
            return $this->deny($request, 401, 'Please log in again.');
        }
        if (strtolower((string) $user->user_type) === 'admin') {
            return $next($request);
        }

        $record = class_exists($modelClass) ? $modelClass::find($id) : null;
        if (!$record) {
            return $this->deny($request, 404, 'This record was not found.');
        }

        $allowed = $this->consultancyUserIds($user);
        if (isset($rule[3])) {
            [$linkColumn, $parentClass, $parentColumns] = $rule[3];
            $record = $parentClass::find($record->{$linkColumn});
            $ownerColumns = $parentColumns;
            if (!$record) {
                return $this->deny($request, 404, 'This record was not found.');
            }
        }

        foreach ($ownerColumns as $column) {
            $owner = $record->{$column} ?? null;
            if ($owner !== null && $owner !== '' && in_array((int) $owner, $allowed, true)) {
                return $next($request);
            }
        }

        return $this->deny($request, 404, 'This record was not found.');
    }

    /** The subscriber and every staff member of their consultancy. */
    private function consultancyUserIds(User $user): array
    {
        $subscriberId = strtolower((string) $user->user_type) === 'subscriber' ? (int) $user->id : (int) $user->added_by;
        if ($subscriberId <= 0) {
            return [(int) $user->id];
        }

        return User::where('added_by', $subscriberId)->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->push($subscriberId)
            ->unique()
            ->values()
            ->all();
    }

    private function deny(Request $request, int $status, string $message)
    {
        if ($request->expectsJson() || $request->ajax() || !$request->isMethod('GET')) {
            return response()->json(['success' => false, 'status' => 'error', 'message' => $message], $status);
        }

        abort($status, $message);
    }
}
