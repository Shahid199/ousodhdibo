<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;

class TransactionBalance extends Model
{
    protected $fillable = [
        'opening_balance',
        'closing_balance',
        'opening_date',
        'closing_date'
    ];
}
