<?php

namespace App\Services;

use App\Models\AffiliateLead;
use App\Models\AffiliateLeadFollowUp;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Affiliate portal leads. A lead is a new sale (Converted) once a subscriber with the same email exists,
 * so the conversion ratio comes from matching lead emails against subscribers' emails.
 */
class AffiliateLeadService
{
    public const SOURCES = ['Walk-in', 'Social Media', 'Lead Generation', 'Referral', 'Website', 'Events', 'Other'];

    public const STATUSES = ['Open', 'Contacted', 'Followup', 'Converted', 'Closed', 'Reopen'];

    /** Statuses still in the pipeline (not converted to a sale and not closed). */
    public const OPEN_STATUSES = ['Open', 'Contacted', 'Followup', 'Reopen'];

    public function tableExists(): bool
    {
        static $exists = null;
        if ($exists === null) {
            try {
                $exists = Schema::hasTable('affiliate_leads');
            } catch (\Throwable $e) {
                $exists = false;
            }
        }

        return $exists;
    }

    public function normalizeStatus(?string $status, string $default = 'Open'): string
    {
        foreach (self::STATUSES as $known) {
            if (strcasecmp($known, trim((string) $status)) === 0) {
                return $known;
            }
        }

        return $default;
    }

    public function normalizeSource(?string $source): string
    {
        foreach (self::SOURCES as $known) {
            if (strcasecmp($known, trim((string) $source)) === 0) {
                return $known;
            }
        }

        return 'Walk-in';
    }

    /**
     * Subscribers whose email matches one of this affiliate's leads, keyed by lower-case email.
     *
     * @return Collection<string, User>
     */
    public function matchedSubscribers(int $userId): Collection
    {
        if (!$this->tableExists()) {
            return collect();
        }

        $emails = AffiliateLead::where('user_id', $userId)
            ->whereNotNull('email')->where('email', '!=', '')
            ->pluck('email')
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter()->unique()->values();

        if ($emails->isEmpty()) {
            return collect();
        }

        return User::where('user_type', 'Subscriber')
            ->whereIn(DB::raw('LOWER(TRIM(email))'), $emails->all())
            ->get(['id', 'name', 'email', 'membership', 'created_at'])
            ->keyBy(fn ($u) => strtolower(trim((string) $u->email)));
    }

    /** Leads whose email now belongs to a subscriber are marked Converted (a new sale). */
    public function syncConversions(int $userId): void
    {
        $matched = $this->matchedSubscribers($userId);
        if ($matched->isEmpty()) {
            return;
        }

        AffiliateLead::where('user_id', $userId)
            ->whereIn(DB::raw('LOWER(TRIM(email))'), $matched->keys()->all())
            ->where('lead_status', '!=', 'Converted')
            ->get()
            ->each(function (AffiliateLead $lead) use ($userId) {
                $lead->lead_status = 'Converted';
                $lead->last_worked_at = now();
                $lead->save();
                AffiliateLeadFollowUp::create([
                    'affiliate_lead_id' => $lead->id,
                    'user_id' => $userId,
                    'status' => 'Converted',
                    'note' => 'Subscribed to adwiseri (matched by email).',
                ]);
            });
    }

    /**
     * Figures for the dashboard tiles.
     *
     * @return array{total: int, open: int, converted: int, ratio: float, ratio_label: string}
     */
    public function stats(int $userId): array
    {
        if (!$this->tableExists()) {
            return ['total' => 0, 'open' => 0, 'converted' => 0, 'ratio' => 0.0, 'ratio_label' => '0%'];
        }

        $this->syncConversions($userId);
        $leads = AffiliateLead::where('user_id', $userId)->get(['id', 'email', 'lead_status']);
        $matched = $this->matchedSubscribers($userId);

        $converted = $leads->filter(fn ($l) => $matched->has(strtolower(trim((string) $l->email))))->count();
        $open = $leads->filter(fn ($l) => in_array($l->lead_status ?: 'Open', self::OPEN_STATUSES, true)
            && !$matched->has(strtolower(trim((string) $l->email))))->count();
        $total = $leads->count();
        $ratio = $total > 0 ? round($converted / $total * 100, 1) : 0.0;

        return [
            'total' => $total,
            'open' => $open,
            'converted' => $converted,
            'ratio' => $ratio,
            'ratio_label' => rtrim(rtrim(number_format($ratio, 1, '.', ''), '0'), '.') . '%',
        ];
    }
}
