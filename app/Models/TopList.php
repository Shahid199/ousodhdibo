<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TopList extends Model
{
    public function invoice()
    {
        return $this->hasMany(TopListInvoice::class,'top_list_id');
    }

    public function delivery()
    {
        return $this->belongsTo(DeliveryMan::class,'delivery_man_id','id');
    }

    public function invoices(){
        return $this->hasManyThrough(Invoice::class,TopListInvoice::class,'top_list_id','id','id','invoice_id');
    }
    public function topListInvoices()
    {
        return $this->hasMany(TopListInvoice::class, 'top_list_id');
    }

    public function transactions(){
        return $this->hasMany(Transaction::class,'referenced_to','id')->where('transactions.transaction_head',2);
    }
    
    public function deliveryMan()
    {
        return $this->belongsTo(
            DeliveryMan::class,
            'delivery_man_id'
        );
    }

    // public function getTotalAttribute()
    // {
    //     $total = 0;
    //     foreach ($this->invoice as $item) {
    //         // $total =$total + $item->total;
    //         $total =$total + $item->delivered_amount_after_round;
    //     }
    //     return $total;
    // }
}
