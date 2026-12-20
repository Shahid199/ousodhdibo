<?php

namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DailyUpdatePurchase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'purchase_price:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'For Update Daily Purchase Price';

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
        DB::transaction(function () {
            DB::statement("
                UPDATE invoice_products ip
                JOIN invoices i 
                    ON i.id = ip.invoice_id
                JOIN real_stocks rs 
                    ON rs.product_id = ip.product_id
                SET ip.purchase_price = rs.unite_price
                WHERE ip.purchase_price = 0.00
                  AND ip.delivered_quantity > 0
                  AND i.date = CURDATE();
            ");
        });
        return 0;
    }
}
