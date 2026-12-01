<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One follow-up on an affiliate's lead: the status it was moved to and a note. */
class AffiliateLeadFollowUp extends Model
{
    protected $table = 'affiliate_lead_follow_ups';

    protected $fillable = [
        'affiliate_lead_id',
        'user_id',
        'status',
        'note',
    ];
}
