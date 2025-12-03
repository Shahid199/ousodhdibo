<?php

use \App\Models\NotificationType;
use Carbon\Carbon;

function sendMessage($message_id)
{
    return NotificationType::where('id', $message_id)->first();
}

function orderTotalAmount($orders)
{
    $total = 0;
    foreach ($orders as $order) {

        foreach ($order->products as $product) {
            $total = $total + ($product->sale_price * $product->quantity);
        }
    }
    return $total;
}

function short($orders)
{
    $short = 0;
    foreach ($orders as $order) {

        foreach ($order->products as $product) {
            if ($product->short) {
                $short = $short + ($product->short * $product->sale_price);
            }
        }
    }
    return $short;
}

function ret($orders)
{
    $return = 0;
    foreach ($orders as $order) {

        foreach ($order->products as $product) {
            if ($product->return) {
                $return = $return + ($product->return * $product->sale_price);
            }
        }
    }
    return $return;
}

if (!function_exists('isPreOrderOn')) {
    function isPreOrderOn($preorder)
    {
        $now = Carbon::now()->timestamp;
        $activationTime = strtotime($preorder->activation_time);
        $deactivationTime = strtotime($preorder->deactivation_time);
        if (is_null($preorder->activation_time) && is_null($preorder->deactivation_time) && $preorder->is_active) {
            return true;
        }
        if (
            is_null($preorder->activation_time) && $preorder->is_active
            && (!is_null($preorder->deactivation_time) && $deactivationTime > $now)
        ) {
            return true;
        }
        if (
            is_null($preorder->deactivation_time) && $preorder->is_active
            && (!is_null($preorder->activation_time) && $activationTime < $now)
        ) {
            return true;
        }
        if (
            $preorder->is_active
            && (!is_null($preorder->deactivation_time) && $deactivationTime > $now)
            && (!is_null($preorder->activation_time) && $activationTime < $now)
        ) {
            return true;
        }

        return false;
    }
}
if (!function_exists('reduce_stock')) {
    function reduce_stock($order)
    {
        $orderProducts = \App\Models\OrderProduct::where('order_id', $order->id)->get();
        $stocks = \App\Models\Stock::whereIn('product_id', $orderProducts->pluck('product_id')->toArray())->get();
        foreach ($orderProducts as $orderProduct) {
            $stock = $stocks->where('product_id', $orderProduct->product_id)->first();
            $stock->quantity = $stock->quantity - $orderProduct->quantity;
            $stock->save();
        }
    }
}
// if (!function_exists('revert_stock')) {
//     function revert_stock($order)
//     {
//         $orderProducts = \App\Models\OrderProduct::where('order_id', $order->id)->get();
//         $stocks = \App\Models\Stock::whereIn('product_id', $orderProducts->pluck('product_id')->toArray())->get();
//         foreach ($orderProducts as $orderProduct) {
//             $stock =  $stocks->where('product_id', $orderProduct->product_id)->first();
//             $stock->quantity = $stock->quantity + $orderProduct->quantity;
//             $stock->save();
//         }
//     }
// }
if (!function_exists('revert_stock')) {
    function revert_stock($order)
    {
        $orderProducts = \App\Models\OrderProduct::where('order_id', $order->id)->get();
        $stocks = \App\Models\Stock::whereIn('product_id', $orderProducts->pluck('product_id')->toArray())->get();
        foreach ($orderProducts as $orderProduct) {
            $stock =  $stocks->where('product_id', $orderProduct->product_id)->first();
            if($orderProduct->in_pre_order == 0){
                if($stock->quantity > 0){
                    $stock->quantity = $stock->quantity + $orderProduct->quantity;
                }
                else{
                    $stock->quantity = $orderProduct->quantity;
                }
            }else{
                if($stock->quantity < 0){
                    $stock->quantity = $stock->quantity + $orderProduct->quantity;
                }
            }
            $stock->save();
        }
    }
}

if (!function_exists('allowed_status')) {
    /**
     * Check whether status change is allowed
     * @param String $old old status
     * @param String $new new status
     * @return Boolean true|false
     */
    function allowed_status($old, $new)
    {
        $statuses = [
            "Pending" => ["On The Way", "Full Short"],
            "On The Way" => ["Completed", "Full Return", "Pending"],
            "Completed" => ["On The Way"],
            "Full Return" => ["On The Way"],
            "Full Short" => ["Pending"]
        ];
        return in_array($new, $statuses[$old]);
    }
}
