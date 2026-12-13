<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/** An online team meeting arranged by a user for members of their own account (see TeamMeetingService). */
class TeamMeeting extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'subscriber_id',
        'organiser_id',
        'title',
        'agenda',
        'meeting_date',
        'meeting_time',
        'duration_minutes',
        'meeting_link',
        'status',
    ];

    public function organiser()
    {
        return $this->belongsTo(User::class, 'organiser_id');
    }

    public function invitees()
    {
        return $this->hasMany(TeamMeetingInvitee::class);
    }

    public function startsAt(): ?Carbon
    {
        if (empty($this->meeting_date) || empty($this->meeting_time)) {
            return null;
        }

        return Carbon::parse(Carbon::parse($this->meeting_date)->format('Y-m-d') . ' ' . $this->meeting_time);
    }

    public function hasStarted(): bool
    {
        $start = $this->startsAt();

        return $start !== null && $start->lte(now());
    }

    public function dateLabel(): string
    {
        return $this->meeting_date ? Carbon::parse($this->meeting_date)->format('d-m-Y') : '';
    }

    public function timeLabel(): string
    {
        return $this->meeting_time ? Carbon::parse($this->meeting_time)->format('h:i A') : '';
    }
}
