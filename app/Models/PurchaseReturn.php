<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    use HasFactory;

    public $table = 'purchase_return';

    protected $fillable = [
        'purchase_id',
        'created_person',
        'granted_person',
        'created_at',
        'updated_at',
    ];

    public function created_person()
    {
        return $this->belongsTo(User::class, 'created_person');
    }
    public function granted_person()
    {
        return $this->belongsTo(User::class, 'granted_person');
    }

    public function products()
    {
        return $this->hasMany(PurchaseReturnProduct::class,'purchase_return_id');
    }

}
