<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceReturnProduct extends Model
{
    use HasFactory;
    public $table = 'invoice_return_product';

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id','id');
    }
}
