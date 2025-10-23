<?php

namespace App\Console\Commands;

use App\Models\Stock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DailyStockBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'curehealth:stock_backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Take final stock balance after one day';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        DB::table('stock_backups')->truncate();
        $now = date('Y-m-d 07:00:59');
        $start = date('Y-m-d 07:01:00', strtotime('-1 day', strtotime($now)));
        $query = DB::table('order_products as op')
            ->join('stock as s', 'op.product_id', '=', 's.product_id')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->selectRaw('s.product_id, s.quantity as current_stock,
        IFNULL(SUM(
            CASE WHEN op.in_pre_order = 0 THEN op.quantity - (IFNULL(op.short,0)+IFNULL(op.return,0)) END
        ),0) as order_amount,
        IFNULL(SUM(
            CASE WHEN op.in_pre_order = 1 THEN op.quantity - (IFNULL(op.short,0)+IFNULL(op.return,0)) END
        ),0) as pre_order_amount,"' .
                $start . ' ~ ' . $now . '" as time_range
        ')
            ->whereBetween('op.created_at', [$start, $now])
            ->whereIn('o.status', ['Pending', 'Accepted'])
            // ->whereIn('op.product_id',$allProducts->pluck('id'))
            // ->whereNotIn('o.status',['Canceled', 'Rejected', 'Full Return', 'Full Short'])
            ->orderBy('op.id')
            ->groupByRaw('s.product_id');

        $query
            ->chunk(300, function ($chunk) {
                $proccess = [];
                foreach ($chunk as $item) {
                    $proccess[] = [
                        "product_id" => $item->product_id,
                        "current_stock" => $item->current_stock,
                        "order_amount" => $item->order_amount,
                        "pre_order_amount" => $item->pre_order_amount,
                        "time_range" => $item->time_range,
                    ];
                }
                DB::table('stock_backups')->insert($proccess);
            });
        $toExclude = DB::table('stock_backups')->select('product_id')->get();
        $allProducts = DB::table('products')->select('id')->whereNotIn('id', $toExclude->pluck('product_id'))->orderBy('id');
        $allProducts
            ->chunk(300, function ($chunk) use ($start, $now) {
                $proccess = [];
                $stocks = Stock::whereIn('product_id', $chunk->pluck('id'))->get();
                foreach ($chunk as $item) {
                    $singleStock = $stocks->where('product_id', $item->id)->first();
                    $proccess[] = [
                        "product_id" => $item->id,
                        "current_stock" => $singleStock->quantity ?? 0,
                        "order_amount" => 0,
                        "pre_order_amount" => 0,
                        "time_range" =>  $start . ' ~ ' . $now
                    ];
                }
                DB::table('stock_backups')->insert($proccess);
            });
        return 0;
    }
}
