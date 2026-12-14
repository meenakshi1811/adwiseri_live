<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Admin > Pricing Tiers: added features (names, types) and the "Custom" pricing box. One row. */
class PricingSetting extends Model
{
    protected $table = 'pricing_settings';

    protected $fillable = ['features', 'custom_plan', 'data_migration', 'updated_by', 'updated_by_name'];

    protected $casts = [
        'features' => 'array',
        'custom_plan' => 'array',
        'data_migration' => 'array',
    ];
}
