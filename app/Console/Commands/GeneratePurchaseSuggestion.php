<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GeneratePurchaseSuggestion extends Command
{
    protected $signature = 'purchase:suggest';
    protected $description = 'Generate purchase suggestion from forecast';

    public function handle()
    {
        ini_set('memory_limit', '512M');
        $today = Carbon::today()->toDateString();
        
        // ==============================
        // STEP 1: GET FORECAST SHORTAGE
        // ==============================
        $forecasts = DB::table('stock_forecasts')
            ->where('forecast_date', $today)
            ->where('shortage', '>', 0)
            ->where('predicted_daily','>',0.00)
            ->get();

        if ($forecasts->isEmpty()) {
            $this->info('No shortage found.');
            return;
        }

        // ==============================
        // STEP 2: GET BEST SUPPLIER (LOWEST PRICE)
        // ==============================
        $bestSuppliers = DB::table('purchase_product as pp')
            ->join('purchases as p', 'p.id', '=', 'pp.purchase_id')
            ->join('products as pro', 'pro.id', '=', 'pp.product_id')
            ->select(
                'pp.product_id',
                'p.supplier_id',
                'pro.mrp',
                'pro.discount',
                'pro.sale_price',
                DB::raw('MIN(pp.purchase_price) as best_price')
            )
            ->groupBy('pp.product_id', 'p.supplier_id')
            ->orderBy('best_price')
            ->get()
            ->groupBy('product_id');

        // ==============================
        // STEP 3: GROUP BY SUPPLIER
        // ==============================
        $grouped = [];

        foreach ($forecasts as $f) {

            $productId = $f->product_id;
            $shortage = ceil($f->shortage); // round for safety
            $predictedDaily = round($f->predicted_daily);

            // optional: skip very small qty
            if ($shortage <= 0 && $predictedDaily <= 0.00) continue;

            // best supplier
            $supplierData = $bestSuppliers[$productId][0] ?? null;

            if (!$supplierData) continue;

            $supplierId = $supplierData->supplier_id ?? 14;
            $price = $supplierData->best_price ?? 0.00;

            $grouped[$supplierId][] = [
                'product_id' => $productId,
                'mrp' => $supplierData->mrp,
                'discount' => $supplierData->discount,
                'sale_price' => $supplierData->sale_price,
                'qty' => $shortage,
                'price' => $price,
                'forecast' => $f->predicted_3_days,
                'stock' => $f->opening_stock,
                'shortage' => $shortage
            ];
        }

        if (empty($grouped)) {
            $this->info('No valid supplier mapping found.');
            return;
        }

        // ==============================
        // STEP 4: INSERT SUGGESTIONS
        // ==============================
        foreach ($grouped as $supplierId => $items) {

            DB::beginTransaction();

            try {

                $suggestionId = DB::table('purchase_suggestions')->insertGetId([
                    'suggestion_date' => $today,
                    'supplier_id' => $supplierId,
                    'total_qty' => 0,
                    'total_value' => 0,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                $totalQty = 0;
                $totalValue = 0;

                foreach ($items as $item) {

                    $amount = $item['qty'] * $item['price'];

                    $totalQty += $item['qty'];
                    $totalValue += $amount;

                    DB::table('purchase_suggestion_items')->insert([
                        'suggestion_id' => $suggestionId,
                        'product_id' => $item['product_id'],
                        'mrp' => $item['mrp'],
                        'discount' => $item['discount'],
                        'sale_price' => $item['sale_price'],
                        'required_qty' => $item['qty'],
                        'purchase_price' => $item['price'],
                        'total_amount' => $amount,
                        'forecast_3_days' => $item['forecast'],
                        'opening_stock' => $item['stock'],
                        'shortage' => $item['shortage'],
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                }

                // update totals
                DB::table('purchase_suggestions')
                    ->where('id', $suggestionId)
                    ->update([
                        'total_qty' => $totalQty,
                        'total_value' => $totalValue
                    ]);

                DB::commit();

            } catch (\Exception $e) {
                DB::rollBack();
                $this->error('Error: ' . $e->getMessage());
            }
        }

        $this->info('Purchase suggestions generated successfully.');
    }
}