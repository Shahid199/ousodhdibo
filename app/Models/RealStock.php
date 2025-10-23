<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RealStock extends Model
{
    public $table = 'real_stocks';
    protected $guarded = ['id'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    public function product_without_appends()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    public function last_purchase_price()
    {
        return $this->hasOne(PurchaseProduct::class, 'product_id','product_id')->latestOfMany();
    }
}
