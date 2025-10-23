<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CopyRealStockToStockTable extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'curehealth:copy_stock_to_real_stock';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Copy stock to real stock table';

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
        DB::select('INSERT INTO stock(id,purchase_date,product_id,quantity, unite_price, created_at, updated_at)
            SELECT id,purchase_date,product_id,quantity, unite_price, created_at, updated_at FROM real_stocks
            ON DUPLICATE KEY UPDATE 
            purchase_date = VALUES(purchase_date),
            quantity = VALUES(quantity),
            unite_price= VALUES(unite_price),
            created_at = VALUES(created_at),
            updated_at =VALUES(updated_at)
        ');
        return 0;
    }
}
