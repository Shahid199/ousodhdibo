<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerDiscountDay extends Model
{
    use HasFactory;

    protected $table = 'customer_discount_day';

    protected $fillable = [
        'shop_id',
        'date',
        'discount_type',
        'discount',
        'discount_amount',
    ];

    protected $casts = [
        'date' => 'date',
        'discount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
    ];
}