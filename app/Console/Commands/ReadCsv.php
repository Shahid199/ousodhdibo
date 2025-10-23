<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReadCsv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'curehealth:readcsv';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        $file = fopen(public_path("storage/product_stock16MAR.csv"), 'r');
        $file2 = fopen(public_path("storage/order_products_16MAR.csv"), 'r');
        $file2data = [];
        $i = 0;
        while ($f2 = fgetcsv($file2, null, ",")) {
            if ($i != 0) {
                $file2data[$f2[0]] = $f2[1];
            }
            $i = 1;
        }
        // dd($file2data);
        $line = 0;
        $this->info("started at " . now());
        while ($csvRow = fgetcsv($file, null, ",")) {
            if ($line != 0) {
                try {
                    $orderItem = $file2data[$csvRow[0]] ?? 0;
                    // $this->info($orderItem);
                    DB::table('real_stocks')->where("product_id", $csvRow[0])->update(['quantity' => $csvRow[1]+$orderItem]);
                    Log::info($csvRow[0] . " new stock " . $csvRow[1] ."+".$orderItem."=".$csvRow[1]+$orderItem);
                } catch (\Throwable $th) {
                    Log::debug($th->getMessage());
                }
            }
            $line += 1;
            if ($line % 100 == 0) {
                $this->info("processed " . $line . " products at " . now());
            }
        }
        fclose($file);

        $this->info("ended at " . now());
        return 0;
    }
}
