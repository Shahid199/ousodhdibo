<?php

namespace App\Models;

use \DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

class OrderProduct extends Model
{

    public $table = 'order_products';

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $casts = [
        'in_pre_order' => 'boolean'
    ];

    protected $fillable = [
        'product_id',
        'quantity',
        'price',
        'order_id',
        'current_price',
        'in_pre_order',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id','id')->orderBy('commercial_name', 'ASC');
    }

    public function product_stock(){
        return $this->hasOne(Stock::class,'product_id','product_id');
    }
    public function product_real_stock(){
        return $this->hasOne(RealStock::class,'product_id','product_id');
    }

}
