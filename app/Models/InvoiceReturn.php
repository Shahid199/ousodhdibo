<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceReturn extends Model
{
    use HasFactory;

    public $table = 'invoice_return';

    protected $fillable = [
        'invoice_id',
        'created_person',
        'granted_person',
        'created_at',
        'updated_at',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_person');
    }
    public function grantor()
    {
        return $this->belongsTo(User::class, 'granted_person');
    }

    public function products()
    {
        return $this->hasMany(InvoiceReturnProduct::class,'invoice_return_id');
    }

}
