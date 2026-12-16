<?php

namespace App\Services;

use App\Models\Activities;
use App\Models\Application_assignments;
use App\Models\ApplicationReminder;
use App\Models\Clients;
use App\Models\PaymentARs;
use App\Models\User;
use App\Models\UserRoles;
use App\Models\VisaEnquiry;
use App\Support\ModuleIcons;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard for a Counsellor / Advisor staff user who has not been given the (subscriber's) main
 * Dashboard. Same layout as the main Dashboard, but every number counts only the adviser's own work:
 *
 * - clients: those the adviser added, plus the clients of applications assigned to them;
 * - applications: those assigned to them (ApplicationVisibilityService rules);
 * - leads: enquiries the adviser is working;
 * - tasks: active Application Reminders they set, or on their applications (the Task Planner is a
 *   later roadmap point; reminders have a subject and a deadline date);
 * - outstanding: receivables (AR) still unpaid on their clients.
 */
class AdviserDashboardService
{
    /** The 4 charts, in order. */
    public const CHART_SLOTS = [
        ['module' => 'clients', 'filter' => 'by_outstanding_payment', 'duration' => 'since_inception', 'chart_type' => 'line'],
        ['module' => 'applications', 'filter' => 'by_status', 'duration' => 'since_inception', 'chart_type' => 'bar'],
        ['module' => 'tasks', 'filter' => 'by_priority', 'duration' => 'since_inception', 'chart_type' => 'area'],
        ['module' => 'payments', 'filter' => 'by_mode', 'duration' => 'since_inception', 'chart_type' => 'doughnut'],
    ];

    public function __construct(
        private UserAccessRightsService $accessRights,
        private ApplicationVisibilityService $visibility,
        private DashboardPreferenceService $dashboard,
    ) {
    }

    /** True for a Counsellor / Advisor staff user without the main Dashboard. */
    public function appliesTo(?User $user): bool
    {
        if (!$user || $user->user_type !== 'User' || $this->accessRights->userHasDashboardAccess($user)) {
            return false;
        }

        $roles = UserRoles::where('user_id', $user->id)->get();

        return $this->accessRights->resolveAccessTypeForUser($user, $roles) === 'counsellor_advisor';
    }

    /** @return list<int> application row ids assigned to the adviser */
    public function applicationIds(User $adviser, User $subscriber): array
    {
        return $this->visibility->queryForUser($adviser, $subscriber)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /** @return list<int> client ids: added by the adviser, or with an application assigned to them */
    public function clientIds(User $adviser, User $subscriber, array $applicationIds): array
    {
        $ids = Clients::where('subscriber_id', $subscriber->id)->where('user_id', $adviser->id)->pluck('id');

        if ($applicationIds !== []) {
            $ids = $ids->merge(DB::table('applications')->whereIn('id', $applicationIds)->whereNotNull('client_id')->pluck('client_id'));
        }
        if (Schema::hasTable('application_assignments')) {
            $ids = $ids->merge(Application_assignments::where('user_id', $adviser->id)->whereNotNull('client_id')->pluck('client_id'));
        }

        return $ids->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
    }

    /** Active tasks (reminders) the adviser set, or on their applications. */
    public function tasksQuery(User $adviser, User $subscriber, array $applicationIds)
    {
        return ApplicationReminder::query()
            ->where('user_id', $subscriber->id)
            ->where('is_active', true)
            ->where(function ($q) use ($adviser, $applicationIds) {
                $q->where('notify_user_id', $adviser->id);
                if ($applicationIds !== []) {
                    $q->orWhereIn('application_id', $applicationIds);
                }
            });
    }

    /**
     * Everything the adviser dashboard shows.
     *
     * @return array{headerCards: array, charts: array, tasks: Collection, activities: Collection}
     */
    public function build(User $adviser, User $subscriber): array
    {
        $applicationIds = $this->applicationIds($adviser, $subscriber);
        $clientIds = $this->clientIds($adviser, $subscriber, $applicationIds);
        $scope = ['client_ids' => $clientIds, 'application_ids' => $applicationIds];

        $outstanding = $clientIds === [] ? 0.0 : (float) PaymentARs::where('subscriber_id', $subscriber->id)
            ->whereRaw('LOWER(type) = ?', ['ar'])
            ->whereIn('client_id', $clientIds)
            ->sum(DB::raw('amount - paid_amount'));

        $headerCards = [
            ['key' => 'clients', 'label' => 'Clients', 'icon' => ModuleIcons::for('clients'), 'value' => (string) count($clientIds)],
            ['key' => 'applications', 'label' => 'Applications', 'icon' => ModuleIcons::for('applications'), 'value' => (string) count($applicationIds)],
            ['key' => 'leads', 'label' => 'Leads', 'icon' => ModuleIcons::for('leads_open'),
                'value' => (string) VisaEnquiry::where('subscriber_id', $subscriber->id)->where('lead_worked_by_user_id', $adviser->id)->count()],
            ['key' => 'tasks', 'label' => 'Tasks', 'icon' => 'fa-solid fa-list-check',
                'value' => (string) $this->tasksQuery($adviser, $subscriber, $applicationIds)->count()],
            ['key' => 'outstanding', 'label' => 'Outstanding', 'icon' => ModuleIcons::for('payments'),
                'value' => number_format(max(0, $outstanding), 2, '.', '')],
        ];

        $slots = self::CHART_SLOTS;
        $tasksSlotIndex = 2;
        $tableSlots = array_values(array_filter($slots, fn ($slot) => $slot['module'] !== 'tasks'));
        $built = $this->dashboard->buildScopedCharts($subscriber, $tableSlots, $scope);

        // Tasks are not a dashboard module: their chart is built here, in the third position.
        $tasks = $this->tasksQuery($adviser, $subscriber, $applicationIds)->orderBy('deadline')->get();
        $priority = $this->tasksByPriority($tasks);
        array_splice($built, $tasksSlotIndex, 0, [[
            'title' => 'Tasks — By Priority (Deadline)',
            'type' => 'area',
            'labels' => $priority['labels'],
            'values' => $priority['values'],
            'empty' => array_sum($priority['values']) === 0,
        ]]);
        foreach ($built as $i => $chart) {
            $built[$i]['id'] = 'dashChart' . ($i + 1);
        }

        $activities = Activities::with('user')
            ->where('user_id', $adviser->id)
            ->orderBy('created_at', 'desc')
            ->limit(15)
            ->get();

        return [
            'headerCards' => $headerCards,
            'charts' => $built,
            'tasks' => $tasks->take(15),
            'activities' => $activities,
        ];
    }

    /** @return array{labels: list<string>, values: list<int>} */
    public function tasksByPriority(Collection $tasks): array
    {
        $today = Carbon::today();
        $buckets = ['Overdue' => 0, 'Due today' => 0, 'Next 7 days' => 0, 'Next 30 days' => 0, 'Later' => 0];

        foreach ($tasks as $task) {
            if (!$task->deadline) {
                continue;
            }
            $days = $today->diffInDays($task->deadline->copy()->startOfDay(), false);
            $key = match (true) {
                $days < 0 => 'Overdue',
                $days === 0 => 'Due today',
                $days <= 7 => 'Next 7 days',
                $days <= 30 => 'Next 30 days',
                default => 'Later',
            };
            $buckets[$key]++;
        }

        return ['labels' => array_keys($buckets), 'values' => array_values($buckets)];
    }
}
