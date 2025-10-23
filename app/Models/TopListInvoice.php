<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopListInvoice extends Model
{
    use HasFactory;

    public function customer()
    {
        return $this->belongsTo(User::class, 'shop_id', 'id');
    }
    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'id');
    }
    public function invoice_completed()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'id')->where('status', 'Completed');
    }

    public function scopeInvoices($query)
    {
        return $query->select(
            "top_list_invoices.id",
            "top_list_invoices.top_list_id",
            "top_list_invoices.invoice_id",
            "top_list_invoices.total",
            "invoices.id as i_id",
            "invoices.date as i_date",
            "invoices.shop_id as i_shop_id",
            "invoices.shop_orders as i_shop_orders",
            "invoices.total_quantity as i_total_quantity",
            "invoices.total_amount as i_total_amount",
            "invoices.short_amount as i_short_amount",
            "invoices.order_amount as i_order_amount",
            "invoices.return_amount as i_return_amount",
            "invoices.discount as i_discount",
            "invoices.status as i_status",
            "invoices.delivery_man_id as i_delivery_man_id",
            \DB::raw("
            SUM(order_products.sale_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))) as order_sale_amount,
            SUM(order_products.current_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))) as order_product_current_price,
            IF(order_products.current_price != 0,SUM(order_products.sale_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))) - SUM(order_products.current_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))),0) as profits")
        )
            ->join('invoices', 'invoices.id', '=', 'top_list_invoices.invoice_id')
            ->join('invoice_order','invoice_order.invoice_id','=','invoices.id')
            ->join('order_products','order_products.order_id','=','invoice_order.order_id')
            ->where('invoices.status', Invoice::STATUS_SELECT["Completed"])
            ->groupBy("top_list_invoices.id");
    }
    public function scopeInvoicesWithoutFullShortReturn($query)
    {
        return $query->select(
            "top_list_invoices.id",
            "top_list_invoices.top_list_id",
            "top_list_invoices.invoice_id",
            "top_list_invoices.total",
            "invoices.id as i_id",
            "invoices.date as i_date",
            "invoices.shop_id as i_shop_id",
            "invoices.shop_orders as i_shop_orders",
            "invoices.total_quantity as i_total_quantity",
            "invoices.total_amount as i_total_amount",
            "invoices.short_amount as i_short_amount",
            "invoices.order_amount as i_order_amount",
            "invoices.return_amount as i_return_amount",
            "invoices.discount as i_discount",
            "invoices.status as i_status",
            "invoices.delivery_man_id as i_delivery_man_id",
            \DB::raw("
            SUM(order_products.sale_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))) as order_sale_amount,
            SUM(order_products.current_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))) as order_product_current_price,
            IF(order_products.current_price != 0,SUM(order_products.sale_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))) - SUM(order_products.current_price * (order_products.quantity - (IFNULL(order_products.short,0) + IFNULL(order_products.return,0)))),0) as profits")
        )
            ->join('invoices', 'invoices.id', '=', 'top_list_invoices.invoice_id')
            ->join('invoice_order','invoice_order.invoice_id','=','invoices.id')
            ->join('order_products','order_products.order_id','=','invoice_order.order_id')
            ->where(function($q){
                $q->whereRaw('CAST(invoices.total_amount as SIGNED) > 0')
                    ->orWhereNotIn('status',['Full Short','Full Return']);
            })
            ->groupBy("top_list_invoices.id");
    }
}
