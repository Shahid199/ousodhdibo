<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateRealStockFromCsv extends Command
{
    protected $signature = 'stock:update-from-csv';

    protected $description = 'Update real_stocks quantity from public_html/urs.csv';

    public function handle()
    {
        $path = base_path('/public/urs.csv');

        if (!file_exists($path)) {
            $this->error("CSV file not found: {$path}");
            return Command::FAILURE;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error('Unable to open CSV file.');
            return Command::FAILURE;
        }

        $this->info("Reading CSV: {$path}");

        $updated = 0;
        $notFound = 0;
        $skipped = 0;
        $total = 0;

        // If CSV has header, skip first row
        $header = fgetcsv($handle);

        DB::beginTransaction();

        try {

            while (($row = fgetcsv($handle)) !== false) {

                $total++;

                // Need at least 2 columns
                if (count($row) < 2) {
                    $skipped++;
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | First column = product_id
                | Last column  = quantity
                |--------------------------------------------------------------------------
                */

                $productId = trim($row[0]);

                $lastColumn = count($row) - 1;
                
                // Find last non-empty column
                while (
                    $lastColumn >= 1 &&
                    trim($row[$lastColumn]) === ''
                ) {
                    $lastColumn--;
                }
                
                $quantity = trim($row[$lastColumn]);


                // Skip empty product ID
                if ($productId === '') {
                    $skipped++;
                    continue;
                }


                // Validate quantity
                if ($quantity === '' || !is_numeric($quantity)) {
                    $skipped++;
                    $this->warn(
                        "Invalid quantity for product_id: {$productId}"
                    );
                    continue;
                }


                $quantity = (float) $quantity;


                /*
                |--------------------------------------------------------------------------
                | Update real_stocks
                |--------------------------------------------------------------------------
                */

                $affected = DB::table('real_stocks')
                    ->where('product_id', $productId)
                    ->update([
                        'quantity' => $quantity,
                    ]);


                if ($affected > 0) {

                    $updated++;

                } else {

                    $notFound++;

                }


                // Progress
                if ($total % 500 === 0) {

                    $this->info(
                        "Processed: {$total} | Updated: {$updated} | Not found: {$notFound}"
                    );
                }
            }

            DB::commit();

        } catch (\Throwable $e) {

            DB::rollBack();

            fclose($handle);

            $this->error(
                'Update failed: ' . $e->getMessage()
            );

            return Command::FAILURE;
        }

        fclose($handle);


        /*
        |--------------------------------------------------------------------------
        | Summary
        |--------------------------------------------------------------------------
        */

        $this->newLine();

        $this->info('======================================');
        $this->info('Real Stock Update Completed');
        $this->info('======================================');

        $this->info("Total CSV rows : {$total}");
        $this->info("Updated        : {$updated}");
        $this->info("Not found      : {$notFound}");
        $this->info("Skipped        : {$skipped}");

        return Command::SUCCESS;
    }
}