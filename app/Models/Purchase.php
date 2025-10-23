<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    public $table = 'purchases';

    protected $fillable = [
        'dates',
        'voucher_no',
        'supplier_id',
        'receiver_id',
        'executive_id',
        'amount',
        'paid',
        'created_at',
        'updated_at',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }
    public function executive()
    {
        return $this->belongsTo(User::class, 'executive_id');
    }

    public function products()
    {
        return $this->hasMany(PurchaseProduct::class,'purchase_id');
    }

    public function transactions(){
        return $this->hasMany(Transaction::class,'referenced_to','id')->select('id','referenced_to')->where('transactions.transaction_head',1)->orWhere('transaction_head',5);
    }
}
