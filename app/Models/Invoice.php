<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    public $table = 'invoices';


    public const STATUS_SELECT = [
        'Pending' => 'Pending',
        'Completed'   => 'Completed',
        'On The Way'  => 'On The Way',
        'Full Short'  => 'Full Short',
        'Full Return'  => 'Full Return',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'shop_id','id');
    }
    public function delivery()
    {
        return $this->belongsTo(DeliveryMan::class,'delivery_man_id');
    }

    public function orders()
    {
        return $this->belongsToMany(Order::class,'invoice_order','invoice_id','order_id')->orderByPivot('invoice_id');
    }
}
