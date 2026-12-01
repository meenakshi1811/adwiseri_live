<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A lead in the affiliate portal: a consultancy the affiliate is working on bringing to adwiseri. */
class AffiliateLead extends Model
{
    protected $table = 'affiliate_leads';

    protected $fillable = [
        'user_id',
        'name',
        'business_name',
        'email',
        'phone',
        'country',
        'city',
        'lead_source',
        'lead_status',
        'notes',
        'last_worked_at',
    ];

    protected $casts = [
        'last_worked_at' => 'datetime',
    ];

    public function followUps()
    {
        return $this->hasMany(AffiliateLeadFollowUp::class, 'affiliate_lead_id')->orderByDesc('created_at');
    }
}
