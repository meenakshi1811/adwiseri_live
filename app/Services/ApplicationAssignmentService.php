<?php

namespace App\Services;

use App\Models\Application_assignments;
use App\Models\Applications;
use App\Models\Clients;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * An application can be assigned to several Users/Advisors at once: one
 * application_assignments row per user. applications.assign_to keeps a single
 * "primary" assignee for the screens that still read it.
 */
class ApplicationAssignmentService
{
    /**
     * Advisors of the client's consultancy that the given ids name, in list order.
     *
     * @param  array<int|string>  $userIds
     */
    public function eligibleUsers(Clients $client, array $userIds): Collection
    {
        $ids = collect($userIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty() || empty($client->subscriber_id)) {
            return collect();
        }

        return User::whereIn('id', $ids->all())
            ->where('added_by', $client->subscriber_id)
            ->orderBy('name')
            ->get();
    }

    /**
     * Ids of the users an application is currently assigned to.
     *
     * @return list<int>
     */
    public function assignedUserIds(string $applicationId): array
    {
        return Application_assignments::where('application_id', $applicationId)
            ->whereNotNull('user_id')
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Make the application's assignees exactly $users (or, with $removeOthers
     * false, add $users to whoever already has it). Rows of users who are
     * dropped are reused for newly added users first, so an edited assignment
     * keeps its "Assigned On" date like a single reassignment always did.
     *
     * @return array{added: Collection, removed: Collection}
     */
    public function sync(Applications $application, Clients $client, Collection $users, bool $removeOthers = true): array
    {
        $selectedIds = $users->pluck('id')->map(fn ($id) => (int) $id)->all();
        $usersById = $users->keyBy(fn ($u) => (int) $u->id);

        return DB::transaction(function () use ($application, $client, $selectedIds, $usersById, $removeOthers) {
            $rows = Application_assignments::where('application_id', $application->application_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $keptIds = [];
            $spare = collect();
            foreach ($rows as $row) {
                $uid = (int) $row->user_id;
                if (in_array($uid, $selectedIds, true) && !in_array($uid, $keptIds, true)) {
                    $keptIds[] = $uid;
                } elseif ($removeOthers || in_array($uid, $keptIds, true)) {
                    // Not selected any more, or a duplicate row for the same user.
                    $spare->push($row);
                } else {
                    $keptIds[] = $uid;
                }
            }

            $removedUserIds = $spare->pluck('user_id')->map(fn ($id) => (int) $id)
                ->reject(fn ($id) => in_array($id, $selectedIds, true))
                ->unique()->values();

            $added = collect();
            foreach ($selectedIds as $uid) {
                if (in_array($uid, $keptIds, true)) {
                    continue;
                }
                $u = $usersById->get($uid);
                $row = $spare->shift() ?: new Application_assignments();
                $row->client_id = $client->id;
                $row->application_id = $application->application_id;
                $row->user_id = $u->id;
                $row->user_name = $u->name;
                $row->subscriber_id = $u->added_by ?: $client->subscriber_id;
                $row->save();
                $keptIds[] = $uid;
                $added->push($u);
            }

            foreach ($spare as $row) {
                $row->delete();
            }

            $this->refreshPrimaryAssignee($application, $keptIds);

            return [
                'added' => $added,
                'removed' => User::whereIn('id', $removedUserIds->all())->get(),
            ];
        });
    }

    /**
     * Point applications.assign_to at a user who still has the application,
     * or clear it once nobody does so the application is offered again.
     *
     * @param  list<int>|null  $assignedIds
     */
    public function refreshPrimaryAssignee(Applications $application, ?array $assignedIds = null): void
    {
        $assignedIds = $assignedIds ?? $this->assignedUserIds((string) $application->application_id);
        $current = (int) $application->assign_to;

        $application->assign_to = in_array($current, $assignedIds, true)
            ? $current
            : ($assignedIds[0] ?? null);
        $application->save();
    }
}
