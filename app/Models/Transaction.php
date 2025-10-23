<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'reference_of',
        'refenced_to',
        'transaction_type',
        'transaction_note',
        'payable_amount',
        'received_amount',
        'due_amount',
        'created_by',
        'is_complete',
        'transaction_parent'
    ];

    protected $casts = [
        'is_complete' => 'boolean',
        'created_at' => 'date:Y-m-d h:i:s A',
        'payable_amount' => 'decimal:2',
        'received_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
    ];

    // relations
    public function parent(){
        return $this->hasOne(static::class,'id','transaction_parent');
    }
    public function children(){
        return $this->hasMany(static::class,'transaction_parent','id');
    }
    public function creator(){
        return $this->hasOne(User::class,'id','created_by');
    }
    public function user_detail()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function delivery_man(){
        return $this->hasOne(DeliveryMan::class,'id','referenced_to');
    }
    public function user(){
        return $this->hasOne(User::class,'id','referenced_to');
    }
}
