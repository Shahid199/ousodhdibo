<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class OfferCustomer extends Model
{
    protected $table = 'offer_customer';

    protected $primaryKey = 'id';

    public $timestamps = true;

    /*
    |--------------------------------------------------------------------------
    | Mass Assignable
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'user_id',
        'offer_rate',
        'start_date',
        'end_date',
        'status',
        'del',
    ];

    /*
    |--------------------------------------------------------------------------
    | Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'user_id'    => 'integer',
        'offer_rate' => 'decimal:2',
        'start_date' => 'date:Y-m-d',
        'end_date'   => 'date:Y-m-d',
        'status'     => 'integer',
        'del'        => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function getStartDateAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d');
    }
    
    public function getEndDateAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d');
    }

    // user_id = invoices.shop_id
    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'shop_id', 'user_id');
    }

    // If you have users table
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    
    public function customer()
    {
        return $this->belongsTo(Customer::class, 'user_id', 'user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    // Currently active offers
    public function scopeActive($query)
    {
        return $query->where('status', 1)
                     ->where('del', 0)
                     ->whereDate('start_date', '<=', now())
                     ->whereDate('end_date', '>=', now());
    }

    /*
    |--------------------------------------------------------------------------
    | Business Helpers
    |--------------------------------------------------------------------------
    */

    // Check if offer overlaps for same user
    public static function hasOverlap($userId, $startDate, $endDate, $ignoreId = null)
    {
        return self::where('user_id', $userId)
            ->where('del', 0)
            ->when($ignoreId, function ($q) use ($ignoreId) {
                $q->where('id', '!=', $ignoreId);
            })
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function ($sub) use ($startDate, $endDate) {
                      $sub->where('start_date', '<=', $startDate)
                          ->where('end_date', '>=', $endDate);
                  });
            })
            ->exists();
    }
}





// $offer = OfferCustomer::where('user_id', $shopId)
//             ->active()
//             ->first();
// 🔹 Check Overlapping Before Insert
// if (OfferCustomer::hasOverlap($userId, $startDate, $endDate)) {
//     return back()->withErrors('Offer date range overlaps with existing offer.');
// }
// 🔹 Create New Offer
// OfferCustomer::create([
//     'user_id'    => $request->user_id,
//     'offer_rate' => $request->offer_rate,
//     'start_date' => $request->start_date,
//     'end_date'   => $request->end_date,
//     'status'     => 1,
// ]);