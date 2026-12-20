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
use App\Models\Holiday;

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
     protected $holidayDates = [];

    public function __construct()
    {
        parent::__construct(); // 👈 MUST be first line

        $this->holidayDates = Holiday::where('del', 0)
            ->pluck('date')
            ->toArray();
    }
    // protected $holidayDates = [
    //     // 2025
    //     '2025-02-21',
    //     '2025-03-17',
    //     '2025-03-26',
    //     '2025-04-13',
    //     '2025-05-01',
    //     '2025-05-25',
    //     '2025-06-06',
    //     '2025-06-07',
    //     '2025-06-08',
    //     '2025-07-05',
    //     '2025-07-06',
    //     '2025-07-07',
    //     '2025-07-08',
    //     '2025-07-28',
    //     '2025-07-29',
    //     '2025-07-30',
    //     '2025-08-15',
    //     '2025-08-17',
    //     '2025-10-01',
    //     '2025-10-02',
    //     '2025-12-16',
    
    //     // 2026
    //     '2026-02-04',
    //     '2026-02-21',
    //     '2026-03-17',
    //     '2026-03-26',
    //     '2026-04-14',
    //     '2026-05-01',
    //     '2026-05-14',
    //     '2026-05-27',
    //     '2026-05-28',
    //     '2026-05-29',
    //     '2026-07-17',
    //     '2026-07-18',
    //     '2026-07-19',
    //     '2026-08-15',
    //     '2026-08-07',
    //     '2026-10-24',
    //     '2026-10-05',
    //     '2026-12-16',
    //     '2026-12-25',
    // ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now();
        $today1 = date('Y-m-d');
    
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

            // $this->generateInvoices($fromDate, $toDate);
            $this->generateInvoices(
                $fromDate,
                $toDate,
                $today1
            );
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

        // $this->generateInvoices($fromDate, $toDate);
        $this->generateInvoices(
            $fromDate,
            $toDate,
            $today1
        );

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
    // private function generateInvoices($from, $to)
    // {
    //     $this->info("Generating invoices for period: $from to $to");

    //     $shops = Order::whereBetween('created_at', [$from, $to])
    //             ->where('status', 'Accepted')
    //             ->groupBy('shop_id')
    //             ->get();
    //     // $shops = Order::whereBetween('created_at', [$from, $to])
    //     //         ->orWhere(function ($q) use ($from, $to) {
    //     //               $q->whereNotNull('order_placed_at')
    //     //                 ->whereBetween('order_placed_at', [$from, $to]);
    //     //           })
    //     //         ->where('status', 'Accepted')
    //     //         ->groupBy('shop_id')
    //     //         ->get();

    //     if ($shops->isEmpty()) {
    //         $this->warn("No shops found in given range. Nothing to generate.");
    //         return;
    //     }
    //     try {
    //         DB::beginTransaction();
    //         $lastInvoiceId = DB::table('invoices')
    //                         ->lockForUpdate()
    //                         ->max('id') ?? 0;
    //         $nextInvoiceId = $lastInvoiceId + 1;
    //         $invoiceData = [];
    //         $orderData = [];
    //         $productsData = [];
    //         foreach ($shops as $shop) {
    //             $orders = Order::whereBetween('created_at', [$from, $to])
    //                 ->where('status', 'Accepted')
    //                 ->where('shop_id', $shop->shop_id)
    //                 ->pluck('id')
    //                 ->toArray();
    //             $products = OrderProduct::whereIn('order_id', $orders)
    //                 ->leftJoin('real_stocks', 'real_stocks.product_id', '=', 'order_products.product_id')
    //                 ->select(
    //                     'order_products.product_id as products_id',
    //                     // SUM QTY
    //                     DB::raw('SUM(order_products.quantity) AS total_qty'),
    //                     // SINGLE VALUES (same for all rows)
    //                     DB::raw('MAX(order_products.mrp) AS mrp'),
    //                     DB::raw('MAX(order_products.discount) AS discount'),
    //                     DB::raw('MAX(order_products.sale_price) AS sale_price'),
    //                     DB::raw('MAX(real_stocks.unite_price) AS purchase_price'),
    //                     // DISCOUNT AMOUNT PER UNIT
    //                     DB::raw('(MAX(order_products.mrp) - MAX(order_products.sale_price)) AS discount_amount'),
    //                     // TOTAL PURCHASE VALUE
    //                     DB::raw('(SUM(order_products.quantity) * MAX(real_stocks.unite_price)) AS total_purchase'),
    //                     // TOTAL ORDER VALUE (TOTAL SALE)
    //                     DB::raw('(SUM(order_products.quantity) * MAX(order_products.sale_price)) AS total_sale'),
    //                     // TOTAL DISCOUNT VALUE
    //                     DB::raw('(SUM(order_products.quantity) * (MAX(order_products.mrp) - MAX(order_products.sale_price))) AS total_discount'),
    //                     // TOTAL MRP VALUE
    //                     DB::raw('(SUM(order_products.quantity) * MAX(order_products.mrp)) AS total_mrp')
    //                 )
    //                 ->groupBy('order_products.product_id')
    //                 ->get();
    //             $totals = [
    //                 'total_purchase'  => $products->sum('total_purchase'),
    //                 'total_sale'      => $products->sum('total_sale'),
    //                 'total_mrp'       => $products->sum('total_mrp'),
    //                 'total_discount'  => $products->sum('total_discount'),
    //                 'total_qty'       => $products->sum('total_qty'),
    //             ];
    //             // $delvId = Customer::with('zone')->where('user_id', $shop->shop_id)->first()->zone->delivery_man_id ?? 1;
    //             $delvId = Customer::with('area')->where('user_id', $shop->shop_id)->first()->area->delivery_man_id ?? 1;
    //             $orderProducts = OrderProduct::whereIn('order_id', $orders)
    //                         ->selectRaw('
    //                             SUM(quantity) as total_quantity, 
    //                             SUM(sale_price * quantity) as order_amount
    //                         ')
    //                         ->first();
    //             $totalQuantity = $orderProducts->total_quantity ?? 0;
    //             $orderAmount = $orderProducts->order_amount ?? 0;
    //             $totalAmount = ($totals['total_sale'] - floor($totals['total_sale'])) <= 0.50
    //                 ? floor($totals['total_sale'])
    //                 : ceil($totals['total_sale']);
    //             $invoiceData[] = [
    //                 'id' => $nextInvoiceId,
    //                 'date' => date('Y-m-d'),
    //                 'shop_id' => $shop->shop_id,
    //                 'total_quantity' => $totals['total_qty'],
    //                 'total_mrp' => $totals['total_mrp'],
    //                 'total_discount_amount' => $totals['total_discount'],
    //                 'total_amount'  => $totals['total_sale'],
    //                 'order_amount'   => $totals['total_sale'],
    //                 'delivered_amount_after_discount'   => $totals['total_sale'],
    //                 'delivered_amount_after_round' => $totalAmount, 
    //                 'shop_orders'    => json_encode($orders),
    //                 'status'         => 'Pending',
    //                 'delivery_man_id'=> $delvId
    //             ];
    //             foreach ($products as $product) {
    //                 $productsData[] = [
    //                     'invoice_id' => $nextInvoiceId,
    //                     'product_id'   => $product->products_id,
    //                     'total_quantity' =>$product->total_qty,
    //                     'delivered_quantity' =>$product->total_qty,
    //                     'purchase_price' => $product->purchase_price,
    //                     'mrp' => $product->mrp,
    //                     'discount' => $product->discount,
    //                     'discount_amount' => $product->discount_amount,
    //                     'sale_price' => $product->sale_price,
    //                     'total_ordered' => $product->total_sale,
    //                 ];
    //             }
    //             foreach ($orders as $order) {
    //                 $orderData[] = [
    //                     'invoice_id' => $nextInvoiceId,
    //                     'order_id'   => $order
    //                 ];
    //             }
    //             $nextInvoiceId++;
    //         }
    //         DB::table('invoices')->insert($invoiceData);
    //         DB::table('invoice_order')->insert($orderData);
    //         DB::table('invoice_products')->insert($productsData);
    //         DB::commit();
    //         $this->info("Invoices generated successfully.");
    //     } catch (\Throwable $th) {
    //         DB::rollBack();
    //         \Log::error($th);
    //         $this->error("Error generating invoices: " . $th->getMessage());
    //     }
    // }


    private function getDiscount($shopId, $total_sale)
    {
        $today = Carbon::now();
        $monthNumber = $today->month;
        $startOfMonth = $today->startOfMonth()->toDateString();
        $endOfMonth   = $today->endOfMonth()->toDateString();
        
        $hasInvoiceThisMonth = DB::table('invoices')
            ->where('shop_id', $shopId)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->exists();
    
        // Get active offers ordered by amount ascending
        $offers = Offer::where('status', 1)->orderBy('id', 'asc')->get();
    
        $discountPercent = 0.00;
        $type = 0;
        if($offers->isNotEmpty()){
            $firstOffer = $offers->first();
            $secondOffer = $offers->count() > 1 ? $offers[1] : null;
            if($total_sale >= $firstOffer->amount && $firstOffer->status == 1){
                $type = 1;
                $discountPercent = $firstOffer->discount;
            } elseif (!$hasInvoiceThisMonth && $secondOffer && $monthNumber >= $secondOffer->starting_month && $secondOffer->status == 1) {
                $type = 2;
                $discountPercent = $secondOffer->discount;
            }
        }
        if($discountPercent > 0.00){
            $user = User::find($shopId);
            $template = NotificationType::find(12);
            $replace = [
                '{{customer}}' => $user->name,
                '{{amount}}' => number_format($firstOffer->amount, 2),
                '{{discount}}' => number_format($firstOffer->discount, 2),
            ];
    
            $bodyText = strtr($template->content, $replace);
    
            $data = [
                'name' => $template->name,
                'description' => $bodyText,
            ];
            
            if ($user->fcm_token)
            {
                $notification = new Notification();
                $notification->name = $data['name'];
                $notification->description = $data['description'];
                $notification->user_id = $user->id;
                $notification->save();
    
                // Call your artisan command
                Artisan::call('curehealth:sendpushnotification', [
                    'token' => $user->fcm_token,
                    'body'  => [$data['name'],$data['description']], // pass name + description
                ]);
            }
        }
        // return [$discountPercent ?? 0.00 , $type];
        return [
            'discountPercent' => (float) ($discountPercent ?? 0.00),
            'type' => $type,
        ];
    }
    /* ---------------- Invoice Logic ---------------- */
    private function generateInvoices(Carbon $from, Carbon $to, Carbon $invoiceDate)
    {
        $this->info("Generating invoices for period: {$from->toDateTimeString()} to {$to->toDateTimeString()} | Invoice Date: {$invoiceDate->toDateString()}");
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
                    ->whereDoesntHave('invoice')
                    ->pluck('id')
                    ->toArray();
                if(count($orders) == 0) continue;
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
                        DB::raw('MAX(real_stocks.unite_price) AS purchase_price'),
                        // DISCOUNT AMOUNT PER UNIT
                        DB::raw('(MAX(order_products.mrp) - MAX(order_products.sale_price)) AS discount_amount'),
                        // TOTAL PURCHASE VALUE
                        DB::raw('(SUM(order_products.quantity) * MAX(real_stocks.unite_price)) AS total_purchase'),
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
                $discountData = $this->getDiscount($shop->shop_id,$totals['total_sale']);
                // $additional_discount = $this->getDiscount($shop->shop_id,$totals['total_sale']);
                $additional_discount = $discountData['discountPercent'];
                $discount_type = $discountData['type'];
                $additional_discount_amount = round(($totals['total_sale'] * $additional_discount) / 100, 2) ?? 0.00;
                $totalAmount = $totals['total_sale'] - $additional_discount_amount;
                $delvId = Customer::with('area')->where('user_id', $shop->shop_id)->first()->area->delivery_man_id ?? 1;
                $orderProducts = OrderProduct::whereIn('order_id', $orders)
                            ->selectRaw('
                                SUM(quantity) as total_quantity, 
                                SUM(sale_price * quantity) as order_amount
                            ')
                            ->first();
                $totalQuantity = $orderProducts->total_quantity ?? 0;
                $orderAmount = $orderProducts->order_amount ?? 0;
                // $totalAmount = ($totals['total_sale'] - floor($totals['total_sale'])) <= 0.50
                //     ? floor($totals['total_sale'])
                //     : ceil($totals['total_sale']);
                
                $totalAmount = ($totalAmount - floor($totalAmount)) <= 0.50
                    ? floor($totalAmount)
                    : ceil($totalAmount);
                $invoiceData[] = [
                    'id' => $nextInvoiceId,
                    'date' => $invoiceDate->toDateString(),
                    'shop_id' => $shop->shop_id,
                    'total_quantity' => $totals['total_qty'],
                    'total_mrp' => $totals['total_mrp'],
                    'total_discount_amount' => $totals['total_discount'],
                    'total_amount'  =>  $totals['total_sale'],
                    'order_amount'   => $totals['total_sale'],
                    // 'delivered_amount_after_discount'   => $totals['total_sale'],
                    // 'delivered_amount_after_round' => $totalAmount,
                    'discount_type' => $discount_type,
                    'addi_discount' => $additional_discount,
                    'addi_discount_amount' => $additional_discount_amount,
                    'delivered_amount_after_discount'   => $totals['total_sale'] - $additional_discount_amount,
                    'delivered_amount_after_round' => $totalAmount, 
                    'shop_orders'    => json_encode($orders),
                    'status'         => 'Pending',
                    'delivery_man_id'=> $delvId,
                    'created_at' => $invoiceDate,
                    'updated_at' => $invoiceDate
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
