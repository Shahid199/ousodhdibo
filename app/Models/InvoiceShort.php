<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceShort extends Model
{
    use HasFactory;

    public $table = 'invoice_short';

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
        return $this->hasMany(InvoiceShortProduct::class,'invoice_short_id');
    }

}
