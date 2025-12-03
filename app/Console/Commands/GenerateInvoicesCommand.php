<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Invoice;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use JsonException;

class GenerateInvoicesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * php artisan invoices:generate
     */
    protected $signature = 'invoices:generate';

    /**
     * The console command description.
     */
    protected $description = 'Generate invoices while skipping holidays and Fridays with special Saturday handling';

    /**
     * Hard-coded holiday calendar (for example purposes).
     */
    protected $holidayDates = [
        // 2025
        '2025-02-21',
        '2025-03-17',
        '2025-03-26',
        '2025-04-13',
        '2025-05-01',
        '2025-05-25',
        '2025-06-06',
        '2025-06-07',
        '2025-06-08',
        '2025-07-05',
        '2025-07-06',
        '2025-07-07',
        '2025-07-08',
        '2025-07-28',
        '2025-07-29',
        '2025-07-30',
        '2025-08-15',
        '2025-08-17',
        '2025-10-01',
        '2025-10-02',
        '2025-12-16',
        '2025-12-25',
    
        // 2026
        '2026-02-21',
        '2026-03-17',
        '2026-03-26',
        '2026-04-14',
        '2026-05-01',
        '2026-05-14',
        '2026-05-27',
        '2026-05-28',
        '2026-05-29',
        '2026-07-17',
        '2026-07-18',
        '2026-07-19',
        '2026-08-15',
        '2026-08-07',
        '2026-10-24',
        '2026-10-05',
        '2026-12-16',
        '2026-12-25',
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now();
         $today1 = date('Y-m-d');
        // $today = Carbon::parse("2024-03-02");
        // $today1 = Carbon::parse("2024-03-02");

        // Check if any invoice already generated for today & delete
        // try{
        //     DB::beginTransaction();
        //     $existingInvoices = DB::table('invoices')
        //         ->where('date', $today1)
        //         ->pluck('id')
        //         ->toArray();
        //     if (!empty($existingInvoices)) {
        //         $this->info("Deleting existing invoices for $today1...");
        //         DB::table('invoice_order')
        //             ->whereIn('invoice_id', $existingInvoices)
        //             ->delete();
        //         DB::table('invoices')
        //             ->whereIn('id', $existingInvoices)
        //             ->delete();
        //     }
        //     $this->info("Old invoices removed. Generating fresh invoices...");
        //     DB::commit();
        // }catch (\Throwable $th) {
        //     DB::rollBack();
        //     \Log::error($th);
        //     $this->error($th->getMessage());
        // }
    
        // 1️⃣ Check if today is Friday or holiday
        if ($today->isFriday()) {
            $this->warn("Today is Friday. Skipping generation.");
            return 0;
        }
        if ($this->isHoliday($today)) {
            $this->warn("Today ({$today->toDateString()}) is a holiday. Skipping generation.");
            return 0;
        }
        // 2️⃣ Special case: Saturday
        if ($today->isSaturday()) {
            if ($this->isHoliday($today)) {
                $this->warn("Saturday is a holiday. Skipping generation.");
                return 0;
            }

            $this->info("Saturday detected. Handling special range.");

            // Start from Thursday
            $fromDateCursor = $this->findLastWorkingDay($today->copy()->subDays(2));

            $fromDate = $fromDateCursor->format('Y-m-d') . ' 07:01:00';
            $toDate   = $today->format('Y-m-d') . ' 07:00:59';

            $this->info("Generating for range:");
            $this->info("From: $fromDate");
            $this->info("To:   $toDate");

            $this->generateInvoices($fromDate, $toDate);
            return 0;
        }

        // 3️⃣ All other working days
        $cursorDate = $this->findLastWorkingDay($today->copy()->subDay());
        $back = $today->diffInDays($cursorDate);

        $fromDate = $cursorDate->format('Y-m-d') . ' 07:01:00';
        $toDate   = $today->format('Y-m-d') . ' 07:00:59';

        $this->info("Calculated daily range with $back day(s) gap:");
        $this->info("From: $fromDate");
        $this->info("To:   $toDate");

        $this->generateInvoices($fromDate, $toDate);

        return 0;
    }

    /**
     * Checks if a given date is a holiday.
     */
    private function isHoliday(Carbon $date): bool
    {
        return in_array($date->format('Y-m-d'), $this->holidayDates);
    }

    /**
     * Finds the last working day before a given date,
     * skipping holidays and Fridays.
     */
    private function findLastWorkingDay(Carbon $start): Carbon
    {
        $cursor = $start->copy();

        while ($cursor->isFriday() || $this->isHoliday($cursor)) {
            $this->info("Skipping non-working day (holiday or Friday): " . $cursor->format('Y-m-d'));
            $cursor->subDay();
        }

        return $cursor;
    }

    /**
     * Actual invoice generation logic (your existing logic here).
     */
    private function generateInvoices($from, $to)
    {
        $this->info("Generating invoices for period: $from to $to");

        $shops = Order::whereBetween('created_at', [$from, $to])
            ->where('status', 'Accepted')
            ->groupBy('shop_id')
            ->get();

        if ($shops->isEmpty()) {
            $this->warn("No shops found in given range. Nothing to generate.");
            return;
        }
        try {
            DB::beginTransaction();
            $lastInvoiceId = DB::table('invoices')
                            ->lockForUpdate()
                            ->max('id') ?? 0;
            $nextInvoiceId = $lastInvoiceId + 1;
            $invoiceData = [];
            $orderData = [];
            $productsData = [];
            foreach ($shops as $shop) {
                $orders = Order::whereBetween('created_at', [$from, $to])
                    ->where('status', 'Accepted')
                    ->where('shop_id', $shop->shop_id)
                    ->pluck('id')
                    ->toArray();
                $products = OrderProduct::whereIn('order_id', $orders)
                    ->leftJoin('real_stocks', 'real_stocks.product_id', '=', 'order_products.product_id')
                    ->select(
                        'order_products.product_id as products_id',
                        // SUM QTY
                        DB::raw('SUM(order_products.quantity) AS total_qty'),
                        // SINGLE VALUES (same for all rows)
                        DB::raw('MAX(order_products.mrp) AS mrp'),
                        DB::raw('MAX(order_products.discount) AS discount'),
                        DB::raw('MAX(order_products.sale_price) AS sale_price'),
                        DB::raw('MAX(real_stocks.unit_price) AS purchase_price'),
                        // DISCOUNT AMOUNT PER UNIT
                        DB::raw('(MAX(order_products.mrp) - MAX(order_products.sale_price)) AS discount_amount'),
                        // TOTAL PURCHASE VALUE
                        DB::raw('(SUM(order_products.quantity) * MAX(real_stocks.unit_price)) AS total_purchase'),
                        // TOTAL ORDER VALUE (TOTAL SALE)
                        DB::raw('(SUM(order_products.quantity) * MAX(order_products.sale_price)) AS total_sale'),
                        // TOTAL DISCOUNT VALUE
                        DB::raw('(SUM(order_products.quantity) * (MAX(order_products.mrp) - MAX(order_products.sale_price))) AS total_discount'),
                        // TOTAL MRP VALUE
                        DB::raw('(SUM(order_products.quantity) * MAX(order_products.mrp)) AS total_mrp')
                    )
                    ->groupBy('order_products.product_id')
                    ->get();
                $totals = [
                    'total_purchase'  => $products->sum('total_purchase'),
                    'total_sale'      => $products->sum('total_sale'),
                    'total_mrp'       => $products->sum('total_mrp'),
                    'total_discount'  => $products->sum('total_discount'),
                    'total_qty'       => $products->sum('total_qty'),
                ];
                $delvId = Customer::with('zone')->where('user_id', $shop->shop_id)->first()->zone->delivery_man_id ?? 1;
                $orderProducts = OrderProduct::whereIn('order_id', $orders)
                            ->selectRaw('
                                SUM(quantity) as total_quantity, 
                                SUM(sale_price * quantity) as order_amount
                            ')
                            ->first();
                $totalQuantity = $orderProducts->total_quantity ?? 0;
                $orderAmount = $orderProducts->order_amount ?? 0;
                $totalAmount = ($totals['total_sale'] - floor($totals['total_sale'])) <= 0.50
                    ? floor($totals['total_sale'])
                    : ceil($totals['total_sale']);
                $invoiceData[] = [
                    'id' => $nextInvoiceId,
                    'date' => date('Y-m-d'),
                    'shop_id' => $shop->shop_id,
                    'total_quantity' => $totals['total_qty'],
                    'total_mrp' => $totals['total_mrp'],
                    'total_discount_amount' => $totals['total_discount'],
                    'total_amount'  => $totals['total_sale'],
                    'order_amount'   => $totals['total_sale'],
                    'delivered_amount_after_discount'   => $totals['total_sale'],
                    'delivered_amount_after_round' => $totalAmount, 
                    'shop_orders'    => json_encode($orders),
                    'status'         => 'Pending',
                    'delivery_man_id'=> $delvId
                ];
                foreach ($products as $product) {
                    $productsData[] = [
                        'invoice_id' => $nextInvoiceId,
                        'product_id'   => $product->products_id,
                        'total_quantity' =>$product->total_qty,
                        'delivered_quantity' =>$product->total_qty,
                        'purchase_price' => $product->purchase_price,
                        'mrp' => $product->mrp,
                        'discount' => $product->discount,
                        'discount_amount' => $product->discount_amount,
                        'sale_price' => $product->sale_price,
                        'total_ordered' => $product->total_sale,
                    ];
                }
                foreach ($orders as $order) {
                    $orderData[] = [
                        'invoice_id' => $nextInvoiceId,
                        'order_id'   => $order
                    ];
                }
                $nextInvoiceId++;
            }
            DB::table('invoices')->insert($invoiceData);
            DB::table('invoice_order')->insert($orderData);
            DB::table('invoice_products')->insert($productsData);
            DB::commit();
            $this->info("Invoices generated successfully.");
        } catch (\Throwable $th) {
            DB::rollBack();
            \Log::error($th);
            $this->error("Error generating invoices: " . $th->getMessage());
        }
    }
}
