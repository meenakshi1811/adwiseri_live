<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;

trait ScopesConsultancyReports
{
    /**
     * True when the report must be limited to the user's own consultancy: the account owner and their
     * staff, on every plan. It used to require the Adwiseri / Adwiseri+ / Enterprise plan, so anyone
     * else fell through to the admin branch and got figures across every consultancy.
     */
    protected function hasConsultancyReportAccess(User $user): bool
    {
        return $this->isConsultancyMember($user) && $this->consultancySubscriberId($user) !== null;
    }

    protected function isConsultancyMember(User $user): bool
    {
        return in_array($user->user_type, ['Subscriber', 'User'], true);
    }

    protected function consultancySubscriberId(User $user): ?int
    {
        if ($user->user_type === 'Subscriber') {
            return (int) $user->id;
        }

        if ($user->user_type === 'User' && $user->added_by) {
            return (int) $user->added_by;
        }

        return null;
    }

    protected function scopeQueryToConsultancy($query, User $user, string $column = 'subscriber_id')
    {
        $subscriberId = $this->consultancySubscriberId($user);

        if ($subscriberId) {
            return $query->where($column, $subscriberId);
        }

        return $query;
    }
}
