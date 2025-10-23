<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class GenerateTopLists extends Command
{
    protected $signature = 'toplists:generate';
    protected $description = 'Generate toplists and toplist_invoices based on today\'s invoices';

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
