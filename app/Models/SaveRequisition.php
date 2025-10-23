<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaveRequisition extends Model
{
    use HasFactory;
    protected $casts=[
        'sale_price'=>'double:8,2'
    ];
}
