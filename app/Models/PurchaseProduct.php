<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseProduct extends Model
{
    use HasFactory;
    public $table = 'purchase_product';

    protected $fillable = [
        'purchase_id',
        'product_id',
        'tp',
        'total_tp',
        'quantity',
        'free_quantity',
        'total_quantity',
        'vat_per',
        'vat_amount',
        'rdisc_per',
        'rdisc_amount',
        'sdisc_per',
        'sdisc_amount',
        'mpodisc_amount',
        'tk_dis_amount',
        'purchase_price',
        'net_value',
        'final_amount',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id','id');
    }
}
