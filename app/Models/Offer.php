<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use App\Jobs\SendOfferNotificationJob;

class Offer extends Model
{
    protected $table = 'offers';

    protected $primaryKey = 'id';

    public $timestamps = true;

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'name',
        'amount',
        'discount',
        'starting_month',
        'status',
    ];

    /*
    |--------------------------------------------------------------------------
    | Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'name'           => 'string',
        'amount'         => 'decimal:2',
        'discount'       => 'decimal:2',
        'starting_month' => 'integer',
        'status'         => 'integer',
    ];
    
    protected static function booted()
    {
        static::created(function ($offer) {
            // dispatch(new \App\Jobs\SendOfferNotificationJob($offer->id,'created'));
            SendOfferNotificationJob::dispatch($offer->id, 'created');
        });
        static::updated(function ($offer) {
    
            // Case 1: status changed → became active
            if ($offer->wasChanged('status') && $offer->status == 1) {
    
                // dispatch(new \App\Jobs\SendOfferNotificationJob(
                //     $offer->id,
                //     'activated'
                // ));
                SendOfferNotificationJob::dispatch($offer->id, 'activated');
    
                return; // prevent duplicate trigger
            }
    
            // Case 2: already active AND important fields changed
            if ($offer->status == 1 && (
                $offer->wasChanged('amount') ||
                $offer->wasChanged('discount')
            )) {
                SendOfferNotificationJob::dispatch($offer->id, 'updated');
    
                // dispatch(new \App\Jobs\SendOfferNotificationJob(
                //     $offer->id,
                //     'updated'
                // ));
            }
        });
    }

}

