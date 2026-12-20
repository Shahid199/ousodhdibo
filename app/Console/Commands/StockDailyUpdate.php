<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\StockDaily;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StockDailyUpdate extends Command
{
    protected $signature = 'stock:update';
    protected $description = 'Update daily stock movements';

    public function handle()
    {
        $today = Carbon::today();

        // PURCHASE
        $purchases = DB::table('purchase_product as pp')
            ->join('purchases as p', 'p.id', '=', 'pp.purchase_id')
            ->whereDate('p.dates', $today)
            ->select('pp.product_id', DB::raw('SUM(pp.total_quantity) as qty'))
            ->groupBy('pp.product_id')
            ->pluck('qty', 'pp.product_id');

        // SALES (invoice_products)
        $sales = DB::table('invoice_products as ip')
            ->join('invoices as i', 'i.id', '=', 'ip.invoice_id')
            ->whereDate('i.date', $today)
            ->select('ip.product_id', DB::raw('SUM(ip.total_quantity - ip.short_quantity) as qty'))
            ->groupBy('ip.product_id')
            ->pluck('qty', 'ip.product_id');

        // RETURNS
        $returns = DB::table('invoice_return_product as irp')
            ->join('invoice_return as ir', 'ir.id', '=', 'irp.invoice_return_id')
            ->whereDate('ir.created_at', $today)
            ->select('irp.product_id', DB::raw('SUM(irp.return_qty) as qty'))
            ->groupBy('irp.product_id')
            ->pluck('qty', 'irp.product_id');
            
        // PURCHASE RETURNS
        $purchase_returns = DB::table('purchase_return_product as prp')
            ->join('purchase_return as pr', 'pr.id', '=', 'prp.purchase_return_id')
            ->whereDate('pr.created_at', $today)
            ->select('prp.product_id', DB::raw('SUM(prp.return_qty) as qty'))
            ->groupBy('prp.product_id')
            ->pluck('qty', 'prp.product_id');

        // Update stock_daily
        $stockDaily = StockDaily::whereDate('date', $today)->get();

        foreach ($stockDaily as $stock) {

            $stock->purchase_quantity = $purchases[$stock->product_id] ?? 0;
            $stock->sales_quantity    = $sales[$stock->product_id] ?? 0;
            $stock->return_quantity   = $returns[$stock->product_id] ?? 0;
            $stock->purchase_return_quantity   = $purchase_returns[$stock->product_id] ?? 0;

            $stock->save(); // ✅ closing auto-calculated
        }

        $this->info('✅ Stock updated');
    }
}