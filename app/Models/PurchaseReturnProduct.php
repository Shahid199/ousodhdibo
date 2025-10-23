<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturnProduct extends Model
{
    use HasFactory;
    public $table = 'purchase_return_product';

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id','id');
    }
}
