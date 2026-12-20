<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OfferProduct;
use App\Models\OrderProduct;
use Carbon\Carbon;
use DB;

class CheckOfferProduct extends Command
{
    protected $signature = 'offer:check';
    protected $description = 'Check and disable expired or exceeded product offers';

    public function handle()
    {
        $now = Carbon::now();

        // Get all active offers
        $offers = OfferProduct::with(['product'])->where('disable_status', 1)->get();
        foreach ($offers as $offer) {

            // ✅ DATE BASED OFFER
            if (!empty($offer->start_date) && !empty($offer->end_date)) {

                if ($now->gt(Carbon::parse($offer->end_date))) {
                    $offer->update(['disable_status' => 0]);
                    if($offer->status == 0){
                        $offer->product->update([
                            'status' => "Inactive" // assuming 0 = inactive
                        ]);
                    }

                    $this->info("Offer ID {$offer->id} disabled (date expired)");
                }

                continue; // skip quantity check
            }

            // ✅ QUANTITY BASED OFFER
            if (!empty($offer->offer_quantity)  && (empty($offer->start_date) && empty($offer->end_date))) {

                $soldQty = OrderProduct::join('orders', 'orders.id', '=', 'order_products.order_id')
                    ->where('order_products.product_id', $offer->product_id)
                    ->where('orders.status', '!=', 'Canceled') // adjust if needed
                    ->where('orders.status', '!=', 'Rejected')
                    ->where('order_products.created_at', '>=', $offer->created_at)
                    ->sum('order_products.quantity');
                $returnQty = DB::table('invoice_return_product')
                        ->join('invoice_return', 'invoice_return.id', '=', 'invoice_return_product.invoice_return_id')
                        ->where('invoice_return_product.product_id', $offer->product_id)
                        ->where('invoice_return.granted_person','=', 1) // adjust if needed
                        ->where('invoice_return_product.created_at', '>=', $offer->created_at)
                        ->sum('invoice_return_product.return_qty');
                
                $totalQty = ($soldQty ?? 0) - ($returnQty ?? 0);

                if ($totalQty >= $offer->offer_quantity) {
                    $offer->update(['disable_status' => 0]);
                    if($offer->status == 0){
                        $offer->product->update([
                            'status' => "Inactive" // assuming 0 = inactive
                        ]);
                    }

                    $this->info("Offer ID {$offer->id} disabled (quantity exceeded)");
                }
            }
        }

        return 0;
    }
}