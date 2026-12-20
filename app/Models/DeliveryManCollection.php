<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryManCollection extends Model
{
    protected $fillable = [
        'delivery_man_id',
        'toplist_id',
        'entry_type',
        'collection_date',
        'toplist_amount',
        'previous_due',
        'cash_amount',
        'bank_amount',
        'total_paid',
        'remaining_due',
        'note',
        'created_by',
    ];

    protected $casts = [
        'collection_date' => 'date',

        'toplist_amount' => 'decimal:2',
        'previous_due' => 'decimal:2',
        'cash_amount' => 'decimal:2',
        'bank_amount' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'remaining_due' => 'decimal:2',
    ];

    public function deliveryMan(): BelongsTo
    {
        return $this->belongsTo(
            DeliveryMan::class,
            'delivery_man_id'
        );
    }

    public function toplist(): BelongsTo
    {
        return $this->belongsTo(
            TopList::class,
            'toplist_id'
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}