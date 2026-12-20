<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StockDailyInit extends Command
{
    protected $signature = 'stock:init';
    protected $description = 'Initialize daily stock';

    public function handle()
    {
        $today = Carbon::today()->format('Y-m-d');

        DB::table('stock_daily')->insertUsing(
            [
                'date',
                'product_id',
                'opening_stock',
                'purchase_quantity',
                'sales_quantity',
                'return_quantity',
                'purchase_return_quantity',
                'created_at',
                'updated_at'
            ],
            DB::table('real_stocks as rs')
                ->select(
                    DB::raw("'{$today}' as date"),
                    'rs.product_id',
                    DB::raw('rs.quantity as opening_stock'),
                    DB::raw('0 as purchase_quantity'),
                    DB::raw('0 as sales_quantity'),
                    DB::raw('0 as return_quantity'),
                    DB::raw('0 as purchase_return_quantity'),
                    DB::raw('NOW() as created_at'),
                    DB::raw('NOW() as updated_at')
                )
        );

        $this->info('✅ Stock initialized from real_stocks');
    }
}