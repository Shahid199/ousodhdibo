<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GenerateTopLists extends Command
{
    protected $signature = 'toplists:generate';
    protected $description = 'Generate toplists and toplist_invoices based on today\'s invoices';
    private function storeProduct($id){
        $products = DB::table('top_list_invoices as tli')
            ->select(
                'ip.product_id',
                DB::raw('MAX(rs.quantity) as real_stock_quantity'),
                DB::raw('CONCAT(pf.name, " ", p.commercial_name, " (", p.box_size, " Pcs)") as product_name'),
                DB::raw('SUM(ip.total_quantity) as total_quantity'),
                DB::raw('SUM(ip.total_quantity * ip.sale_price) as total_sale_amount')
            )
            ->join('invoice_products as ip', 'ip.invoice_id', '=', 'tli.invoice_id')
            ->join('products as p', 'p.id', '=', 'ip.product_id')
            ->join('real_stocks as rs','rs.product_id','=','p.id')
            ->leftJoin('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
            ->where('tli.top_list_id', $id)
            ->groupBy('ip.product_id', 'p.commercial_name', 'p.box_size')
            ->orderBy('p.commercial_name', 'asc')
            ->get();
        
        // Add sort_order
        $insertData = $products->map(function($item, $key) use ($id) {
            return [
                'top_list_id'         => $id,
                'product_id'          => $item->product_id,
                'real_stock_quantity' => $item->real_stock_quantity,
                'product_name'        => $item->product_name,
                'total_quantity'      => $item->total_quantity,
                'total_sale_amount'   => $item->total_sale_amount,
                'created_at'          => now(),
                'updated_at'          => now(),
            ];
        })->toArray();
        
        // Bulk insert
        DB::table('toplist_products')->insert($insertData);
    }
    public function handle()
    {
        $today = Carbon::now()->format('Y-m-d');

        // Get distinct delivery men who have invoices today
        $deliveryMen = DB::table('invoices')
            ->whereDate('date', $today)
            ->distinct()
            ->pluck('delivery_man_id');

        foreach ($deliveryMen as $deliveryManId) {
            DB::beginTransaction();
            try {
                // Insert or get toplist for this delivery man today
                $topList = DB::table('top_lists')
                    ->where('delivery_man_id', $deliveryManId)
                    ->where('date', $today)
                    ->first();

                if (!$topList) {
                    $topListId = DB::table('top_lists')->insertGetId([
                        'delivery_man_id' => $deliveryManId,
                        'date'            => $today,
                        'status'          => 'Not Collected Yet',
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ]);
                } else {
                    $topListId = $topList->id;
                }
                // Get all invoices for this delivery man today
                $invoices = DB::table('invoices')
                    ->whereDate('date', $today)
                    ->where('delivery_man_id', $deliveryManId)
                    ->get();

                foreach ($invoices as $inv) {
                    // Check if already exists
                    $exists = DB::table('top_list_invoices')
                        ->where('top_list_id', $topListId)
                        ->where('invoice_id', $inv->id)
                        ->exists();

                    if (!$exists) {
                        DB::table('top_list_invoices')->insert([
                            'top_list_id' => $topListId,
                            'invoice_id'  => $inv->id,
                            'total'       => $inv->total_amount,
                            'shop_id'     => $inv->shop_id,
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);
                    }
                }
                $this->storeProduct($topListId);
                DB::commit();
                $this->info("✅ TopList generated for DeliveryMan ID {$deliveryManId}");
            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("❌ Failed for DeliveryMan {$deliveryManId}: " . $e->getMessage());
            }
        }

        $this->info("🎉 TopLists generation completed.");
    }
}
