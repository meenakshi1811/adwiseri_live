<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One invited member of a team meeting and their reply (pending until they answer Yes or No). */
class TeamMeetingInvitee extends Model
{
    public const RESPONSE_PENDING = 'pending';
    public const RESPONSE_YES = 'yes';
    public const RESPONSE_NO = 'no';

    protected $fillable = [
        'team_meeting_id',
        'user_id',
        'response',
        'remarks',
        'responded_at',
    ];

    protected $casts = [
        'responded_at' => 'datetime',
    ];

    public function meeting()
    {
        return $this->belongsTo(TeamMeeting::class, 'team_meeting_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function responseLabel(): string
    {
        return match ($this->response) {
            self::RESPONSE_YES => 'Yes',
            self::RESPONSE_NO => 'No',
            default => 'Awaiting reply',
        };
    }
}
