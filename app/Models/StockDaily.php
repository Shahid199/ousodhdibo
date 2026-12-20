<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockDaily extends Model
{
    protected $table = 'stock_daily';

    protected $fillable = [
        'date',
        'product_id',
        'opening_stock',
        'sales_quantity',
        'purchase_quantity',
        'return_quantity',
        'purchase_return_quantity',
        'closing_stock',
    ];

    public $timestamps = true;

    protected $casts = [
        'date' => 'date',
        'opening_stock' => 'integer',
        'sales_quantity' => 'integer',
        'purchase_quantity' => 'integer',
        'return_quantity' => 'integer',
        'purchase_return_quantity' => 'integer',
        'closing_stock' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Auto Calculate Closing Stock
    |--------------------------------------------------------------------------
    */
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            $model->closing_stock =
                $model->opening_stock
                + $model->purchase_quantity
                - $model->sales_quantity
                + $model->return_quantity
                - $model->purchase_return_quantity;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}