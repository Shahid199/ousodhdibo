<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ManufacturingCompany;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\Requisition;
use App\Models\SaveRequisition;
use App\Models\Holiday;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GenerateRequisitionCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * php artisan invoices:generate
     */
    protected $signature = 'requisition:generate';

    /**
     * The console command description.
     */
    protected $description = 'Generate requisition while skipping holidays and Fridays with special Saturday handling';
    
    // protected $holidayDates = [];

    public function __construct()
    {
        parent::__construct(); // 👈 MUST be first line

        // $this->holidayDates = Holiday::where('del', 0)
        //     ->pluck('date')
        //     ->toArray();
    }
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
        '2025-08-05',
        '2025-08-16',
        '2025-09-06',
        '2025-10-01',
        '2025-10-02',
        '2025-12-16',
    
        // 2026
        '2026-02-04',
        '2026-02-21',
        '2026-03-26',
        '2026-05-01',
        '2026-05-14',
        '2026-05-27',
        '2026-05-28',
        '2026-05-29',
        '2026-07-17',
        '2026-07-18',
        '2026-07-19',
        '2026-08-05',
        '2026-08-07',
        '2026-10-21',
        '2026-11-07',
        '2026-12-16',
        '2026-12-25',
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now();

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
            // $fromDate = '2026-04-30 09:04:05';
            // $toDate   = '2026-04-30 22:41:29';

            $this->info("Generating for range:");
            $this->info("From: $fromDate");
            $this->info("To:   $toDate");

            $this->generateReq($fromDate, $toDate);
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

        $this->generateReq($fromDate, $toDate);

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
    private function generateReq($from, $to)
    {
        // DB::table('orders')
        //     ->whereBetween('created_at', [$from, $to])
        //     ->where('status', 'Pending')
        //     ->update(['status' => 'Accepted']);
        // ->update(['status' => 'Accepted']);
        //with pre order system
        // DB::table('orders')
        // ->where('status', 'Pending')
        // ->where(function ($query) use ($from, $to) {
        //     $query->whereBetween('created_at', [$from, $to])
        //           ->orWhere(function ($q) use ($from, $to) {
        //               $q->whereNotNull('order_placed_at')
        //                 ->whereBetween('order_placed_at', [$from, $to]);
        //           });
        // })
        // ->update(['status' => 'Accepted']);
        $this->info("Generating requisition for period: $from to $to");
        $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);
        $preOrderOn = false;
        if (!is_null($preOrder)) {
            $preOrderOn = isPreOrderOn($preOrder);
        }
        try {
            DB::beginTransaction();
            if ($preOrderOn  && !$preOrder->value2) {
                // $orders = Order::select('id')->whereNotNUll('order_placed_at')->whereBetween('order_placed_at', [$from, $to])->where('status', 'Accepted')->pluck('id');
                $orders = Order::select('id')
                ->where('status', 'Accepted')
                ->where(function ($query) use ($from, $to) {
                    $query->whereBetween('order_placed_at', [$from, $to])
                          ->orWhereBetween('created_at', [$from, $to]);
                })
                ->pluck('id');
            } else {
                $orders = Order::select('id')->whereBetween('created_at', [$from, $to])->where('status', 'Accepted')->pluck('id');
            }
            if(count($orders) > 0){
                $requisition = new Requisition();
                $requisition->date = date('Y-m-d');
                $requisition->order_ids = json_encode($orders);
                $requisition->save();
                $saved = $this->saveDatabase($requisition->id);
                DB::commit();
                $this->info("Requisition generated successfully.");
            }
            else $this->warn("No orders found.");
        } catch (\Throwable $th) {
            DB::rollBack();
            \Log::debug($th);
            $this->error("Error generating requisition(req table): " . $th->getMessage());
        }
    }
    private function saveDatabase($id)
    {
        $requisition = Requisition::where('id', $id)->first();
        if ($requisition) {
            // $orderProducts = OrderProduct::with('product','product.product_forms','product.manufacturing_company')->groupBy('product_id')
            //     ->selectRaw('*, sum(quantity) as quantity')
            //     ->whereIn('order_id', json_decode($requisition->order_ids))
            //     ->get();
            
            // $orderProducts = OrderProduct::with([
            //     'product',
            //     'product.product_forms',
            //     'product.manufacturing_company'
            // ])
            // ->selectRaw("
            //     order_products.product_id,
        
            //     SUM(
            //         CASE
            //             WHEN order_products.in_pre_order = 1
            //             THEN order_products.quantity
            //             ELSE 0
            //         END
            //     ) AS preorder_quantity,
        
            //     SUM(
            //         CASE
            //             WHEN order_products.in_pre_order = 0
            //             THEN order_products.quantity
            //             ELSE 0
            //         END
            //     ) AS normal_quantity,
        
            //     COALESCE(
            //         (
            //             SELECT SUM(ip.quantity)
            //             FROM invoice_products ip
            //             INNER JOIN invoices i
            //                 ON i.id = ip.invoice_id
            //             WHERE ip.product_id = order_products.product_id
            //             AND i.status = 'pending'
            //         ),
            //         0
            //     ) AS deliverable_quantity,
            //     MAX(order_products.id) as id
            // ")
            // ->whereIn('order_products.order_id', json_decode($requisition->order_ids))
            // ->groupBy('order_products.product_id')
            // ->get();
            
            $orderProducts = OrderProduct::with([
                'product',
                'product.product_forms',
                'product.manufacturing_company'
            ])
            ->selectRaw('
                *,
                product_id,
                SUM(CASE WHEN in_pre_order = 1 THEN quantity ELSE 0 END) AS preorder_quantity,
                SUM(CASE WHEN in_pre_order = 0 THEN quantity ELSE 0 END) AS normal_quantity,
                MAX(id) as id  -- dummy column for model hydration
            ')
            ->whereIn('order_id', json_decode($requisition->order_ids))
            ->groupBy('product_id')
            ->get();
            $orders = $orderProducts->map(function ($product) {
                $product['product_id'] = $product->product->id;
                // $product['commercial_name'] =  $product->product->product_forms->name." ".$product->product->commercial_name." "."(".$product->product->box_size.$product->product->unit_type.")";
                $product['commercial_name'] =  $product->product->commercial_name;
                $product['product_forms'] =  $product->product->product_forms->name;
                $temp = $product;
                $temp['manufacturing_company_id'] =  $product->product->manufacturing_company->id;
                $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
                $temp['purchase_executive'] = $product->product->manufacturing_company->purchase_executive_id;
                //$temp['stock'] =  $product->product->stock;
                $temp['stock'] =  $product->product->real_stock;
                return $temp;
            });
            $test = collect($orders)->groupBy('manufacturing_company');
            try{
                DB::beginTransaction();
                foreach ($test as $key => $items) {
                    $items = collect($items)->sortBy('commercial_name');
                    $quantity = 0;
                    $stock = 0;
                    $req = 0;
                    $pvp = 0;
                    $sale = 0;
                    foreach ($items as $item) {
                        $saved = new SaveRequisition();
                        $saved->requisitions_id = $id;
                        $saved->company_name = $key;
                        $saved->purchase_executive = $item->purchase_executive;
                        $saved->product_id = $item->product->id;
                        $saved->product_forms = $item->product_forms;
                        $saved->product_name = $item->commercial_name;
                        $saved->order_stock = $item->normal_quantity ?? 0;
                        $saved->preorder_quantity = $item->preorder_quantity ?? 0;
                        $saved->stock_quantity = $item->stock->quantity;
                        if($saved->preorder_quantity > 0 ){
                            // $saved->requisition = $item->stock->quantity > ($item->normal_quantity + $item->preorder_quantity) ? 0 : ($item->normal_quantity + $item->preorder_quantity) - $item->stock->quantity;
                            $saved->requisition = $saved->preorder_quantity;
                        }else{
                            $saved->requisition = $item->stock->quantity > $item->normal_quantity ? 0 : $item->normal_quantity - $item->stock->quantity;
                        }
                        // $saved->purchase_price = $item->stock->last_purchase_price ? $item->stock->last_purchase_price->purchase_price : 0;
                        $saved->purchase_price = $item->stock->unite_price ?? 0.00;
                        $saved->sale_price = $item->product->sale_price;
                        $saved->new_purchase_price = '';
                        $saved->save();
                    }
                }
                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();
                \Log::debug($th);
                $this->error("Error generating requisition(req product): " . $th->getMessage());
            }
        }
    }
}
