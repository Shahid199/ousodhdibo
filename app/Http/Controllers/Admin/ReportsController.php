<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Zone;
use App\Models\DeliveryMan;
use App\Models\TransactionHead;
use App\Models\Invoice;
use App\Models\ManufacturingCompany;
use App\Models\Order;
use App\Models\InvoiceOrder;
use App\Models\Product;
use App\Models\OrderProduct;
// use App\Models\InvoiceProduct;
use App\Models\ProductForm;
use App\Models\TransactionBalance;
use App\Models\Transaction;
use App\Models\TopList;
use App\Models\StockDaily;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use Carbon\Carbon;
use stdClass;

class ReportsController extends Controller
{
    public $viewName = 'admin.reports';
    public $rq;
    public function __construct(Request $request)
    {
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', '180');
        $this->rq = $request;
    }
    public function stock(Request $request)
    {
        if ($request->ajax()) {

            $query = DB::table('stock_backups as sb')
                ->selectRaw('sb.*,CONCAT(p.commercial_name," (",p.box_size,p.unit_type,")") product_name, p.product_forms_id, p.manufacturing_company_id,pf.name as pf_name, mc.name as mc_name')
                ->join('products as p', 'p.id', '=', 'sb.product_id')
                ->join('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id')
                ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                ->orderBy('sb.product_id');

            $table = DataTables::of($query);
            $table->filterColumn('product_id', function ($query, $keyword) {
                $query->where('sb.product_id', $keyword);
            });
            $table->filterColumn('product_name', function ($query, $keyword) {
                $query->where('p.commercial_name', 'like', '%' . $keyword . '%');
            });
            $table->editColumn('product_name', function ($row) {
                return "{$row->pf_name} {$row->product_name} <br/>{$row->mc_name}";
            });
            $table->addColumn('starting_stock', function ($stock) {
                return $stock->current_stock + $stock->order_amount + $stock->pre_order_amount;
            });

            $table->filterColumn('current_stock', function ($query, $keyword) {
                if ($keyword == "-1") {
                    $query->where('current_stock', '<=', $keyword);
                } else if ($keyword == "1") {
                    $query->where('current_stock', '>=', $keyword);
                } else if ($keyword == "0") {
                    $query->where('current_stock', '=', $keyword);
                }
            });
            $table->rawColumns(['product_name']);
            return $table->make(true);
        }

        return view("{$this->viewName}.stock");
    }
    // public function stock(Request $request)
    // {
    //     if ($request->ajax()) {

    //     }
    //     $q = DB::table('stock_backups as sb')
    //     ->selectRaw('sb.*,CONCAT(p.commercial_name," (",p.box_size,p.unit_type,")") product_name, p.product_forms_id, p.manufacturing_company_id')
    //     ->join('products as p','p.id','=','sb.product_id')
    //     ->orderBy('sb.product_id');

    //     $data = $q->get();
    //     // $data = $q->paginate(50);

    //     $form_ids = array_unique(array_column($data->toArray(), 'product_forms_id'));
    //     $forms = ProductForm::select('id','name')->whereIn('id', $form_ids)->get();
    //     $company_ids = array_unique(array_column($data->toArray(), 'manufacturing_company_id'));
    //     $companies = ManufacturingCompany::select('name','id')->whereIn('id',$company_ids)->get();
    //     $data->transform(function ($item) use ($forms, $companies) {
    //         $p = $forms->where('id', $item->product_forms_id)->first();
    //         $pForm = $p->name ?? "";
    //         $c = $companies->where('id', $item->manufacturing_company_id)->first();

    //         $item->product_name = $pForm . " {$item->product_name}";
    //         $item->company = $c->name ?? "";
    //         return $item;
    //     });

    //     return view("{$this->viewName}.stock", compact('data'));
    // }

    public function stock_regenerate()
    {
        Artisan::call('curehealth:stock_backup');

        return redirect()->back()->with('success', 'Regenrated successfully');
    }


    public function order_sales()
    {
        // $query = Order::with(['products' => function($query){
        //     $query->select("*")
        //     ->selectRaw('quantity - (IFNULL(short,0) + IFNULL(`return`,0)) as final_qty');
        // }, 'products.product_stock'])->where('status', Order::STATUS_SELECT['Completed'])->orderByDesc('id');
        $query = DB::table('orders as o')->join('order_products as op', 'o.id', '=', 'op.order_id')
            ->select("o.*")
            ->selectRaw('SUM(o.amount) as order_amount, op.order_id,op.product_id,op.quantity,op.short,op.return,op.price,op.mrp,op.current_price,op.purchase,op.discount,op.sale_price,
        op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)) as final_qty,
        SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as sale_amount,
        SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount,
        IF(op.current_price != 0,SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) - SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))),0) as profits
        ')
            ->where('o.status', '=', Order::STATUS_SELECT['Completed'])
            ->groupBy('o.id')
            ->orderByDesc('o.id');
        $data = collect();
        $totals = collect(['order_amount' => 0, 'sale_amount' => 0, 'product_purchase_amount' => 0, 'profits' => 0]);
        $has_query = false;
        if ($this->rq->order_id) {
            $has_query = true;
            $query->where('o.id', $this->rq->order_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('o.created_at', '>=', $this->rq->start_date . " 00:00:00");
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('o.created_at', '<=', $this->rq->end_date . " 23:59:59");
        }
        if ($has_query) {
            $data = $query->get();
            $data->transform(function ($order) use ($totals) {
                $totals['order_amount'] += $order->order_amount;
                $totals['sale_amount'] += $order->sale_amount;
                $totals['product_purchase_amount'] += $order->product_purchase_amount;
                $totals['profits'] += $order->profits;

                return $order;
            });
        } else {
            $data = $query->paginate(50);
            $data->through(function ($order) use ($totals) {
                $totals['order_amount'] += $order->order_amount;
                $totals['sale_amount'] += $order->sale_amount;
                $totals['product_purchase_amount'] += $order->product_purchase_amount;
                $totals['profits'] += $order->profits;

                return $order;
            });
        }
        $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 50;
        }

        $query = $this->rq->query();
        return view("{$this->viewName}.order_sales", compact('data', 'totals', 'page', 'query', 'has_query'));
    }

    public function order_sales_download()
    {
        // $query = Order::with(['products', 'products.product_stock'])->where('status', ORDER::STATUS_SELECT['Completed'])->orderByDesc('id');
        $query = DB::table('orders as o')->join('order_products as op', 'o.id', '=', 'op.order_id')
            ->select("o.*")
            ->selectRaw('SUM(o.amount) as order_amount, op.order_id,op.product_id,op.quantity,op.short,op.return,op.price,op.mrp,op.current_price,op.purchase,op.discount,op.sale_price,
        op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)) as final_qty,
        SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as sale_amount,
        SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount,
        IF(op.current_price != 0,SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) - SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))),0) as profits
        ')
            ->where('o.status', '=', Order::STATUS_SELECT['Completed'])
            ->groupBy('o.id')
            ->orderByDesc('o.id');
        $filename = 'order_sales_report' . '_' . date('Y-m-d');
        $totals = collect(['order_amount' => 0, 'sale_amount' => 0, 'product_purchase_amount' => 0, 'profits' => 0]);
        if ($this->rq->order_id) {
            $query->where('o.id', $this->rq->order_id);
            $filename = $filename . "_" . $this->rq->order_id;
        }
        if ($this->rq->start_date) {
            $query->where('o.order_date', '>=', $this->rq->start_date);
            $filename = $filename . "_" . $this->rq->start_date;
        }
        if ($this->rq->end_date) {
            $query->where('o.order_date', '<=', $this->rq->end_date);
            $filename = $filename . "_" . $this->rq->end_date;
        }
        $filename .= ".csv";
        $i = 0;
        $callback = function () use ($totals, $query, &$i) {

            $columns = [
                "SL",
                "Date",
                "Order ID",
                "Order amount (৳)",
                "Sales amount (৳)",
                "Purchase amount (৳)",
                "Profit (৳)"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($orders) use ($totals, $file, &$i) {
                $orders->transform(function ($order) use ($totals, $file, &$i) {
                    $totals['order_amount'] += $order->amount;
                    $totals['sale_amount'] += $order->sale_amount;
                    $totals['product_purchase_amount'] += $order->product_purchase_amount;
                    $totals['profits'] += $order->profits;
                    $columns = [
                        ++$i,
                        $order->created_at,
                        $order->id,
                        $order->amount,
                        $order->sale_amount,
                        $order->product_purchase_amount,
                        $order->profits,
                    ];
                    fputcsv($file, $columns);

                    // return $order;
                });
            });

            fputcsv($file, [
                "", "",
                "Totals",
                $totals['order_amount'],
                $totals['sale_amount'],
                $totals['product_purchase_amount'],
                $totals['profits'],
            ]);
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }

    //invoices
    public function invoice_sales_old()
    {
        $delivery_men = DeliveryMan::query()->get();
        $shops = Cache::remember('active_shops_list', 86400, function () {
            return Customer::where('status', Customer::STATUS_SELECT["Active"])
            ->join('users as u','customers.user_id','=','u.id')
            ->select('customers.*', 'u.phone as shop_phone')
            ->get();
        });
        $query = DB::table('invoices as i')
            ->select('i.id','i.status as in_status','d.name as dname','d.phone as dphone','d.code as dcode','c.shop_name as shop_name','u.phone as shop_phone','u.id as shop_id',DB::raw('ROUND(i.total_amount,2) AS total_amount'),'i.return_amount','i.order_amount','i.short_amount','i.date','i.discount', DB::raw('ROUND(i.order_amount - i.short_amount,2) AS after_short'),DB::raw('ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) AS discount_amount'), 'io.invoice_id', 'io.order_id', "o.shop_order_number", "o.profit", "o.amount", "o.order_date", "op.product_id")
            ->selectRaw('        
        ROUND(i.order_amount-i.return_amount) as sale_amount,
        SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount
        ')
            ->join('invoice_order as io', 'i.id', '=', 'io.invoice_id')
            ->join('orders as o', 'io.order_id', '=', 'o.id')
            ->join('order_products as op', 'op.order_id', '=', 'o.id')
            ->join('customers as c', 'c.user_id', '=', 'i.shop_id')
            ->join('users as u', 'c.user_id', '=', 'u.id')
            ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
            ->whereNotIn('i.id', [477885, 477839, 477809, 477802, 477760, 477709, 477706, 477694, 477625, 477622, 477104, 476276])
            ->groupBy('i.id')
            ->orderByDesc('i.id');
        $data = collect();
        $totals = collect(['order_amount' => 0, 'sale_amount' => 0, 'return_amount' => 0.00, 'product_purchase_amount' => 0, 'profit' => 0, 'discount' => 0.00,'subtotal' => 0.00,'short_amount' => 0.00]);
        $has_query = false;
        if ($this->rq->invoice_id) {
            $has_query = true;
            $query->where('i.id', $this->rq->invoice_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('i.date', '>=', $this->rq->start_date);
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('i.date', '<=', $this->rq->end_date);
        }
        if ($this->rq->shop_id) {
            $has_query = true;
            $query->where('u.id', '=', $this->rq->shop_id);
        }
        if ($this->rq->del_id) {
            $has_query = true;
            $query->where('i.delivery_man_id', '=', $this->rq->del_id);
        }
        if($has_query == true){
            $data = $query->get();
        }
        else 
            $data = $query->paginate(1000);
            foreach($data as $row){
                $invoice_id = (int)$row->id;
                $dis = 0.00;
                $d1 = 0.00;
                $sub = 0.00;
                $dis=round($row->discount_amount);
                // $d1=$row->after_short;
                $d1 = round($row->order_amount - $row->short_amount);
                $row->subtotal = round($d1-$dis);
                // $afterDis = round($d1 - $dis);
                $sub=round(($d1-$dis),0,PHP_ROUND_HALF_UP);
                
                // $row->sale_amount = round(round($d1-$dis)-$row->return_amount);
                $row->sale_amount = round($row->subtotal - $row->return_amount,0,PHP_ROUND_HALF_UP);
                
                // if($row->order_amount - $row->short_amount != 0 && $afterDis - $row->return_amount != 0){
                //     $row->product_purchase_amount = $row->product_purchase_amount;
                //  }
                //  else{
                //      $row->sale_amount = 0.00;
                //      $row->product_purchase_amount = 0.00;
                //  }
                if($row->in_status == "Full Short" || $row->in_status == "Full Return"){
                    $row->sale_amount = 0.00;
                    $row->product_purchase_amount = 0.00;
                }
                else{
                    if($row->order_amount-$row->short_amount!=0 && $row->order_amount-$row->return_amount!=0){
                        $row->product_purchase_amount = $row->product_purchase_amount;
                     }
                     else{
                         $row->sale_amount = 0.00;
                         $row->product_purchase_amount = 0.00;
                     }
                }
            $row->profit = $row->sale_amount - $row->product_purchase_amount;
            $totals['order_amount'] += $row->order_amount;
            $totals['short_amount'] += $row->short_amount;
            $totals['discount'] += $dis;
            $totals['subtotal'] += $row->subtotal;
            $totals['return_amount'] += $row->return_amount;
            $totals['sale_amount'] += $row->sale_amount;
            $totals['product_purchase_amount'] += $row->product_purchase_amount;
            $totals['profit'] += $row->profit;
            }
       $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 1000;
        }
       $query = $this->rq->query();
        return view("{$this->viewName}.invoice_sales", compact('data', 'totals', 'page', 'query', 'has_query','shops','delivery_men'));
    }
    
    
    public function invoice_sales()
    {
        $delivery_men = DeliveryMan::query()->get();
        $shops = Cache::remember('active_shops_list', 86400, function () {
            return Customer::where('status', Customer::STATUS_SELECT["Active"])
            ->join('users as u','customers.user_id','=','u.id')
            ->select('customers.*', 'u.phone as shop_phone')
            ->get();
        });
        $query = DB::table('invoices as i')
                ->select('i.*','d.name as dname','d.phone as dphone','d.code as dcode','c.shop_name as shop_name','u.phone as shop_phone')
                ->join('customers as c', 'c.user_id', '=', 'i.shop_id')
                ->join('users as u', 'c.user_id', '=', 'u.id')
                ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
                ->groupBy('i.id')
                ->orderByDesc('i.id');
        $data = collect();
        $totals = collect(['order_amount' => 0, 'sale_amount' => 0, 'return_amount' => 0.00, 'product_purchase_amount' => 0, 'profit' => 0, 'discount' => 0.00,'subtotal' => 0.00,'short_amount' => 0.00]);
        $has_query = false;
        if ($this->rq->invoice_id) {
            $has_query = true;
            $query->where('i.id', $this->rq->invoice_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('i.date', '>=', $this->rq->start_date);
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('i.date', '<=', $this->rq->end_date);
        }
        if ($this->rq->shop_id) {
            $has_query = true;
            $query->where('u.id', '=', $this->rq->shop_id);
        }
        if ($this->rq->del_id) {
            $has_query = true;
            $query->where('i.delivery_man_id', '=', $this->rq->del_id);
        }
        if($has_query == true){
            $data = $query->get();
        }
        else 
            $data = $query->paginate(1000);
        foreach($data as $row){
            $invoice_id = (int)$row->id;
            $row->total_purchase = DB::table('invoice_products as ip')
                                    ->select(DB::raw('SUM(ip.purchase_price * ip.delivered_quantity) as total_purchase'))
                                    ->where('ip.invoice_id','=',$invoice_id)
                                    ->first()->total_purchase ?? 0.00;
            if($row->total_amount > 0.00)
                $row->profit = $row->delivered_amount_after_round - $row->total_purchase;
            else 
                $row->profit = 0.00;
            $row->subtotal = $row->order_amount - $row->short_amount - $row->addi_discount_amount;
            $totals['order_amount'] += $row->order_amount;
            $totals['short_amount'] += $row->short_amount;
            $totals['discount'] += $row->addi_discount_amount;
            $totals['subtotal'] += $row->subtotal;
            $totals['return_amount'] += $row->return_amount;
            $totals['sale_amount'] += $row->delivered_amount_after_round;
            $totals['product_purchase_amount'] += $row->total_purchase;
            $totals['profit'] += $row->profit;
        }
       $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 1000;
        }
       $query = $this->rq->query();
        return view("{$this->viewName}.invoice_sales", compact('data', 'totals', 'page', 'query', 'has_query','shops','delivery_men'));
    }
    

    public function invoice_sales_download()
    {
        $delivery_men = DeliveryMan::query()->get();
        $shops = Cache::remember('active_shops_list', 86400, function () {
            return Customer::where('status', Customer::STATUS_SELECT["Active"])
            ->join('users as u','customers.user_id','=','u.id')
            ->select('customers.*', 'u.phone as shop_phone')
            ->get();
        });
        $query = DB::table('invoices as i')
                ->select('i.*','d.name as dname','d.phone as dphone','d.code as dcode','c.shop_name as shop_name','u.phone as shop_phone')
                ->join('customers as c', 'c.user_id', '=', 'i.shop_id')
                ->join('users as u', 'c.user_id', '=', 'u.id')
                ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
                ->groupBy('i.id')
                ->orderByDesc('i.id');
        $data = collect();
        $totals = collect(['order_amount' => 0, 'sale_amount' => 0, 'return_amount' => 0.00, 'product_purchase_amount' => 0, 'profit' => 0, 'discount' => 0.00,'subtotal' => 0.00,'short_amount' => 0.00]);
        $has_query = false;
        if ($this->rq->invoice_id) {
            $has_query = true;
            $query->where('i.id', $this->rq->invoice_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('i.date', '>=', $this->rq->start_date);
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('i.date', '<=', $this->rq->end_date);
        }
        if ($this->rq->shop_id) {
            $has_query = true;
            $query->where('u.id', '=', $this->rq->shop_id);
        }
        if ($this->rq->del_id) {
            $has_query = true;
            $query->where('i.delivery_man_id', '=', $this->rq->del_id);
        }
        $filename = 'invoice_sales_' . now()->format('Y_m_d_His') . '.csv';
        $i = 0;
        $totals = collect([
            'invoice_amount' => 0.00,
            'sale_amount' => 0.00,
            'return_amount' => 0.00,
            'product_purchase_amount' => 0.00,
            'profit' => 0,
            'discount' => 0.00,
            'subtotal' => 0.00,
            'short_amount' => 0.00
        ]);
        $callback = function () use ($totals, &$query, &$i) {
            $columns = [
                "SL",
                "Date",
                "Shop Info",
                "Invoice id",
                "Invoice amount (৳)",
                "Discount (%)",
                "Short amount (৳)",
                "Return amount (৳)",
                "Sales amount (৳)",
                "Product purchase amount (৳)",
                "Profit (৳)"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($invoices) use ($totals, $file, &$i) {

                $invoices->transform(function ($row) use ($totals, $file, &$i) {
                    $invoice_id = (int)$row->id;
                    $row->total_purchase = DB::table('invoice_products as ip')
                                    ->select(DB::raw('SUM(ip.purchase_price * ip.delivered_quantity) as total_purchase'))
                                    ->where('ip.invoice_id','=',$invoice_id)
                                    ->first()->total_purchase ?? 0.00;
                    if($row->total_amount > 0.00)
                        $row->profit = $row->delivered_amount_after_round - $row->total_purchase;
                    else 
                        $row->profit = 0.00;
                    $row->subtotal = $row->order_amount - $row->short_amount - $row->addi_discount_amount;
                    $totals['invoice_amount'] += $row->order_amount;
                    $totals['short_amount'] += $row->short_amount;
                    $totals['discount'] += $row->addi_discount_amount;
                    $totals['return_amount'] += $row->return_amount;
                    $totals['sale_amount'] += $row->delivered_amount_after_round;
                    $totals['product_purchase_amount'] += $row->total_purchase;
                    $totals['profit'] += $row->profit;
                        $columns = [
                            ++$i,
                            $row->created_at,
                            $row->shop_name."\n".$row->shop_phone,
                            $row->id,
                            $row->order_amount,
                            $row->addi_discount . "(" . $row->addi_discount_amount . "৳)",
                            $row->short_amount,
                            $row->return_amount,
                            $row->delivered_amount_after_round,
                            $row->total_purchase,
                            $row->profit,
                        ];
                        fputcsv($file, $columns);
                    });
                });
            fputcsv($file, [
                "", "",
                "Totals",
                "",
                $totals['invoice_amount'],
                "", $totals['short_amount'], $totals['return_amount'],
                $totals['sale_amount'],
                $totals['product_purchase_amount'],
                $totals['profit']
            ]);
            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }
    
    
    public function customer_sales()
    {
        $shops = Cache::remember('active_shops_list', 86400, function () {
            return Customer::where('status', Customer::STATUS_SELECT["Active"])
            ->join('users as u','customers.user_id','=','u.id')
            ->select('customers.*', 'u.phone as shop_phone')
            ->get();
        });
        $purchaseSub = DB::table('invoice_products')
            ->select(
                'invoice_id',
                DB::raw('SUM(purchase_price * delivered_quantity) as total_purchase_price')
            )
            ->groupBy('invoice_id');
        $query = DB::table('invoices as i')
                    ->select(
                        'i.shop_id',
                        'c.shop_name as shop_name','u.phone as shop_phones',
                        DB::raw('COUNT(i.id) as invoice_count'),
                        DB::raw('SUM(i.order_amount) as order_amount'),
                        DB::raw('SUM(i.short_amount) as short_amount'),
                        DB::raw('SUM(i.return_amount) as return_amount'),
                        DB::raw('SUM(i.addi_discount_amount) as addi_discount_amount'),
                        DB::raw('SUM(i.delivered_amount_after_round) as delivered_amount_after_round'),
                        DB::raw('SUM(ip.total_purchase_price) as total_purchase_price')
                    )
                    ->join('customers as c', 'c.user_id', '=', 'i.shop_id')
                    ->join('users as u', 'u.id', '=', 'i.shop_id')
                    ->leftJoinSub($purchaseSub, 'ip', function ($join) {
                            $join->on('ip.invoice_id', '=', 'i.id');
                        })
                    ->groupBy(
                        'i.shop_id',
                        'c.shop_name',
                        'u.phone'
                    );
                    // ->orderByDesc('invoice_count');
        $data = collect();
        $totals = collect(['order_amount' => 0.00,'short_amount' => 0.00, 'return_amount' => 0.00, 'discount' => 0.00, 'sale_amount' => 0.00]);
        $has_query = false;
        $sortColumn = $this->rq->sort_column ?? 'invoice_count';
        // dd($this->rq->sort_column);
        if($sortColumn == "delivered_amount_after_round")
            $query->orderByDesc('delivered_amount_after_round');
        else 
            $query->orderByDesc('invoice_count');
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('i.date', '>=', $this->rq->start_date);
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('i.date', '<=', $this->rq->end_date);
        }
        if ($this->rq->shop_id) {
            $has_query = true;
            $query->where('u.id', '=', $this->rq->shop_id);
        }
        if($has_query == true){
            $data = $query->get();
        }
        else 
            $data = $query->paginate(1000);
       $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 1000;
        }
       $query = $this->rq->query();
        return view("{$this->viewName}.customer_sales", compact('data', 'page', 'query', 'has_query','shops','sortColumn'));
    }
    

    
    public function check_invoice()
    {
        
        // dd($this->rq->all());
        $query = DB::table('invoices as i')
            ->select('i.id', 'i.date','i.status')
            ->distinct()
            ->where('i.status',"Completed")
            ->where('i.return_amount','=',0)
            ->where('op.return','!=',0)
            ->where('op.return','!=',null)
            ->join('invoice_order as io', 'i.id', '=', 'io.invoice_id')
            ->join('orders as o', 'io.order_id', '=', 'o.id')
            ->join('order_products as op', 'op.order_id', '=', 'o.id');
        
        // Check for start_date and end_date filters
        if ($this->rq->start_date && $this->rq->end_date) {
            $query = $query->where(function ($query) {
                $query->whereNotNull('op.return') // Check if `op.return` is not NULL
                      ->orWhere('op.return', '>', 0); // OR `op.return` is greater than 0
            })
            ->whereBetween('i.date', [$this->rq->start_date, $this->rq->end_date]); // Between dates
        } 
        if ($this->rq->start_date && !$this->rq->end_date) {
            $query = $query->where('i.date', '>=', $this->rq->start_date); // Start date only
        }
        if(!$this->rq->start_date && $this->rq->end_date){
            $query = $query->where('i.date', '<=', $this->rq->end_date); // End date only
        }
        
        // Get the data
        $data = $query->get();
        
        // Prepare query for view
        $query = $this->rq->query();
        
        // Return the view with data and query
        return view("{$this->viewName}.check_invoice", compact('data', 'query'));
    }

    public function toplist()
    {
        $delivery_men = Cache::remember('all_delivery_men', 3600, function () {
            return DeliveryMan::where('status', DeliveryMan::STATUS_SELECT['Active'])->get();
        });
        $query = TopList::with([
            'invoice' => function ($query) {
                $query->Invoices();
            },
            'delivery' => function ($query) {
                DeliveryMan::$withoutAppends = true;
                return $query;
            }
        ])
            ->orderByDesc('top_lists.id');

        $data = collect();
        $totals = collect(['toplist_amount' => 0, 'sale_amount' => 0, 'product_purchase_amount' => 0, 'profit' => 0, 'return_amount' => 0]);
        $has_query = false;
        if ($this->rq->toplist_id) {
            $has_query = true;
            $query->where('top_lists.id', $this->rq->toplist_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('top_lists.date', '>=', $this->rq->start_date);
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('top_lists.date', '<=', $this->rq->end_date);
        }
        if ($this->rq->delivery_man) {
            $has_query = true;
            $query->where('delivery_man_id', '=', $this->rq->delivery_man);
        }

        if ($has_query) {
            // $data = $query->get()->filter(function ($toplist) {
            //     return $toplist->invoice->count() > 0;
            // })->values();
            $data = $query->get();
            //dd($data[0]);
            $data->transform(function ($toplist) use ($totals) {
                $toplist->top_list_total_amount = $toplist->invoice->sum("total");
                $toplist->top_list_return_amount = $toplist->invoice->sum("i_return_amount");
                $toplist->top_list_sales_amount = $toplist->invoice->sum("i_total_amount") - $toplist->top_list_return_amount;
                $toplist->top_list_delivered_amount = $toplist->invoice->sum("i_total_amount");
                $toplist->product_purchase_price = $toplist->invoice->sum("order_product_current_price");
                $toplist->profit = $toplist->invoice->sum("profits");

                $totals['toplist_amount'] += $toplist->top_list_delivered_amount;
                $totals['sale_amount'] += $toplist->top_list_sales_amount;
                $totals['product_purchase_amount'] += $toplist->product_purchase_price;
                $totals['return_amount'] += $toplist->top_list_return_amount;
                $totals['profit'] += $toplist->profit;
                return $toplist;
            });
        }

        $totals['toplist_amount'] = round($totals['toplist_amount']);
        $totals['sale_amount'] = round($totals['sale_amount']);
        $totals['product_purchase_amount'] = round($totals['product_purchase_amount']);
        $totals['return_amount'] = round($totals['return_amount']);
        $totals['profit'] = round($totals['profit']);
        $query = $this->rq->query();
        $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 50;
        }
        return view("{$this->viewName}.toplist", compact('data', 'delivery_men', 'totals', 'page', 'query', 'has_query'));
    }
    public function toplist_download()
    {
        $filename = 'toplist_report' . '_' . date('Y-m-d');
        $query = TopList::with([
            'invoice' => function ($query) {
                $query->Invoices();
            },
            'delivery' => function ($query) {
                DeliveryMan::$withoutAppends = true;
                return $query;
            }
        ])
            ->orderByDesc('top_lists.id');

        $data = collect();
        $totals = collect(['toplist_amount' => 0, 'sale_amount' => 0, 'product_purchase_amount' => 0, 'profit' => 0, 'return_amount' => 0]);
        $has_query = false;
        if ($this->rq->toplist_id) {
            $has_query = true;
            $query->where('top_lists.id', $this->rq->toplist_id);
            $filename = $filename . "_" . $this->rq->toplist_id;
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('top_lists.date', '>=', $this->rq->start_date);
            $filename = $filename . "_" . $this->rq->start_date;
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('top_lists.date', '<=', $this->rq->end_date);
            $filename = $filename . "_" . $this->rq->end_date;
        }
        if ($this->rq->delivery_man) {
            $has_query = true;
            $query->where('delivery_man_id', '=', $this->rq->delivery_man);
            $filename = $filename . "_" . $this->rq->delivery_man;
        }

        // if ($has_query) {
        //     $data = $query->get()->filter(function ($toplist) {
        //         return $toplist->invoice->count() > 0;
        //     })->values();
        //     $data->transform(function ($toplist) use ($totals) {
        //         $toplist->top_list_total_amount = $toplist->invoice->sum("total");
        //         $toplist->top_list_sales_amount = $toplist->invoice->sum("i_total_amount");
        //         $toplist->top_list_return_amount = $toplist->invoice->sum("i_return_amount");
        //         $toplist->product_purchase_price = $toplist->invoice->sum("order_product_current_price");
        //         $toplist->profit = $toplist->invoice->sum("profits");

        //         $totals['toplist_amount'] += $toplist->top_list_total_amount;
        //         $totals['sale_amount'] += $toplist->top_list_sales_amount;
        //         $totals['product_purchase_amount'] += $toplist->product_purchase_price;
        //         $totals['return_amount'] += $toplist->top_list_return_amount;
        //         $totals['profit'] += $toplist->profit;
        //         return $toplist;
        //     });
        // }
        $filename .= ".csv";
        $i = 0;
        $callback = function () use ($totals, &$query, &$i) {
            $columns = [
                "SL",
                "Date",
                "Toplist id",
                "Delivered amount (৳)",
                "Sales amount (৳)",
                "Return amount (৳)",
                "Product purchase amount (৳)",
                "Profit (৳)",
                "Deliveryman",
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($toplists) use ($totals, $file, &$i) {
                $data = $toplists->filter(function ($toplist) {
                    return $toplist->invoice->count() > 0;
                })->values();
                $data->transform(function ($toplist) use ($totals, $file, &$i) {
                    $toplist->top_list_total_amount = $toplist->invoice->sum("total");
                    $toplist->top_list_return_amount = $toplist->invoice->sum("i_return_amount");
                    $toplist->top_list_sales_amount = $toplist->invoice->sum("i_total_amount") - $toplist->top_list_return_amount;
                    $toplist->top_list_delivered_amount = $toplist->invoice->sum("i_total_amount");
                    $toplist->product_purchase_price = $toplist->invoice->sum("order_product_current_price");
                    $toplist->profit = $toplist->invoice->sum("profits");

                    $totals['toplist_amount'] += $toplist->top_list_delivered_amount;
                    $totals['sale_amount'] += $toplist->top_list_sales_amount;
                    $totals['product_purchase_amount'] += $toplist->product_purchase_price;
                    $totals['return_amount'] += $toplist->top_list_return_amount;
                    $totals['profit'] += $toplist->profit;
                    $columns = [
                        ++$i,
                        $toplist->created_at,
                        $toplist->id,
                        // $toplist->top_list_total_amount,
                        $toplist->top_list_delivered_amount,
                        $toplist->top_list_sales_amount,
                        $toplist->top_list_return_amount,
                        $toplist->product_purchase_price,
                        $toplist->profit,
                        $toplist->delivery->name . " (" . $toplist->delivery->code . ")" ?? "NOT ASSIGNED"
                    ];
                    fputcsv($file, $columns);
                });
            });

            fputcsv($file, [
                "", "",
                "Totals",
                round($totals['toplist_amount']),
                round($totals['sale_amount']),
                round($totals['return_amount']),
                round($totals['product_purchase_amount']),
                round($totals['profit']), ""
            ]);
            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }

    public function product_sales()
    {
        $products = DB::select("select p.id as pid,CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' ','pcs)','-',mf.name) as product_name 
                                from products as p join product_forms as pf on pf.id=p.product_forms_id 
                                join manufacturing_companies as mf on mf.id=p.manufacturing_company_id");
        $data = collect();
        $totals = collect();
        $has_query = false;
        $totals = collect(['sales_quantity' => 0.00, 'sale_amount' => 0.00, 'profit' => 0.00,'purchase_amount'=>0.00]);
        $query = DB::table('invoice_products')
                ->select(
                'invoice_products.product_id',
        
                DB::raw('CONCAT(product_forms.name, " ", products.commercial_name, " (", products.box_size, " Pcs)") as product_name'),
        
                'product_forms.name as form',
                DB::raw('COALESCE(product_generics.name, "N/A") as generic'),
                'manufacturing_companies.name as company',
        
                // Total Net Quantity
                DB::raw('SUM(invoice_products.delivered_quantity) as total_sale_quantity'),
        
                // Total Sale Amount (Row wise multiply then sum)
                DB::raw('SUM(invoice_products.delivered_quantity * invoice_products.sale_price) as total_sale_amount'),
        
                // Total Purchase Amount (Row wise multiply then sum)
                DB::raw('SUM(invoice_products.delivered_quantity * invoice_products.purchase_price) as total_purchase_amount'),

                // Profit = Sale - Purchase
                DB::raw('
                    (SUM(invoice_products.delivered_quantity * invoice_products.sale_price)
                    -
                    SUM(invoice_products.delivered_quantity  * invoice_products.purchase_price))
                    as profit
                ')
             )
            ->join('products', 'products.id', '=', 'invoice_products.product_id')
            ->join('manufacturing_companies', 'manufacturing_companies.id', '=', 'products.manufacturing_company_id')
            ->leftJoin('product_generics', 'product_generics.id', '=', 'products.product_generics_id')
            ->join('product_forms', 'product_forms.id', '=', 'products.product_forms_id')
            ->where('invoice_products.delivered_quantity','>',0)
            ->groupBy(
                'invoice_products.product_id',
                'product_forms.name',
                'products.commercial_name',
                'products.box_size',
                'product_generics.name',
                'manufacturing_companies.name'
            )
            ->orderByDesc('total_sale_quantity');
        if($this->rq->start_date && $this->rq->end_date){
            if ($this->rq->start_date) {
                $has_query = true;
                $query->where('invoice_products.created_at','>=',$this->rq->start_date);
            }
            if ($this->rq->end_date) {
                $has_query = true;
                $query->where('invoice_products.created_at','<=' ,Carbon::parse($this->rq->end_date)->addDay());
            }
            // if ($this->rq->end_date) {
            //     $has_query = true;
            //     $query->where('invoice_products.created_at','<=' ,$this->rq->end_date);
            // }
        }
        if($this->rq->product_id){
            $has_query = true;
            $query->where('invoice_products.product_id','=',$this->rq->product_id);
        }
        // dd($query->toSql(), $query->getBindings());
        $data=$query->get();
        // $purchaseQuery = DB::table('purchase_product')
        //     ->select(
        //         'product_id',
        //         DB::raw('COUNT(DISTINCT purchase_id) as purchase_count')
        //     );
        
        // if ($this->rq->start_date) {
        //     $purchaseQuery->where('created_at', '>=', $this->rq->start_date);
        // }
        
        // if ($this->rq->end_date) {
        //     $purchaseQuery->where('created_at', '<', Carbon::parse($this->rq->end_date)->addDay());
        // }
        
        // $purchaseCounts = DB::table('purchase_product')
        //             ->select(
        //                 'product_id',
        //                 // DB::raw('COUNT(DISTINCT purchase_id) as purchase_count'),
        //                 DB::raw('SUM(total_quantity) as total_quantity')
        //             )
        //             ->groupBy('product_id')
        //             ->get()
        //             ->keyBy('product_id');
        
        // $purchaseCounts = $purchaseQuery
        //     ->groupBy('product_id')
        //     ->pluck('purchase_count', 'product_id');
        // $invoiceQuery = DB::table('invoice_products')
        //     ->select(
        //         'product_id',
        //         DB::raw('COUNT(DISTINCT invoice_id) as invoice_count')
        //     )
        //     ->where('delivered_quantity', '>', 0);
        
        
        // $invoiceQuery = DB::table('invoice_products')
        //             ->select(
        //                 'product_id',
        //                 // DB::raw('COUNT(DISTINCT invoice_id) as invoice_count'),
        //                 DB::raw('SUM(delivered_quantity) as sales_quantity')
        //             )
        //             ->where('delivered_quantity', '>', 0);
        
        // if ($this->rq->start_date) {
        //     $invoiceQuery->where('created_at', '>=', $this->rq->start_date);
        // }
        
        // if ($this->rq->end_date) {
        //     $invoiceQuery->where('created_at', '<', Carbon::parse($this->rq->end_date)->addDay());
        // }
        
        // $invoiceCounts = $invoiceQuery
        //     ->groupBy('product_id')
        //     ->pluck('sales_quantity', 'product_id');
        
        $purchaseQuery = DB::table('purchase_product')
                ->select(
                    'product_id',
                    DB::raw('SUM(quantity) as purchase_quantity')
                );
        $purchaseData = $purchaseQuery
                ->groupBy('product_id')
                ->pluck('purchase_quantity', 'product_id');
                
        $invoiceQuery = DB::table('invoice_products')
                ->select(
                    'product_id',
                    DB::raw('SUM(delivered_quantity) as sales_quantity')
                )
                ->where('delivered_quantity', '>', 0);
                    
        $invoiceData = $invoiceQuery
                    ->groupBy('product_id')
                    ->pluck('sales_quantity', 'product_id');
        foreach ($data as $row) {
            // $row->purchase_count = $purchaseCounts[$row->product_id] ?? 0;
            // $row->invoice_count  = $invoiceCounts[$row->product_id] ?? 0;
            $row->purchase_count = $purchaseData[$row->product_id] ?? 0;
            $row->invoice_count = $invoiceData[$row->product_id] ?? 0;
        }
        
        
        // dd($data);
        foreach($data as $row){
            $totals['sales_quantity'] += $row->total_sale_quantity;
            $totals['sale_amount'] += $row->total_sale_amount;
            $totals['profit'] += $row->profit;
            $totals['purchase_amount'] += $row->total_purchase_amount;
        }
        $totals['sales_quantity'] = number_format($totals['sales_quantity'],2,'.','');
        $totals['sale_amount'] = number_format($totals['sale_amount'],2,'.','');
        $totals['profit'] = number_format($totals['profit'],2,'.','');
        $totals['purchase_amount'] = number_format($totals['purchase_amount'],2,'.','');
        $page = 1;
        $query = $this->rq->query();
        return view("{$this->viewName}.product_sales", compact('data', 'totals', 'page', 'query', 'has_query','products'));
    }
    public function product_sales_download()
    {

        $filename = 'product_sales_report' . '_' . date('Y-m-d');

        $totals = collect();
        $has_query = false;
        $totals = collect(['sales_quantity' => 0.00, 'sale_amount' => 0.00, 'profit' => 0.00,'purchase_amount'=>0.00]);
        $query = DB::table('invoice_products')
                ->select(
                'invoice_products.product_id',
        
                DB::raw('CONCAT(product_forms.name, " ", products.commercial_name, " (", products.box_size, " Pcs)") as product_name'),
        
                'product_forms.name as form',
                DB::raw('COALESCE(product_generics.name, "N/A") as generic'),
                'manufacturing_companies.name as company',
        
                // Total Net Quantity
                DB::raw('SUM(invoice_products.delivered_quantity) as total_sale_quantity'),
        
                // Total Sale Amount (Row wise multiply then sum)
                DB::raw('SUM(invoice_products.delivered_quantity * invoice_products.sale_price) as total_sale_amount'),
        
                // Total Purchase Amount (Row wise multiply then sum)
                DB::raw('SUM(invoice_products.delivered_quantity * invoice_products.purchase_price) as total_purchase_amount'),

                // Profit = Sale - Purchase
                DB::raw('
                    (SUM(invoice_products.delivered_quantity * invoice_products.sale_price)
                    -
                    SUM(invoice_products.delivered_quantity  * invoice_products.purchase_price))
                    as profit
                ')
             )
            ->join('products', 'products.id', '=', 'invoice_products.product_id')
            ->join('manufacturing_companies', 'manufacturing_companies.id', '=', 'products.manufacturing_company_id')
            ->leftJoin('product_generics', 'product_generics.id', '=', 'products.product_generics_id')
            ->join('product_forms', 'product_forms.id', '=', 'products.product_forms_id')
            ->where('invoice_products.delivered_quantity','>',0)
            ->groupBy(
                'invoice_products.product_id',
                'product_forms.name',
                'products.commercial_name',
                'products.box_size',
                'product_generics.name',
                'manufacturing_companies.name'
            )
            ->orderByDesc('total_sale_quantity');
        if($this->rq->start_date && $this->rq->end_date){
            if ($this->rq->start_date) {
                $has_query = true;
                $query->where('invoice_products.created_at','>=',$this->rq->start_date);
            }
            if ($this->rq->end_date) {
                $has_query = true;
                $query->where('invoice_products.created_at','<=' ,Carbon::parse($this->rq->end_date)->addDay());
            }
            // if ($this->rq->end_date) {
            //     $has_query = true;
            //     $query->where('invoice_products.created_at','<=' ,$this->rq->end_date);
            // }
        }
        if($this->rq->product_id){
            $has_query = true;
            $query->where('invoice_products.product_id','=',$this->rq->product_id);
        }
        // dd($query->toSql(), $query->getBindings());
        $data=$query->get();
        $purchaseQuery = DB::table('purchase_product')
                ->select(
                    'product_id',
                    DB::raw('SUM(quantity) as purchase_quantity')
                );
                
        if ($this->rq->start_date) {
            $purchaseQuery->where('created_at', '>=', $this->rq->start_date);
        }
        
        if ($this->rq->end_date) {
            $purchaseQuery->where('created_at', '<', Carbon::parse($this->rq->end_date)->addDay());
        }
        // dd($this->rq->start_date,$this->rq->end_date);
        $purchaseData = $purchaseQuery
                ->groupBy('product_id')
                ->pluck('purchase_quantity', 'product_id');
        
        
        
        // $purchaseQuery = DB::table('purchase_product')
        //     ->select(
        //         'product_id',
        //         DB::raw('COUNT(DISTINCT purchase_id) as purchase_count')
        //     );
        
        // if ($this->rq->start_date) {
        //     $purchaseQuery->where('created_at', '>=', $this->rq->start_date);
        // }
        
        // if ($this->rq->end_date) {
        //     $purchaseQuery->where('created_at', '<', Carbon::parse($this->rq->end_date)->addDay());
        // }
        
        // $purchaseCounts = $purchaseQuery
        //     ->groupBy('product_id')
        //     ->pluck('purchase_count', 'product_id');
        // $invoiceQuery = DB::table('invoice_products')
        //     ->select(
        //         'product_id',
        //         DB::raw('COUNT(DISTINCT invoice_id) as invoice_count')
        //     )
        //     ->where('delivered_quantity', '>', 0);
        
        // if ($this->rq->start_date) {
        //     $invoiceQuery->where('created_at', '>=', $this->rq->start_date);
        // }
        
        // if ($this->rq->end_date) {
        //     $invoiceQuery->where('created_at', '<', Carbon::parse($this->rq->end_date)->addDay());
        // }
        
        // $invoiceCounts = $invoiceQuery
        //     ->groupBy('product_id')
        //     ->pluck('invoice_count', 'product_id');
        
        foreach ($data as $row) {
            $row->purchase_count = $purchaseData[$row->product_id] ?? 0;
            // $row->invoice_count  = $invoiceCounts[$row->product_id] ?? 0;
        }
        
        foreach($data as $row){
            $totals['sales_quantity'] += $row->total_sale_quantity;
            $totals['sale_amount'] += $row->total_sale_amount;
            $totals['profit'] += $row->profit;
            $totals['purchase_amount'] += $row->total_purchase_amount;
        }
        $totals['sales_quantity'] = number_format($totals['sales_quantity'],2,'.','');
        $totals['sale_amount'] = number_format($totals['sale_amount'],2,'.','');
        $totals['profit'] = number_format($totals['profit'],2,'.','');
        $totals['purchase_amount'] = number_format($totals['purchase_amount'],2,'.','');
        
            $filename .= ".csv";
            $i = 0;

            $callback = function () use ($data, $totals, &$i) {
            
                $file = fopen('php://output', 'w');
            
                fputcsv($file, [
                    'SL',
                    'Product',
                    'Generic',
                    'Form',
                    'Manufacturer',
                    'Sales Quantity',
                    'Purchase Quant',
                    // 'Invoice Count',
                    'Sale Amount',
                    'Purchase Amount',
                    'Profit'
                ]);
            
                foreach ($data as $row) {
            
                    fputcsv($file, [
                        ++$i,
                        $row->product_name,
                        $row->generic,
                        $row->form,
                        $row->company,
                        $row->total_sale_quantity,
                        $row->purchase_count,
                        // $row->invoice_count,
                        number_format($row->total_sale_amount, 2, '.', ''),
                        number_format($row->total_purchase_amount, 2, '.', ''),
                        number_format($row->profit, 2, '.', ''),
                    ]);
                }
            
                // Totals Row
                fputcsv($file, []);
            
                fputcsv($file, [
                    '',
                    'TOTAL',
                    '',
                    number_format($totals['sales_quantity'], 2, '.', ''),
                    // '',
                    '',
                    number_format($totals['sale_amount'], 2, '.', ''),
                    number_format($totals['purchase_amount'], 2, '.', ''),
                    number_format($totals['profit'], 2, '.', ''),
                    '',
                    '',
                ]);
            
                fclose($file);
            };

            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );
        

        return response()->streamDownload($callback, $filename, $headers);
    }
    
    public function product_sales_download_old()
    {

        $filename = 'product_report' . '_' . date('Y-m-d');

        $totals = collect();
        $has_query = false;
        $totals = collect(['sales_quantity' => 0, 'sale_amount' => 0, 'profit' => 0]);
        $query = DB::table('order_products as op')
            ->selectRaw("
            op.product_id, DATE(op.created_at) as date, SUM(op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0))) sales_quantity,op.current_price,
            SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) total_sale_price,
            SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount,
            IF(op.current_price != 0,SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) - SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))),0) as profit
        ")
            ->addSelect("p.*", "pg.name as pg_name", "pg.description as pg_desc", "mc.name as mc_name", "mc.description as mc_desc", "pf.name as pf_name", "pf.description as pf_desc")
            ->join('products as p', 'p.id', '=', 'op.product_id')
            ->join('product_generics as pg', 'pg.id', '=', 'p.product_generics_id')
            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->join('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id')
            ->groupBy('op.product_id', 'date')
            ->orderBy('date', 'desc');

        if ($this->rq->product_id) {
            $has_query = true;
            $query->where('op.product_id', $this->rq->product_id);
            $filename = $filename . "_" . $this->rq->product_id;
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('op.created_at', '>=', $this->rq->start_date . " 07:01:00");
            $filename = $filename . "_" . $this->rq->start_date;
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('op.created_at', '<=', $this->rq->end_date . " 07:00:59");
            $filename = $filename . "_" . $this->rq->end_date;
        }
        if ($has_query) {
            $filename .= ".csv";
            $i = 0;
            $callback = function () use ($totals, &$query, &$i) {
                $columns = [
                    "SL.",
                    "Date",
                    "ID-NAME",
                    "Sales quantity",
                    "Unit price (৳)",
                    "Total sale price (৳)",
                    "Purchase amount (৳)",
                    "Profit (৳)",
                    "Generic",
                    "Form",
                    "Manufacturer",
                ];
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                $query->chunk(500, function ($data) use ($totals, $file, &$i) {
                    foreach ($data as $product) {
                        $totals['sales_quantity'] += $product->sales_quantity;
                        $totals['sale_amount'] += $product->total_sale_price;
                        $totals['profit'] += $product->profit;

                        $columns = [
                            ++$i,
                            $product->date,
                            $product->product_id . "-" . $product->commercial_name,
                            $product->sales_quantity,
                            $product->current_price,
                            $product->total_sale_price,
                            $product->product_purchase_amount,
                            $product->profit,
                            $product->pg_name,
                            $product->pf_name,
                            $product->commercial_name
                        ];
                        fputcsv($file, $columns);
                    }
                });

                fputcsv($file, [
                    "", "",
                    "Totals",
                    $totals['sales_quantity'],
                    number_format(round($totals['sale_amount']), 2),
                    number_format(round($totals['profit']), 2)
                ]);
                fclose($file);
            };

            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );
        }

        return response()->streamDownload($callback, $filename, $headers);
    }

    public function shop_sales()
    {
        $data = collect();
        $totals = collect([
            'amount' => 0,
            'short_amount' => 0, 'return_amount' => 0, 'profit' => 0,
            'discount' => 0, 'total_sale_price' => 0, 'product_purchase_amount' => 0
        ]);
        $shopDetails = null;
        $has_query = false;
        $shops = Cache::remember('active_shops_list', 86400, function () {
            return Customer::where('status', Customer::STATUS_SELECT["Active"])->get();
        });
        if ($this->rq->shop_id || $this->rq->start_date || $this->rq->end_date) {
            $shopDetails = $shops->where('user_id', $this->rq->shop_id)->first();

            if (is_null($shopDetails)) {
                return redirect()->back()->withErrors('Shop not found or not activated');
            }
            $has_query = true;
            $query = DB::table('orders as o')
                ->selectRaw("
                o.id,SUM(o.amount) amount,o.order_date,o.status,
                SUM(op.quantity) sales_quantity,op.current_price,
                SUM(IFNULL(op.short,0) * op.sale_price) short_amount,
                SUM(IFNULL(op.return,0) * op.sale_price) return_amount,
                CAST(AVG(op.discount) AS DECIMAL(12,2)) avg_discount,
                SUM(op.mrp-op.sale_price) discount_amount,
                SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) total_sale_price,
                SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount,
                IF(op.current_price != 0,SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) - SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))),0) as profit
            ")
                ->join('order_products as op', 'op.order_id', '=', 'o.id')
                ->where('o.shop_id', $this->rq->shop_id)
                ->groupBy('o.order_date')
                ->orderBy('o.id', 'desc');

            if ($this->rq->start_date) {
                $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
            }
            if ($this->rq->end_date) {
                $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
            }
            $data = $query->get();
            foreach ($data as $sale) {
                if ((int) $sale->profit > 0) {
                    $sale->profit_percentage = number_format(($sale->profit * 100) / $sale->product_purchase_amount, 2);
                } else {
                    $sale->profit_percentage = 0;
                }
                $totals['amount'] += $sale->amount;
                $totals['short_amount'] += $sale->short_amount;
                $totals['return_amount'] += $sale->return_amount;
                $totals['profit'] += $sale->profit;
                $totals['discount'] += $sale->discount_amount;
                $totals['total_sale_price'] += $sale->total_sale_price;
                $totals['product_purchase_amount'] += $sale->product_purchase_amount;
            }
        }
        //dd($shops);
        $page = 1;
        $query = $this->rq->query();
        $totals['amount'] = round($totals['amount']);
        $totals['short_amount'] = round($totals['short_amount']);
        $totals['return_amount'] = round($totals['return_amount']);
        $totals['profit'] = round($totals['profit']);
        $totals['discount'] = round($totals['discount']);
        $totals['total_sale_price'] = round($totals['total_sale_price']);
        $totals['product_purchase_amount'] = round($totals['product_purchase_amount']);
        return view("{$this->viewName}.shop", compact('data', 'totals', 'page', 'query', 'shops', 'shopDetails'));
    }

    public function shop_sales_download()
    {
        $totals = collect([
            'amount' => 0,
            'short_amount' => 0, 'return_amount' => 0, 'profit' => 0, 'discount' => 0,
            'total_sale_price' => 0, 'product_purchase_amount' => 0
        ]);
        $shopDetails = null;
        $has_query = false;
        $shops = Cache::remember('active_shops_list', 86400, function () {
            return Customer::where('status', Customer::STATUS_SELECT["Active"])->get();
        });
        if ($this->rq->shop_id) {
            $shopDetails = $shops->where('user_id', $this->rq->shop_id)->first();

            if (is_null($shopDetails)) {
                return redirect()->back()->withErrors('Shop not found or not activated');
            }
            $filename = 'shop_' . $shopDetails->shop_name . '_' . date('Y-m-d');
            $has_query = true;
            $query = DB::table('orders as o')
                ->selectRaw("
                o.id,SUM(o.amount) amount,o.order_date,o.status,
                SUM(op.quantity) sales_quantity,op.current_price,
                SUM(IFNULL(op.short,0) * op.sale_price) short_amount,
                SUM(IFNULL(op.return,0) * op.sale_price) return_amount,
                CAST(AVG(op.discount) AS DECIMAL(12,2)) avg_discount,
                SUM(op.mrp-op.sale_price) discount_amount,
                SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) total_sale_price,
                SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount,
                IF(op.current_price != 0,SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) - SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))),0) as profit
            ")
                ->join('order_products as op', 'op.order_id', '=', 'o.id')
                ->where('o.shop_id', $this->rq->shop_id)
                ->groupBy('o.order_date')
                ->orderBy('o.id', 'desc');

            if ($this->rq->start_date) {
                $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
            }
            if ($this->rq->end_date) {
                $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
            }
        }
        if ($has_query) {
            $filename .= ".csv";
            $i = 0;
            $callback = function () use ($totals, &$query, &$i) {
                $columns = [
                    "SL.",
                    "Order amount (৳)",
                    "Short amount (৳)",
                    "Return amount (৳)",
                    "Discount amount (৳)",
                    "Percentage (%)",
                    "Sales amount (৳)",
                    "Total purchase (৳)",
                    "Profit (৳)",
                    "Date"
                ];
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                $query->chunk(500, function ($sales) use ($totals, $file, &$i) {
                    foreach ($sales as $sale) {
                        $totals['amount'] += $sale->amount;
                        $totals['short_amount'] += $sale->short_amount;
                        $totals['return_amount'] += $sale->return_amount;
                        $totals['profit'] += $sale->profit;
                        $totals['discount'] += $sale->discount_amount;
                        $totals['total_sale_price'] += $sale->total_sale_price;
                        $totals['product_purchase_amount'] += $sale->product_purchase_amount;

                        $columns = [
                            ++$i,
                            $sale->amount,
                            $sale->short_amount,
                            $sale->return_amount,
                            $sale->discount_amount,
                            $sale->avg_discount,
                            $sale->total_sale_price,
                            $sale->product_purchase_amount,
                            $sale->profit,
                            $sale->order_date,
                        ];
                        fputcsv($file, $columns);
                    }
                });

                fputcsv($file, [
                    "Totals",
                    number_format(round($totals['amount']), 2),
                    number_format(round($totals['short_amount']), 2),
                    number_format(round($totals['return_amount']), 2),
                    number_format(round($totals['discount']), 2),
                    "",
                    number_format(round($totals['total_sale_price']), 2),
                    number_format(round($totals['product_purchase_amount']), 2),
                    number_format(round($totals['profit']), 2),
                    ""
                ]);
                fclose($file);
            };

            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );
        }

        return response()->streamDownload($callback, $filename, $headers);
    }

    public function short_return()
    {
        $data = collect();
        $shops = collect();
        $products = collect();
        $invoices = collect();
        $has_query = false;
        $totals = collect([
            'short_amount' => 0,
            'return_amount' => 0
        ]);
        if ($this->rq->short_return) {
            $has_query = true;
            $query = DB::table('orders as o')
                ->selectRaw('o.*, SUM(op.sale_price) sale_price, SUM(IFNULL(op.short,0)) total_short,
                SUM(IFNULL(op.return,0)) total_return,
                GROUP_CONCAT(
                    CASE WHEN(`op`.`short` IS NOT NULL) THEN op.product_id
                END
            ) short_products,
                GROUP_CONCAT(
                    CASE WHEN(`op`.`return` IS NOT NULL) THEN op.product_id
                END
            ) return_products,
            SUM(IFNULL(op.short,0) * op.sale_price) short_amount,
            SUM(IFNULL(op.return,0) * op.sale_price) return_amount
            ')
                ->join('order_products as op', 'op.order_id', '=', 'o.id')
                ->where('status', $this->rq->short_return)
                ->groupBy('o.id')
                ->orderByDesc('o.id');
            if ($this->rq->start_date) {
                $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
            }
            if ($this->rq->end_date) {
                $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
            }
            $data = $query->get();
            // $data = $query->paginate(50);

            $shops = Customer::whereIn('user_id', $data->pluck('shop_id')->toArray())->get();
            $pids = array_filter(explode(",", implode(',', $data->pluck('short_products')->toArray())));
            array_push($pids, ...array_filter(explode(",", implode(',', $data->pluck('return_products')->toArray()))));
            $products = Product::whereIn('id', $pids)->get();
            unset($pids);
            $invoices = DB::table('invoice_order')->select(
                'invoice_id',
                'order_id'
            )->whereIn('order_id', $data->pluck('id')->toArray())->get();
            $totals['short_amount'] = number_format($data->sum('short_amount'), 2);
            $totals['return_amount'] = number_format($data->sum('return_amount'), 2);
            // dd($data->toArray());
        }
        $query = $this->rq->query();

        $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 50;
        }
        return view("{$this->viewName}.short_return", compact('data', 'has_query', 'shops', 'products', 'invoices', 'totals', 'query', 'page'));
    }
    public function short_return_download()
    {
        $totals = collect([
            'short_amount' => 0,
            'return_amount' => 0
        ]);

        if ($this->rq->short_return) {
            $query = DB::table('orders as o')
                ->selectRaw('o.*, SUM(op.sale_price) sale_price, SUM(IFNULL(op.short,0)) total_short,
                SUM(IFNULL(op.return,0)) total_return,
                GROUP_CONCAT(
                    CASE WHEN(`op`.`short` IS NOT NULL) THEN op.product_id
                END
            ) short_products,
                GROUP_CONCAT(
                    CASE WHEN(`op`.`return` IS NOT NULL) THEN op.product_id
                END
            ) return_products,
            SUM(IFNULL(op.short,0) * op.sale_price) short_amount,
            SUM(IFNULL(op.return,0) * op.sale_price) return_amount
            ')
                ->join('order_products as op', 'op.order_id', '=', 'o.id')
                ->where('status', $this->rq->short_return)
                ->groupBy('o.id')
                ->orderByDesc('o.id');
            if ($this->rq->start_date) {
                $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
            }
            if ($this->rq->end_date) {
                $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
            }


            $filename = 'short_return_' . date('Y-m-d');
            $filename .= ".csv";
            $i = 0;
            $callback = function () use ($totals, &$query, &$i) {
                $columns = [
                    "SL.",
                    "Invoice",
                    "Order",
                    "Shop name",
                    "Unit price (৳)",
                    "Short amount (৳)",
                    "Short products",
                    "Return amount (৳)",
                    "Return products",
                    "Date"
                ];
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                $query->chunk(500, function ($short_returns) use ($totals, $file, &$i) {
                    foreach ($short_returns as $short_return) {

                        $totals['short_amount'] += $short_return->short_amount;
                        $totals['return_amount'] += $short_return->return_amount;

                        $shops = Customer::whereIn('user_id', $short_returns->pluck('shop_id')->toArray())->get();

                        $invoices = DB::table('invoice_order')->select(
                            'invoice_id',
                            'order_id'
                        )->whereIn('order_id', $short_returns->pluck('id')->toArray())->get();
                        $shop = $shops->where('user_id', $short_return->shop_id)->first();

                        $invoice = $invoices->where('order_id', $short_return->id)->first();

                        $columns = [
                            ++$i,
                            $invoice->invoice_id,
                            $short_return->id,
                            $shop->shop_name ?? 'NOT FOUND',
                            $short_return->sale_price,
                            $short_return->short_amount . "({$short_return->total_short})",
                            $short_return->short_products,
                            $short_return->return_amount . "({$short_return->total_return})",
                            $short_return->return_products,
                            $short_return->order_date
                        ];
                        fputcsv($file, $columns);
                    }
                });

                fputcsv($file, [
                    "", "Totals", "", "", "",
                    "Short: " . number_format($totals['short_amount'], 2),
                    "",
                    "Return: " . number_format($totals['return_amount'], 2),
                    ""
                ]);
                fclose($file);
            };

            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );
        }

        return response()->streamDownload($callback, $filename, $headers);
    }

    public function product_short_return()
    {
        // dd("sddklns");
        $data = collect();
        $shops = collect();
        $products = collect();
        $has_query = false;

        $query = DB::table('order_products as op')
            ->selectRaw("op.product_id,op.order_id,op.quantity,SUM(IFNULL(op.short,0)*op.sale_price) short_amount,SUM(IFNULL(op.return,0)*op.sale_price) return_amount
            ,SUM(IFNULL(op.short,0)) short_quantity,SUM(IFNULL(op.return,0)) return_quantity,op.sale_price,
            o.id,o.order_date,o.shop_id")
            ->join('orders as o', 'op.order_id', '=', 'o.id')
            ->where(function ($q) {
                $q->whereNotNull('op.short')
                    ->orWhereNotNull('op.return');
            })
            ->groupBy('op.product_id', 'o.order_date', 'o.id')
            ->orderByDesc('o.id');
        if ($this->rq->shop_id) {
            $has_query = true;
            $query->where('o.shop_id', $this->rq->shop_id);
        }
        if ($this->rq->product_id) {
            $has_query = true;
            $query->where('op.product_id', $this->rq->product_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
        }
        $allShops = Customer::select('*')->get();
        $totals = collect([
            'short' => 0, 'short_qty' => 0, 'return' => 0, 'return_qty' => 0
        ]);
        if ($has_query) {
            $data = $query->get();
            
            $shops = $allShops->whereIn('user_id', array_values(array_unique(array_column($data->toArray(), 'shop_id'))));

            $pids = array_values(array_unique(array_column($data->toArray(), 'product_id')));
            $totals['short'] = round($data->sum('short_amount'));
            $totals['short_qty'] = $data->sum('short_quantity');
            $totals['return'] = round($data->sum('return_amount'));
            $totals['return_qty'] =$data->sum('return_quantity');
        } else {
            $data = $query->paginate(50);
            $shops = $allShops->whereIn('user_id', array_values(array_unique(array_column($data->items(), 'shop_id'))));

            $pids = array_values(array_unique(array_column($data->items(), 'product_id')));
            $totals['short'] = round($data->sum('short_amount'));
            $totals['short_qty'] = $data->sum('short_quantity');
            $totals['return'] = round($data->sum('return_amount'));
            $totals['return_qty'] =$data->sum('return_quantity');
        }
        $products = Product::whereIn('id', $pids)->get();

        $query = $this->rq->query();
        $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 50;
        }
        return view(
            "{$this->viewName}.product_short_return",
            compact('data', 'has_query', 'shops', 'products', 'query', 'page', 'allShops', 'totals')
        );
    }
    public function product_short_return_download()
    {
        $query = DB::table('order_products as op')
            ->selectRaw("op.product_id,op.order_id,op.quantity,SUM(IFNULL(op.short,0)*op.sale_price) short_amount,SUM(IFNULL(op.return,0)*op.sale_price) return_amount
            ,SUM(IFNULL(op.short,0)) short_quantity,SUM(IFNULL(op.return,0)) return_quantity,op.sale_price,
            o.id,o.order_date,o.shop_id")
            ->join('orders as o', 'op.order_id', '=', 'o.id')
            ->where(function ($q) {
                $q->whereNotNull('op.short')
                    ->orWhereNotNull('op.return');
            })
            ->groupBy('op.product_id', 'o.order_date', 'o.id')
            ->orderByDesc('o.id');
        if ($this->rq->product_id) {
            $query->where('op.product_id', $this->rq->product_id);
        }
        if ($this->rq->start_date) {
            $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
        }
        if ($this->rq->end_date) {
            $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
        }

        $filename = 'product_short_return_' . $this->rq->product_id . '_' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i) {
            $columns = [
                "SL.",
                "shop ID--name",
                "product ID--name",
                "Product details",
                "Short amount (৳)",
                "Short qty",
                "Return amount (৳)",
                "Return qty",
                "Date"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($short_returns) use ($file, &$i) {

                $shops = Customer::whereIn('user_id', array_values(array_unique($short_returns->pluck('shop_id')->toArray())))->get();

                $pids = array_values(array_unique($short_returns->pluck('product_id')->toArray()));
                $products = Product::whereIn('id', $pids)->get();
                unset($pids);
                foreach ($short_returns as $short_return) {
                    $shop = $shops->where('user_id', $short_return->shop_id)->first();
                    $product = $products->where('id', $short_return->product_id)->first();

                    $columns = [
                        ++$i,
                        !is_null($shop) ? $shop->id . " -- " . $shop->shop_name : 'NOT FOUND',
                        !is_null($product) ? $product->id . " -- " . $product->commercial_name : 'NOT FOUND',
                        number_format($short_return->sale_price, 2) . " x " . $short_return->quantity = number_format($short_return->sale_price * $short_return->quantity, 2),
                        number_format($short_return->short_amount, 2),
                        $short_return->short_quantity,
                        number_format($short_return->return_amount, 2),
                        $short_return->return_quantity,
                        $short_return->order_date
                    ];
                    fputcsv($file, $columns);
                }
            });
            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }
    public function product_full_short_return()
    {

        $data = collect();
        $shops = collect();
        $products = collect();
        $has_query = false;

        $query = DB::table('order_products as op')
            ->selectRaw("op.product_id,op.order_id,op.quantity,SUM(IFNULL(op.short,0)*op.sale_price) short_amount,SUM(IFNULL(op.return,0)*op.sale_price) return_amount
            ,SUM(IFNULL(op.short,0)) short_quantity,SUM(IFNULL(op.return,0)) return_quantity,op.sale_price,
            o.id,o.order_date,o.shop_id")
            ->join('orders as o', 'op.order_id', '=', 'o.id')
            ->where(function ($q) {
                $q->whereNotNull('op.short')
                    ->orWhereNotNull('op.return');
            })
            ->groupBy('op.product_id', 'o.order_date', 'o.id')
            ->orderByDesc('o.id');
        if ($this->rq->product_id) {
            $has_query = true;
            $query->where('op.product_id', $this->rq->product_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
        }
        $data = $query->paginate(50);
        // dd($data->items());
        $shops = Customer::whereIn('user_id', array_values(array_unique(array_column($data->items(), 'shop_id'))))->get();

        $pids = array_values(array_unique(array_column($data->items(), 'product_id')));
        $products = Product::whereIn('id', $pids)->get();
        $selectedProduct = null;
        if ($this->rq->product_id) {
            $selectedProduct = $products->where('id', $this->rq->product_id)->first();
        }

        $query = $this->rq->query();
        //$query['short_return'] = "Short";
        $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 50;
        }
        return view(
            "{$this->viewName}.product_full_short_return",
            compact('data', 'has_query', 'shops', 'products', 'query', 'page', 'selectedProduct')
        );
    }
    public function product_full_short_return_download()
    {
        $query = DB::table('order_products as op')
            ->selectRaw("op.product_id,op.order_id,op.quantity,SUM(IFNULL(op.short,0)*op.sale_price) short_amount,SUM(IFNULL(op.return,0)*op.sale_price) return_amount
            ,SUM(IFNULL(op.short,0)) short_quantity,SUM(IFNULL(op.return,0)) return_quantity,op.sale_price,
            o.id,o.order_date,o.shop_id")
            ->join('orders as o', 'op.order_id', '=', 'o.id')
            ->where(function ($q) {
                $q->whereNotNull('op.short')
                    ->orWhereNotNull('op.return');
            })
            ->groupBy('op.product_id', 'o.order_date', 'o.id')
            ->orderByDesc('o.id');
        if ($this->rq->product_id) {
            $query->where('op.product_id', $this->rq->product_id);
        }
        if ($this->rq->start_date) {
            $query->whereRaw('o.order_date >="' . $this->rq->start_date . '"');
        }
        if ($this->rq->end_date) {
            $query->whereRaw('o.order_date <= "' . $this->rq->end_date . '"');
        }

        $filename = 'product_short_return_' . $this->rq->product_id . '_' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i) {
            $columns = [
                "SL.",
                "product ID--name",
                "Short amount (৳)",
                "Short qty",
                "Return amount (৳)",
                "Return qty",
                "Date"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($short_returns) use ($file, &$i) {

                $pids = array_values(array_unique($short_returns->pluck('product_id')->toArray()));
                $products = Product::whereIn('id', $pids)->get();
                unset($pids);
                foreach ($short_returns as $short_return) {
                    $product = $products->where('id', $short_return->product_id)->first();

                    $columns = [
                        ++$i,
                        !is_null($product) ? $product->id . " -- " . $product->commercial_name : 'NOT FOUND',
                        number_format($short_return->short_amount, 2),
                        $short_return->short_quantity,
                        number_format($short_return->return_amount, 2),
                        $short_return->return_quantity,
                        $short_return->order_date
                    ];
                    fputcsv($file, $columns);
                }
            });
            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }

    public function full_short_return()
    {
        //dd($this->rq->short_return);
        $data = collect();
        $shops = collect();
        $products = collect();
        $invoices = collect();
        $has_query = false;
        $totals = collect([
            'amount' => 0.00
        ]);
        if ($this->rq->short_return) {
            $has_query = true;
            $query = DB::table('invoices as i')
                ->selectRaw('i.*,c.shop_name,u.phone as cphone')
                ->join('customers as c', 'i.shop_id', '=', 'c.user_id')
                ->join('users as u','u.id','=','c.user_id')
                ->where('i.status', '=',$this->rq->short_return)
                //->orWhereRaw('CAST(total_amount AS SIGNED) = 0')
                ->orderByDesc('i.id');
            if ($this->rq->start_date) {
                $query->whereRaw('i.date >="' . $this->rq->start_date . '"');
            }
            if ($this->rq->end_date) {
                $query->whereRaw('i.date <= "' . $this->rq->end_date . '"');
            }
            $data = $query->get();
        }
        foreach($data as $row){
            
            if($row->status == "Full Short"){
                $totals['amount'] += $row->short_amount;
                $row->return_amount = 0.00;
            }
            else{
                $row->order_amount = $row->order_amount - $row->short_amount-round(((($row->order_amount - $row->short_amount) * $row->discount)/100));
                $row->short_amount = 0.00;
                $totals['amount'] += $row->return_amount;
            }
        }
        $totals['amount'] = number_format($totals['amount'],2,'.','');
        $query = $this->rq->query();

        $page = 1;
        return view("{$this->viewName}.full_short_return", compact('data', 'has_query', 'shops', 'products', 'invoices', 'totals', 'query', 'page'));
    }
    public function full_short_return_download()
    {
        if ($this->rq->short_return) {
            $query = DB::table('invoices as i')
                ->selectRaw('i.*,c.shop_name')
                ->join('customers as c', 'i.shop_id', '=', 'c.user_id')
                ->where('i.status', $this->rq->short_return)
                ->orWhereRaw('CAST(total_amount AS SIGNED) = 0')
                ->orderByDesc('i.id');
            if ($this->rq->start_date) {
                $query->whereRaw('i.date >="' . $this->rq->start_date . '"');
            }
            if ($this->rq->end_date) {
                $query->whereRaw('i.date <= "' . $this->rq->end_date . '"');
            }

            $filename = 'invoice_short_return_' . date('Y-m-d') . '.csv';
            $i = 0;
            $callback = function () use (&$query, &$i) {
                $columns = [
                    "SL.",
                    "Date",
                    "Shop ID - name",
                    "Invoice ID",
                    "Invoice Amount",
                    "Short",
                    "Return",
                    "Status",
                ];
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                $query->chunk(500, function ($full_short_returns) use ($file, &$i) {
                    foreach ($full_short_returns as $full_short_return) {

                        $columns = [
                            ++$i,
                            $full_short_return->date,
                            $full_short_return->shop_id . " - " . $full_short_return->shop_name,
                            $full_short_return->id,
                            number_format($full_short_return->order_amount, 2),
                            number_format($full_short_return->short_amount, 2),
                            number_format($full_short_return->return_amount, 2),
                            $full_short_return->status
                        ];
                        fputcsv($file, $columns);
                    }
                });
                fclose($file);
            };

            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );

            return response()->streamDownload($callback, $filename, $headers);
        }
    }
    // public function trial_balance()
    // {
    //     $transaction_head = TransactionHead::query()->get();
    //     $data = collect();
    //     $data1 = collect();
    //     $totals = collect([
    //         'total_paid' => 0,
    //         'total_received' => 0
    //     ]);
    //     $query = DB::table('transactions')
    //         ->selectRaw('id,transaction_head,reference_of,referenced_to,
    //     transaction_type,payable_amount,SUM(received_amount) as received_amount,due_amount,transaction_parent,user_type,is_complete,transaction_note,created_by,
    //     DATE(created_at) as date')
    //         ->groupBy('transaction_head', 'date')
    //         ->orderByDesc('id');

    //     $has_query = false;
    //     if ($this->rq->start_date) {
    //         $has_query = true;
    //         $query->where('created_at', '>=', $this->rq->start_date . " 00:00:00");
    //     }
    //     if ($this->rq->end_date) {
    //         $has_query = true;
    //         $query->where('created_at', '<=', $this->rq->end_date . " 23:59:59");
    //     }
    //     if ($this->rq->transaction_head_id) {
    //         $has_query = true;
    //         $query->where('transaction_head', '=', $this->rq->transaction_head_id);
    //     }
        
    //     if($has_query){
    //         $data = $query->get();
    //         $totals['total_paid'] = number_format($data->where('transaction_type', 2)->sum('received_amount'), 2, '.', ',');
    //         $totals['total_received'] = number_format($data->where('transaction_type', 1)->sum('received_amount'), 2, '.', ',');
    //         $query = $this->rq->query();
            
            
    //     }
    //     else{
    //         $data = $query->paginate(50);
    //         // dd($data->items());
    //         $totals['total_paid'] = number_format($data->where('transaction_type', 2)->sum('received_amount'), 2, '.', ',');
    //         $totals['total_received'] = number_format($data->where('transaction_type', 1)->sum('received_amount'), 2, '.', ',');
    //         $query = $this->rq->query();
    //     }
    //         $page = 1;
    //         if ($this->rq->query('page') && $this->rq->query('page') > 1) {
    //             $page = 1 + ($this->rq->query('page') - 1) * 50;
    //         }
        
    //     return view("{$this->viewName}.trial_balance", compact('data', 'totals', 'page', 'query', 'has_query','transaction_head'));
    // }
    // public function trial_balance_download()
    // {

    //     $totals = collect([
    //         'total_paid' => 0,
    //         'total_received' => 0
    //     ]);
    //     $query = DB::table('transactions')
    //         ->selectRaw('id,transaction_head,reference_of,referenced_to,
    //     transaction_type,payable_amount,SUM(received_amount) as received_amount,due_amount,transaction_parent,user_type,is_complete,transaction_note,created_by,
    //     DATE(created_at) as date')
    //         ->groupBy('transaction_head', 'date')
    //         ->orderByDesc('id');
        
    //     if ($this->rq->start_date) {
    //         $query->where('created_at', '>=', $this->rq->start_date . " 00:00:00");
    //         //$filename = $filename . "_" . $this->rq->start_date;
    //     }
    //     if ($this->rq->end_date) {
    //         $query->where('created_at', '<=', $this->rq->end_date . " 23:59:59");
    //         //$filename = $filename . "_" . $this->rq->end_date;
    //     }
    //     if ($this->rq->transaction_head_id) {
    //         $query->where('transaction_head', '=', $this->rq->transaction_head_id);
    //     }
    //     $filename = 'trial_balance_' . date('Y-m-d') . '.csv';
    //     $i = 0;
    //     $callback = function () use (&$query, &$i, &$totals) {
    //         $columns = [
    //             "SL.",
    //             "Date",
    //             "Transacetion head",
    //             "Paid (৳)",
    //             "Received (৳)"
    //         ];
    //         $file = fopen('php://output', 'w');
    //         fputcsv($file, $columns);
    //         $query->chunk(500, function ($trial_balances) use ($file, &$i, &$totals) {
    //             $totals['total_paid'] += $trial_balances->where('transaction_type', 2)->sum('received_amount');
    //             $totals['total_received'] += $trial_balances->where('transaction_type', 1)->sum('received_amount');
    //             foreach ($trial_balances as $trial_balance) {
    //                 $columns = [
    //                     ++$i,
    //                     $trial_balance->date,
    //                     $trial_balance->reference_of,
    //                     $trial_balance->transaction_type == 2 ? $trial_balance->received_amount : 0,
    //                     $trial_balance->transaction_type == 1 ? $trial_balance->received_amount : 0
    //                 ];
    //                 fputcsv($file, $columns);
    //             }
    //         });

    //         fputcsv($file, [
    //             "", "", "Totals",
    //             "Paid: " . number_format($totals['total_paid'], 2),
    //             "Received: " . number_format($totals['total_received'], 2)
    //         ]);
    //         fclose($file);
    //     };

    //     $headers = array(
    //         "Content-type"        => "text/csv",
    //         "Content-Disposition" => "attachment; filename=$filename",
    //         "Pragma"              => "no-cache",
    //         "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
    //         "Expires"             => "0"
    //     );

    //     return response()->streamDownload($callback, $filename, $headers);
    // }
    
    public function trial_balance(Request $request)
    {
        $query = DB::table('voucher_accounts as va')
            ->leftJoin('voucher_lines as vl', 'va.id', '=', 'vl.voucher_account_id')
            ->leftJoin('vouchers as v', 'vl.voucher_id', '=', 'v.id')
            ->select(
                'va.id',
                'va.code',
                'va.name',
                'va.type',
                DB::raw('SUM(COALESCE(vl.debit,0)) as debit'),
                DB::raw('SUM(COALESCE(vl.credit,0)) as credit'),
                DB::raw('SUM(COALESCE(vl.debit,0)-COALESCE(vl.credit,0)) as balance')
            );
    
        // Date Filter
        if ($request->filled('from_date')) {
            $query->whereDate('v.entry_date', '>=', $request->from_date);
        }
    
        if ($request->filled('to_date')) {
            $query->whereDate('v.entry_date', '<=', $request->to_date);
        }
        
        if ($request->filled('type')) {
            $query->where('va.type', $request->type);
        }
    
        // // Parent Account
        // if ($request->filled('parent_id')) {
        //     $query->where('va.parent_id', $request->parent_id);
        // }
    
        // Single Account
        if ($request->filled('account_id')) {
            $query->where('va.id', $request->account_id);
        }
    
        $accounts = $query
            ->groupBy(
                'va.id',
                'va.code',
                'va.name',
                'va.type'
            )
            ->havingRaw('SUM(COALESCE(vl.debit,0)) <> 0 OR SUM(COALESCE(vl.credit,0)) <> 0')
            ->orderBy('va.code')
            ->get();
            // ->map(function ($row) {
    
            //     $row->debit = 0;
            //     $row->credit = 0;
    
            //     if ($row->balance > 0) {
            //         $row->debit = $row->balance;
            //     } elseif ($row->balance < 0) {
            //         $row->credit = abs($row->balance);
            //     }
    
            //     return $row;
            // });
    
        $totalDebit = $accounts->sum('debit');
        $totalCredit = $accounts->sum('credit');
    
        // if ($request->has('export')) {
    
        //     return Excel::download(
        //         new TrialBalanceExport(
        //             $request->from_date,
        //             $request->to_date,
        //             $request->voucher_type,
        //             $request->status,
        //             $request->type,
        //             $request->parent_id,
        //             $request->account_id
        //         ),
        //         'trial_balance.xlsx'
        //     );
        // }
    
        return view('admin.reports.trial_balance', compact(
            'accounts',
            'totalDebit',
            'totalCredit'
        ));
    }

   public function toplist_due()
    {
        $delivery_man = DeliveryMan::query()->get();
        $page=1;
        $query1=null;
        $data = collect();
        $data1=collect(); 
        $query = DB::table('top_lists as t')
                ->join('delivery_men as d', 'd.id', '=', 't.delivery_man_id')
                ->select('t.id', 'd.id as delId', 't.date', 't.status', 't.created_at', 't.updated_at', 'd.code', 'd.name', 'd.phone', 'd.age', 'd.address', 'd.nid');  
         $has_query = false;
        $data = $query->get();
        foreach ($data as $row) {
            $query1=null;
            $val=null;
            $val=$row->id;
            $val=(int)$val;
            $query1=DB::table('transactions')
                ->select('payable_amount',DB::raw('SUM(received_amount) as received_total'),DB::raw('ROUND((payable_amount - SUM(received_amount)), 2) as due'))
                ->where('transaction_head', '=',2)
                ->where('referenced_to', '=',$val)
                ->groupBy('referenced_to')
                ->havingRaw('payable_amount != SUM(received_amount)');
    
            $query1=$query1->get()->first();
            if($query1!=null){
            $row->payable_amount=$query1->payable_amount;
            $row->received_amount=$query1->received_total;
            $row->due_amount=$query1->due;
            }
            else{
            $row->payable_amount=null;
            $row->received_amount=null;
            $row->due_amount=null;
            }
        }
        $data = $data->reject(function ($item) {
            return $item->due_amount === null;
        });
        if ($this->rq->toplist_id) {
            $data = $data->filter(function ($item) {
            if($item->id===$this->rq->toplist_id)return $item;
            });
        }
         if ($this->rq->start_date) {
            $data = $data->filter(function ($item) {
            if($item->date>=$this->rq->start_date)return $item;
            });
        }
        if ($this->rq->end_date) {
            $data = $data->filter(function ($item) {
                if($item->date<=$this->rq->end_date)return $item;
            });
        }
        if ($this->rq->delivery_id) {
            $data = $data->filter(function ($item) {
                if($item->delId===$this->rq->delivery_id)return $item;
            });
        }
        $totals = collect([
            'total_payable' => 0,
            'total_received' => 0,
            'total_due' => 0
            
        ]);
        foreach($data as $row){
            $totals['total_payable']+=$row->payable_amount;
            $totals['total_received']+=$row->received_amount;
            $totals['total_due']+=$row->due_amount;
            
        }
         $query = $this->rq->query();
        return view("{$this->viewName}.toplist_due", compact('data', 'page','query', 'has_query','delivery_man','totals'));
    }

   public function toplist_due_download()
    {
        $delivery_man = DeliveryMan::query()->get();
        $page=1;
        $query1=null;
        $data = collect();
        $data1=collect(); 
        $query = DB::table('top_lists as t')
                ->join('delivery_men as d', 'd.id', '=', 't.delivery_man_id')
                ->select('t.id', 'd.id as delId', 't.date', 't.status', 't.created_at', 't.updated_at', 'd.code', 'd.name', 'd.phone', 'd.age', 'd.address', 'd.nid');  
         $has_query = false;
        $data = $query->get();
        foreach ($data as $row) {
            $query1=null;
            $val=null;
            $val=$row->id;
            $val=(int)$val;
            $query1=DB::table('transactions')
                ->select('payable_amount',DB::raw('SUM(received_amount) as received_total'),DB::raw('ROUND((payable_amount - SUM(received_amount)), 2) as due'))
                ->where('transaction_head', '=',2)
                ->where('referenced_to', '=',$val)
                ->groupBy('referenced_to')
                ->havingRaw('payable_amount != SUM(received_amount)');
    
            $query1=$query1->get()->first();
            if($query1!=null){
            $row->payable_amount=$query1->payable_amount;
            $row->received_amount=$query1->received_total;
            $row->due_amount=$query1->due;
            }
            else{
            $row->payable_amount=null;
            $row->received_amount=null;
            $row->due_amount=null;
            }
        }
        $data = $data->reject(function ($item) {
            return $item->due_amount === null;
        });
        if ($this->rq->toplist_id) {
            $data = $data->filter(function ($item) {
            if($item->id===$this->rq->toplist_id)return $item;
            });
        }
         if ($this->rq->start_date) {
            $data = $data->filter(function ($item) {
            if($item->date>=$this->rq->start_date)return $item;
            });
        }
        if ($this->rq->end_date) {
            $data = $data->filter(function ($item) {
                if($item->date<=$this->rq->end_date)return $item;
            });
        }
        if ($this->rq->delivery_id) {
            $data = $data->filter(function ($item) {
                if($item->delId===$this->rq->delivery_id)return $item;
            });
        }
        $totals = collect([
            'total_payable' => 0,
            'total_received' => 0,
            'total_due' => 0
            
        ]);
        foreach($data as $row){
            $totals['total_payable']+=$row->payable_amount;
            $totals['total_received']+=$row->received_amount;
            $totals['total_due']+=$row->due_amount;
            
        }
         $query = $this->rq->query();
        $filename = 'toplist_due_reports' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i, $data,$totals) {
            $columns = [
                "SL.",
                "Date",
                "Delivery Man Info",
                "Payable Amount",
                "Received Amount",
                "Due Amount"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
                foreach ($data as $discount) {
                    $columns = [
                        ++$i,
                        $discount->date,
                        $discount->delId."--".$discount->code."--".$discount->name."--".$discount->phone,
                        $discount->payable_amount,
                        $discount->received_amount,
                        $discount->due_amount
                    ];
                    fputcsv($file, $columns);
                }
            fputcsv($file, [
                "","","Totals",
                "Total Payable: " . $totals['total_payable'],
                "Total Received: " . $totals['total_received'],
                "Total Due: " . $totals['total_due']
            ]);
            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }
    
    public function addtional_discount()
    {
        $page=1;
        $has_query = false;
        $shopDetails = null;
        $totals=([
            'total_invoice_amount' => 0.0,
            'total_discount_amount' => 0.0
            ]);
        $data = collect();
        // $shops = Cache::remember('active_shops_list', 86400, function () {
        //     return Customer::where('customers.status', Customer::STATUS_SELECT["Active"])->join('users as u','u.id','=','customers.user_id')->select('customers.*','u.phone as cphone')->get();
        // });
        $shops = DB::table('customers as c')->select('c.*','u.phone as cphone')->join('users as u','u.id','=','c.user_id')->where('c.status','Active')->get();
        //dd($shops[0]);
        
        $query = DB::table('invoices')
            ->selectRaw('invoices.id,invoices.date,invoices.shop_id,invoices.total_amount
        ,invoices.short_amount,invoices.order_amount,invoices.discount,
        CASE invoices.discount
         WHEN 0 THEN 0
         ELSE (ROUND((invoices.order_amount - (invoices.short_amount+invoices.total_amount)),2))
        END discount_amount
        ,customers.shop_name')
            ->join('customers', 'customers.user_id', '=', 'invoices.shop_id')
             ->where('invoices.discount','>',0)
            ->orderByDesc('invoices.id');
            
        if ($this->rq->invoice_id ||$this->rq->shop_id || $this->rq->start_date || $this->rq->end_date) {
            $shopDetails = $shops->where('user_id', $this->rq->shop_id)->first();

            if (is_null($shopDetails)) {
                return redirect()->back()->withErrors('Shop not found or not activated');
            }
       if ($this->rq->shop_id) {
            $has_query = true;
            $query->where('invoices.shop_id', $this->rq->shop_id);
        }
        if ($this->rq->invoice_id) {
            $has_query = true;
            $query->where('invoices.id', $this->rq->invoice_id);
        }
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('date', '>=', $this->rq->start_date . " 00:00:00");
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('date', '<=', $this->rq->end_date . " 23:59:59");
        }
    
            $data = $query->get();
    
        }
        else{
            $data = $query->paginate(100);
            if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 100;
            }
        }
        
        foreach($data as $row){
            $totals['total_invoice_amount']+=$row->total_amount;
            $totals['total_discount_amount']+=$row->discount_amount;
        }
       //dd($data);
        //dd($has_query);
        $query = $this->rq->query();
        return view("{$this->viewName}.additional_discount", compact('data', 'page','query','has_query','shops','shopDetails','totals'));
    }
    public function addtional_discount_download()
    {
        $totals=([
            'total_invoice_amount' => 0.0,
            'total_discount_amount' => 0.0
            ]);
        $query = DB::table('invoices')
            ->selectRaw('invoices.id,invoices.date,invoices.shop_id,invoices.total_amount
        ,invoices.short_amount,invoices.order_amount,invoices.discount,
        CASE invoices.discount
         WHEN 0 THEN 0
         ELSE (ROUND((invoices.order_amount - (invoices.short_amount+invoices.total_amount)),2))
        END discount_amount
        ,customers.shop_name')
            ->join('customers', 'customers.user_id', '=', 'invoices.shop_id')
             ->where('invoices.discount','>',0)
            ->orderByDesc('invoices.id');

        if ($this->rq->invoice_id ||$this->rq->shop_id || $this->rq->start_date || $this->rq->end_date) {
           if ($this->rq->shop_id) {
                $query->where('invoices.shop_id', $this->rq->shop_id);
            }
            if ($this->rq->invoice_id) {
                $query->where('invoices.id', $this->rq->invoice_id);
            }
            if ($this->rq->start_date) {
                $query->where('date', '>=', $this->rq->start_date . " 00:00:00");
            }
            if ($this->rq->end_date) {
                $query->where('date', '<=', $this->rq->end_date . " 23:59:59");
            }
            $data = $query->get();
        }
        else{
            $data = $query->get();
        }
        foreach($data as $row){
            $totals['total_invoice_amount']+=$row->total_amount;
            $totals['total_discount_amount']+=$row->discount_amount;
        }
        $filename = 'additional_discount_report_' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i,$data,$totals) {
            $columns = [
                "SL.",
                "Shop name",
                "Date",
                "Invoice Id",
                "Invcoice Amount (৳)",
                "Discount Percent (%)",
                "Discount Amount (৳)"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
                foreach ($data as $discount) {
                    $columns = [
                        ++$i,
                        $discount->shop_name,
                        $discount->date,
                        $discount->id,
                        $discount->total_amount,
                        $discount->discount,
                        $discount->discount_amount,
                       
                    ];
                    fputcsv($file, $columns);
                }
            fputcsv($file, [
                "", "","", "Totals",
                "T.I.A.: " . number_format($totals['total_invoice_amount'], 2),"",
                "T.D.A.: " . number_format($totals['total_discount_amount'], 2)
            ]);

            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }
    public function balance()
    {
        $data = collect();
        $query = DB::table('transaction_balances')
            ->selectRaw('*')
            ->orderByDesc('id');
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('opening_date', '>=', $this->rq->start_date . " 00:00:00");
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('opening_date', '<=', $this->rq->end_date . " 23:59:59");
        }
        $data = $query->paginate(100);

        $query = $this->rq->query();
        $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 100;
        }
        return view("{$this->viewName}.balance_report", compact('data', 'page', 'query'));
    }
    public function balance_download()
    {

        $query = DB::table('transaction_balances')
            ->selectRaw('*')
            ->orderByDesc('id');

        $filename = 'balance_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i) {
            $columns = [
                "SL.",
                "Date",
                "Opening balance",
                "Closing balance"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($balances) use ($file, &$i) {

                foreach ($balances as $b) {
                    $columns = [
                        ++$i,
                        $b->opening_date,
                        $b->opening_balance,
                        $b->closing_balance
                    ];
                    fputcsv($file, $columns);
                }
            });

            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }
    
    
    public function balance_per_day()
    {
        $data = collect();
        $query = DB::table('transaction_balances')
            ->selectRaw('*')
            ->where('opening_date',date('Y-m-d'))
            ->orderByDesc('opening_date');
        // if ($this->rq->start_date) {
        //     $has_query = true;
        //     $query->where('opening_date', '>=', $this->rq->start_date . " 00:00:00");
        // }
        // if ($this->rq->end_date) {
        //     $has_query = true;
        //     $query->where('opening_date', '<=', $this->rq->end_date . " 23:59:59");
        // }
        $data = $query->get();
        //dd($data[0]->opening_date);
        if($data->count() > 0){
            $data2 = DB::select('select * from transactions where DATE(created_at)=?',[$data[0]->opening_date]);
            $pay = 0.00;
            $receive =0.00;
            foreach($data2 as $d){
                if($d->transaction_type == 1){
                    $receive += $d->received_amount;
                }
                else{
                    $pay += $d->received_amount;
                }
            }
            $data[0]->closing_balance = $data[0]->opening_balance + $receive - $pay;
            
        }
        $query = $this->rq->query();
        $page = 1;
        return view("{$this->viewName}.balance_per_day", compact('data', 'page', 'query'));
    }
    
    
    
    public function deliveryman_profit_summary_db(){
        $delivery_men = DeliveryMan::query()->get();
        $page=1;
        $data=collect();
        $totals = collect([
            'full_short_amount' => 0.00,
            'full_return_amount' => 0.00,
            'order_amount' => 0.00,
            'short_amount' => 0.00,
            'return_amount' => 0.00,
            'discount_amount' => 0.00,
            'delivered_amount' => 0.00,
            'purchase_amount' => 0.00,
            'total_invoices' => 0,
            'total_full_short' => 0,
            'total_full_return' => 0,
            'total_profit' => 0.00,
            'subtotal' =>0.00
        ]);
        if($this->rq->delivery_man_id && (!$this->rq->start_date && !$this->rq->end_date)){
            $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->where('delivery_man_id', '=', $this->rq->delivery_man_id)
                    ->groupBy('delivery_man_id');
        }
        else if(($this->rq->start_date && $this->rq->end_date) && !$this->rq->delivery_man_id){
           $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->whereBetween('date', [$this->rq->start_date, $this->rq->end_date])
                    ->groupBy('delivery_man_id');
        }
        else if($this->rq->start_date && $this->rq->end_date && $this->rq->delivery_man_id){
           $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->whereBetween('date', [$this->rq->start_date, $this->rq->end_date])
                    ->where('delivery_man_id', '=', $this->rq->delivery_man_id)
                    ->groupBy('delivery_man_id');
        }
        else{
            $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        'date',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->groupBy('date', 'delivery_man_id');
        }
        $data = json_decode(json_encode($query->get()), true);
        $totals = [
            'total_invoices' => 0,
            'full_short_invoices_no' => 0,
            'full_return_invoices_no' => 0,
            'full_short_invoices_amount' => 0.00,
            'full_return_invoices_amount' => 0.00,
            'total_order' => 0.00,
            'total_short' => 0.00,
            'total_return' => 0.00,
            'total_discount' => 0.00,
            'delivered_amount' => 0.00,
            'total_purchase' => 0.00,
            'subtotal' => 0.00,
            'total_profit' => 0.00,
        ];
        $delivery_men_summary = $data;
        // Add delivery man totals to overall totals
        foreach ($delivery_men_summary as $summary) {
            $totals['total_invoices'] += $summary['total_invoices'];
            $totals['full_short_invoices_no'] += $summary['full_short_invoices_no'];
            $totals['full_return_invoices_no'] += $summary['full_return_invoices_no'];
            $totals['full_short_invoices_amount'] += $summary['full_short_invoices_amount'];
            $totals['full_return_invoices_amount'] += $summary['full_return_invoices_amount'];
            $totals['total_order'] += $summary['total_order'];
            $totals['total_short'] += $summary['total_short'];
            $totals['total_return'] += $summary['total_return'];
            $totals['total_discount'] += $summary['total_discount'];
            $totals['delivered_amount'] += $summary['delivered_amount'];
            $totals['total_purchase'] += $summary['total_purchase'];
            $totals['subtotal'] += $summary['subtotal'];
            $totals['total_profit'] += $summary['profit'];
        }
        $data = $delivery_men_summary;
        $query = $this->rq->query();
        return view("{$this->viewName}.deliveryman_profit_summary_db", compact('data', 'delivery_men','query','totals'));
    }
    
    
    public function deliveryman_profit_summary_db_download(){
        $delivery_men = DeliveryMan::query()->get();
        $data=collect();
        $totals = collect([
            'full_short_amount' => 0.00,
            'full_return_amount' => 0.00,
            'order_amount' => 0.00,
            'short_amount' => 0.00,
            'return_amount' => 0.00,
            'discount_amount' => 0.00,
            'delivered_amount' => 0.00,
            'purchase_amount' => 0.00,
            'total_invoices' => 0,
            'total_full_short' => 0,
            'total_full_return' => 0,
            'total_profit' => 0.00,
            'subtotal' =>0.00
        ]);
        if($this->rq->delivery_man_id && (!$this->rq->start_date && !$this->rq->end_date)){
            $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->where('delivery_man_id', '=', $this->rq->delivery_man_id)
                    ->groupBy('delivery_man_id');
        }
        else if(($this->rq->start_date && $this->rq->end_date) && !$this->rq->delivery_man_id){
           $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->whereBetween('date', [$this->rq->start_date, $this->rq->end_date])
                    ->groupBy('delivery_man_id');
        }
        else if($this->rq->start_date && $this->rq->end_date && $this->rq->delivery_man_id){
           $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->whereBetween('date', [$this->rq->start_date, $this->rq->end_date])
                    ->where('delivery_man_id', '=', $this->rq->delivery_man_id)
                    ->groupBy('delivery_man_id');
        }
        else{
            $query = DB::table('delivery_man_summaries')
                    ->select(
                        'delivery_man_id',
                        'delivery_man_name',
                        'delivery_man_code',
                        'delivery_man_phone',
                        'date',
                        DB::raw('SUM(total_invoices) as total_invoices'),
                        DB::raw('SUM(full_short_invoices_no) as full_short_invoices_no'),
                        DB::raw('SUM(full_return_invoices_no) as full_return_invoices_no'),
                        DB::raw('SUM(full_short_invoices_amount) as full_short_invoices_amount'),
                        DB::raw('SUM(full_return_invoices_amount) as full_return_invoices_amount'),
                        DB::raw('SUM(total_order) as total_order'),
                        DB::raw('SUM(total_short) as total_short'),
                        DB::raw('SUM(total_return) as total_return'),
                        DB::raw('SUM(total_discount) as total_discount'),
                        DB::raw('SUM(delivered_amount) as delivered_amount'),
                        DB::raw('SUM(total_purchase) as total_purchase'),
                        DB::raw('SUM(subtotal) as subtotal'),
                        DB::raw('SUM(profit) as profit')
                    )
                    ->where('date', '>=', '2024-01-01')
                    ->groupBy('date', 'delivery_man_id');
        }
        $data = json_decode(json_encode($query->get()), true);
        $totals = [
            'total_invoices' => 0,
            'full_short_invoices_no' => 0,
            'full_return_invoices_no' => 0,
            'full_short_invoices_amount' => 0.00,
            'full_return_invoices_amount' => 0.00,
            'total_order' => 0.00,
            'total_short' => 0.00,
            'total_return' => 0.00,
            'total_discount' => 0.00,
            'delivered_amount' => 0.00,
            'total_purchase' => 0.00,
            'subtotal' => 0.00,
            'total_profit' => 0.00,
        ];
        $delivery_men_summary = $data;
        foreach ($delivery_men_summary as $summary) {
            $totals['total_invoices'] += $summary['total_invoices'];
            $totals['full_short_invoices_no'] += $summary['full_short_invoices_no'];
            $totals['full_return_invoices_no'] += $summary['full_return_invoices_no'];
            $totals['full_short_invoices_amount'] += $summary['full_short_invoices_amount'];
            $totals['full_return_invoices_amount'] += $summary['full_return_invoices_amount'];
            $totals['total_order'] += $summary['total_order'];
            $totals['total_short'] += $summary['total_short'];
            $totals['total_return'] += $summary['total_return'];
            $totals['total_discount'] += $summary['total_discount'];
            $totals['delivered_amount'] += $summary['delivered_amount'];
            $totals['total_purchase'] += $summary['total_purchase'];
            $totals['subtotal'] += $summary['subtotal'];
            $totals['total_profit'] += $summary['profit'];
        }
        $data = $delivery_men_summary;
        $filename = 'deliveryMan_profit_summary_report_db' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i, $totals, $data) {
            $columns = [
                "SL.",
                "Delivery Man Code",
                "Delivery Man Name",
                "Delivery Man Phone",
                "Total Invoices",
                "Full Short No",
                "Full Short Amount",
                "Full Return No",
                "Full Return Amount",
                "Total Order Amount",
                "Total Short Amount",
                "Total Return Amount",
                "Total Discount Amount",
                "Total Delivered Amount",
                "Total Purchase Amount",
                "Total Profit Before Discount",
                "Total Profit After Discount"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

                foreach ($data as $b) {
                    $columns = [
                        ++$i,
                        $b['delivery_man_code'],
                        $b['delivery_man_name'],
                        $b['delivery_man_phone'],
                        $b['total_invoices'],
                        $b['full_short_invoices_no'],
                        $b['full_short_invoices_amount'],
                        $b['full_return_invoices_no'],
                        $b['full_return_invoices_amount'],
                        $b['total_order'],
                        $b['total_short'],
                        $b['total_return'],
                        $b['total_discount'],
                        $b['delivered_amount'],
                        $b['total_purchase'],
                        $b['profit'] + $b['total_discount'],
                        $b['profit']
                        
                    ];
                    fputcsv($file, $columns);
                }
            fputcsv($file, [
                "",
                "Totals","",
                "",
                $totals['total_invoices'],
                $totals['full_short_invoices_no'],
                number_format($totals['full_short_invoices_amount'],2),
                $totals['full_return_invoices_no'],
                number_format($totals['full_return_invoices_amount'],2),
                number_format($totals['total_order'],2),
                number_format($totals['total_short'],2),
                number_format($totals['total_return'],2),
                number_format($totals['total_discount'],2),
                number_format($totals['delivered_amount'],2),
                number_format($totals['total_purchase'],2),
                number_format(($totals['total_profit'] + $totals['total_discount']),2),
                number_format($totals['total_profit'],2),
            ]);
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }
    
    public function invoice_sales_download_sum()
    {
        if(!$this->rq->del_id){
            return response()->json(['error' => 'Deliveryman ID or date fields are required'], 400);
        }
        if(!$this->rq->start_date || !$this->rq->end_date){
            return response()->json(['error' => 'Deliveryman ID or date fields are required'], 400);
        }
        $query = DB::table('invoices as i')
            ->select('i.id','i.status as in_status','d.name as dname','d.phone as dphone','d.code as dcode','c.shop_name as shop_name','u.phone as shop_phone','u.id as shop_id',DB::raw('ROUND(i.total_amount,2) AS total_amount'),'i.return_amount','i.order_amount','i.short_amount','i.date','i.discount', DB::raw('ROUND(i.order_amount - i.short_amount,2) AS after_short'),DB::raw('ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) AS discount_amount'), 'io.invoice_id', 'io.order_id', "o.shop_order_number", "o.profit", "o.amount", "o.order_date", "op.product_id")
            ->selectRaw('        
        ROUND(i.order_amount-i.return_amount) as sale_amount,
        SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount
        ')
            ->join('invoice_order as io', 'i.id', '=', 'io.invoice_id')
            ->join('orders as o', 'io.order_id', '=', 'o.id')
            ->join('order_products as op', 'op.order_id', '=', 'o.id')
            ->join('customers as c', 'c.user_id', '=', 'i.shop_id')
            ->join('users as u', 'c.user_id', '=', 'u.id')
            ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
            ->whereNotIn('i.id', [477885, 477839, 477809, 477802, 477760, 477709, 477706, 477694, 477625, 477622, 477104, 476276])
            ->where('i.delivery_man_id', '=', $this->rq->del_id)
            ->whereBetween('i.date', [$this->rq->start_date, $this->rq->end_date])
            ->groupBy('i.id');
        $filename = 'invoice_report' . '_' . date('Y-m-d');
        if ($this->rq->shop_id) {
            $query->where('u.id', '=', $this->rq->shop_id);
        }
        $data = $query->get();
        foreach($data as $row){
            $invoice_id = (int)$row->id;
            $dis = 0.00;
            $d1 = 0.00;
            $sub = 0.00;
            $dis=round($row->discount_amount);
            $d1=$row->after_short;
            $row->subtotal=round($d1-$dis);
            $afterDis = $d1 - $dis;
            $sub=round($d1-$dis);
            $row->sale_amount = round($afterDis - $row->return_amount);
            if($row->in_status == "Full Short" || $row->in_status == "Full Return"){
                $row->sale_amount = 0.00;
                $row->product_purchase_amount = 0.00;
            }
            else{
                if($row->order_amount-$row->short_amount!=0 && $row->order_amount-$row->return_amount!=0){
                    $row->product_purchase_amount = $row->product_purchase_amount;
                 }
                 else{
                     $row->sale_amount = 0.00;
                     $row->product_purchase_amount = 0.00;
                 }
            }
            $row->profit = $row->sale_amount - $row->product_purchase_amount;
        }
        $filename .= ".csv";
        $i = 0;
       $invoice_summary = [];
        foreach ($data as $row) {
            $shop_id = $row->shop_id;
            if (!isset($invoice_summary[$shop_id])) {
                $invoice_summary[$shop_id] = [
                    'delivery_man_name' => $row->dname,
                    'delivery_man_code' => $row->dcode,
                    'delivery_man_phone' => $row->dphone,
                    'shop_name' => $row->shop_name,
                    'shop_phone' =>$row->shop_phone,
                    'order_amount' => 0.00,
                    'short_amount' => 0.00,
                    'subtotal' => 0.00,
                    'return_amount' => 0.00,
                    'sale_amount' => 0.00,
                    'product_purchase_amount' => 0.00,
                    'profit' => 0.00,
                    'discount_amount' => 0.00,
                ];
            }
            $invoice_summary[$shop_id]['order_amount'] += $row->order_amount;
            $invoice_summary[$shop_id]['short_amount'] += $row->short_amount;
            $invoice_summary[$shop_id]['subtotal'] += $row->subtotal;
            $invoice_summary[$shop_id]['return_amount'] += $row->return_amount;
            $invoice_summary[$shop_id]['sale_amount'] += $row->sale_amount;
            $invoice_summary[$shop_id]['product_purchase_amount'] += $row->product_purchase_amount;
            $invoice_summary[$shop_id]['profit'] += $row->profit;
            $invoice_summary[$shop_id]['discount_amount'] += round($row->discount_amount);
        }
        $invoice_summary = array_values($invoice_summary);
        $totals = collect([
            'order_amount' => 0.00, 
            'sale_amount' => 0.00, 
            'return_amount' => 0.00,
            'short_amount' => 0.00, 
            'subtotal' => 0.00,
            'product_purchase_amount' => 0.00, 
            'profit' => 0.00, 
            'discount_amount' => 0.00
        ]);
        foreach ($invoice_summary as $row) {
            $totals['order_amount'] += $row['order_amount'];
            $totals['short_amount'] += $row['short_amount'];
            $totals['discount_amount'] += $row['discount_amount'];
            $totals['subtotal'] += $row['subtotal'];
            $totals['return_amount'] += $row['return_amount'];
            $totals['sale_amount'] += $row['sale_amount'];
            $totals['product_purchase_amount'] += $row['product_purchase_amount'];
            $totals['profit'] += $row['profit'];
        }
         
        $callback = function () use ($invoice_summary,$totals, &$query, &$i) {
            $columns = [
                "SL",
                "Shop Info",
                "Del Info",
                "Order Amount (৳)",
                "Short amount (৳)",
                "Discount (%)",
                "Subtotal",
                "Return amount (৳)",
                "Sales amount (৳)",
                "Product purchase amount (৳)",
                "Profit (৳)"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($invoice_summary as $b) {
                $columns = [
                    ++$i,
                    $b['shop_name']."\n".$b['shop_phone'],
                    $b['delivery_man_name']."\n".$b['delivery_man_code']."\n".$b['delivery_man_phone'],
                    $b['order_amount'],
                    $b['short_amount'],
                    $b['discount_amount'],
                    $b['subtotal'],
                    $b['return_amount'],
                    $b['sale_amount'],
                    $b['product_purchase_amount'],
                    $b['profit']
                ];
                fputcsv($file, $columns);
            }
            fputcsv($file, [
                "", "",
                "Totals",
                round($totals['order_amount']),
                $totals['short_amount'], 
                $totals['discount_amount'],
                $totals['subtotal'],
                $totals['return_amount'],
                $totals['sale_amount'],
                $totals['product_purchase_amount'],
                $totals['profit']
            ]);
            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }
    
    public function deliveryman_profit_summary(){
        // dd(now()->format('Y-m-d'));
        $delivery_men = DeliveryMan::query()->get();
        $has_query=false;
        $page=1;
        $data=collect();
        $purchaseSub = DB::table('invoice_products')
            ->select(
                'invoice_id',
                DB::raw('SUM(purchase_price * delivered_quantity) as total_purchase_price')
            )
            ->groupBy('invoice_id');
        
        $query = DB::table('invoices as i')
            ->select(
                'i.delivery_man_id',
                'd.name as delivery_man_name',
                'd.phone as delivery_man_phone',
                'd.code as delivery_man_code',
                DB::raw('COUNT(i.id) as invoice_count'),
                DB::raw('SUM(i.order_amount) as order_amount'),
                DB::raw('SUM(i.short_amount) as short_amount'),
                DB::raw('SUM(i.return_amount) as return_amount'),
                DB::raw('SUM(i.addi_discount_amount) as addi_discount_amount'),
                DB::raw('SUM(i.delivered_amount_after_round) as delivered_amount_after_round'),
                DB::raw('SUM(ip.total_purchase_price) as total_purchase_price')
            )
            ->leftJoin('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
            ->leftJoinSub($purchaseSub, 'ip', function ($join) {
                $join->on('ip.invoice_id', '=', 'i.id');
            })
            ->groupBy(
                'd.id',
                'd.name',
                'd.phone'
            );
            // dd($query);
                if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date){
                    if ($this->rq->delivery_man_id) {
                        $query->where('delivery_man_id', $this->rq->delivery_man_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('date','>=', $this->rq->start_date);
                    }
                    if ($this->rq->end_date) {
                        $query->where('date','<=', $this->rq->end_date);
                    }
                    $data=$query->get();
                    $has_query = true;
                }
                else  
                {
                    $query->where('date','=', now()->format('Y-m-d'));
                    $data = $query->get();
                }
            $totals = collect([
                'order_amount' => 0.00,
                'short_amount' => 0.00,
                'return_amount' => 0.00,
                'discount_amount' => 0.00,
                'delivered_amount' => 0.00,
                'purchase_amount' => 0.00,
                'total_invoices' => 0,
                'total_profit' => 0.00
            ]);
       foreach($data as $d){
           $d->profit = $d->delivered_amount_after_round - $d->total_purchase_price;
           $totals['total_invoices'] += $d->invoice_count;
           $totals['order_amount'] += $d->order_amount;
           $totals['short_amount'] += $d->short_amount;
           $totals['return_amount'] += $d->return_amount;
           $totals['discount_amount'] += $d->addi_discount_amount;
           $totals['delivered_amount'] += $d->delivered_amount_after_round;
           $totals['purchase_amount'] += $d->total_purchase_price;
           $totals['total_profit'] += $d->profit;
       }
    //   $data = $data->toArray();
    $data = $data->map(function($item){
        return (array) $item; // convert each stdClass to array
    })->toArray();
         $query = $this->rq->query();
         return view("{$this->viewName}.deliveryman_profit_summary", compact('data', 'delivery_men','query','totals'));
    }
    
    
    
    public function deliveryman_profit_summary_download()
    {
        $delivery_men = DeliveryMan::query()->get();
        $has_query=false;
        $page=1;
        $data=collect();
        $purchaseSub = DB::table('invoice_products')
            ->select(
                'invoice_id',
                DB::raw('SUM(purchase_price * delivered_quantity) as total_purchase_price')
            )
            ->groupBy('invoice_id');
        
        $query = DB::table('invoices as i')
            ->select(
                'i.delivery_man_id',
                'd.name as delivery_man_name',
                'd.phone as delivery_man_phone',
                'd.code as delivery_man_code',
                DB::raw('COUNT(i.id) as invoice_count'),
                DB::raw('SUM(i.order_amount) as order_amount'),
                DB::raw('SUM(i.short_amount) as short_amount'),
                DB::raw('SUM(i.return_amount) as return_amount'),
                DB::raw('SUM(i.addi_discount_amount) as addi_discount_amount'),
                DB::raw('SUM(i.delivered_amount_after_round) as delivered_amount_after_round'),
                DB::raw('SUM(ip.total_purchase_price) as total_purchase_price')
            )
            ->leftJoin('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
            ->leftJoinSub($purchaseSub, 'ip', function ($join) {
                $join->on('ip.invoice_id', '=', 'i.id');
            })
            ->groupBy(
                'd.id',
                'd.name',
                'd.phone'
            );
            // dd($query);
                if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date){
                    if ($this->rq->delivery_man_id) {
                        $query->where('delivery_man_id', $this->rq->delivery_man_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('date','>=', $this->rq->start_date);
                    }
                    if ($this->rq->end_date) {
                        $query->where('date','<=', $this->rq->end_date);
                    }
                    $data=$query->get();
                    $has_query = true;
                }
                else  
                {
                    $query->where('date','=', now()->format('Y-m-d'));
                    $data = $query->get();
                }
            $totals = collect([
                'order_amount' => 0.00,
                'short_amount' => 0.00,
                'return_amount' => 0.00,
                'discount_amount' => 0.00,
                'delivered_amount' => 0.00,
                'purchase_amount' => 0.00,
                'total_invoices' => 0,
                'total_profit' => 0.00
            ]);
       foreach($data as $d){
           $d->profit = $d->delivered_amount_after_round - $d->total_purchase_price;
           $totals['total_invoices'] += $d->invoice_count;
           $totals['order_amount'] += $d->order_amount;
           $totals['short_amount'] += $d->short_amount;
           $totals['return_amount'] += $d->return_amount;
           $totals['discount_amount'] += $d->addi_discount_amount;
           $totals['delivered_amount'] += $d->delivered_amount_after_round;
           $totals['purchase_amount'] += $d->total_purchase_price;
           $totals['total_profit'] += $d->profit;
       }
    //   $data = $data->toArray();
    $data = $data->map(function($item){
        return (array) $item; // convert each stdClass to array
    })->toArray();
        
        $filename = 'deliveryMan_profit_summary_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i, $totals, $data) {
            $columns = [
                "SL.",
                "Delivery Man Code",
                "Delivery Man Name",
                "Total Invoices",
                "Total Order Amount",
                "Total Short Amount",
                "Total Return Amount",
                "Total Discount Amount",
                "Total Delivered Amount",
                "Total Purchase Amount",
                "Total Profit"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

                foreach ($data as $b) {
                    $columns = [
                        ++$i,
                        $b['delivery_man_code'],
                        $b['delivery_man_name'],
                        $b['invoice_count'],
                        $b['order_amount'],
                        $b['short_amount'],
                        $b['return_amount'],
                        $b['addi_discount_amount'],
                        $b['delivered_amount_after_round'],
                        $b['total_purchase_price'],
                        $b['profit']
                        
                    ];
                    fputcsv($file, $columns);
                }
            fputcsv($file, [
                "Totals","",
                "",
                $totals['total_invoices'],
                number_format($totals['order_amount'],2),
                number_format($totals['short_amount'],2),
                number_format($totals['return_amount'],2),
                number_format($totals['discount_amount'],2),
                number_format($totals['delivered_amount'],2),
                number_format($totals['purchase_amount'],2),
                number_format($totals['total_profit'],2),
            ]);
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }
    
    public function deliveryman_profit(){
        $delivery_men = DeliveryMan::query()->get();
        $has_query=false;
        $page=1;
        $data=collect();
        $totals = collect([
            'full_short_amount' => 0.00,
            'full_return_amount' => 0.00,
            'order_amount' => 0.00,
            'short_amount' => 0.00,
            'return_amount' => 0.00,
            'discount_amount' => 0.00,
            'delivered_amount' => 0.00,
            'purchase_amount' => 0.00,
            'total_invoices' => 0,
            'total_full_short' => 0,
            'total_full_return' => 0,
            'total_profit' => 0.00,
            'subtotal' =>0.00
        ]);
        $query=DB::table('top_lists AS t')
                ->select(
                    't.id AS toplist_id',
                    't.date AS toplist_date',
                    DB::raw('COUNT(i.id) AS total_invoices'),
                    DB::raw('COUNT(CASE WHEN inv.status = "Full Return" THEN inv.id END) AS full_return_invoices_no'),
                    DB::raw('COUNT(CASE WHEN inv.status = "Full Short" THEN inv.id END) AS full_short_invoices_no'),
                    DB::raw('ROUND(SUM(CASE WHEN inv.status = "Full Return" THEN inv.order_amount ELSE 0 END), 2) AS full_return_invoices_amount'),
                    DB::raw('ROUND(SUM(CASE WHEN inv.status = "Full Short" THEN inv.order_amount ELSE 0 END), 2) AS full_short_invoices_amount'),
                    'd.id AS delivery_man_id',
                    'd.name AS delivery_man_name',
                    'd.code AS delivery_man_code',
                    'd.phone AS delivery_man_phone',
                    DB::raw('ROUND(SUM(i.order_amount)) AS total_order'),
                    DB::raw('ROUND(SUM(i.short_amount), 2) AS total_short'),
                    DB::raw('ROUND(SUM(i.return_amount), 2) AS total_return'),
                    DB::raw('SUM(ROUND(((i.order_amount-i.short_amount)/100)*i.discount)) AS total_discount'),
                    // DB::raw('ROUND(ROUND(SUM(i.order_amount),2) - (ROUND(SUM(i.return_amount), 2) + SUM(round(((i.order_amount - i.short_amount) / 100) * i.discount)) + ROUND(SUM(i.short_amount), 2))) AS delivered_amount')
                    DB::raw('round(sum(i.total_amount)-ROUND(SUM(i.return_amount), 2)) AS delivered_amount')
                )
                ->join('top_list_invoices AS ti', 't.id', '=', 'ti.top_list_id')
                ->join('invoices AS i', 'i.id', '=', 'ti.invoice_id')
                ->join('delivery_men AS d', 'd.id', '=', 't.delivery_man_id')
                ->leftJoin('invoices AS inv', 'inv.id', '=', 'ti.invoice_id')
                ->groupBy('t.id')
                ->orderByDesc('t.id');
                if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date||$this->rq->toplist_id){
                    if ($this->rq->delivery_man_id) {
                        $query->where('d.id', $this->rq->delivery_man_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('t.date','>=', $this->rq->start_date);
                    }
                    if ($this->rq->end_date) {
                        $query->where('t.date','<=', $this->rq->end_date);
                    }
                    if ($this->rq->toplist_id) {
                        $query->where('t.id', $this->rq->toplist_id);
                    }
                    $data=$query->get();
                    $has_query = true;
                }
                else  
                {
                    $data=$query->paginate(50);
                    if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                        $page = 1 + ($this->rq->query('page') - 1) * 50;
                    }
                }
       
        foreach($data as $row){
            $toplist_id=(int)$row->toplist_id;
            $row->total_purchase= DB::table('top_lists AS tp')
                                ->join('top_list_invoices AS ti', 'ti.top_list_id', '=', 'tp.id')
                                ->join('invoice_order AS io', 'io.invoice_id', '=', 'ti.invoice_id')
                                ->join('orders AS o', 'o.id', '=', 'io.order_id')
                                ->join('order_products AS op', 'op.order_id', '=', 'o.id')
                                ->where('tp.id', '=', $toplist_id)
                                ->selectRaw('SUM((op.quantity - COALESCE(op.short, 0) - COALESCE(op.return, 0)) * op.current_price) AS total_purchase')
                                ->get()->toArray()[0]->total_purchase;
            $discount1=DB::table('invoices AS i')
                            ->select(
                                'i.id',
                                'i.total_amount',
                                'i.return_amount',
                                'i.order_amount',
                                'i.short_amount',
                                'i.status as in_status',
                                DB::raw('round(i.order_amount - i.short_amount,2) AS after_short'),
                                DB::raw('ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) AS discount')
                                // DB::raw('ROUND(ROUND(i.order_amount - i.short_amount) - ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) - i.return_amount) AS delivered')
                            )
                            ->join('top_list_invoices AS ti', 'ti.invoice_id', '=', 'i.id')
                            ->where('ti.top_list_id', '=', $toplist_id)
                            ->get();
                //dd($row);
                $row->total_short = 0.00;
                $row->total_return = 0.00;
                $row->total_discount = 0.00;
                $row->after_short = 0.00;
                $row->subtotal = 0.00;
                $row->delivered_amount = 0.00;
                //dd($discount1);
            foreach($discount1 as $row1){
                $dis = 0.00;
                $d1 = 0.00;
                $sub = 0.00;
                $row->total_short += $row1->short_amount;
                $row->total_return += $row1->return_amount;
                $row->total_discount += $row1->discount;
                $dis=round($row1->discount);
                $row->after_short += round($row1->after_short,2);
                $d1 = round($row1->after_short,2);
                $afterDis = $d1 - $dis;
                $row->subtotal += round($d1-$dis);
                $sub=round($d1-$dis);
                if($row1->in_status != "Full Return"){
                    // $row->delivered_amount -=  $sub;
                    $row->delivered_amount += round($sub-$row1->return_amount);
                }
                //  $row->delivered_amount += round($afterDis - $row1->return_amount);
            }
            //dd($data);
            $totals['full_short_amount']+=$row->full_short_invoices_amount;
            $totals['full_return_amount']+=$row->full_return_invoices_amount;
            $totals['order_amount']+=$row->total_order;
            $totals['short_amount']+=$row->total_short;
            $totals['return_amount']+=$row->total_return;
            $totals['discount_amount']+=$row->total_discount;
            $totals['delivered_amount']+=$row->delivered_amount;
            $totals['purchase_amount']+=$row->total_purchase;
            $totals['total_invoices']+=$row->total_invoices;
            $totals['total_full_short']+=$row->full_short_invoices_no;
            $totals['total_full_return']+=$row->full_return_invoices_no;
            $totals['subtotal']+=$row->subtotal;
        }
        //$totals['delivered_amount'] = round($totals['subtotal'] - $totals['return_amount']);
        //dd($totals);
        //$totals['order_amount']=number_format(round($totals['order_amount']),2,'.','');
        $totals['total_profit']=$totals['delivered_amount']-$totals['purchase_amount'];
        //dd($data->toArray());
         $query = $this->rq->query();
         return view("{$this->viewName}.deliveryman_profit", compact('data', 'page', 'delivery_men','has_query','query','totals'));
    }
    
    public function deliveryman_profit_download()
    {
        $delivery_men = DeliveryMan::query()->get();
        $has_query=false;
        $page=1;
        $data=collect();
        $totals = collect([
            'full_short_amount' => 0.00,
            'full_return_amount' => 0.00,
            'order_amount' => 0.00,
            'short_amount' => 0.00,
            'return_amount' => 0.00,
            'discount_amount' => 0.00,
            'delivered_amount' => 0.00,
            'purchase_amount' => 0.00,
            'total_invoices' => 0,
            'total_full_short' => 0,
            'total_full_return' => 0
        ]);
        $query=DB::table('top_lists AS t')
                ->select(
                    't.id AS toplist_id',
                    't.date AS toplist_date',
                    DB::raw('COUNT(i.id) AS total_invoices'),
                    DB::raw('COUNT(CASE WHEN inv.status = "Full Return" THEN inv.id END) AS full_return_invoices_no'),
                    DB::raw('COUNT(CASE WHEN inv.status = "Full Short" THEN inv.id END) AS full_short_invoices_no'),
                    DB::raw('ROUND(SUM(CASE WHEN inv.status = "Full Return" THEN inv.order_amount ELSE 0 END), 2) AS full_return_invoices_amount'),
                    DB::raw('ROUND(SUM(CASE WHEN inv.status = "Full Short" THEN inv.order_amount ELSE 0 END), 2) AS full_short_invoices_amount'),
                    'd.id AS delivery_man_id',
                    'd.name AS delivery_man_name',
                    'd.code AS delivery_man_code',
                    'd.phone AS delivery_man_phone',
                    DB::raw('ROUND(SUM(i.order_amount)) AS total_order'),
                    DB::raw('ROUND(SUM(i.short_amount), 2) AS total_short'),
                    DB::raw('ROUND(SUM(i.return_amount), 2) AS total_return'),
                    DB::raw('ROUND(SUM((i.order_amount - i.short_amount) * i.discount) / 100) AS total_discount'),
                    // DB::raw('ROUND(ROUND(SUM(i.order_amount),2) - (ROUND(SUM(i.return_amount), 2) + ROUND(SUM((i.order_amount - i.short_amount) * i.discount) / 100) + ROUND(SUM(i.short_amount), 2)), 2) AS delivered_amount')
                    DB::raw('round(sum(i.total_amount)-ROUND(SUM(i.return_amount),2)) AS delivered_amount')
                )
                ->join('top_list_invoices AS ti', 't.id', '=', 'ti.top_list_id')
                ->join('invoices AS i', 'i.id', '=', 'ti.invoice_id')
                ->join('delivery_men AS d', 'd.id', '=', 't.delivery_man_id')
                ->leftJoin('invoices AS inv', 'inv.id', '=', 'ti.invoice_id')
                ->groupBy('t.id')
                ->orderByDesc('t.id');
                if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date||$this->rq->toplist_id){
                    if ($this->rq->delivery_man_id) {
                        $query->where('d.id', $this->rq->delivery_man_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('t.date','>=', $this->rq->start_date);
                    }
                    if ($this->rq->end_date) {
                        $query->where('t.date','<=', $this->rq->end_date);
                    }
                    if ($this->rq->delivery_man_id) {
                        $query->where('t.id', $this->rq->toplist_id);
                    }
                    // $data=$query->get();
                }
                else  
                {
                    $data=$query->paginate(50);
                    foreach($data as $row){
                        $toplist_id=(int)$row->toplist_id;
                        $row->total_purchase= DB::table('top_lists AS tp')
                                            ->join('top_list_invoices AS ti', 'ti.top_list_id', '=', 'tp.id')
                                            ->join('invoice_order AS io', 'io.invoice_id', '=', 'ti.invoice_id')
                                            ->join('orders AS o', 'o.id', '=', 'io.order_id')
                                            ->join('order_products AS op', 'op.order_id', '=', 'o.id')
                                            ->where('tp.id', '=', $toplist_id)
                                            ->selectRaw('SUM((op.quantity - COALESCE(op.short, 0) - COALESCE(op.return, 0)) * op.current_price) AS total_purchase')
                                            ->get()->toArray()[0]->total_purchase;
                        $totals['full_short_amount']+=$row->full_short_invoices_amount;
                        $totals['full_return_amount']+=$row->full_return_invoices_amount;
                        $totals['order_amount']+=$row->total_order;
                        $totals['short_amount']+=$row->total_short;
                        $totals['return_amount']+=$row->total_return;
                        $totals['discount_amount']+=$row->total_discount;
                        $totals['delivered_amount']+=$row->delivered_amount;
                        $totals['purchase_amount']+=$row->total_purchase;
                        $totals['total_invoices']+=$row->total_invoices;
                        $totals['total_full_short']+=$row->full_short_invoices_no;
                        $totals['total_full_return']+=$row->full_return_invoices_no;
            
                    }
                    $query=$this->rq->query();
                    if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                        $page = 1 + ($this->rq->query('page') - 1) * 50;
                    }
                    return view("{$this->viewName}.deliveryman_profit", compact('data', 'page', 'delivery_men','has_query','query','totals'));
                }
                // dd($query->get());
    // $query->chunk(500, function ($data) use (&$totals) {
    //     foreach($data as $row){
    //         $toplist_id=(int)$row->toplist_id;
    //         $row->total_purchase= DB::table('top_lists AS tp')
    //                             ->join('top_list_invoices AS ti', 'ti.top_list_id', '=', 'tp.id')
    //                             ->join('invoice_order AS io', 'io.invoice_id', '=', 'ti.invoice_id')
    //                             ->join('orders AS o', 'o.id', '=', 'io.order_id')
    //                             ->join('order_products AS op', 'op.order_id', '=', 'o.id')
    //                             ->where('tp.id', '=', $toplist_id)
    //                             ->selectRaw('SUM((op.quantity - COALESCE(op.short, 0) - COALESCE(op.return, 0)) * op.current_price) AS total_purchase')
    //                             ->get()->toArray()[0]->total_purchase;
    //         $totals['full_short_amount']+=$row->full_short_invoices_amount;
    //         $totals['full_return_amount']+=$row->full_return_invoices_amount;
    //         $totals['order_amount']+=$row->total_order;
    //         $totals['short_amount']+=$row->total_short;
    //         $totals['return_amount']+=$row->total_return;
    //         $totals['discount_amount']+=$row->total_discount;
    //         $totals['delivered_amount']+=$row->delivered_amount;
    //         $totals['purchase_amount']+=$row->total_purchase;
    //         $totals['total_invoices']+=$row->total_invoices;
    //         $totals['total_full_short']+=$row->full_short_invoices_no;
    //         $totals['total_full_return']+=$row->full_return_invoices_no;
    //     }
    //     $filename = 'deliveryMan_profit_report' . date('Y-m-d') . '.csv';
    //     $i = 0;
    //     $callback = function () use (&$query, &$i, $totals, $data) {
    //         $columns = [
    //             "SL.",
    //             "Delivery Man Info",
    //             "Toplist ID",
    //             "Date",
    //             "Total Invoices",
    //             "Full Short Info",
    //             "Full Return Info",
    //             "Total Order Amount",
    //             "Total Short Amount",
    //             "Total Return Amount",
    //             "Total Discount Amount",
    //             "Total Delivered Amount",
    //             "Total Purchase Amount",
    //             "Total Profit"
    //         ];
    //         $file = fopen('php://output', 'w');
    //         fputcsv($file, $columns);

    //             foreach ($data as $b) {
    //                 $columns = [
    //                     ++$i,
    //                     $b->delivery_man_id."--".$b->delivery_man_name."--".$b->delivery_man_code."--".$b->delivery_man_phone,
    //                     $b->toplist_id,
    //                     $b->toplist_date,
    //                     $b->total_invoices,
    //                     $b->full_short_invoices_no."--".$b->full_short_invoices_amount,
    //                     $b->full_return_invoices_no."--".$b->full_return_invoices_amount,
    //                     $b->total_order,
    //                     $b->total_short,
    //                     $b->total_return,
    //                     $b->total_discount,
    //                     $b->delivered_amount,
    //                     $b->total_purchase,
    //                     $b->delivered_amount-$b->total_purchase
    //                 ];
    //                 fputcsv($file, $columns);
    //             }
        
    //         fputcsv($file, [
    //             "Totals","","","",
    //             "Total Invoies: " . $totals['total_invoices'],
    //             "Total Full Short No & Amount: " . $totals['total_full_short']."--".number_format($totals['full_short_amount'],2),
    //             "Total Full Return No & Amount: " . $totals['total_full_return']."--".number_format($totals['full_return_amount'],2),
    //             "Total Order Amount: " . number_format($totals['order_amount'],2),
    //             "Total Short Amount: " . number_format($totals['short_amount'],2),
    //             "Total Return Amount: " . number_format($totals['return_amount'],2),
    //             "Total Discount Amount: " . number_format($totals['discount_amount'],2),
    //             "Total Delivered Amount: " . number_format($totals['delivered_amount'],2),
    //             "Total Purchase Amount: " . number_format($totals['purchase_amount'],2),
    //             "Total Profit Amount: " . number_format(($totals['delivered_amount']-$totals['purchase_amount']),2),
    //         ]);
    //         fclose($file);
    //     };
    // });

    // File details
    $filename = 'deliveryMan_profit_report_' . date('Y-m-d') . '.csv';
    
    $callback = function () use ($totals, $query) {
        $i = 0;
        $file = fopen('php://output', 'w');

        // CSV Header
        $columns = [
            "SL.",
            "Delivery Man Info",
            "Toplist ID",
            "Date",
            "Total Invoices",
            "Full Short Info",
            "Full Return Info",
            "Total Order Amount",
            "Total Short Amount",
            "Total Return Amount",
            "Total Discount Amount",
            "Total Delivered Amount",
            "Total Purchase Amount",
            "Total Profit"
        ];
        fputcsv($file, $columns);
            $query->chunk(500, function ($data) use (&$totals,$file,&$i) {
                
                $discount1=DB::table('invoices AS i')
                            ->select(
                                'ti.top_list_id as toplist_id',
                                'i.id',
                                'i.total_amount',
                                'i.return_amount',
                                'i.order_amount',
                                'i.short_amount',
                                'i.status as in_status',
                                DB::raw('round(i.order_amount - i.short_amount,2) AS after_short'),
                                DB::raw('ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) AS discount')
                                // DB::raw('ROUND(ROUND(i.order_amount - i.short_amount) - ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) - i.return_amount) AS delivered')
                            )
                            ->join('top_list_invoices AS ti', 'ti.invoice_id', '=', 'i.id')
                            ->whereIn('ti.top_list_id', $data->pluck('toplist_id')->toArray())
                            ->orderBy('ti.top_list_id')
                            ->get();
                // info(json_encode($data->pluck('toplist_id')->toArray()));
                // info(json_encode());
                $purchase = DB::table('top_lists AS tp')
                        ->join('top_list_invoices AS ti', 'ti.top_list_id', '=', 'tp.id')
                        ->join('invoice_order AS io', 'io.invoice_id', '=', 'ti.invoice_id')
                        ->join('orders AS o', 'o.id', '=', 'io.order_id')
                        ->join('order_products AS op', 'op.order_id', '=', 'o.id')
                        ->whereIn('tp.id', $data->pluck('toplist_id')->toArray())
                        ->selectRaw('SUM((op.quantity - COALESCE(op.short, 0) - COALESCE(op.return, 0)) * op.current_price) AS total_purchase,tp.id as toplist_id')
                        ->groupBy('tp.id')
                        ->get()
                        ->toArray(); 
                // dd($purchase);
                //  info(json_encode($purchase));
                foreach ($data as $row) {
                    $toplist_id = (int)$row->toplist_id;
                    for($i=0;$i<500;$i++){
                        // info(json_encode($purchase[$i]));
                        if($toplist_id == $purchase[$i]->toplist_id)
                            {
                                $row->total_purchase = $purchase[$i]->total_purchase;
                                break;
                            }
                    }
                        // info(json_encode($purchase[$i]));
                    for($i=0;$i<500;$i++){
                        $discount2 = $discount1->get($toplist_id, collect());
                        foreach($discount2 as $row1){
                            $dis = 0.00;
                            $d1 = 0.00;
                            $sub = 0.00;
                            $row->total_short += $row1->short_amount;
                            $row->total_return += $row1->return_amount;
                            $row->total_discount += $row1->discount;
                            $dis=round($row1->discount);
                            $row->after_short += round($row1->after_short,2);
                            $d1 = round($row1->after_short,2);
                            $afterDis = $d1 - $dis;
                            $row->subtotal += round($d1-$dis);
                            $sub=round($d1-$dis);
                            if($row1->in_status != "Full Return"){
                                // $row->delivered_amount -=  $sub;
                                $row->delivered_amount += round($sub-$row1->return_amount);
                            }
                        //  $row->delivered_amount += round($afterDis - $row1->return_amount);
                        }
                    }
                    // $row->total_purchase = array_search($toplist_id, array_column($purchase->toArray(), 'toplist_id'));
                    // info(json_encode(array_search($toplist_id, array_column($purchase->toArray(), 'toplist_id'))));
                    // info($toplist_id);
                    // Get total purchase directly
                    // $row->total_purchase = DB::table('top_lists AS tp')
                    //     ->join('top_list_invoices AS ti', 'ti.top_list_id', '=', 'tp.id')
                    //     ->join('invoice_order AS io', 'io.invoice_id', '=', 'ti.invoice_id')
                    //     ->join('orders AS o', 'o.id', '=', 'io.order_id')
                    //     ->join('order_products AS op', 'op.order_id', '=', 'o.id')
                    //     ->where('tp.id', '=', $toplist_id)
                    //     ->selectRaw('SUM((op.quantity - COALESCE(op.short, 0) - COALESCE(op.return, 0)) * op.current_price) AS total_purchase')
                    //     ->value('total_purchase'); 
            
                    // Accumulate totals
                    $totals['full_short_amount'] += $row->full_short_invoices_amount;
                    $totals['full_return_amount'] += $row->full_return_invoices_amount;
                    $totals['order_amount'] += $row->total_order;
                    $totals['short_amount'] += $row->total_short;
                    $totals['return_amount'] += $row->total_return;
                    $totals['discount_amount'] += $row->total_discount;
                    $totals['delivered_amount'] += $row->delivered_amount;
                    $totals['purchase_amount'] += $row->total_purchase;
                    $totals['total_invoices'] += $row->total_invoices;
                    $totals['total_full_short'] += $row->full_short_invoices_no;
                    $totals['total_full_return'] += $row->full_return_invoices_no;
                }
            
        // Data Rows
                foreach ($data as $b) {
                    fputcsv($file, [
                        ++$i,
                        $b->delivery_man_id . "--" . $b->delivery_man_name . "--" . $b->delivery_man_code . "--" . $b->delivery_man_phone,
                        $b->toplist_id,
                        $b->toplist_date,
                        $b->total_invoices,
                        $b->full_short_invoices_no . "--" . $b->full_short_invoices_amount,
                        $b->full_return_invoices_no . "--" . $b->full_return_invoices_amount,
                        $b->total_order,
                        $b->total_short,
                        $b->total_return,
                        $b->total_discount,
                        $b->delivered_amount,
                        $b->total_purchase,
                        $b->delivered_amount - $b->total_purchase
                    ]);
                }
            });

        // Totals Row
        fputcsv($file, [
            "Totals", "", "", "",
            "Total Invoices: " . $totals['total_invoices'],
            "Total Full Short No & Amount: " . $totals['total_full_short'] . "--" . number_format($totals['full_short_amount'], 2),
            "Total Full Return No & Amount: " . $totals['total_full_return'] . "--" . number_format($totals['full_return_amount'], 2),
            "Total Order Amount: " . number_format($totals['order_amount'], 2),
            "Total Short Amount: " . number_format($totals['short_amount'], 2),
            "Total Return Amount: " . number_format($totals['return_amount'], 2),
            "Total Discount Amount: " . number_format($totals['discount_amount'], 2),
            "Total Delivered Amount: " . number_format($totals['delivered_amount'], 2),
            "Total Purchase Amount: " . number_format($totals['purchase_amount'], 2),
            "Total Profit Amount: " . number_format(($totals['delivered_amount'] - $totals['purchase_amount']), 2),
        ]);

        fclose($file);
    };

    // // Execute callback
    // $callback();

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }
    public function drop_shop_list()
    {
        $shops = Customer::with('user')->get();
        $zones = Zone::get();
        
        // dd($shops[0]);
        //dd($shops->all()[0]->user->name);
        $data = collect();

        $query = DB::table('customers as c')
                    ->select('u.phone as phone','c.user_id', 'c.status', 'c.shop_name','c.shop_address','c.zone_id','z.zone_name', 'o.shop_id', DB::raw('MAX(o.order_date) as order_date'))
                    ->join('orders as o', 'o.shop_id', '=', 'c.user_id')
                    ->join('users as u', 'u.id', '=', 'c.user_id')
                    ->join('zones as z','z.id','=','c.zone_id')
                    ->groupBy('o.shop_id')
                    ->havingRaw('MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL 15 DAY)')
                    ->orderByDesc(DB::raw('MAX(o.order_date)'));
        if ($this->rq->interval) {
            $days = (int) $this->rq->interval;
            $query->havingRaw(
                "MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL {$days} DAY)"
            );
        }
        if ($this->rq->zone_id) {
            $query->where('c.zone_id', '=', $this->rq->zone_id);
        }
        if ($this->rq->shop_id) {
            $query->where('shop_id', '=', $this->rq->shop_id);
        }
        if ($this->rq->start_date) {
            $query->where('order_date', '>=', $this->rq->start_date);
        }
        if ($this->rq->end_date) {
            $query->where('order_date', '<=', $this->rq->end_date);
        }
        $data = $query->get();
        $query = $this->rq->query();
        $page = 1;
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 100;
        }
        return view("{$this->viewName}.drop_shop_list", compact('data', 'page', 'query','shops','zones'));
    }
    
    public function drop_shop_list_download()
    {
        // $data = collect();
        // $query = DB::table('customers as c')
        //             ->select('u.phone as phone','c.user_id', 'c.status', 'c.shop_name', 'o.shop_id', DB::raw('MAX(o.order_date) as order_date'))
        //             ->join('orders as o', 'o.shop_id', '=', 'c.user_id')
        //             ->join('users as u', 'u.id', '=', 'c.user_id')
        //             ->groupBy('o.shop_id')
        //             ->havingRaw('MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL 1 MONTH)')
        //             ->orderByDesc(DB::raw('MAX(o.order_date)'));
        // if ($this->rq->shop_id) {
        //     $query->where('shop_id', '=', $this->rq->shop_id);
        // }
        // $data = $query->get();
        //dd($shops->all()[0]->user->name);
        // $data = collect();

        // $query = DB::table('customers as c')
        //             ->select('u.phone as phone','c.user_id', 'c.status', 'c.shop_name', 'o.shop_id', DB::raw('MAX(o.order_date) as order_date'))
        //             ->join('orders as o', 'o.shop_id', '=', 'c.user_id')
        //             ->join('users as u', 'u.id', '=', 'c.user_id')
        //             ->groupBy('o.shop_id')
        //             ->havingRaw('MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL 1 MONTH)')
        //             ->orderByDesc(DB::raw('MAX(o.order_date)'));
        // if ($this->rq->shop_id) {
        //     $query->where('shop_id', '=', $this->rq->shop_id);
        // }
        // if ($this->rq->start_date) {
        //     $query->where('order_date', '>=', $this->rq->start_date);
        // }
        // if ($this->rq->end_date) {
        //     $query->where('order_date', '<=', $this->rq->end_date);
        // }
        // $data = $query->get();

        $data = collect();

        $query = DB::table('customers as c')
                    ->select('u.phone as phone','c.user_id', 'c.status', 'c.shop_name','c.shop_address','c.zone_id','z.zone_name', 'o.shop_id', DB::raw('MAX(o.order_date) as order_date'))
                    ->join('orders as o', 'o.shop_id', '=', 'c.user_id')
                    ->join('users as u', 'u.id', '=', 'c.user_id')
                    ->join('zones as z','z.id','=','c.zone_id')
                    ->groupBy('o.shop_id')
                    ->havingRaw('MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL 15 DAY)')
                    ->orderByDesc(DB::raw('MAX(o.order_date)'));
        if ($this->rq->interval) {
            $days = (int) $this->rq->interval;
            $query->havingRaw(
                "MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL {$days} DAY)"
            );
        }
        if ($this->rq->zone_id) {
            $query->where('c.zone_id', '=', $this->rq->zone_id);
        }
        if ($this->rq->shop_id) {
            $query->where('shop_id', '=', $this->rq->shop_id);
        }
        if ($this->rq->start_date) {
            $query->where('order_date', '>=', $this->rq->start_date);
        }
        if ($this->rq->end_date) {
            $query->where('order_date', '<=', $this->rq->end_date);
        }
        $data = $query->get();
        
        $filename = 'Drop_shop_List_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i,$data) {
            $columns = [
                "SL.",
                "Shop Name",
                "Shop Address",
                "phone No",
                "Zone Name",
                "Shop Status",
                "Last Order Date"
                
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

                foreach ($data as $b) {
                    $columns = [
                        ++$i,
                        $b->shop_name,
                        $b->shop_address,
                        $b->phone,
                        $b->zone_name,
                        $b->status,
                        $b->order_date
                    ];
                    fputcsv($file, $columns);
                }

            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }
    public function total_sales_summary()
    {
        $data = collect();
        // $totals = collect([
        //     'order_amount' => 0.00,
        //     'short_amount' => 0.00,
        //     'return_amount' => 0.00,
        //     'discount_amount' => 0.00,
        //     'delivered_amount' => 0.00
        // ]);
        $totals = collect([
            'order_amount' => 0.00, 
            'delivered_amount' => 0.00, 
            'return_amount' => 0.00,
            'discount_amount' => 0.00,
            'subtotal' => 0.00,
            'short_amount' => 0.00
        ]);
        $delivery_men = DeliveryMan::query()->get();
        // $query = DB::table('invoice_order as io')
        //         ->select('io.invoice_id', 'i.date', DB::raw('SUM(o.amount) as order_amount'), 'd.id as delivery_man_id', 'd.name as delivery_man_name', 'd.code as delivery_man_code', 'd.phone as delivery_man_phone','i.short_amount as short_amount','i.return_amount as return_amount',
        //             DB::raw('case i.discount when 0 then 0 else ROUND((i.order_amount - (i.short_amount+i.total_amount)),2) end as discount_amount'))
        //         ->join('invoices as i', 'io.invoice_id', '=', 'i.id')
        //         ->join('orders as o', 'o.id', '=', 'io.order_id')
        //         ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
        //         ->groupBy('io.invoice_id');
                
                
        $query = DB::table('invoices as i')
            ->select('i.id as invoice_id',DB::raw('ROUND(i.total_amount,2) AS total_amount'),'i.return_amount','i.order_amount','i.short_amount','i.date','i.discount', DB::raw('ROUND(i.order_amount - i.short_amount,2) AS after_short'),DB::raw('ROUND((i.order_amount - i.short_amount) * (i.discount / 100)) AS discount_amount'), 'io.order_id', "o.shop_order_number", "o.profit", "o.amount", "o.order_date", "op.product_id"
                        ,'d.id as delivery_man_id', 'd.name as delivery_man_name', 'd.code as delivery_man_code', 'd.phone as delivery_man_phone')
            ->join('invoice_order as io', 'i.id', '=', 'io.invoice_id')
            ->join('orders as o', 'io.order_id', '=', 'o.id')
            ->join('order_products as op', 'op.order_id', '=', 'o.id')
            ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
            ->groupBy('i.id')
            ->orderByDesc('i.id');
        $has_query=false;
        if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date||$this->rq->invoice_id){
            if ($this->rq->delivery_man_id) {
                $has_query=true;
                $query->where('delivery_man_id', $this->rq->delivery_man_id);
            }
            if ($this->rq->invoice_id) {
                $has_query=true;
                $query->where('invoice_id', $this->rq->invoice_id);
            }
             if ($this->rq->start_date) {
                $has_query=true;
                $query->where('i.date', '>=', $this->rq->start_date);
            }
            if ($this->rq->end_date) {
                $has_query=true;
                $query->where('i.date', '<=', $this->rq->end_date);
            }
            $data=$query->get();
        }
        else{
            $data = $query->paginate(300);
        }
        
        // foreach($data as $row){
        //     if($row->short_amount==null)
        //     {
        //         $row->short_amount=0;
                
        //     }
        //     $row->short_amount=number_format($row->short_amount,2,'.','');
        //     $totals['short_amount']+=$row->short_amount;
        //     if($row->return_amount==null)
        //     {
        //         $row->return_amount=0;
                
        //     }
        //     $row->return_amount=number_format($row->return_amount,2,'.','');
        //     $totals['return_amount']+=$row->return_amount;
                
        //     $row->order_amount=number_format($row->order_amount,2,'.','');
        //     $totals['order_amount']+=$row->order_amount;
        //     $row->discount_amount=number_format($row->discount_amount,2,'.','');
        //     $totals['discount_amount']+=$row->discount_amount;
        //     $row->delivered_amount=number_format(($row->order_amount-($row->return_amount+$row->short_amount+$row->discount_amount)),2,'.','');
        //     $totals['delivered_amount']+=$row->delivered_amount;
        // }
        
            foreach($data as $row){
                $invoice_id = (int)$row->invoice_id;
                $dis = 0.00;
                $d1 = 0.00;
                $sub = 0.00;
                $dis=round($row->discount_amount);
                $d1=$row->after_short;
                $row->subtotal=round($d1-$dis);
                $sub=round($d1-$dis);
                $row->sale_amount = round(round($d1-$dis)-$row->return_amount);
                if($row->order_amount-$row->short_amount == 0 || $row->order_amount-$row->return_amount == 0){
                    $row->sale_amount = 0.00;
                }
            $row->delivered_amount = $row->sale_amount;
            $totals['order_amount'] += $row->order_amount;
            $totals['short_amount'] += $row->short_amount;
            $totals['discount_amount'] += $dis;
            $totals['subtotal'] += $row->subtotal;
            $totals['return_amount'] += $row->return_amount;
            $totals['delivered_amount'] += $row->delivered_amount;
               
            }
            $totals['order_amount'] = number_format($totals['order_amount'] ,2,'.','');
            $totals['short_amount'] = number_format($totals['short_amount'],2,'.','');
            $totals['discount_amount'] = number_format($totals['discount_amount'],2,'.','');
            $totals['subtotal'] = number_format($totals['subtotal'],2,'.','');
            $totals['return_amount'] = number_format($totals['return_amount'],2,'.','');
            $totals['delivered_amount'] = number_format($totals['delivered_amount'],2,'.','');
        $query = $this->rq->query();
        $page = 1;        
        if ($this->rq->query('page') && $this->rq->query('page') > 1) {
            $page = 1 + ($this->rq->query('page') - 1) * 300;
        }
        return view("{$this->viewName}.total_sales_summary", compact('data', 'page', 'query','delivery_men','has_query','totals'));
    }
    public function total_sales_summary_download()
    {
        $data = collect();
        $totals = collect([
            'order_amount' => 0.00,
            'short_amount' => 0.00,
            'return_amount' => 0.00,
            'discount_amount' => 0.00,
            'delivered_amount' => 0.00
        ]);
        $delivery_men = DeliveryMan::query()->get();
        $query = DB::table('invoice_order as io')
                ->select('io.invoice_id', 'i.date', DB::raw('SUM(o.amount) as order_amount'), 'd.id as delivery_man_id', 'd.name as delivery_man_name', 'd.code as delivery_man_code', 'd.phone as delivery_man_phone',
                    DB::raw('(select SUM(op.short*op.sale_price) from orders as ord join order_products as op on op.order_id=ord.id where ord.id=o.id) as short_amount'),
                    DB::raw('(select SUM(op.return*op.sale_price) from orders as ord join order_products as op on op.order_id=ord.id where ord.id=o.id) as return_amount'),
                    DB::raw('case i.discount when 0 then 0 else ROUND((i.order_amount - (i.short_amount+i.total_amount)),2) end as discount_amount'))
                ->join('invoices as i', 'io.invoice_id', '=', 'i.id')
                ->join('orders as o', 'o.id', '=', 'io.order_id')
                ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
                ->groupBy('io.invoice_id');
        $has_query=false;
        if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date){
            if ($this->rq->delivery_man_id) {
                $has_query=true;
                $query->where('delivery_man_id', $this->rq->delivery_man_id);
            }
             if ($this->rq->start_date) {
                $has_query=true;
                $query->where('i.date', '>=', $this->rq->start_date);
            }
            if ($this->rq->end_date) {
                $has_query=true;
                $query->where('i.date', '<', $this->rq->end_date);
            }
            $data=$query->get();
        }
        else
        {
            $data = $query->paginate(300);
            $query = $this->rq->query();
            $page = 1;        
            if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                $page = 1 + ($this->rq->query('page') - 1) * 300;
            }
            foreach($data as $row){
                if($row->short_amount==null)
                {
                    $row->short_amount=0;
                    
                }
                $row->short_amount=number_format($row->short_amount,2,'.','');
                $totals['short_amount']+=$row->short_amount;
                if($row->return_amount==null)
                {
                    $row->return_amount=0;
                    
                }
                $row->return_amount=number_format($row->return_amount,2,'.','');
                $totals['return_amount']+=$row->return_amount;
                    
                $row->order_amount=number_format($row->order_amount,2,'.','');
                $totals['order_amount']+=$row->order_amount;
                $row->discount_amount=number_format($row->discount_amount,2,'.','');
                $totals['discount_amount']+=$row->discount_amount;
                $row->delivered_amount=number_format(($row->order_amount-($row->return_amount+$row->short_amount+$row->discount_amount)),2,'.','');
                $totals['delivered_amount']+=$row->delivered_amount;
            }
        return view("{$this->viewName}.total_sales_summary", compact('data', 'page', 'query','delivery_men','has_query','totals'));
        }
        foreach($data as $row){
            if($row->short_amount==null)
            {
                $row->short_amount=0;
                
            }
            $row->short_amount=number_format($row->short_amount,2,'.','');
            $totals['short_amount']+=$row->short_amount;
            if($row->return_amount==null)
            {
                $row->return_amount=0;
                
            }
            $row->return_amount=number_format($row->return_amount,2,'.','');
            $totals['return_amount']+=$row->return_amount;
                
            $row->order_amount=number_format($row->order_amount,2,'.','');
            $totals['order_amount']+=$row->order_amount;
            $row->discount_amount=number_format($row->discount_amount,2,'.','');
            $totals['discount_amount']+=$row->discount_amount;
            $row->delivered_amount=number_format(($row->order_amount-($row->return_amount+$row->short_amount+$row->discount_amount)),2,'.','');
            $totals['delivered_amount']+=$row->delivered_amount;
        }
        //dd($data);
        $filename = 'total_sales_summary_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i, $totals, $data) {
            $columns = [
                "SL.",
                "Date",
                "Delivery Man Info",
                "Total Order Amount",
                "Total Short Amount",
                "Total Return Amount",
                "Total Discount Amount",
                "Total Delivered Amount"
                ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
                foreach ($data as $b) {
                    $columns = [
                        ++$i,
                        $b->date,
                        $b->delivery_man_id."--".$b->delivery_man_name."--".$b->delivery_man_code."--".$b->delivery_man_phone,
                        $b->order_amount,
                        $b->short_amount,
                        $b->return_amount,
                        $b->discount_amount,
                        $b->delivered_amount
                    ];
                    fputcsv($file, $columns);
                }
            fputcsv($file, [
                "Totals","","",
                "Total Order Amount: " . number_format($totals['order_amount'],2),
                "Total Short Amount: " . number_format($totals['short_amount'],2),
                "Total Return Amount: " . number_format($totals['return_amount'],2),
                "Total Discount Amount: " . number_format($totals['discount_amount'],2),
                "Total Delivered Amount: " . number_format($totals['delivered_amount'],2)
            ]);
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }
    
    public function products_short_return(){
        // dd("sdfsd");
        $has_query=false;
        $page=1;
        $data=collect();
        $products = Product::query()->get();
        $totals = collect([
            'total_short' => 0,
            'total_amount' => 0
            ]);
                $query=DB::table('order_products as op')
                        ->select(
                            'op.created_at as date',
                            'op.product_id',
                            DB::raw('SUM(COALESCE(op.short, 0)) AS total_short'),
                            DB::raw("CONCAT(pf.name, ' ', p.commercial_name, '(', p.box_size, ' Pcs)', '\n', mf.name) as product_name"),
                            DB::raw('SUM(COALESCE(op.short, 0)) * op.sale_price AS total_amount')
                        )
                        ->join('products as p', 'p.id', '=', 'op.product_id')
                        ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                        ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
                        ->groupBy('op.created_at', 'op.product_id')
                        ->havingRaw('SUM(COALESCE(op.short, 0)) > 0')
                        ->orderByDesc('op.created_at');
                
                if($this->rq->product_id||$this->rq->start_date||$this->rq->end_date){
                    
                    $has_query = true;
                    if ($this->rq->product_id) {
                        $query->where('product_id', '=', $this->rq->product_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('op.created_at', '>=', $this->rq->start_date);
                    }
                    if ($this->rq->end_date) {
                        $query->where('op.created_at', '<=', $this->rq->end_date);
                    }
                    $data=$query->get();
                }
                else 
                {
                    $data=$query->paginate(100);
                    if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                        $page = 1 + ($this->rq->query('page') - 1) * 100;
                    }
                }
        
        foreach($data as $row){
            $totals['total_short']+=$row->total_short;
            $totals['total_amount']+=$row->total_amount;
        }
            
        $query = $this->rq->query();
       //dd($totals);
        return view("{$this->viewName}.products_short_return", compact('data', 'page', 'products','has_query','query','totals'));
    }
    
    public function products_short_return_download(){
        $data=collect();
        $totals = collect([
            'total_short' => 0,
            'total_amount' => 0
            ]);
                $query=DB::table('order_products as op')
                        ->select(
                            'op.created_at as date',
                            'op.product_id',
                            DB::raw('SUM(COALESCE(op.short, 0)) AS total_short'),
                            DB::raw("CONCAT(pf.name, ' ', p.commercial_name, '(', p.box_size, ' Pcs)', '\n', mf.name) as product_name"),
                            DB::raw('SUM(COALESCE(op.short, 0)) * op.sale_price AS total_amount')
                        )
                        ->join('products as p', 'p.id', '=', 'op.product_id')
                        ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                        ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
                        ->groupBy('op.created_at', 'op.product_id')
                        ->havingRaw('SUM(COALESCE(op.short, 0)) > 0')
                        ->orderByDesc('op.created_at');
                
                if($this->rq->product_id||$this->rq->start_date||$this->rq->end_date){
                    
                    $has_query = true;
                    if ($this->rq->product_id) {
                        $query->where('product_id', '=', $this->rq->product_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('op.created_at', '>=', $this->rq->start_date. " 00:00:00");
                    }
                    if ($this->rq->end_date) {
                        $query->where('op.created_at', '<=', $this->rq->end_date. " 23:59:59");
                    }
                    $data=$query->get();
                }
                else 
                {
                    $data=$query->get();
                }
        
        foreach($data as $row){
            $totals['total_short']+=$row->total_short;
            $totals['total_amount']+=$row->total_amount;
        }

        $filename = 'product_short_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i,$data,$totals) {
            $columns = [
                "SL.",
                "Date",
                "Product Info",
                "Short Quantity",
                "Total Amount"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

                foreach ($data as $b) {
                    $columns = [
                        ++$i,
                        $b->date,
                        $b->product_id."  ".$b->product_name,
                        $b->total_short,
                        $b->total_amount,
                    ];
                    fputcsv($file, $columns);

                }
            fputcsv($file, [
                "", "", "Totals",
                "Total Quantity: " . $totals['total_short'],
                "Total Amount: " . number_format($totals['total_amount'], 2)
            ]);
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }

    public function products_return(){
        // dd("sdfsd");
        $has_query=false;
        $date = Carbon::now()->format('Y-m-d');
        $yesterday = Carbon::parse($date)->subDay()->toDateString();
        $page=1;
        $data=collect();
        $products = Product::query()->get();
        $totals = collect([
            'total_return' => 0,
            'total_amount' => 0
            ]);
            $query = DB::table('order_products as op')
                ->select(
                    'op.updated_at as date',
                    'op.product_id',
                    'op.order_id',
                    DB::raw('COALESCE(op.return, 0) AS total_return'),
                    DB::raw("CONCAT(pf.name, ' ', products.commercial_name, '(', products.box_size, ' Pcs)', '\n', mf.name) as product_name"),
                    DB::raw('COALESCE(op.return, 0) * op.sale_price AS total_amount') // ✅ fixed parentheses
                )
                ->join('products', 'products.id', '=', 'op.product_id')
                ->join('product_forms as pf', 'pf.id', '=', 'products.product_forms_id')
                ->join('manufacturing_companies as mf', 'mf.id', '=', 'products.manufacturing_company_id')
                ->whereRaw('COALESCE(op.return, 0) > 0')
                ->orderByDesc('op.updated_at');
            if($this->rq->product_id||$this->rq->start_date||$this->rq->end_date){
                $has_query = true;
                if ($this->rq->product_id) {
                    $query->where('product_id', '=', $this->rq->product_id);
                }
                if ($this->rq->start_date) {
                    $query->where('op.updated_at', '>=', $this->rq->start_date);
                }
                if ($this->rq->end_date) {
                    $query->where('op.updated_at', '<=', $this->rq->end_date);
                }
                 $data=$query->get();
            }
            else 
            {
                $data = $query->paginate(50);
                if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                    $page = 1 + ($this->rq->query('page') - 1) * 100;
                }
            }
        foreach($data as $row){
            $totals['total_return'] += $row->total_return;
            $totals['total_amount'] += $row->total_amount;
        }
        $query = $this->rq->query();
        return view("{$this->viewName}.products_return", compact('data', 'page', 'products','has_query','query','totals'));
    }

    public function products_return_download(){
        $date = Carbon::now()->format('Y-m-d');
        $yesterday = Carbon::parse($date)->subDay()->toDateString();
        $page=1;
        $data=collect();
        $products = Product::query()->get();
        $totals = collect([
            'total_return' => 0,
            'total_amount' => 0
            ]);
            $query = DB::table('order_products as op')
                ->select(
                    'op.updated_at as date',
                    'op.product_id',
                    'op.order_id',
                    DB::raw('COALESCE(op.return, 0) AS total_return'),
                    DB::raw("CONCAT(pf.name, ' ', products.commercial_name, '(', products.box_size, ' Pcs)', '\n', mf.name) as product_name"),
                    DB::raw('COALESCE(op.return, 0) * op.sale_price AS total_amount') // ✅ fixed parentheses
                )
                ->join('products', 'products.id', '=', 'op.product_id')
                ->join('product_forms as pf', 'pf.id', '=', 'products.product_forms_id')
                ->join('manufacturing_companies as mf', 'mf.id', '=', 'products.manufacturing_company_id')
                ->whereRaw('COALESCE(op.return, 0) > 0')
                ->orderByDesc('op.updated_at');
            if($this->rq->product_id||$this->rq->start_date||$this->rq->end_date){
                if ($this->rq->product_id) {
                    $query->where('product_id', '=', $this->rq->product_id);
                }
                if ($this->rq->start_date) {
                    $query->where('op.updated_at', '>=', $this->rq->start_date);
                }
                if ($this->rq->end_date) {
                    $query->where('op.updated_at', '<=', $this->rq->end_date);
                }
                 $data=$query->get();
            }
            else 
            {
                $data = $query->paginate(50);
            }
        foreach($data as $row){
            $totals['total_return'] += $row->total_return;
            $totals['total_amount'] += $row->total_amount;
        }

        $filename = 'product_return_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i,$data,$totals) {
            $columns = [
                "SL.",
                "Date",
                "Order ID",
                "Product Info",
                "Return Quantity",
                "Total Amount"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
                foreach ($data as $b) {
                    $columns = [
                        ++$i,
                        $b->date,
                        $b->order_id,
                        $b->product_id."  ".$b->product_name,
                        $b->total_return,
                        $b->total_amount,
                    ];
                    fputcsv($file, $columns);

                }
            fputcsv($file, [
                "","", "", "Totals",
                "Total Quantity: " . $totals['total_return'],
                "Total Amount: " . number_format($totals['total_amount'], 2)
            ]);
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        return response()->streamDownload($callback, $filename, $headers);
    }
    
    public function product_profit(){
        $data = collect();
        $shops = collect();
        $products = collect();
        $has_query = false;
        $selectedProduct=null;
        $products = Product::query()->get();
        if($this->rq->product_id){
                    $has_query=true;
                    $selectedProduct = $products->where('id', $this->rq->product_id)->first();
                    $data=DB::table('products AS p')
                            ->select('rs.unite_price','pr.purchase_id', 'pr.product_id', 'pr.purchase_price', 'pr.created_at', 'p.sale_price', DB::raw("CONCAT(pf.name,' ',p.commercial_name,' (',p.box_size,'PCS) - ',mf.name) as product_info"), 'p.status')
                            ->join(DB::raw('(SELECT product_id, MAX(created_at) AS latest_purchase_date FROM purchase_product GROUP BY product_id) AS latest_purchase_dates'), function($join) {
                                $join->on('p.id', '=', 'latest_purchase_dates.product_id');
                            })
                            ->join('purchase_product AS pr', function($join) {
                                $join->on('pr.product_id', '=', 'p.id')
                                     ->on('pr.created_at', '=', 'latest_purchase_dates.latest_purchase_date');
                            })
                            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
                            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                            ->join('real_stocks as rs', 'rs.product_id', '=', 'p.id')
                            ->where('p.status', '=', 'Active')
                            ->where('pr.product_id', '=', $this->rq->product_id)
                            ->get();
            
        }
        else{
                    $data=DB::table('products AS p')
                            ->select('rs.unite_price','pr.purchase_id', 'pr.product_id', 'pr.purchase_price', 'pr.created_at', 'p.sale_price', DB::raw("CONCAT(pf.name,' ',p.commercial_name,' (',p.box_size,'PCS) - ',mf.name) as product_info"), 'p.status')
                            ->join(DB::raw('(SELECT product_id, MAX(created_at) AS latest_purchase_date FROM purchase_product GROUP BY product_id) AS latest_purchase_dates'), function($join) {
                                $join->on('p.id', '=', 'latest_purchase_dates.product_id');
                            })
                            ->join('purchase_product AS pr', function($join) {
                                $join->on('pr.product_id', '=', 'p.id')
                                     ->on('pr.created_at', '=', 'latest_purchase_dates.latest_purchase_date');
                            })
                            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
                            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                            ->join('real_stocks as rs', 'rs.product_id', '=', 'p.id')
                            ->where('p.status', '=', 'Active')
                            ->orderByRaw('(pr.purchase_price - p.sale_price) DESC')
                            ->get();
        
                    // DB::select
                    //                 (
                    //                                     // 'SELECT pr.purchase_id,pr.product_id,pr.purchase_price,pr.created_at,p.sale_price,p.commercial_name,p.status
                    //                                     // FROM products AS p
                    //                                     // JOIN (
                    //                                     //     SELECT product_id, MAX(created_at) AS latest_purchase_date
                    //                                     //     FROM purchase_product
                    //                                     //     GROUP BY product_id
                    //                                     // ) AS latest_purchase_dates
                    //                                     // ON p.id = latest_purchase_dates.product_id
                    //                                     // JOIN purchase_product AS pr 
                    //                                     // ON pr.product_id = p.id
                    //                                     // AND pr.created_at = latest_purchase_dates.latest_purchase_date AND p.status="Active" ;'
                    //                                     'SELECT pr.purchase_id,pr.product_id,pr.purchase_price,pr.created_at,p.sale_price,CONCAT(pf.name," ",p.commercial_name," (",p.box_size,"PCS) - ",mf.name),p.status
                    //                                     FROM products AS p
                    //                                     JOIN (
                    //                                         SELECT product_id, MAX(created_at) AS latest_purchase_date
                    //                                         FROM purchase_product
                    //                                         GROUP BY product_id
                    //                                     ) AS latest_purchase_dates
                    //                                     ON p.id = latest_purchase_dates.product_id
                    //                                     JOIN purchase_product AS pr 
                    //                                     ON pr.product_id = p.id
                    //                                     join manufacturing_companies as mf on mf.id=p.manufacturing_company_id
                    //                                     join product_forms as pf on pf.id=p.product_forms_id
                    //                                     AND pr.created_at = latest_purchase_dates.latest_purchase_date AND p.status="Active" AND pr.product_id='.$this->rq->product_id.';'

                    //                 );
                                        
        }
        // dd($data[0]);
        $query = $this->rq->query();
        $page = 1;
        //dd($data);
        return view(
            "{$this->viewName}.product_profit",
            compact('data', 'has_query',  'products', 'query', 'page','selectedProduct')
        );
}
    
    public function product_profit_download(){
        $data = collect();
        if($this->rq->product_id){
                    $data=DB::select
                                    (
                                                        'SELECT pr.purchase_id,pr.product_id,pr.purchase_price,pr.created_at,p.sale_price,p.commercial_name,p.status
                                                        FROM products AS p
                                                        JOIN (
                                                            SELECT product_id, MAX(created_at) AS latest_purchase_date
                                                            FROM purchase_product
                                                            GROUP BY product_id
                                                        ) AS latest_purchase_dates
                                                        ON p.id = latest_purchase_dates.product_id
                                                        JOIN purchase_product AS pr 
                                                        ON pr.product_id = p.id
                                                        AND pr.created_at = latest_purchase_dates.latest_purchase_date AND p.status="Active" AND pr.product_id='.$this->rq->product_id.';'
                                    );
            
        }
        else{
                    $data=DB::select
                                    (
                                                        'SELECT pr.purchase_id,pr.product_id,pr.purchase_price,pr.created_at,p.sale_price,p.commercial_name,p.status
                                                        FROM products AS p
                                                        JOIN (
                                                            SELECT product_id, MAX(created_at) AS latest_purchase_date
                                                            FROM purchase_product
                                                            GROUP BY product_id
                                                        ) AS latest_purchase_dates
                                                        ON p.id = latest_purchase_dates.product_id
                                                        JOIN purchase_product AS pr 
                                                        ON pr.product_id = p.id
                                                        AND pr.created_at = latest_purchase_dates.latest_purchase_date AND p.status="Active" order by (pr.purchase_price-p.sale_price) DESC;'
                                    );
                                        
        }
        $filename = 'product_profit_loss_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i,$data) {
            $columns = [
                "SL.",
                "product_id",
                "product_name",
                "sale_price",
                "purchase_price"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

                foreach ($data as $b) {
                    $columns = [
                        ++$i,
                        $b->product_id,
                        $b->commercial_name,
                        $b->sale_price,
                        $b->purchase_price,
                    ];
                    fputcsv($file, $columns);
                }
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    }
    public function product_ledger(){
        $page = 1;
        $plColumns = [
            'pl.id as ledger_id',
            'pl.date',
            'pl.created_at',
            'pl.opening_stock',
            'pl.closing_stock',
            'pl.quantity',
            'pl.value',
            'pl.remarks',
            'pl.unit_price',
            'pl.customer_id as customer_id',
            'pl.supplier_id as pl_supplier_id'
        ];
        
        $customerQuery = DB::table('product_ledger as pl')
            ->join('customers as c', 'c.id', '=', 'pl.customer_id')
            ->join('products as p', 'p.id', '=', 'pl.product_id')
            ->leftJoin('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->leftJoin('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id')
            ->select(array_merge(
                $plColumns,
                [
                    DB::raw("CONCAT(c.first_name, ' ', c.last_name) as customer_name"),
                    'c.shop_name as shop_name',
                    'c.shop_address as shop_address',
                    DB::raw('NULL as supplier_id'),
                    DB::raw('NULL as supplier_name'),
                    DB::raw('NULL as supplier_address'),
                    'p.id as product_id',
                    'p.commercial_name as product_name',
                    'pf.name as product_form_name',
                    'mc.name as manufacturing_company_name'
                ]
            ));
        
        $supplierQuery = DB::table('product_ledger as pl')
            ->join('suppliers as s', 's.id', '=', 'pl.supplier_id')
            ->join('products as p', 'p.id', '=', 'pl.product_id')
            ->leftJoin('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->leftJoin('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id')
            ->select(array_merge(
                $plColumns,
                [
                    DB::raw('NULL as customer_name'),
                    DB::raw('NULL as shop_name'),
                    DB::raw('NULL as shop_address'),
                    's.id as supplier_id',
                    's.name as supplier_name',
                    's.contact_person_address as supplier_address',
                    'p.id as product_id',
                    'p.commercial_name as product_name',
                    'pf.name as product_form_name',
                    'mc.name as manufacturing_company_name'
                ]
            ));
        
        // Apply dynamic filters
        if ($this->rq->product_id) {
            $customerQuery->where('pl.product_id', $this->rq->product_id);
            $supplierQuery->where('pl.product_id', $this->rq->product_id);
        }
        if ($this->rq->start_date && $this->rq->end_date) {
            $customerQuery->whereBetween('pl.date', [$this->rq->start_date, $this->rq->end_date]);
            $supplierQuery->whereBetween('pl.date', [$this->rq->start_date, $this->rq->end_date]);
        }
        
        // Wrap union for pagination
        $unionQuery = $customerQuery->unionAll($supplierQuery);
        
        if($this->rq->product_id || $this->rq->start_date || $this->rq->end_date){
            $data = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
                ->mergeBindings($unionQuery)
                ->orderBy('sub.date', 'desc')
                ->orderBy('sub.created_at', 'asc')
                ->get();
            $has_query = true;
        }else{
            $data = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
                ->mergeBindings($unionQuery)
                ->orderBy('sub.date', 'desc')
                ->orderBy('sub.created_at', 'asc')
                ->paginate(1000);
            if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                $page = 1 + ($this->rq->query('page') - 1) * 1000;
            }
            $has_query = false;
        }
        
        $products = DB::select("SELECT p.id as pid, CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' pcs)','-',mf.name) as product_name 
                                FROM products p
                                JOIN product_forms pf on pf.id = p.product_forms_id
                                JOIN manufacturing_companies mf on mf.id = p.manufacturing_company_id");
        
        $query = $this->rq->query();
        return view("{$this->viewName}.product_ledger", compact('data','query','has_query','products','page'));
    }
    public function product_ledger_download(){
        $plColumns = [
            'pl.id as ledger_id',
            'pl.date',
            'pl.created_at',
            'pl.opening_stock',
            'pl.closing_stock',
            'pl.quantity',
            'pl.value',
            'pl.remarks',
            'pl.unit_price',
            'pl.customer_id as customer_id',
            'pl.supplier_id as pl_supplier_id'
        ];
        
        $customerQuery = DB::table('product_ledger as pl')
            ->join('customers as c', 'c.id', '=', 'pl.customer_id')
            ->join('products as p', 'p.id', '=', 'pl.product_id')
            ->leftJoin('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->leftJoin('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id')
            ->select(array_merge(
                $plColumns,
                [
                    DB::raw("CONCAT(c.first_name, ' ', c.last_name) as customer_name"),
                    'c.shop_name as shop_name',
                    'c.shop_address as shop_address',
                    DB::raw('NULL as supplier_id'),
                    DB::raw('NULL as supplier_name'),
                    DB::raw('NULL as supplier_address'),
                    'p.id as product_id',
                    'p.commercial_name as product_name',
                    'pf.name as product_form_name',
                    'mc.name as manufacturing_company_name'
                ]
            ));
        
        $supplierQuery = DB::table('product_ledger as pl')
            ->join('suppliers as s', 's.id', '=', 'pl.supplier_id')
            ->join('products as p', 'p.id', '=', 'pl.product_id')
            ->leftJoin('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->leftJoin('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id')
            ->select(array_merge(
                $plColumns,
                [
                    DB::raw('NULL as customer_name'),
                    DB::raw('NULL as shop_name'),
                    DB::raw('NULL as shop_address'),
                    's.id as supplier_id',
                    's.name as supplier_name',
                    's.contact_person_address as supplier_address',
                    'p.id as product_id',
                    'p.commercial_name as product_name',
                    'pf.name as product_form_name',
                    'mc.name as manufacturing_company_name'
                ]
            ));
        
        // Apply dynamic filters
        if ($this->rq->product_id) {
            $customerQuery->where('pl.product_id', $this->rq->product_id);
            $supplierQuery->where('pl.product_id', $this->rq->product_id);
        }
        if ($this->rq->start_date && $this->rq->end_date) {
            $customerQuery->whereBetween('pl.date', [$this->rq->start_date, $this->rq->end_date]);
            $supplierQuery->whereBetween('pl.date', [$this->rq->start_date, $this->rq->end_date]);
        }
        
        // Wrap union for pagination
        $unionQuery = $customerQuery->unionAll($supplierQuery);
        
        if($this->rq->product_id || $this->rq->start_date || $this->rq->end_date){
            $data = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
                ->mergeBindings($unionQuery)
                ->orderBy('sub.date', 'desc')
                ->orderBy('sub.created_at', 'asc')
                ->get();
            $has_query = true;
        }else{
            $data = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
                ->mergeBindings($unionQuery)
                ->orderBy('sub.date', 'desc')
                ->orderBy('sub.created_at', 'asc')
                ->paginate(50);
            $has_query = false;
        }
        $query = $this->rq->query();
        $filename = 'product_ledger' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i , $data) {
            $columns = [
                "SL.",
                "product_info",
                "date",
                "created_at",
                "opening_stock",
                "supplier ID",
                "supplier name",
                "supplier address",
                "quantity",
                "unit price",
                "value",
                "customer ID",
                "customer name",
                "customer address",
                "quantity",
                "unit price",
                "value",
                "closing stock",
                "remarks"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($data as $b) {
                if($b->supplier_id){
                    $columns = [
                        ++$i,
                        $b->product_id."\n".$b->product_form_name." ".$b->product_name."\n".$b->manufacturing_company_name,
                        $b->date,
                        $b->created_at,
                        $b->opening_stock,
                        $b->supplier_id,
                        $b->supplier_name,
                        $b->supplier_address,
                        $b->quantity,
                        $b->unit_price,
                        $b->value,
                        "N/A",
                        "N/A",
                        "N/A",
                        "N/A",
                        "N/A",
                        "N/A",
                        $b->closing_stock,
                        $b->remarks,
                    ];
                    fputcsv($file, $columns);
                }else{
                        $columns = [
                        ++$i,
                        $b->product_id."\n".$b->product_form_name." ".$b->product_name."\n".$b->manufacturing_company_name,
                        $b->date,
                        $b->opening_stock,
                        "N/A",
                        "N/A",
                        "N/A",
                        "N/A",
                        "N/A",
                        "N/A",
                        $b->customer_id,
                        $b->customer_name,
                        $b->shop_name."\n".$b->shop_address,
                        $b->quantity,
                        $b->unit_price,
                        $b->value,
                        $b->closing_stock,
                        $b->remarks,
                        ];
                        fputcsv($file, $columns);
                    }
                }
            fclose($file);
        };
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
        
    }
    
    public function prod_in_out(){
        //dd($this->rq->query());
        $has_query=false;
        $query=[];
        $page=1;
        $data=collect();
        $data1=collect();
        $products = DB::select("select p.id as pid,CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' ','pcs)','-',mf.name) as product_name 
                                from products as p join product_forms as pf on pf.id=p.product_forms_id 
                                join manufacturing_companies as mf on mf.id=p.manufacturing_company_id");
        //dd($products);
            if($this->rq->product_id){
                $has_query=true;
                $val=(int)$this->rq->product_id;
                $data=DB::select
                (
                        "
                            (
                                SELECT pr.product_id as pid,CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' ','pcs)','\n',mf.name) as product_name,pr.quantity as quant,DATE(pr.created_at) as datee,'purchase' as note,pr.purchase_id as reference,rs.quantity as current_stocks
                                FROM purchase_product as pr join products as p on p.id=pr.product_id join product_forms as pf on pf.id=p.product_forms_id join manufacturing_companies as mf on mf.id=p.manufacturing_company_id join real_stocks as rs on rs.product_id=pr.product_id
                                WHERE pr.product_id = ".$val."
                                UNION
                                SELECT sa.product_id as pid,CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' ','pcs)','\n',mf.name) as product_name, sa.quantity as quant, sa.created_at as datee, 'ADJ Stock IN' as note,sa.id as reference,rs.quantity as current_stocks
                                FROM stock_adjusts as sa join products as p on p.id=sa.product_id join product_forms as pf on pf.id=p.product_forms_id join manufacturing_companies as mf on mf.id=p.manufacturing_company_id join real_stocks as rs on rs.product_id=sa.product_id
                                WHERE sa.product_id = ".$val." AND sa.adjust_type = 'IN'
                                UNION
                                SELECT sa.product_id as pid,CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' ','pcs)','\n',mf.name) as product_name, sa.quantity as quant, sa.created_at as datee, 'ADJ Stock OUT' as note,sa.id as reference,rs.quantity as current_stocks 
                                FROM stock_adjusts as sa join products as p on p.id=sa.product_id join product_forms as pf on pf.id=p.product_forms_id join manufacturing_companies as mf on mf.id=p.manufacturing_company_id join real_stocks as rs on rs.product_id=sa.product_id
                                WHERE sa.product_id = ".$val." AND sa.adjust_type = 'OUT'
                                UNION
                                SELECT op.product_id as pid,CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' ','pcs)','\n',mf.name) as product_name, (op.quantity - COALESCE(op.short, 0)) as quant, i.created_at as datee, 'Total Delivered Products' as note,i.id as reference,rs.quantity as current_stocks
                                FROM invoices as i 
                                JOIN invoice_order as io ON io.invoice_id = i.id 
                                JOIN order_products as op ON op.order_id = io.order_id 
                                JOIN orders as o ON o.id = io.order_id 
                                join products as p on p.id=op.product_id join product_forms as pf on pf.id=p.product_forms_id join 
                                     manufacturing_companies as mf on mf.id=p.manufacturing_company_id join real_stocks as rs on rs.product_id=op.product_id
                                WHERE op.product_id = ".$val." AND (op.quantity - COALESCE(op.short, 0)) > 0
                                UNION
                                SELECT op.product_id as pid,CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' ','pcs)','\n',mf.name) as product_name, COALESCE(op.return, 0) as quant, op.updated_at as datee, 'Total Return' as note,i.id as reference,rs.quantity as current_stocks
                                FROM invoices as i 
                                JOIN invoice_order as io ON io.invoice_id = i.id 
                                JOIN order_products as op ON op.order_id = io.order_id
                                JOIN products as p on p.id = op.product_id join product_forms as pf on pf.id=p.product_forms_id join manufacturing_companies as mf on mf.id=p.manufacturing_company_id join real_stocks as rs on rs.product_id=op.product_id
                                WHERE op.product_id = ".$val." AND COALESCE(op.return, 0) > 0
                            )
                            ORDER BY datee DESC
                        "
                );
                 //dd($data);
                $filterFunction;
                if($this->rq->start_date || $this->rq->end_date){
                    foreach($data as $row){
                        //dd($row);
                        if($this->rq->start_date && $this->rq->end_date){
                            if(strtotime($row->datee)>=strtotime($this->rq->start_date) && strtotime($row->datee)<=strtotime($this->rq->end_date)){
                                //dd(strtotime($this->rq->start_date));
                                $data1->push($row);
                            }
                        $data=$data1;
                        }
                        else{
                            if($this->rq->start_date){
                                if(strtotime($row->datee)>=strtotime($this->rq->start_date)){
                                    $data1->push($row);
                                }
                            }
                            if($this->rq->end_date){
                                if(strtotime($row->datee)<=strtotime($this->rq->end_date)){
                                    $data1->push($row);
                                }
                            }
                        $data=$data1;
                        }
                    }
                }
                //dd($data);
                //dd(strtotime($row->datee));
            }
        
            else {
                        return view("{$this->viewName}.prod_in_out", compact('data','products','query','page','has_query'));
            }
            
        $query = $this->rq->query();
       
        return view("{$this->viewName}.prod_in_out", compact('data','products','query','page','has_query'));
    }
    
    public function user_transac_history(){
        $flag =true;
        if(!$this->rq->selected_user)
            $flag = false;
        $data = collect();
        $page = 1;
        $has_query = false;
        $users = DB::select('select * from users where id not in (select user_id from customers)');
        $dm = DB::select('select * from delivery_men');
        $query = DB::table('transactions')->select('transactions.*','transaction_heads.name')->join('transaction_heads','transactions.transaction_head','=','transaction_heads.id')->where('referenced_to',$this->rq->selected_user);
        if($this->rq->start_date || $this->rq->end_date || $this->rq->selected_type){
                                
            $has_query = true;
            if ($this->rq->selected_type) {
                $query->where('transactions.transaction_head',$this->rq->selected_type);
            }
            if ($this->rq->start_date) {
                $query->where('transactions.created_at', '>=', $this->rq->start_date);
            }
            if ($this->rq->end_date) {
                $query->where('transactions.created_at', '<=', $this->rq->end_date);
            }
            $data=$query->get();
        }
        else 
        {
            $data=$query->paginate(100);
            if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                $page = 1 + ($this->rq->query('page') - 1) * 100;
            }
        }
        //dd($data);
        $dm_tag = $this->rq->dm;
        $searchText = "DM-";
        $role_id = -1;
        //dd(count($data));
        if (strpos($dm_tag, $searchText) !== false && count($data) != 0) {
            $user_data = DB::select('select * from delivery_men where code =?',[$dm_tag]);
            //dd($user_data);
            if(count($user_data) != 0){
                $role_id = 4;
                $user_data[0]->role= $role_id;
            }
        }else{
            $user_data = DB::select('select * from users where id=?',[$dm_tag]);
            //dd($user_data);
            if(count($user_data) != 0){
                $role_id = 3;
                $user_data[0]->role= $role_id;
            }
        }
        //dd($user_data);
        $employee = DB::select('select current_loan,current_salary from employee_details where employee_id = ? and role_id =?',[$this->rq->selected_user,$role_id]);
        //dd(count($employee));
        if(count($employee) === 0){
            $employee[0] = "N/A";
            $employee[1] = "N/A";
            //dd($employee);
        }else{
            $d = $employee;
            $employee[0] = $d[0]->current_salary;
            $employee[1] = $d[0]->current_loan;
            
        }
        //dd($employee);
        
        $query = $this->rq->query();
        //dd($this->rq->query());
        //dd($data[0]->user_type);
        if($flag == true)
            return view("{$this->viewName}.user_transac_history", compact('data','users','dm','query','user_data','has_query','page','employee'));
        else
        {
            $data = [];
            return view("{$this->viewName}.user_transac_history", compact('data','users','dm','query','user_data','has_query','page','employee'));
            
        }
    }
    function mean($values) {
        return array_sum($values) / count($values);
    }
//     public function prediction(){
//         // $predict_day = (int)date('m', strtotime("next Week"));
//         $predict_day = ((int)Carbon::now()->weekOfYear + 1) % 4 + 1;
//         //  dd($predict_day);
//         $prediction_time = 7;
//         $data = collect();
//         $products = collect();
//         $has_query = false;
//         $selectedProduct=null;
//         $products = Product::where('status','Active')->get();
//         $selectedProduct = $products->where('id', $this->rq->product_id)->first();
//         $final_array = [];
//         function linearRegression($x, $y) {
//             $n = count($x);
//             $x_sum = array_sum($x);
//             $y_sum = array_sum($y);
//             $xx_sum = 0;
//             $xy_sum = 0;
        
//             for($i = 0; $i < $n; $i++) {
//                 $xx_sum += $x[$i] * $x[$i];
//                 $xy_sum += $x[$i] * $y[$i];
//             }
//             if(($n * $xx_sum - $x_sum * $x_sum) == 0 || $n == 0)return [0, 0];
//             $slope = ($n * $xy_sum - $x_sum * $y_sum) / ($n * $xx_sum - $x_sum * $x_sum);
//             $intercept = ($y_sum - $slope * $x_sum) / $n;
        
//             return [$slope, $intercept];
//         }
//         function predict($x, $slope, $intercept) {
//             return $slope * $x + $intercept;
//         }
//         foreach($products as $sp){
//           $query = collect();
//             $query = DB::table('order_products')
//                     ->selectRaw('DATE_FORMAT(created_at, "%Y-%m-%w") as month, SUM(quantity) as quantity,YEAR(created_at) AS year,WEEK(created_at) AS week')
//                     ->where('product_id',(int)$sp->id)
//                     ->where('created_at','>=',Carbon::parse('2023-06-01'))
//                     ->groupBy('year', 'week')
//                     ->orderBy('year')
//                     ->orderBy('week')
//                     ->get();
//             $query = $query->toArray();
//             //dd($query);
//             $dates = [];
//             $quantities = [];
//             $tot = 0;
//             $avg;
//             $count = 0;
//             $total = 0;
//             $total_avg;
//             foreach ($query as $result) {
//                 // $dap = explode("-", strval($result->month));
//                 // $dates[] = (int)$dap[1];
//                 $dates[] = (int)$result->week % 4 + 1;
//                 $quantities[] = $result->quantity;
//                 $total += $result->quantity; 
//                 if(((int)$result->week % 4 + 1) == $predict_day){
//                     $tot += (int)$result->quantity;
//                     $count++;
//                 }
//             }
//             //dd($dates);
//             if($count == 0 || count( $quantities) == 0)continue;
//             $avg = $tot / $count;
//             $total_avg = $total / count( $quantities);
//             $predicted_data = $avg / $total_avg;
//             $chance = $count / count( $quantities);
//             $normalized_dates = $dates;
//             list($slope, $intercept) = linearRegression($normalized_dates, $quantities);
//             $future_predictions = [];
//             $future_days = 1;
//             $current_max_day = max($normalized_dates);
//             //dd();
            
//             for ($i = 1; $i <= $future_days; $i++) {
//                 $future_day = 1;
//                 $predicted_quantity = predict($future_day, $slope, $intercept);
//                 $final_array[] = [
//                     'prediction_chance' => round($chance)."%",
//                     'product_id' => $sp->id,
//                     'name' => $sp->commercial_name,
//                     'predicted_quantity' => floor(($predicted_quantity * $predicted_data)*4)
//                  ];
//             }
//         }
//         // dd($final_array);
//         $data = $final_array;
//         $page = 1;
//         return view(
//             "{$this->viewName}.prediction",
//             compact('data', 'has_query',  'products', 'query', 'page','selectedProduct')
//         );
// }



//     public function prediction(){
//         // $predict_day = (int)date('m', strtotime("next Week"));
//         $predict_day = (int)Carbon::now()->day + 1;
//         //   dd($predict_day);
//         $prediction_time = 7;
//         $data = collect();
//         $products = collect();
//         $has_query = false;
//         $selectedProduct=null;
//         $products = Product::where('status','Active')->get();
//         $selectedProduct = $products->where('id', $this->rq->product_id)->first();
//         $final_array = [];
//         function linearRegression($x, $y) {
//             $n = count($x);
//             $x_sum = array_sum($x);
//             $y_sum = array_sum($y);
//             $xx_sum = 0;
//             $xy_sum = 0;
        
//             for($i = 0; $i < $n; $i++) {
//                 $xx_sum += $x[$i] * $x[$i];
//                 $xy_sum += $x[$i] * $y[$i];
//             }
//             if(($n * $xx_sum - $x_sum * $x_sum) == 0 || $n == 0)return [0, 0];
//             $slope = ($n * $xy_sum - $x_sum * $y_sum) / ($n * $xx_sum - $x_sum * $x_sum);
//             $intercept = ($y_sum - $slope * $x_sum) / $n;
        
//             return [$slope, $intercept];
//         }
//         function predict($x, $slope, $intercept) {
//             return $slope * $x + $intercept;
//         }
//         foreach($products as $sp){
//           $query = collect();
//             $query = DB::table('order_products')
//                     ->selectRaw('SUM(quantity) as quantity,DATE(created_at) AS day')
//                     ->where('product_id',(int)$sp->id)
//                     // ->where('created_at','>=',Carbon::parse('2023-01-01'))
//                     ->groupBy('day')
//                     ->orderBy('day')
//                     ->get();
//             $query = $query->toArray();
//             //dd($query);
//             $dates = [];
//             $quantities = [];
//             $tot = 0;
//             $avg;
//             $count = 0;
//             $total = 0;
//             $total_avg;
//             $only_dates = [];
//             foreach ($query as $result) {
//                 $dap = explode("-", strval($result->day));
//                  $dates[] = (int)$dap[2];
//                 // $dates[] = (int)$result->day;
                
//                 $quantities[] = $result->quantity;
//                 $total += $result->quantity; 
//                 if((int)$dap[2] == $predict_day){
//                     // $only_dates[] = (int)$dap[2];
//                     $tot += (int)$result->quantity;
//                     $count++;
//                 }
//             }
//             // dd($dates);
//             // dd($dates,$predict_day,$count,count( $quantities),$tot);
//             if($count == 0 || count( $quantities) == 0)continue;
//             $freq = array_count_values($dates);
//             $highestFreq = max($freq);
//             // dd($highestFreq);
//             $avg = $tot / $count;
//             $total_avg = $total / count( $quantities);
//              $predicted_data = $avg / $total_avg;
//             // dd($predicted_data,$avg,$total_avg);
//             //  $predicted_data = $total_avg / $avg;
//             // /$total_avg;
            
//             $chance = $count / count( $quantities) * 100;
//             $normalized_dates = $dates;
//             list($slope, $intercept) = linearRegression($normalized_dates, $quantities);
//             // dd($slope, $intercept);
//             $future_predictions = [];
//             $future_days = 1;
//             $current_max_day = max($normalized_dates);
//             //dd();
            
//             for ($i = 1; $i <= $future_days; $i++) {
//                 $future_day = 7;
//                 $predicted_quantity = predict($highestFreq, $slope, $intercept);
//                 $final_array[] = [
//                     'prediction_chance' => round($chance)."%",
//                     'product_id' => $sp->id,
//                     'name' => $sp->commercial_name,
//                     'predicted_quantity' => floor(($predicted_quantity * $predicted_data)*6)
//                  ];
//             }
//             // dd($predicted_data,$avg,$total_avg,floor(($predicted_quantity * $predicted_data)),$sp->id);
//         }
//         //  dd($final_array);
//         $data = $final_array;
//         $page = 1;
//         return view(
//             "{$this->viewName}.prediction",
//             compact('data', 'has_query',  'products', 'query', 'page','selectedProduct')
//         );
// }
    public function daily_stock_old(){
        $data = collect();
        $products = Product::query()->get();
        $has_query = 0;
        $query = DB::table('stock_daily as sd')
                ->select(
                    'sd.date as date',
                    'sd.product_id',
                    DB::raw("CONCAT(pf.name, ' ', products.commercial_name, '(', products.box_size, ' Pcs)', '\n', mf.name) as product_name"),
                    'sd.opening_stock','sd.purchase_quantity','sd.return_quantity','sd.sales_quantity','sd.purchase_return_quantity',
                    'sd.closing_stock'
                )
                ->join('products', 'products.id', '=', 'sd.product_id')
                ->join('product_forms as pf', 'pf.id', '=', 'products.product_forms_id')
                ->join('manufacturing_companies as mf', 'mf.id', '=', 'products.manufacturing_company_id')
                ->orderBy('sd.product_id');
        if((!$this->rq->date && !$this->rq->product_id) || $this->rq->date == Carbon::today()->toDateString())$this->rq->date = Carbon::today()->toDateString();
        if($this->rq->date){
            $query = $query->where('sd.date', '=', $this->rq->date);
        }
        if($this->rq->product_id){
            $query = $query->where('sd.product_id', '=', $this->rq->product_id);
        }
        $data = $query->get();
        $query = $this->rq->query();
        return view("{$this->viewName}.daily_stock", compact('data','query', 'products'));
    }
    
    // public function daily_stock(Request $request) {
    //     if ($request->ajax()) {
    //         $selectedProduct = null;
    
    //         if ($request->product_id) {
    //             $selectedProduct = Product::find($request->product_id);
    //         }
    //         $products = Product::all();
    //         $products1 = DB::table('products as p')
    //                     ->select(
    //                         'p.id',
    //                         'p.commercial_name',
    //                         'p.box_size',
    //                         'pf.name as form_name',
    //                         'mf.name as manufacturer_name'
    //                     )
    //                     ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
    //                     ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
    //                     ->orderBy('p.id')
    //                     ->get();
    //         $data = collect();
        
    //         // If date not set, default to today
    //         if(!$request->date && !$request->product_id)$date = Carbon::today()->toDateString();
    //         if($request->date && $request->product_id)$date = $request->date;
    //         if(!$request->date && $request->product_id)$date = null;
    //         if($request->date && !$request->product_id)$date = $request->date;
    //         $date = "2026-03-31";
    //         if ($date == Carbon::today()->toDateString()) {
    //             // For today, calculate stock dynamically
    //             $purchases = DB::table('purchase_product as pp')
    //                 ->join('purchases as p', 'p.id', '=', 'pp.purchase_id')
    //                 ->whereDate('p.dates', $date)
    //                 ->select('pp.product_id', DB::raw('SUM(pp.total_quantity) as qty'))
    //                 ->groupBy('pp.product_id')
    //                 ->pluck('qty', 'pp.product_id');
        
    //             $sales = DB::table('invoice_products as ip')
    //                 ->join('invoices as i', 'i.id', '=', 'ip.invoice_id')
    //                 ->whereDate('i.date', $date)
    //                 ->where('i.status','<>','Pending')
    //                 ->select('ip.product_id', DB::raw('SUM(ip.total_quantity - ip.short_quantity) as qty'))
    //                 ->groupBy('ip.product_id')
    //                 ->pluck('qty', 'ip.product_id');
        
    //             $returns = DB::table('invoice_return_product as irp')
    //                 ->join('invoice_return as ir', 'ir.id', '=', 'irp.invoice_return_id')
    //                 ->whereDate('ir.created_at', $date)
    //                 ->select('irp.product_id', DB::raw('SUM(irp.return_qty) as qty'))
    //                 ->groupBy('irp.product_id')
    //                 ->pluck('qty', 'irp.product_id');
        
    //             $purchase_returns = DB::table('purchase_return_product as prp')
    //                 ->join('purchase_return as pr', 'pr.id', '=', 'prp.purchase_return_id')
    //                 ->whereDate('pr.created_at', $date)
    //                 ->select('prp.product_id', DB::raw('SUM(prp.return_qty) as qty'))
    //                 ->groupBy('prp.product_id')
    //                 ->pluck('qty', 'prp.product_id');
        
    //             foreach ($products1 as $product) {
    //                 if($this->rq->product_id && $this->rq->product_id != $product->id)continue;
    //                 $opening_stock = StockDaily::where('product_id', $product->id)
    //                     ->whereDate('date', '<', $date)
    //                     ->orderByDesc('date')
    //                     ->value('closing_stock') ?? 0;
        
    //                 $purchase_qty = $purchases[$product->id] ?? 0;
    //                 $sales_qty    = $sales[$product->id] ?? 0;
    //                 $return_qty   = $returns[$product->id] ?? 0;
    //                 $purchase_return_qty = $purchase_returns[$product->id] ?? 0;
        
    //                 $closing_stock = $opening_stock + $purchase_qty + $return_qty - $sales_qty - $purchase_return_qty;
        
    //                 $data->push((object)[
    //                     'date' => $date,
    //                     'product_id' => $product->id,
    //                     'product_name' => $product->form_name . ' ' . $product->commercial_name . "({$product->box_size} Pcs)",
    //                     'company_name' => $product->manufacturer_name,
    //                     'opening_stock' => $opening_stock,
    //                     'purchase_quantity' => $purchase_qty,
    //                     'sales_quantity' => $sales_qty,
    //                     'return_quantity' => $return_qty,
    //                     'purchase_return_quantity' => $purchase_return_qty,
    //                     'closing_stock' => $closing_stock
    //                 ]);
    //             }
    //             $table = Datatables::of($data);
    //         } else {
    //             // For past dates, just fetch from stock_daily
    //             $query = DB::table('stock_daily as sd')
    //                 ->select(
    //                     'sd.date',
    //                     'sd.product_id',
    //                     DB::raw("CONCAT(pf.name, ' ', products.commercial_name, '(', products.box_size, ' Pcs)') as product_name"),
    //                     'mf.name as company_name',
    //                     'sd.opening_stock','sd.purchase_quantity','sd.return_quantity','sd.sales_quantity','sd.purchase_return_quantity',
    //                     'sd.closing_stock'
    //                 )
    //                 ->join('products', 'products.id', '=', 'sd.product_id')
    //                 ->join('product_forms as pf', 'pf.id', '=', 'products.product_forms_id')
    //                 ->join('manufacturing_companies as mf', 'mf.id', '=', 'products.manufacturing_company_id')
    //                 ->orderBy('sd.product_id');
        
    //             if($request->date){
    //                 $query->where('sd.date', '=', $request->date);
    //             }
    //             if($request->product_id){
    //                 $query->where('sd.product_id', '=', $request->product_id);
    //             }
    //             $table = Datatables::of($query);
    //             // $data = $query->get();
    //         }
    //         return $table->make(true);
    //     }
    
    //     // $query = $this->rq->query();
    //     // $table->rawColumns(['actions', 'placeholder', 'photo', 'register_by', 'status','usermac','permit_device']);
    //     // , compact('data','query','products', 'selectedProduct')
    //     return view("admin.reports.daily_stock");
    // }
    
    // public function daily_stock_last(Request $request)
    // {
    //     // Normal page load
    //     if (!$request->ajax()) {
    //         return view("admin.reports.daily_stock");
    //     }
    // // dd($request->all());
    //     // -----------------------------
    //     // Input handling
    //     // -----------------------------
    //     $date = $request->date ?: Carbon::today()->toDateString();
    //     $productId = $request->product_id;
    
    //     // -----------------------------
    //     // Common product query
    //     // -----------------------------
    //     $products = DB::table('products as p')
    //         ->select(
    //             'p.id',
    //             'p.commercial_name',
    //             'p.box_size',
    //             'pf.name as form_name',
    //             'mf.name as manufacturer_name'
    //         )
    //         ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
    //         ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
    //         ->when($productId, function ($q) use ($productId) {
    //             $q->where('p.id', $productId);
    //         })
    //         ->orderBy('p.id')
    //         ->get();
    
    //     // -----------------------------
    //     // CASE 1: TODAY → dynamic calculation
    //     // -----------------------------
    //     if ($date == Carbon::today()->toDateString()) {
    
    //         $purchases = DB::table('purchase_product as pp')
    //             ->join('purchases as p', 'p.id', '=', 'pp.purchase_id')
    //             ->whereDate('p.dates', $date)
    //             ->select('pp.product_id', DB::raw('SUM(pp.total_quantity) as qty'))
    //             ->groupBy('pp.product_id')
    //             ->pluck('qty', 'pp.product_id');
    
    //         $sales = DB::table('invoice_products as ip')
    //             ->join('invoices as i', 'i.id', '=', 'ip.invoice_id')
    //             ->whereDate('i.date', $date)
    //             ->where('i.status', '<>', 'Pending')
    //             ->select('ip.product_id', DB::raw('SUM(ip.total_quantity - ip.short_quantity) as qty'))
    //             ->groupBy('ip.product_id')
    //             ->pluck('qty', 'ip.product_id');
    
    //         $returns = DB::table('invoice_return_product as irp')
    //             ->join('invoice_return as ir', 'ir.id', '=', 'irp.invoice_return_id')
    //             ->whereDate('ir.created_at', $date)
    //             ->select('irp.product_id', DB::raw('SUM(irp.return_qty) as qty'))
    //             ->groupBy('irp.product_id')
    //             ->pluck('qty', 'irp.product_id');
    
    //         $purchaseReturns = DB::table('purchase_return_product as prp')
    //             ->join('purchase_return as pr', 'pr.id', '=', 'prp.purchase_return_id')
    //             ->whereDate('pr.created_at', $date)
    //             ->select('prp.product_id', DB::raw('SUM(prp.return_qty) as qty'))
    //             ->groupBy('prp.product_id')
    //             ->pluck('qty', 'prp.product_id');
    
    //         $data = [];
    
    //         foreach ($products as $product) {
    
    //             $openingStock = StockDaily::where('product_id', $product->id)
    //                 ->whereDate('date', '<', $date)
    //                 ->orderByDesc('date')
    //                 ->value('closing_stock') ?? 0;
    
    //             $purchaseQty = $purchases[$product->id] ?? 0;
    //             $salesQty = $sales[$product->id] ?? 0;
    //             $returnQty = $returns[$product->id] ?? 0;
    //             $purchaseReturnQty = $purchaseReturns[$product->id] ?? 0;
    
    //             $closingStock = $openingStock + $purchaseQty + $returnQty - $salesQty - $purchaseReturnQty;
    
    //             $data[] = [
    //                 'date' => $date,
    //                 'product_id' => $product->id,
    //                 'product_name' => $product->form_name . ' ' . $product->commercial_name . " ({$product->box_size} Pcs)",
    //                 'company_name' => $product->manufacturer_name,
    //                 'opening_stock' => $openingStock,
    //                 'purchase_quantity' => $purchaseQty,
    //                 'sales_quantity' => $salesQty,
    //                 'return_quantity' => $returnQty,
    //                 'purchase_return_quantity' => $purchaseReturnQty,
    //                 'closing_stock' => $closingStock,
    //             ];
    //         }
    
    //         return DataTables::of($data)->make(true);
    //     }
    
    //     // -----------------------------
    //     // CASE 2: PAST DATE → direct table
    //     // -----------------------------
    //     $query = DB::table('stock_daily as sd')
    //         ->select(
    //             'sd.date',
    //             'sd.product_id',
    //             DB::raw("CONCAT(pf.name, ' ', products.commercial_name, '(', products.box_size, ' Pcs)') as product_name"),
    //             'mf.name as company_name',
    //             'sd.opening_stock',
    //             'sd.purchase_quantity',
    //             'sd.return_quantity',
    //             'sd.sales_quantity',
    //             'sd.purchase_return_quantity',
    //             'sd.closing_stock'
    //         )
    //         ->join('products', 'products.id', '=', 'sd.product_id')
    //         ->join('product_forms as pf', 'pf.id', '=', 'products.product_forms_id')
    //         ->join('manufacturing_companies as mf', 'mf.id', '=', 'products.manufacturing_company_id')
    //         ->when($date, function ($q) use ($date) {
    //             $q->where('sd.date', $date);
    //         })
    //         ->when($productId, function ($q) use ($productId) {
    //             $q->where('sd.product_id', $productId);
    //         })
    //         ->orderBy('sd.product_id');
    
    //     return DataTables::of($query)->make(true);
    // }
    
    public function daily_stock(Request $request)
    {
        if ($request->ajax()) {
    
            $product_id = $request->product_id;
            $date = $request->date;
    
            /*
            |--------------------------------------------------------------------------
            | CASE 1: Only product selected → ALL DATES
            |--------------------------------------------------------------------------
            */
            
            
            if ($product_id && !$date) {
    
                $query = DB::table('stock_daily as sd')
                    ->select(
                        'sd.date',
                        'sd.product_id',
                        DB::raw("CONCAT(pf.name, ' ', products.commercial_name, '(', products.box_size, ' Pcs)') as product_name"),
                        'mf.name as company_name',
                        'sd.opening_stock',
                        'sd.purchase_quantity',
                        'sd.sales_quantity',
                        'sd.return_quantity',
                        'sd.purchase_return_quantity',
                        'sd.closing_stock'
                    )
                    ->join('products', 'products.id', '=', 'sd.product_id')
                    ->join('product_forms as pf', 'pf.id', '=', 'products.product_forms_id')
                    ->join('manufacturing_companies as mf', 'mf.id', '=', 'products.manufacturing_company_id')
                    ->where('sd.product_id', $product_id)
                    ->orderByDesc('sd.sales_quantity');
    
                return datatables()->of($query)->make(true);
                // return datatables()->collection($query)->make(true);
            }
    
            /*
            |--------------------------------------------------------------------------
            | CASE 2: Date exists (with or without product)
            |--------------------------------------------------------------------------
            */
            if ($date && $date != Carbon::today()->toDateString()) {
    
                $query = DB::table('stock_daily as sd')
                    ->select(
                        'sd.date',
                        'sd.product_id',
                        DB::raw("CONCAT(pf.name, ' ', products.commercial_name, '(', products.box_size, ' Pcs)') as product_name"),
                        'mf.name as company_name',
                        'sd.opening_stock',
                        'sd.purchase_quantity',
                        'sd.sales_quantity',
                        'sd.return_quantity',
                        'sd.purchase_return_quantity',
                        'sd.closing_stock'
                    )
                    ->join('products', 'products.id', '=', 'sd.product_id')
                    ->join('product_forms as pf', 'pf.id', '=', 'products.product_forms_id')
                    ->join('manufacturing_companies as mf', 'mf.id', '=', 'products.manufacturing_company_id')
                    ->whereDate('sd.date', $date)
                    ->orderByDesc('sd.sales_quantity');
    
                if ($product_id) {
                    $query->where('sd.product_id', $product_id);
                }
    
                return datatables()->of($query)->make(true);
                // return datatables()->collection($query)->make(true);
            }
    
            /*
            |--------------------------------------------------------------------------
            | CASE 3: No filter → TODAY (DYNAMIC CALCULATION)
            |--------------------------------------------------------------------------
            */
            $date = Carbon::today()->toDateString();
    
            // Purchases
            $purchases = DB::table('purchase_product as pp')
                ->join('purchases as p', 'p.id', '=', 'pp.purchase_id')
                ->whereDate('p.dates', $date)
                ->select('pp.product_id', DB::raw('SUM(pp.total_quantity) as qty'))
                ->groupBy('pp.product_id')
                ->pluck('qty', 'pp.product_id');
    
            // Sales
            $sales = DB::table('invoice_products as ip')
                ->join('invoices as i', 'i.id', '=', 'ip.invoice_id')
                ->whereDate('i.date', $date)
                ->where('i.status', '<>', 'Pending')
                ->select('ip.product_id', DB::raw('SUM(ip.total_quantity - ip.short_quantity) as qty'))
                ->groupBy('ip.product_id')
                ->pluck('qty', 'ip.product_id');
    
            // Returns
            $returns = DB::table('invoice_return_product as irp')
                ->join('invoice_return as ir', 'ir.id', '=', 'irp.invoice_return_id')
                ->whereDate('ir.created_at', $date)
                ->select('irp.product_id', DB::raw('SUM(irp.return_qty) as qty'))
                ->groupBy('irp.product_id')
                ->pluck('qty', 'irp.product_id');
    
            // Purchase Returns
            $purchase_returns = DB::table('purchase_return_product as prp')
                ->join('purchase_return as pr', 'pr.id', '=', 'prp.purchase_return_id')
                ->whereDate('pr.created_at', $date)
                ->select('prp.product_id', DB::raw('SUM(prp.return_qty) as qty'))
                ->groupBy('prp.product_id')
                ->pluck('qty', 'prp.product_id');
    
            // Product List
            $products = DB::table('products as p')
                ->select(
                    'p.id',
                    'p.commercial_name',
                    'p.box_size',
                    'pf.name as form_name',
                    'mf.name as manufacturer_name'
                )
                ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
                ->orderBy('p.id')
                ->get();
    
            $data = collect();
    
            foreach ($products as $product) {
                if($product_id && $product_id != $product->id)continue;
                $opening_stock = StockDaily::where('product_id', $product->id)
                    ->whereDate('date', '=', $date)
                    ->orderByDesc('sales_quantity')
                    ->value('opening_stock') ?? 0;
    
                $purchase_qty = $purchases[$product->id] ?? 0;
                $sales_qty    = $sales[$product->id] ?? 0;
                $return_qty   = $returns[$product->id] ?? 0;
                $purchase_return_qty = $purchase_returns[$product->id] ?? 0;
    
                $closing_stock = $opening_stock + $purchase_qty + $return_qty - $sales_qty - $purchase_return_qty;
    
                $data->push([
                    'date' => $date,
                    'product_id' => $product->id,
                    'product_name' => $product->form_name . ' ' . $product->commercial_name . "({$product->box_size} Pcs)",
                    'company_name' => $product->manufacturer_name,
                    'opening_stock' => $opening_stock,
                    'purchase_quantity' => $purchase_qty,
                    'sales_quantity' => $sales_qty,
                    'return_quantity' => $return_qty,
                    'purchase_return_quantity' => $purchase_return_qty,
                    'closing_stock' => $closing_stock
                ]);
            }
    
            // return datatables()->of($data)->make(true);
            return datatables()->collection($data)->make(true);
        }
    
        return view("admin.reports.daily_stock");
    }
    
    public function purchase_product_report(Request $request)
    {
        $columns = [
            'pp.id',
            'pu.id',
            'product_name',
            'pp.quantity',
            'pp.free_quantity',
            'pp.total_quantity',
            'pp.tp',
            'pp.total_tp',
            'pp.vat_amount',
            'pp.rdisc_amount',
            'pp.sdisc_amount',
            'pp.mpodisc_amount',
            'pp.tk_dis_amount',
            'pp.final_amount',
            'pp.purchase_price',
            'pp.created_at'
        ];
    
        $baseQuery = DB::table('purchase_product as pp')
            ->join('products as p', 'pp.product_id', '=', 'p.id')
            ->join('purchases as pu', 'pp.purchase_id', '=', 'pu.id');
    
        // TOTAL COUNT (without filter)
        $recordsTotal = $baseQuery->count();
    
        // CLONE for filtering
        $query = DB::table('purchase_product as pp')
            ->join('products as p', 'pp.product_id', '=', 'p.id')
            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
            ->join('purchases as pu', 'pp.purchase_id', '=', 'pu.id');
    
        // FILTERS
        $has_query = 0;
        if ($request->product_id) {
            $query->where('pp.product_id', $request->product_id);
            $has_query = 1;
        }
    
        if ($request->purchase_id) {
            $query->where('pp.purchase_id', $request->purchase_id);
            $has_query = 1;
        }
    
        if ($request->from_date && $request->to_date) {
            $has_query = 1;
            $query->whereBetween('pp.created_at', [
                $request->from_date . ' 00:00:00',
                $request->to_date . ' 23:59:59'
            ]);
        }
    
        // GLOBAL SEARCH
        $search = $request->input('search.value');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where(DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, ')')"), 'like', "%{$search}%")
                  ->orWhere('mf.name', 'like', "%{$search}%")
                  ->orWhere('pu.id', 'like', "%{$search}%")
                  ->orWhere('pp.id', 'like', "%{$search}%");
            });
        }
    
        // FILTERED COUNT
        $recordsFiltered = $query->count();
    
        // ORDERING
        if ($request->has('order') && isset($request->order[0])) {
        
            $columnIndex = $request->order[0]['column'];
            $orderDir = $request->order[0]['dir'];
        
            // Prevent ordering on computed column
            if ($columnIndex == 2) {
                $query->orderBy('p.commercial_name', $orderDir);
            } else {
                $orderColumn = $columns[$columnIndex] ?? 'pp.id';
                $query->orderBy($orderColumn, $orderDir);
            }
        
        } else {
            $query->orderByDesc('pp.id');
        }
    
        // PAGINATION
        $start = $request->input('start', 0);
        $length = $request->input('length', 1000);
    if($has_query == 0)
        $data = $query->select(
                'pp.id',
                'pu.id as purchase_id',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, 'Pcs)') as product_name"),
                'mf.name as manufacturer_name',
                'pp.quantity',
                'pp.free_quantity',
                'pp.total_quantity',
                'pp.tp',
                'pp.total_tp',
                'pp.vat_amount',
                'pp.rdisc_amount',
                'pp.sdisc_amount',
                'pp.mpodisc_amount',
                'pp.tk_dis_amount',
                'pp.final_amount',
                'pp.purchase_price',
                'pp.created_at'
            )
            ->offset($start)
            ->limit($length)
            ->get();
        else 
            $data = $query->select(
                'pp.id',
                'pu.id as purchase_id',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, 'Pcs)') as product_name"),
                'mf.name as manufacturer_name',
                'pp.quantity',
                'pp.free_quantity',
                'pp.total_quantity',
                'pp.tp',
                'pp.total_tp',
                'pp.vat_amount',
                'pp.rdisc_amount',
                'pp.sdisc_amount',
                'pp.mpodisc_amount',
                'pp.tk_dis_amount',
                'pp.final_amount',
                'pp.purchase_price',
                'pp.created_at'
            )
            ->get();
    
        return response()->json([
            "draw" => intval($request->draw),
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data" => $data
        ]);
    }
    
    public function purchase_product_report_view()
    {
        $products = DB::table('products')->select('id', 'commercial_name')->get();
    
        return view('admin.reports.purchase_product_report_view', compact('products'));
    }
    
    public function invoice_product_report(Request $request)
    {
        $columns = [
            'pp.id',
            'pp.product_id',
            'pu.id',
            'product_name',
            'pp.mrp',
            'pp.discount',
            'pp.discount_amount',
            'pp.sale_price',
            'pp.purchase_price',
            'pp.total_quantity',
            'pp.delivered_quantity',
            'pp.total_ordered',
            'pu.date'
        ];
    
        $baseQuery = DB::table('invoice_products as pp')
            ->join('products as p', 'pp.product_id', '=', 'p.id')
            ->join('invoices as pu', 'pp.invoice_id', '=', 'pu.id');
    
        // TOTAL COUNT (without filter)
        $recordsTotal = $baseQuery->count();
    
        // CLONE for filtering
        $query = DB::table('invoice_products as pp')
            ->join('products as p', 'pp.product_id', '=', 'p.id')
            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
            ->join('invoices as pu', 'pp.invoice_id', '=', 'pu.id')
            ->where('pp.delivered_quantity','>',0);
    
        // FILTERS
        $has_query = 0;
        if ($request->product_id) {
            $query->where('pp.product_id', $request->product_id);
            $has_query = 1;
        }
        
        if ($request->purchase_price == 0.00) {
            $query->where('pp.purchase_price','=', $request->purchase_price);
            $has_query = 1;
        }
    
        if ($request->invoice_id) {
            $query->where('pp.invoice_id', $request->invoice_id);
            $has_query = 1;
        }
    
        if ($request->from_date && $request->to_date) {
            $has_query = 1;
            $query->whereBetween('pu.date', [
                $request->from_date,
                $request->to_date
            ]);
        }
    
        // GLOBAL SEARCH
        $search = $request->input('search.value');

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where(DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, ')')"), 'like', "%{$search}%")
                  ->orWhere('mf.name', 'like', "%{$search}%")
                  ->orWhere('pu.id', 'like', "%{$search}%")
                  ->orWhere('pp.id', 'like', "%{$search}%");
            });
        }
    
        // FILTERED COUNT
        $recordsFiltered = $query->count();
    
        // ORDERING
        if ($request->has('order') && isset($request->order[0])) {
        
            $columnIndex = $request->order[0]['column'];
            $orderDir = $request->order[0]['dir'];
        
            // Prevent ordering on computed column
            if ($columnIndex == 2) {
                $query->orderBy('p.commercial_name', $orderDir);
            } else {
                $orderColumn = $columns[$columnIndex] ?? 'pp.id';
                $query->orderBy($orderColumn, $orderDir);
            }
        
        } else {
            $query->orderByDesc('pp.id');
        }
    
        // PAGINATION
        $start = $request->input('start', 0);
        $length = $request->input('length', 1000);
    if($has_query == 0)
        $data = $query->select(
                'pp.id',
                'pp.product_id',
                'pu.id as invoice_id',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, 'Pcs)') as product_name"),
                'mf.name as manufacturer_name',
                'pp.mrp',
                'pp.discount',
                'pp.discount_amount',
                'pp.sale_price',
                'pp.purchase_price',
                'pp.total_quantity',
                'pp.delivered_quantity',
                'pp.total_ordered',
                'pu.date'
            )
            ->offset($start)
            ->limit($length)
            ->get();
        else 
            $data = $query->select(
                'pp.id',
                'pp.product_id',
                'pu.id as invoice_id',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, 'Pcs)') as product_name"),
                'mf.name as manufacturer_name',
                'pp.mrp',
                'pp.discount',
                'pp.discount_amount',
                'pp.sale_price',
                'pp.purchase_price',
                'pp.total_quantity',
                'pp.delivered_quantity',
                'pp.total_ordered',
                'pu.date'
            )
            ->get();
    
        return response()->json([
            "draw" => intval($request->draw),
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsFiltered,
            "data" => $data
        ]);
    }
    public function invoice_product_report_view()
    {
        $products = DB::table('products')->select('id', 'commercial_name')->get();
        return view('admin.reports.invoice_product_report_view', compact('products'));
    }
    
    public function product_last_sale(Request $request)
    {
        $interval = $request->interval ?? 30;
    
        $fromDate = now()->subDays($interval)->format('Y-m-d');
    
        $query = DB::table('products as p')
            ->join('real_stocks as rs', 'rs.product_id', '=', 'p.id')
            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
            ->where('rs.quantity', '>', 0)
            ->whereNotExists(function ($sub) use ($fromDate) {
    
                $sub->select(DB::raw(1))
                    ->from('invoice_products as ip')
                    ->join('invoices as inv', 'inv.id', '=', 'ip.invoice_id')
                    ->whereColumn('ip.product_id', 'p.id')
                    ->where('ip.delivered_quantity', '>', 0)
                    ->whereDate('inv.date', '>=', $fromDate);
            });
    
        $recordsTotal = (clone $query)->count();
    
        $data = $query
            ->select(
                'p.id','p.mrp','p.discount','p.sale_price',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, 'Pcs)') as product_name"),
                'mf.name as manufacturer_name',
                'rs.quantity as current_stock',
                'rs.unite_price as unit_price',
                DB::raw('(rs.quantity * rs.unite_price) as stock_value'),
                DB::raw("
                    (
                        SELECT DATE(MAX(pr.created_at))
                        FROM purchase_product pp
                        INNER JOIN purchases pr ON pr.id = pp.purchase_id
                        WHERE pp.product_id = p.id
                    ) as last_purchase_date
                "),
                DB::raw("
                    COALESCE(
                        (
                            SELECT MAX(inv.date)
                            FROM invoice_products ip
                            INNER JOIN invoices inv ON inv.id = ip.invoice_id
                            WHERE ip.product_id = p.id
                            AND ip.delivered_quantity > 0
                        ),
                        'N/A'
                    ) as last_order_date
                ")
            )
            ->orderByDesc('current_stock')
            ->get();
    
        return response()->json([
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsTotal,
            "data" => $data
        ]);
    }
    public function product_last_sale_view()
    {
        $products = DB::table('products')->select('id', 'commercial_name')->get();
        return view('admin.reports.product_last_sale_view', compact('products'));
    }
    
    
    
    public function pending_product(Request $request)
    {
        $query = DB::table('order_products as op')
            ->join('orders as o', 'o.id', '=', 'op.order_id')
            ->join('products as p', 'p.id', '=', 'op.product_id')
            ->join('real_stocks as rs', 'rs.product_id', '=', 'p.id')
            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
            ->where('o.status', 'Pending')
            ->groupBy('p.id')
            ->select(
                'p.id',
                'p.mrp',
                'p.discount',
                'p.sale_price',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, 'Pcs)') as product_name"),
                'mf.id as c_id',
                'mf.name as company',
                'rs.quantity as current_stock',
                'rs.unite_price as unit_price',
    
                DB::raw('SUM(op.quantity) as pending_stock'),
    
                DB::raw("
                    COALESCE(
                        (
                            SELECT SUM(ip.delivered_quantity)
                            FROM invoice_products ip
                            INNER JOIN invoices inv ON inv.id = ip.invoice_id
                            WHERE ip.product_id = p.id
                            AND inv.status = 'Pending'
                        ),
                        0
                    ) as outgoing_stock
                "),
    
                DB::raw("
                    (
                        rs.quantity
                        -
                        COALESCE(
                            (
                                SELECT SUM(ip.delivered_quantity)
                                FROM invoice_products ip
                                INNER JOIN invoices inv ON inv.id = ip.invoice_id
                                WHERE ip.product_id = p.id
                                AND inv.status = 'Pending'
                            ),
                            0
                        )
                        -
                        SUM(op.quantity)
                    ) as available_stock
                ")
            );
    
        $recordsTotal = (clone $query)->get()->count();
        $productId = $request->product_id;
        $companyId = $request->company_id;
        $stock_type = $request->stock_type;
        if (!empty($productId)) {
            $query->where('p.id', $productId);
        }
        if (!empty($companyId)) {
            $query->havingRaw('c_id = ?', [$companyId]);
        }
        if (!empty($stock_type)) {
        
            if ($stock_type == 'positive') {
                $query->havingRaw('available_stock >= 0');
            } else {
                $query->havingRaw('available_stock < 0');
            }
        
        }
        $data = $query
            ->orderByDesc('pending_stock')
            ->get();
    
        return response()->json([
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsTotal,
            'data' => $data,
        ]);
    }
    public function pending_product_view()
    {
        $products = DB::table('products')->select('id', 'commercial_name')->get();
        $companies = DB::table('manufacturing_companies')->select('id', 'name')->get();
        return view('admin.reports.pending_product_view', compact('products','companies'));
    }
    
    
    
    
    public function purchase_comparison_report_view(){
        $products = DB::table('products')->select('id', 'commercial_name')->get();
        $suppliers = DB::table('suppliers')->select('id', 'name')->get();
        return view('admin.reports.purchase_comparison_report_view', compact('products','suppliers'));
    }
    
    public function purchase_comparison_report(Request $request)
    {
        $start = $request->start ?? 0;
        $length = $request->length ?? 10;
    
        // BASE QUERY (without pagination)
        $baseQuery = DB::table('purchase_product as pp')
            ->join('purchases as pr', 'pr.id', '=', 'pp.purchase_id')
            ->join('suppliers as s', 's.id', '=', 'pr.supplier_id')
            ->join('products as p', 'pp.product_id', '=', 'p.id')
            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
            ->select(
                'pp.product_id',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, ' Pcs)') as product_name"),
                'p.mrp','p.sale_price','p.discount',
                's.id','s.name as supplier',
                DB::raw('round(AVG(pp.purchase_price),2) as avg_price'),
                DB::raw('MIN(pp.purchase_price) as min_price'),
                DB::raw('MAX(pp.purchase_price) as max_price'),
                DB::raw('COUNT(pp.product_id) as count')
            )
            ->groupBy('pp.product_id', 's.id','s.name')
            ->orderByRaw('
                CASE 
                    WHEN (MAX(pp.purchase_price) - MIN(pp.purchase_price)) >= 40 THEN 0
                    ELSE 1
                END ASC
            ')
            ->orderByRaw('(MAX(pp.purchase_price) - MIN(pp.purchase_price)) DESC');
        if ($request->product_id) {
            $baseQuery->where('pp.product_id','=', $request->product_id);
        }
        if ($request->supplier_id) {
            $baseQuery->where('s.id','=', $request->supplier_id);
        }
    
        // TOTAL GROUP COUNT (IMPORTANT FIX)
        $recordsTotal = DB::table(DB::raw("({$baseQuery->toSql()}) as sub"))
            ->mergeBindings($baseQuery)
            ->count();
    
        // DATA WITH PAGINATION
        $data = $baseQuery
            ->offset($start)
            ->limit($length)
            ->get();
    
        return response()->json([
            "draw" => intval($request->draw),
            "recordsTotal" => $recordsTotal,
            "recordsFiltered" => $recordsTotal,
            "data" => $data
        ]);
    }
    
    
    public function prediction_view()
    {
        $products = DB::table('products')->select('id', 'commercial_name')->get();
        $companies = DB::table('manufacturing_companies')->select('id', 'name')->get();
        return view('admin.prediction_view', compact('products','companies'));
    }
    
    public function prediction(Request $request)
    {
        $query = DB::table('stock_forecasts as sf')
            ->select(
                'sf.product_id',
                'sf.unit_price',
                'sf.forecast_date',
                'sf.predicted_daily',
                'sf.predicted_3_days',
                'sf.safety_stock',
                'sf.opening_stock',
                'sf.shortage',
                'sf.risk_level',
                DB::raw("CONCAT(pf.name, ' ', p.commercial_name, ' (', p.box_size, 'Pcs)') as product_name"),
                'mf.name as company',
                'mf.id',
                'rs.quantity as real_quantity'
            )
            ->join('products as p', 'sf.product_id', '=', 'p.id')
            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
            ->leftJoin('real_stocks as rs', 'rs.product_id', '=', 'p.id');
    
        // ======================
        // FILTERS
        // ======================
        $today = Carbon::now()->toDateString();
        if(!$request->date_from && !$request->date_to){
            $request->date_from = $today;
            $request->date_to = $today;
        }
        if ($request->product_id) {
            $query->where('sf.product_id', $request->product_id);
        }
        
        if ($request->company_id) {
            $query->where('mf.id', $request->company_id);
        }
        
        if ($request->priority) {
            $query->where('sf.risk_level', $request->priority);
        }
    
        if ($request->date_from && $request->date_to) {
            $query->whereBetween('sf.forecast_date', [
                $request->date_from,
                $request->date_to
            ]);
        }
    
        if ($request->shortage_only == 1) {
            $query->where('sf.shortage', '>', 0);
        }
    
        if ($request->min_shortage) {
            $query->where('sf.shortage', '>=', $request->min_shortage);
        }
    
        // return datatables()->of($query)
        //     ->editColumn('predicted_daily', function ($row) {
        //         return number_format($row->predicted_daily, 2);
        //     })
        //     ->editColumn('shortage', function ($row) {
        //         if ($row->shortage > 0) {
        //             return $row->shortage;
        //         }
        //         return 0;
        //     })
        //     ->rawColumns(['shortage'])
        //     ->orderColumn('forecast_date', 'sf.forecast_date $1')
        //     ->make(true);
        
        
        $data = $query->get();

        $data->transform(function ($row) {
        
            $row->predicted_daily = number_format($row->predicted_daily, 2);
        
            $row->shortage = max(0, $row->shortage);
        
            return $row;
        });
        
        return response()->json([
            'data' => $data
        ]);
    }
    
    public function purchaseSuggestionData(Request $request)
    {
    $query = DB::table('purchase_suggestion_items as psi')
        ->join('purchase_suggestions as ps', 'ps.id', '=', 'psi.suggestion_id')
        ->leftJoin('products as pr', 'pr.id', '=', 'psi.product_id')
        ->leftJoin('suppliers as s', 's.id', '=', 'ps.supplier_id')
        ->join('product_forms as pf', 'pf.id', '=', 'pr.product_forms_id')
        ->join('manufacturing_companies as mf', 'mf.id', '=', 'pr.manufacturing_company_id')
        ->select(
            'ps.supplier_id',
            's.name as supplier_name',
            'psi.product_id',
            DB::raw("CONCAT(pf.name, ' ', pr.commercial_name, ' (', pr.box_size, ' Pcs)') as product_name"),
            'mf.name as company',
            'psi.required_qty',
            'psi.purchase_price',
            'psi.total_amount',
            'psi.forecast_3_days',
            'psi.opening_stock',
            'psi.shortage',
            'ps.suggestion_date'
        );

    // ======================
    // FILTERS
    // ======================
    $today = Carbon::today()->toDateString();
    if (!$request->date_from && !$request->date_to) {
        $query->whereDate('ps.suggestion_date', '=', $today);
    }
    
    if ($request->supplier_id) {
        $query->where('ps.supplier_id', $request->supplier_id);
    }

    if ($request->product_id) {
        $query->where('psi.product_id', $request->product_id);
    }

    if ($request->date_from) {
        $query->whereDate('ps.suggestion_date', '>=', $request->date_from);
    }

    if ($request->date_to) {
        $query->whereDate('ps.suggestion_date', '<=', $request->date_to);
    }

    if ($request->shortage_only) {
        $query->where('psi.shortage', '>', 0);
    }

    if ($request->min_qty) {
        $query->where('psi.required_qty', '>=', $request->min_qty);
    }

    // ======================
    // SORT BY SUPPLIER (IMPORTANT)
    // ======================
    $query->orderBy('ps.supplier_id', 'asc');

    return datatables()->of($query)
        ->addIndexColumn()
        ->make(true);
}
    
    public function purchaseSuggestionView()
    {
        $suppliers = DB::table('suppliers')->pluck('name', 'id');
        $products = DB::table('products')->pluck('commercial_name', 'id');
    
        return view('admin.reports.purchase_suggestion', compact('suppliers', 'products'));
    }
    
    public function shortSupplyReport(Request $request)
    {
        if (!$request->has('type')) {
            return view('admin.reports.short_supply');
        }
        $type = $request->type ?? 'summary';
    
        // Common filters
        $from = $request->from_date ?? null;
        $to   = $request->to_date ?? null;
        $productId = $request->product_id;
        $companyId = $request->company_id ?? null;
        $date = $request->date ?? null;
        if ($request->type === 'summary') {
        
            $baseQuery = DB::table('invoice_short_product as ip')
                ->join('invoice_short as is', 'is.id', '=', 'ip.invoice_short_id')
                ->join('products as p', 'p.id', '=', 'ip.product_id')
                ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
                ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
                ->where('is.del', 0);
        
            // ---------------- FILTERS ----------------
            if ($from && $to) {
                $baseQuery->whereBetween('ip.created_at', [
                    $from . ' 00:00:00',
                    $to . ' 23:59:59'
                ]);
            }
        
            if ($productId) {
                $baseQuery->where('ip.product_id', $productId);
            }
        
            if ($companyId) {
                $baseQuery->where('mc.id', $companyId);
            }
        
            // ---------------- MAIN QUERY ----------------
            $grouped = $baseQuery
                ->select(
                    'ip.product_id',
                    // 'ip.invoice_short_id as invoice_short',
                    DB::raw("CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' Pcs)') as product_name"),
                    'mc.name as company_name',
                    'mc.id as company_id',
                    DB::raw('DATE(ip.created_at) as report_date'),
                    DB::raw('SUM(ip.short_qty) as total_short_qty')
                )
                ->groupBy(
                    'ip.product_id',
                    'product_name',
                    'company_name',
                    'company_id',
                    DB::raw('DATE(ip.created_at)')
                );
        
            // ---------------- TOTAL COUNT (SAFE) ----------------
            $recordsTotal = DB::query()
                ->fromSub($grouped, 't')
                ->count();
        
            // ---------------- PAGINATION ----------------
            $data = $grouped
                ->orderByDesc('report_date')
                ->offset($request->start ?? 0)
                ->limit($request->length ?? 4000)
                ->get();
        
            return response()->json([
                "draw" => intval($request->draw),
                "recordsTotal" => $recordsTotal,
                "recordsFiltered" => $recordsTotal,
                "data" => $data
            ]);
        }
    
        /**
         * =========================
         * DETAILS (Invoice wise)
         * =========================
         */
        if ($type === 'details') {
    
            $query = DB::table('invoice_short_product as ip')
                ->join('invoice_short as is', 'is.id', '=', 'ip.invoice_short_id')
                ->join('products as p', 'p.id', '=', 'ip.product_id')
                ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
                ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
                ->select(
                    'ip.invoice_short_id as invoice_no',
                    'ip.product_id',
                    DB::raw("CONCAT(pf.name, ' ', p.commercial_name, '(', p.box_size, ' Pcs)') as product_name"),
                    'mc.name as company_name',
                    'ip.short_qty as short_quantity',
                    DB::raw('DATE(ip.created_at) as created_at')
                );
    
            // Required filters for details
            if (!empty($productId)) {
                $query->where('ip.product_id', $productId);
            }
    
            if (!empty($date)) {
                $query->whereDate('ip.created_at', $date);
            }
    
            $data = $query
                ->orderByDesc('ip.invoice_short_id')
                ->get();
    
            // return response()->json([
            //     'type' => 'details',
            //     'data' => $data
            // ]);
            return response()->json(['data' => $data]);
        }
        return response()->json(['error' => 'Invalid type'], 400);
    }
    public function returnSupplyReport(Request $request)
    {
        if (!$request->has('type')) {
            return view('admin.reports.return_supply');
        }
        $type = $request->type ?? 'summary';
    
        // Common filters
        $from = $request->from_date ?? null;
        $to   = $request->to_date ?? null;
        $productId = $request->product_id;
        $companyId = $request->company_id ?? null;
        $date = $request->date ?? null;
        if ($request->type === 'summary') {
        
            $baseQuery = DB::table('invoice_return_product as ip')
                ->join('invoice_return as is', 'is.id', '=', 'ip.invoice_return_id')
                ->join('products as p', 'p.id', '=', 'ip.product_id')
                ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
                ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
                ->where('is.del', 0);
        
            // ---------------- FILTERS ----------------
            if ($from && $to) {
                $baseQuery->whereBetween('ip.created_at', [
                    $from . ' 00:00:00',
                    $to . ' 23:59:59'
                ]);
            }
        
            if ($productId) {
                $baseQuery->where('ip.product_id', $productId);
            }
        
            if ($companyId) {
                $baseQuery->where('mc.id', $companyId);
            }
        
            // ---------------- MAIN QUERY ----------------
            $grouped = $baseQuery
                ->select(
                    'ip.product_id',
                    // 'ip.invoice_short_id as invoice_short',
                    DB::raw("CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' Pcs)') as product_name"),
                    'mc.name as company_name',
                    'mc.id as company_id',
                    DB::raw('DATE(ip.created_at) as report_date'),
                    DB::raw('SUM(ip.return_qty) as total_return_qty')
                )
                ->groupBy(
                    'ip.product_id',
                    'product_name',
                    'company_name',
                    'company_id',
                    DB::raw('DATE(ip.created_at)')
                );
        
            // ---------------- TOTAL COUNT (SAFE) ----------------
            $recordsTotal = DB::query()
                ->fromSub($grouped, 't')
                ->count();
        
            // ---------------- PAGINATION ----------------
            $data = $grouped
                ->orderByDesc('report_date')
                ->offset($request->start ?? 0)
                ->limit($request->length ?? 10)
                ->get();
        
            return response()->json([
                "draw" => intval($request->draw),
                "recordsTotal" => $recordsTotal,
                "recordsFiltered" => $recordsTotal,
                "data" => $data
            ]);
        }
    
        /**
         * =========================
         * DETAILS (Invoice wise)
         * =========================
         */
        if ($type === 'details') {
    
            $query = DB::table('invoice_return_product as ip')
                ->join('invoice_return as is', 'is.id', '=', 'ip.invoice_return_id')
                ->join('products as p', 'p.id', '=', 'ip.product_id')
                ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
                ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
                ->select(
                    'ip.invoice_return_id as invoice_no',
                    'ip.product_id',
                    DB::raw("CONCAT(pf.name, ' ', p.commercial_name, '(', p.box_size, ' Pcs)') as product_name"),
                    'mc.name as company_name',
                    'ip.return_qty as return_quantity',
                    DB::raw('DATE(ip.created_at) as created_at')
                );
    
            // Required filters for details
            if (!empty($productId)) {
                $query->where('ip.product_id', $productId);
            }
    
            if (!empty($date)) {
                $query->whereDate('ip.created_at', $date);
            }
    
            $data = $query
                ->orderByDesc('ip.invoice_return_id')
                ->get();
    
            // return response()->json([
            //     'type' => 'details',
            //     'data' => $data
            // ]);
            return response()->json(['data' => $data]);
        }
        return response()->json(['error' => 'Invalid type'], 400);
    }

    public function orderActivityReport(Request $request)
    {
        if (!$request->ajax()) {
            return view('admin.reports.order_activity');
        }
        $from = $request->from_date ?? '2026-05-01 00:00:00';
        $to   = $request->to_date ?? '2026-05-31 23:59:59';
        
    
        $sortBy  = $request->sort_by ?? 'shop_id';
        $sortDir = $request->sort_dir ?? 'asc';
    
        // =========================
        // MAIN QUERY
        // =========================
        $query = DB::table(DB::raw("
            (
                SELECT 
                    shop_id,
                    SUM(delivered_amount_after_round) AS total_invoice_amount,
                    SUM(order_amount) AS total_order_amount,
                    COUNT(id) AS total_invoice_count,
    
                    SUM(
                        LENGTH(shop_orders) 
                        - LENGTH(REPLACE(shop_orders, ',', '')) + 1
                    ) AS total_orders
                FROM invoices
                WHERE created_at BETWEEN '$from' AND '$to'
                AND delivered_amount_after_round != 0.00
                GROUP BY shop_id
            ) inv
        "));
    
        $query->leftJoin(DB::raw("
            (
                SELECT 
                    shop_id,
                    MAX(daily_orders) AS max_orders_in_one_day,
                    MIN(first_order_date) AS first_order_date,
                    MAX(last_order_date) AS last_order_date
                FROM (
                    SELECT 
                        i.shop_id,
                        DATE(i.created_at) AS order_date,
                        COUNT(io.id) AS daily_orders,
                        MIN(o.created_at) AS first_order_date,
                        MAX(o.created_at) AS last_order_date
                    FROM invoices i
                    JOIN invoice_order io ON io.invoice_id = i.id
                    JOIN orders o ON o.id = io.order_id
                    WHERE i.created_at BETWEEN '$from' AND '$to'
                    AND o.status NOT IN ('Pending','Rejected')
                    GROUP BY i.shop_id, DATE(i.created_at)
                ) t
                GROUP BY shop_id
            ) freq
        "), 'freq.shop_id', '=', 'inv.shop_id');
    
        $query->leftJoin('customers as c', 'c.user_id', '=', 'inv.shop_id')
              ->leftJoin('zones as z', 'z.id', '=', 'c.zone_id')
              ->leftJoin('areas as a', 'a.id', '=', 'c.area_id')
              ->leftJoin('users as u', 'u.id', '=', 'c.user_id')
              ->leftJoin('users as u1', 'u1.id', '=', 'c.register_by_id');
    
        // =========================
        // SELECT
        // =========================
        $query->select([
            'inv.shop_id',
            'c.shop_name',
            'c.shop_address',
            'u.name as customer_name',
            'u.phone as customer_phone',
            'u.created_at as creation_time',
    
            DB::raw("COALESCE(u1.name, 'registered from app') as created_person"),
            DB::raw("COALESCE(u1.phone, 'registered from app') as created_person_phone"),
    
            'z.zone_name',
            'a.area_name',
    
            'inv.total_invoice_amount',
            'inv.total_order_amount',
            'inv.total_invoice_count',
            'inv.total_orders',
    
            'freq.first_order_date',
            'freq.last_order_date',
            'freq.max_orders_in_one_day',
    
            DB::raw("ROUND(inv.total_invoice_amount / NULLIF(inv.total_invoice_count, 0), 2) as avg_amount_invoice"),
            DB::raw("ROUND(inv.total_order_amount / NULLIF(inv.total_orders, 0), 2) as avg_amount_order"),
        ]);
    
        // =========================
        // FILTERS
        // =========================
        if ($request->shop_id) {
            $query->where('inv.shop_id', $request->shop_id);
        }
    
        if ($request->zone_id) {
            $query->where('c.zone_id', $request->zone_id);
        }
    
        if ($request->area_id) {
            $query->where('c.area_id', $request->area_id);
        }
    
        if ($request->customer_id) {
            $query->where('c.user_id', $request->customer_id);
        }
        $search = $request->search;
    
        if (is_array($search)) {
            $search = $search[0] ?? null;
        }

        if ($search) {
            $query->where(function ($q) use ($request) {
                $q->where('c.shop_name', 'like', "%{$request->search}%")
                  ->orWhere('u.name', 'like', "%{$request->search}%")
                  ->orWhere('u.phone', 'like', "%{$request->search}%");
            });
        }
    
        // =========================
        // SORTING (SAFE)
        // =========================
        $allowedSorts = [
            'shop_id' => 'inv.shop_id',
            'shop_name' => 'c.shop_name',
            'total_invoice_amount' => 'inv.total_invoice_amount',
            'total_order_amount' => 'inv.total_order_amount',
            'total_orders' => 'inv.total_orders',
            'first_order_date' => 'freq.first_order_date',
            'last_order_date' => 'freq.last_order_date',
            'max_orders_in_one_day' => 'freq.max_orders_in_one_day',
        ];
    
        $sortColumn = $allowedSorts[$sortBy] ?? 'inv.shop_id';
    
        $query->orderBy($sortColumn, $sortDir === 'desc' ? 'desc' : 'asc');
    
        return response()->json(['data' => $query->get()]);
    }
    


    public function purchaseRateAnalysis(Request $request)
    {
        if (!$request->ajax()) {
            return view('admin.reports.purchase_rate_analysis');
        }
    
        $from = $request->from_date ?? now()->startOfMonth()->format('Y-m-d');
        $to   = $request->to_date ?? now()->endOfMonth()->format('Y-m-d');
    
        $query = DB::table('purchase_product as pp')
            ->join('purchases as pu', 'pu.id', '=', 'pp.purchase_id')
            ->join('products as p', 'p.id', '=', 'pp.product_id')
            ->leftJoin('suppliers as s', 's.id', '=', 'pu.supplier_id')
            ->leftJoin('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id');
    
        /*
        ===========================================
        SELECT
        ===========================================
        */
    
        $query->selectRaw("
            pp.id,
            pp.purchase_id,
            pu.voucher_no,
            pu.dates,
            pp.product_id,
            p.commercial_name as product_name,
            mc.name as company_name,
            s.name,
            pp.quantity,
            pp.free_quantity,
            pp.total_quantity,
            pp.purchase_price,
            pp.final_amount,
            p.mrp,
            p.sale_price,
            pp.created_at,
        
            (
                SELECT old_pp.purchase_price
                FROM purchase_product old_pp
                WHERE old_pp.product_id = pp.product_id
                AND old_pp.id < pp.id
                ORDER BY old_pp.id DESC
                LIMIT 1
            ) as previous_price,
            ROUND(
                pp.purchase_price - IFNULL(
                    (
                        SELECT old_pp.purchase_price
                        FROM purchase_product old_pp
                        WHERE old_pp.product_id = pp.product_id
                        AND old_pp.id < pp.id
                        ORDER BY old_pp.id DESC
                        LIMIT 1
                    ),
                    0
                ),
                2
            ) as price_difference,
            ROUND(
                (
                    (
                        pp.purchase_price - IFNULL(
                            (
                                SELECT old_pp.purchase_price
                                FROM purchase_product old_pp
                                WHERE old_pp.product_id = pp.product_id
                                AND old_pp.id < pp.id
                                ORDER BY old_pp.id DESC
                                LIMIT 1
                            ),
                            0
                        )
                    ) /
                    NULLIF(
                        (
                            SELECT old_pp.purchase_price
                            FROM purchase_product old_pp
                            WHERE old_pp.product_id = pp.product_id
                            AND old_pp.id < pp.id
                            ORDER BY old_pp.id DESC
                            LIMIT 1
                        ),
                        0
                    )
                ) * 100,
                2
            ) as difference_percent,
            ROUND(
                p.sale_price - pp.purchase_price,
                2
            ) as profit_margin
        ");
    
        /*
        ===========================================
        DATE FILTER
        ===========================================
        */
    
        $query->whereBetween('pp.created_at', [
            $from . ' 00:00:00',
            $to . ' 23:59:59'
        ]);
    
        /*
        ===========================================
        PRODUCT FILTER
        ===========================================
        */
    
        if ($request->product_id) {
            $query->where('pp.product_id', $request->product_id);
        }
    
        /*
        ===========================================
        COMPANY FILTER
        ===========================================
        */
    
        if ($request->company_id) {
            $query->where('p.manufacturing_company_id', $request->company_id);
        }
    
        /*
        ===========================================
        SUPPLIER FILTER
        ===========================================
        */
    
        if ($request->supplier_id) {
            $query->where('pu.supplier_id', $request->supplier_id);
        }
    
        /*
        ===========================================
        RATE INCREASE ONLY
        ===========================================
        */
    
        // if ($request->rate_increase_only == 1) {
        //     $query->havingRaw('price_difference > 0');
        // }
    
        // /*
        // ===========================================
        // RATE DECREASE ONLY
        // ===========================================
        // */
    
        // if ($request->rate_decrease_only == 1) {
        //     $query->havingRaw('price_difference < 0');
        // }
    
        /*
        ===========================================
        SEARCH
        ===========================================
        */
    
        $search = $request->input('search');
    
        if (is_array($search)) {
            $search = $search['value'] ?? '';
        }
    
        $search = trim($search);
    
        if (!empty($search)) {
    
            $query->where(function ($q) use ($search) {
    
                $q->where('p.commercial_name', 'like', "%{$search}%")
                  ->orWhere('s.name', 'like', "%{$search}%")
                  ->orWhere('pu.voucher_no', 'like', "%{$search}%");
            });
        }
    
        /*
        ===========================================
        DATATABLE ORDER
        ===========================================
        */
    
        // $order = $request->input('order');
    
        // if (!empty($order)) {
    
        //     $columnIndex = $order[0]['column'];
        //     $columnDir   = $order[0]['dir'];
    
        //     $columns = [
        //         1  => 'pu.dates',
        //         2  => 'pu.voucher_no',
        //         3  => 's.name',
        //         4  => 'p.commercial_name',
        //         5  => 'mc.name',
        //         6  => 'p.mrp',
        //         7  => 'p.sale_price',
        //         8  => 'pp.quantity',
        //         9  => 'pp.free_quantity',
        //         10 => 'pp.total_quantity',
        //         11 => 'pp.purchase_price',
        //         15 => 'pp.final_amount',
        //     ];
    
        //     if (isset($columns[$columnIndex])) {
        //         $query->orderBy($columns[$columnIndex], $columnDir);
        //     }
    
        // } else {
    
        //     $query->orderBy('pp.created_at', 'desc');
        // }
    
        /*
        ===========================================
        PAGINATION
        ===========================================
        */

    
        // $totalRecords = (clone $query)->count();
            
        // $length = (int) $request->input('length', 100);
        // $start  = (int) $request->input('start', 0);

        // if ($length > 0) {
        //     $query->skip($start)->take($length);
        // }

        // $data = $query->get();
    
        /*
        ===========================================
        RESPONSE
        ===========================================
        */
    
        // return response()->json([
        //     "draw" => intval($request->input('draw')),
        //     "recordsTotal" => $totalRecords,
        //     "recordsFiltered" => $totalRecords,
        //     "data" => $data
        // ]);
        
        // $totalRecords = DB::table('purchase_product')->count();

        $filteredQuery = clone $query;
        $filteredRecords = $filteredQuery->count();
        
        $length = (int) $request->input('length', 100);
        $start  = (int) $request->input('start', 0);
        
        if ($length != -1) {
            $query->skip($start)->take($length);
        }
        
        $data = $query->get();
        
        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $filteredRecords,
            "recordsFiltered" => $filteredRecords,
            "data" => $data
        ]);
    }

    public function customer_ledger(Request $request)
    {
        $customerId = $request->customer_id;

        $from = $request->from_date
            ? Carbon::parse($request->from_date)->format('Y-m-d')
            : now()->startOfMonth()->format('Y-m-d');

        $to = $request->to_date
            ? Carbon::parse($request->to_date)->format('Y-m-d')
            : now()->format('Y-m-d');

        /*
        =====================================================
        OPENING BALANCE
        =====================================================
        */

        // $opening = DB::table('invoices')
        //     ->where('customer_id', $customerId)
        //     ->whereDate('date', '<', $from)
        //     ->selectRaw('
        //         COALESCE(SUM(grand_total),0)
        //         - COALESCE(SUM(discount),0)
        //         - COALESCE(SUM(return_amount),0)
        //         - COALESCE(SUM(collection_amount),0)
        //         as opening_balance
        //     ')
        //     ->first();

        // $openingBalance = $opening->opening_balance ?? 0;

        /*
        =====================================================
        LEDGER DATA
        =====================================================
        */

        $rows = DB::table('invoices')
            ->where('shop_id', $customerId)
            ->whereBetween('date', [$from, $to])
            ->orderBy('date')
            ->orderBy('id')
            ->get([
                'id as invoice_no',
                'date',
                'order_amount as order',
                'short_amount as short',
                'return_amount as return',
                'addi_discount_amount as discount',
                'delivered_amount_after_round as delivered'
            ]);

        /*
        =====================================================
        RUNNING BALANCE
        =====================================================
        */

        // $balance = $openingBalance;
        $opening_balance = $rows->first()->delivered ?? 0;
        $closing_balance = 0.00;
        foreach ($rows as $row) {
            $closing_balance += $row->delivered;
        }
        $customers = DB::table('customers')->join('users','users.id','=','customers.user_id')->get();

        return view('admin.reports.customer_ledger', compact(
            'request',
            'rows',
            'customers',
            'from',
            'to',
            'opening_balance',
            'closing_balance'
        ));
    }
    
    
    
    private function journalQuery($startDate = null, $endDate = null)
    {
        $query = DB::table('voucher_lines')
            ->join('vouchers', 'vouchers.id', '=', 'voucher_lines.voucher_id')
            ->join('voucher_accounts', 'voucher_accounts.id', '=', 'voucher_lines.voucher_account_id')
            ->select(
                'voucher_lines.voucher_account_id',
                'voucher_accounts.code',
                'voucher_accounts.name',
                'voucher_accounts.type',
                'voucher_accounts.parent_id',
                DB::raw('SUM(voucher_lines.debit) as debit'),
                DB::raw('SUM(voucher_lines.credit) as credit')
            );

        if ($startDate) {
            $query->whereDate('vouchers.entry_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('vouchers.entry_date', '<=', $endDate);
        }

        return $query;
    }
    
    
/*
    |--------------------------------------------------------------------------
    | 3. Income Statement
    |--------------------------------------------------------------------------
    */

    public function incomeStatement(Request $request)
    {
        $startDate = $request->start_date;
        $endDate   = $request->end_date;
        $viewType =  $request->view_type ?? 'summary';

        // $accounts = $this->journalQuery($startDate, $endDate)
        //     ->whereIn('voucher_accounts.type', [
        //         'revenue',
        //         'expense'
        //     ])
        //     ->groupBy(
        //         'voucher_lines.voucher_account_id',
        //         'voucher_accounts.code',
        //         'voucher_accounts.name',
        //         'voucher_accounts.type'
        //     )
        //     ->orderBy('voucher_accounts.code')
        //     ->get();
        
        $accounts = $this->journalQuery($startDate, $endDate)
                    ->whereIn('voucher_accounts.type', [
                        'revenue',
                        'expense'
                    ])
                    ->select(
                        'voucher_lines.voucher_account_id',
                        'voucher_accounts.code',
                        'voucher_accounts.name',
                        'voucher_accounts.type',
                        'voucher_accounts.parent_id',
                        DB::raw('SUM(voucher_lines.debit) as debit'),
                        DB::raw('SUM(voucher_lines.credit) as credit')
                    )
                    ->groupBy(
                        'voucher_lines.voucher_account_id',
                        'voucher_accounts.code',
                        'voucher_accounts.name',
                        'voucher_accounts.type',
                        'voucher_accounts.parent_id'
                    )
                    ->orderBy('voucher_accounts.code')
                    ->get();
            
       
        // dd($accounts);
        // if ($viewType === 'summary') {
        
        //     // সব account-এর amount আগে রাখি
        //     $accountAmounts = $accounts->keyBy('voucher_account_id');
        
        //     $summaryAccounts = collect();
        
        //     foreach ($accounts as $account) {
        
        //         // Parent account
        //         if (
        //             is_null($account->parent_id) ||
        //             $account->parent_id == 0
        //         ) {
        
        //             $debit = $account->debit;
        //             $credit = $account->credit;
        
        //             // এই parent-এর direct children
        //             foreach ($accounts as $child) {
        
        //                 if ($child->parent_id == $account->voucher_account_id) {
        
        //                     $debit += $child->debit;
        //                     $credit += $child->credit;
        //                 }
        //             }
        
        //             // Parent-এর amount update
        //             $account->debit = $debit;
        //             $account->credit = $credit;
        
        //             $summaryAccounts->push($account);
        //         }
        //     }
        
        //     $accounts = $summaryAccounts;
        // }
        
if ($viewType === 'summary') {

    /*
    |--------------------------------------------------------------------------
    | 1. Journal entry থাকা accounts
    |--------------------------------------------------------------------------
    */

    $journalAccounts = $accounts->keyBy('voucher_account_id');


    /*
    |--------------------------------------------------------------------------
    | 2. যেসব account-এর parent আছে,
    |    তাদের parent IDs বের করি
    |--------------------------------------------------------------------------
    */

    $parentIds = $accounts
        ->whereNotNull('parent_id')
        ->where('parent_id', '!=', 0)
        ->pluck('parent_id')
        ->unique()
        ->values();


    /*
    |--------------------------------------------------------------------------
    | 3. শুধু প্রয়োজনীয় parent accounts আনবো
    |--------------------------------------------------------------------------
    */

    $parents = DB::table('voucher_accounts')
        ->whereIn('id', $parentIds)
        ->get()
        ->keyBy('id');


    /*
    |--------------------------------------------------------------------------
    | 4. Summary result
    |--------------------------------------------------------------------------
    */

    $summaryAccounts = collect();


    /*
    |--------------------------------------------------------------------------
    | 5. Top-level accounts
    |--------------------------------------------------------------------------
    */

    foreach ($accounts as $account) {

        // Child account হলে summary-তে সরাসরি দেখাবো না
        if (
            !is_null($account->parent_id)
            && $account->parent_id != 0
        ) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | এই top-level account-এর কোনো child আছে কিনা
        |--------------------------------------------------------------------------
        */

        $children = $accounts->filter(function ($child) use ($account) {

            return (int) $child->parent_id ===
                   (int) $account->voucher_account_id;

        });


        /*
        |--------------------------------------------------------------------------
        | নিজের amount
        |--------------------------------------------------------------------------
        */

        $debit = (float) $account->debit;
        $credit = (float) $account->credit;


        /*
        |--------------------------------------------------------------------------
        | Direct children যোগ
        |--------------------------------------------------------------------------
        */

        foreach ($children as $child) {

            $debit += (float) $child->debit;
            $credit += (float) $child->credit;
        }


        /*
        |--------------------------------------------------------------------------
        | Result
        |--------------------------------------------------------------------------
        */

        $account->debit = $debit;
        $account->credit = $credit;

        $summaryAccounts->push($account);
    }


    /*
    |--------------------------------------------------------------------------
    | 6. Missing parents
    |
    | Example:
    |
    | Salary
    |   ├── Basic Salary
    |   ├── House Rent
    |   └── Bonus
    |
    | Salary-এর journal নেই,
    | তাই Salary উপরের $accounts-এ নেই।
    |--------------------------------------------------------------------------
    */

    foreach ($parents as $parent) {

        // যদি parent ইতিমধ্যে summary-তে থাকে তাহলে আবার add করবো না
        if (
            $summaryAccounts->contains(
                'voucher_account_id',
                $parent->id
            )
        ) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | এই parent-এর child accounts
        |--------------------------------------------------------------------------
        */

        $children = $accounts->filter(function ($child) use ($parent) {

            return (int) $child->parent_id ===
                   (int) $parent->id;

        });


        if ($children->isEmpty()) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | Children-এর total
        |--------------------------------------------------------------------------
        */

        $debit = $children->sum(function ($child) {
            return (float) $child->debit;
        });

        $credit = $children->sum(function ($child) {
            return (float) $child->credit;
        });


        if ($debit == 0 && $credit == 0) {
            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | Parent row
        |--------------------------------------------------------------------------
        */

        $row = new \stdClass();

        $row->voucher_account_id = $parent->id;
        $row->code = $parent->code;
        $row->name = $parent->name;
        $row->type = $parent->type;
        $row->parent_id = $parent->parent_id;
        $row->debit = $debit;
        $row->credit = $credit;


        $summaryAccounts->push($row);
    }


    /*
    |--------------------------------------------------------------------------
    | Final accounts
    |--------------------------------------------------------------------------
    */

    $accounts = $summaryAccounts
        ->sortBy('code')
        ->values();
}

// dd(
//     $accounts->filter(function ($account) {
//         return stripos($account->code, 101001031) !== false;
//     })->values()
// );

        /*
         * Revenue
         */

        $revenue = $accounts
            ->where('type', 'revenue')
            ->map(function ($account) {
                return $account->credit - $account->debit;
            })
            ->sum();



        /*
         * Operating Expenses
         */

        $expenses = $accounts
            ->where('type', 'expense');
            
        /*
         * COGS
         */
         
        $cogsAccountId = 22;
            
        $cogs = $expenses
        ->where('voucher_account_id', $cogsAccountId)
        ->sum(function ($account) {
            return $account->debit - $account->credit;
        });

        $operatingExpense = $expenses->sum(function ($account) {
            return $account->debit - $account->credit;
        });
        
        $operatingExpense = $operatingExpense - $cogs;

        /*
         * Gross Profit
         */

        $grossProfit = $revenue - $cogs;

        /*
         * Net Profit
         */

        $netProfit = $grossProfit - $operatingExpense;

        return view(
            'admin.reports.income_statement',
            compact(
                'accounts',
                'revenue',
                'cogs',
                'grossProfit',
                'expenses',
                'operatingExpense',
                'netProfit',
                'startDate',
                'endDate',
                'cogsAccountId',
                'viewType',
                'request'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 4. Balance Sheet
    |--------------------------------------------------------------------------
    */

    public function balanceSheet(Request $request)
    {
        $endDate = $request->end_date ?: now()->toDateString();

        $accounts = $this->journalQuery(null, $endDate)
            ->whereIn('voucher_accounts.type', [
                'asset',
                'liability',
                'equity'
            ])
            ->groupBy(
                'voucher_lines.voucher_account_id',
                'voucher_accounts.code',
                'voucher_accounts.name',
                'voucher_accounts.type'
            )
            ->orderBy('voucher_accounts.code')
            ->get();

        /*
         * Assets
         */

        $assets = $accounts
            ->where('type', 'asset')
            ->map(function ($account) {

                return (object) [
                    'id' => $account->voucher_account_id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'balance' => $account->debit - $account->credit
                ];

            });

        /*
         * Liabilities
         */

        $liabilities = $accounts
            ->where('type', 'liability')
            ->map(function ($account) {

                return (object) [
                    'id' => $account->voucher_account_id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'balance' => $account->credit - $account->debit
                ];

            });

        /*
         * Equity
         */

        $equity = $accounts
            ->where('type', 'equity')
            ->map(function ($account) {

                return (object) [
                    'id' => $account->voucher_account_id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'balance' => $account->credit - $account->debit
                ];

            });

        /*
         * Current Year Profit
         */

        $incomeStatement = $this->calculateProfitLoss(
            null,
            $endDate
        );

        $currentProfit = $incomeStatement['netProfit'];

        $totalAssets = $assets->sum('balance');

        $totalLiabilities = $liabilities->sum('balance');

        $totalEquity =
            $equity->sum('balance')
            + $currentProfit;

        return view(
            'admin.reports.balance_sheet',
            compact(
                'assets',
                'liabilities',
                'equity',
                'currentProfit',
                'totalAssets',
                'totalLiabilities',
                'totalEquity',
                'endDate',
                'request'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 5. Profit & Loss Calculation
    |--------------------------------------------------------------------------
    */

    private function calculateProfitLoss($startDate = null, $endDate = null)
    {
        $accounts = $this->journalQuery($startDate, $endDate)
            ->whereIn('voucher_accounts.type', [
                'revenue',
                'expense'
            ])
            ->groupBy(
                'voucher_lines.voucher_account_id',
                'voucher_accounts.code',
                'voucher_accounts.name',
                'voucher_accounts.type'
            )
            ->get();

        $revenue = $accounts
            ->where('type', 'revenue')
            ->sum(function ($account) {
                return $account->credit - $account->debit;
            });

        // $cogs = $accounts
        //     ->where('account_type', 'COGS')
        //     ->sum(function ($account) {
        //         return $account->debit - $account->credit;
        //     });


$expenses = $accounts
            ->where('type', 'expense');
        $expense = $accounts
            ->where('type', 'expense')
            ->sum(function ($account) {
                return $account->debit - $account->credit;
            });

        // $grossProfit = $revenue - $cogs;

        // $netProfit = $grossProfit - $expense;

        $cogsAccountId = 22;
            
        $cogs = $expenses
        ->where('voucher_account_id', $cogsAccountId)
        ->sum(function ($account) {
            return $account->debit - $account->credit;
        });

        $operatingExpense = $expenses->sum(function ($account) {
            return $account->debit - $account->credit;
        });
        
        $operatingExpense = $operatingExpense - $cogs;

        /*
         * Gross Profit
         */

        $grossProfit = $revenue - $cogs;

        /*
         * Net Profit
         */

        $netProfit = $grossProfit - $operatingExpense;

        return [
            'revenue' => $revenue,
            'cogs' => $cogs,
            'grossProfit' => $grossProfit,
            'expense' => $expense,
            'netProfit' => $netProfit,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | 6. Expense Report
    |--------------------------------------------------------------------------
    */

    public function expenseReport(Request $request)
    {
        $startDate = $request->start_date;
        $endDate   = $request->end_date;

        $expenses = $this->journalQuery($startDate, $endDate)
            ->where('voucher_accounts.type', 'expense')
            // ->where('voucher_accounts.name','!=', 'cogs')
            ->groupBy(
                'voucher_lines.voucher_account_id',
                'voucher_accounts.code',
                'voucher_accounts.name',
                'voucher_accounts.type'
            )
            ->orderBy('voucher_accounts.code')
            ->get()
            ->map(function ($account) {

                $account->amount =
                    $account->debit - $account->credit;

                return $account;
            });
            
        $cogsAccountId = 22;
            
        $cogs = $expenses
            ->where('voucher_account_id', $cogsAccountId)
            ->sum(function ($account) {
                return (float) $account->debit - (float) $account->credit;
            });
        $expenses = $expenses
                ->where('name', '!=', 'COGS')
                ->values();
        // dd($expenses);
        $totalExpense = $expenses->sum('amount');
        
        // $totalExpense = $totalExpense - $cogs;

        return view(
            'admin.reports.expense_report',
            compact(
                'expenses',
                'totalExpense',
                'startDate',
                'endDate',
                'cogs'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 7. Revenue Report
    |--------------------------------------------------------------------------
    */

    public function revenueReport(Request $request)
    {
        $startDate = $request->start_date;
        $endDate   = $request->end_date;

        $revenues = $this->journalQuery($startDate, $endDate)
            ->where('coa.account_type', 'Revenue')
            ->groupBy(
                'voucher_lines.account_id',
                'coa.code',
                'coa.name',
                'coa.account_type'
            )
            ->orderBy('coa.code')
            ->get()
            ->map(function ($account) {

                $account->amount =
                    $account->credit - $account->debit;

                return $account;
            });

        $totalRevenue = $revenues->sum('amount');

        return view(
            'admin.reports.financial.revenue_report',
            compact(
                'revenues',
                'totalRevenue',
                'startDate',
                'endDate'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 8. Accounts Receivable
    |--------------------------------------------------------------------------
    */

    public function accountsReceivable(Request $request)
    {
        $endDate = $request->end_date ?: now()->toDateString();

        $receivables = $this->journalQuery(null, $endDate)
            ->where('coa.account_type', 'Asset')
            ->where(function ($query) {

                $query->where('coa.name', 'like', '%Receivable%')
                      ->orWhere('coa.name', 'like', '%Customer%');

            })
            ->groupBy(
                'voucher_lines.account_id',
                'coa.code',
                'coa.name',
                'coa.account_type'
            )
            ->get()
            ->map(function ($account) {

                $account->balance =
                    $account->debit - $account->credit;

                return $account;
            });

        $totalReceivable = $receivables->sum('balance');

        return view(
            'admin.reports.financial.accounts_receivable',
            compact(
                'receivables',
                'totalReceivable',
                'endDate'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 9. Accounts Payable
    |--------------------------------------------------------------------------
    */

    public function accountsPayable(Request $request)
    {
        $endDate = $request->end_date ?: now()->toDateString();

        $payables = $this->journalQuery(null, $endDate)
            ->where('coa.account_type', 'Liability')
            ->where(function ($query) {

                $query->where('coa.name', 'like', '%Payable%')
                      ->orWhere('coa.name', 'like', '%Supplier%');

            })
            ->groupBy(
                'voucher_lines.account_id',
                'coa.code',
                'coa.name',
                'coa.account_type'
            )
            ->get()
            ->map(function ($account) {

                $account->balance =
                    $account->credit - $account->debit;

                return $account;
            });

        $totalPayable = $payables->sum('balance');

        return view(
            'admin.reports.financial.accounts_payable',
            compact(
                'payables',
                'totalPayable',
                'endDate'
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | 10. Cash & Bank Report
    |--------------------------------------------------------------------------
    */

    public function cashBankReport(Request $request)
    {
        $endDate = $request->end_date ?: now()->toDateString();

        $accounts = $this->journalQuery(null, $endDate)
            ->where('coa.account_type', 'Asset')
            ->where(function ($query) {

                $query->where('coa.name', 'like', '%Cash%')
                      ->orWhere('coa.name', 'like', '%Bank%');

            })
            ->groupBy(
                'voucher_lines.account_id',
                'coa.code',
                'coa.name',
                'coa.account_type'
            )
            ->get()
            ->map(function ($account) {

                $account->balance =
                    $account->debit - $account->credit;

                return $account;
            });

        $totalCashBank = $accounts->sum('balance');

        return view(
            'admin.reports.financial.cash_bank',
            compact(
                'accounts',
                'totalCashBank',
                'endDate'
            )
        );
    }   
    
    
}