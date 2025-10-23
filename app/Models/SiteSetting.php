<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    const PREORDER = 1;
    
    protected $fillable = [
        'name',
        'is_active',
        'setting_value',
        'activation_time',
        'deactivation_time',
        'recurring_event',
        'value1',
        'value2',
        'value3',
        'value4',
        'last_modifed_by'
    ];

    protected $casts = [
        'is_active' =>'boolean',
        'value1' => 'boolean',
        'value2' => 'boolean',
        'recurring_event' =>'boolean'
    ];

}
