<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Admin Settings > Commissions: one row per audience (subscriber, affiliate). */
class CommissionSetting extends Model
{
    protected $table = 'commission_settings';

    protected $fillable = [
        'audience',
        'structure',
        'flat_rate',
        'tiers',
        'updated_by',
        'updated_by_name',
    ];

    protected $casts = [
        'flat_rate' => 'float',
        'tiers' => 'array',
    ];
}
