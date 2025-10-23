<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class TransactionHead extends Model
{
    const IN='1';
    const OUT='2';
    
    protected static function booted(){
        static::addGlobalScope('active_only',function(Builder $builder){
            $builder->where('is_active',1);
        });
    }

    protected $fillable = [
        'name',
        'short_description',
        'transaction_type',
        'is_active',
        'created_by',
        'last_modified_by'
    ];
}
