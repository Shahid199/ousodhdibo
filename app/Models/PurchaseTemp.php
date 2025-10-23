<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseTemp extends Model
{
    use HasFactory;

    public $table = 'purchase_temp';

    protected $fillable = [
        'dates',
        'voucher_no',
        'reference',
        'supplier_id',
        'executive_id',
        'amount',
        'status',
        'created_at',
        'updated_at',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
    public function executive()
    {
        return $this->belongsTo(User::class, 'executive_id');
    }

    public function products()
    {
        return $this->hasMany(PurchaseTempProduct::class,'purchase_temp_id');
    }

}
