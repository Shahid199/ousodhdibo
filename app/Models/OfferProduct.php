<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Jobs\SendProductOfferNotificationJob;

class OfferProduct extends Model
{
    protected $table = 'product_offer';

    protected $primaryKey = 'id';

    public $timestamps = true;

    protected $fillable = [
        'product_id',
        'offer_quantity',
        'start_date',
        'end_date',
        'offer_price',
        'offer_discount',
        'mrp',
        'banner_id',
        'status',
        'disable_status'
    ];

    protected $casts = [
        'product_id'      => 'integer',
        'offer_quantity'  => 'integer',
        'start_date'      => 'date:Y-m-d',
        'end_date'        => 'date:Y-m-d',
        'offer_price'     => 'decimal:2',
        'offer_discount'  => 'decimal:2',
        'mrp'             => 'decimal:2',
        'banner_id'       => 'integer',
        'status'          => 'integer',
        'disable_status'  => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    
    protected static function booted()
    {
        static::created(function ($offer) {
            if ($offer->disable_status == 1) {
                SendProductOfferNotificationJob::dispatch($offer->id);
            }
        });
        static::updated(function ($offer) {
            if($offer->disable_status == 1)
                SendProductOfferNotificationJob::dispatch($offer->id);
        });
    }

    // Product সম্পর্ক
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    // Banner সম্পর্ক
    public function banner()
    {
        return $this->belongsTo(Banner::class, 'banner_id');
    }
}