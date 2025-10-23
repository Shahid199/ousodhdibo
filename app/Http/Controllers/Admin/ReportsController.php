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
use App\Models\ProductForm;
use App\Models\TransactionBalance;
use App\Models\Transaction;
use App\Models\TopList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use Carbon\Carbon;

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

    public function invoice_sales_download()
    {
        // $query = Invoice::with(['orders', 'orders.products', 'orders.products.product_stock'])->where('status', Invoice::STATUS_SELECT['Completed'])->orderByDesc('id');
        $query = DB::table('invoices as i')
            ->select("i.*", 'io.invoice_id', 'io.order_id', "o.shop_order_number", "o.profit", "o.amount", "o.order_date", "op.product_id","c.shop_name as shop_name","u.phone as shop_phone","u.id as shop_id","d.name as dname","d.phone as dphone","d.code as dcode")
            ->selectRaw('
            (i.total_amount-round(i.return_amount)) as sale_amount,round(i.return_amount) as return_amount,
            SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount,
            IF(op.current_price != 0,SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) - SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))),0) as profits
            ')
            ->join('invoice_order as io', 'i.id', '=', 'io.invoice_id')
            ->join('orders as o', 'io.order_id', '=', 'o.id')
            ->join('order_products as op', 'op.order_id', '=', 'o.id')
            ->join('customers as c', 'c.user_id', '=', 'i.shop_id')
            ->join('users as u', 'c.user_id', '=', 'u.id')
            ->join('delivery_men as d', 'd.id', '=', 'i.delivery_man_id')
            // ->where('i.status', Invoice::STATUS_SELECT['Completed'])
            // ->where('i.total_amount', '>', 0)
            ->whereNotIn('i.id', [477885, 477839, 477809, 477802, 477760, 477709, 477706, 477694, 477625, 477622, 477104, 476276])
            ->groupBy('i.id')
            ->orderByDesc('i.id');
        $totals = collect(['invoice_amount' => 0, 'sale_amount' => 0, 'return_amount' => 0,'short_amount' => 0, 'product_purchase_amount' => 0, 'profits' => 0, 'discount' => 0]);
        $filename = 'invoice_report' . '_' . date('Y-m-d');
        if ($this->rq->invoice_id) {
            $query->where('i.id', $this->rq->invoice_id);
            $filename = $filename . "_" . $this->rq->invoice_id;
        }
        if ($this->rq->start_date) {
            $query->where('i.date', '>=', $this->rq->start_date);
            $filename = $filename . "_" . $this->rq->start_date;
        }
        if ($this->rq->end_date) {
            $query->where('i.date', '<=', $this->rq->end_date);
            $filename = $filename . "_" . $this->rq->end_date;
        }
        if ($this->rq->shop_id) {
            $query->where('u.id', '=', $this->rq->shop_id);
        }
        if ($this->rq->del_id) {
            $query->where('i.delivery_man_id', '=', $this->rq->del_id);
        }
        $filename .= ".csv";
        $i = 0;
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

                $invoices->transform(function ($invoice) use ($totals, $file, &$i) {
                    $invoice->profit_percent = 0;
                    if ($invoice->total_amount > 0) {
                        $invoice->profit_percent = number_format(($invoice->profits * 100) / $invoice->total_amount, 2);
                    }
                    $invoice->discount_amount = number_format(round((($invoice->order_amount - $invoice->short_amount) / 100) * $invoice->discount), 2);
                    $invoice->sale_amount = $invoice->return_amount == 0 ? $invoice->total_amount : $invoice->sale_amount;
                    $totals['invoice_amount'] += $invoice->total_amount;
                    $totals['short_amount'] += $invoice->short_amount;
                    $totals['return_amount'] += $invoice->return_amount;
                    $totals['sale_amount'] += $invoice->sale_amount;
                    $totals['product_purchase_amount'] += $invoice->product_purchase_amount;
                    $totals['profits'] += $invoice->profits;
                    $columns = [
                        ++$i,
                        $invoice->created_at,
                        $invoice->shop_name."\n".$invoice->shop_phone,
                        $invoice->invoice_id,
                        $invoice->total_amount,
                        $invoice->discount . "(" . $invoice->discount_amount . "৳)",
                        $invoice->short_amount,
                        $invoice->return_amount,
                        $invoice->sale_amount,
                        $invoice->product_purchase_amount,
                        $invoice->profits,
                        // ($invoice->sale_amount-$invoice->product_purchase_amount) . "(" . number_format((($invoice->sale_amount-$invoice->product_purchase_amount)  * 100) / $invoice->sale_amount, 2) . "%)"
                    ];
                    fputcsv($file, $columns);
                });
            });
            $totals['sale_amount'] = round($totals['sale_amount']);
            $totals['return_amount'] = round($totals['return_amount']);

            fputcsv($file, [
                "", "",
                "Totals",
                "",
                round($totals['invoice_amount']),
                "", round($totals['short_amount']), round($totals['return_amount']),
                round($totals['sale_amount']),
                round($totals['product_purchase_amount']),
                round($totals['profits'])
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
        // $query = DB::table('order_products as op')
        //     ->selectRaw("
        //         op.product_id, DATE(op.created_at) as date, SUM(op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0))) sales_quantity,op.current_price,
        //         SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) total_sale_price,
        //         SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) as product_purchase_amount,
        //         IF(op.current_price != 0,SUM(op.sale_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))) - SUM(op.current_price * (op.quantity - (IFNULL(op.short,0) + IFNULL(op.return,0)))),0) as profit
        //     ")
        //     ->addSelect("p.*", "pg.name as pg_name", "pg.description as pg_desc", "mc.name as mc_name", "mc.description as mc_desc", "pf.name as pf_name", "pf.description as pf_desc")
        //     ->join('products as p', 'p.id', '=', 'op.product_id')
        //     ->join('product_generics as pg', 'pg.id', '=', 'p.product_generics_id')
        //     ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
        //     ->join('manufacturing_companies as mc', 'mc.id', '=', 'p.manufacturing_company_id')
        //     ->groupBy('op.product_id', 'date')
        //     //status 
        //     ->orderBy('date', 'desc');
            
        $query=OrderProduct::select(
                'order_products.created_at as sale_date',
                'order_products.product_id',
                DB::raw('CONCAT(product_forms.name, " ", products.commercial_name, "(", products.box_size, ")") as product_name'),
                'product_forms.name as form',
                'product_generics.name as generic',
                'manufacturing_companies.name as company',
                'order_products.sale_price as unit_sale_price',
                DB::raw('SUM(order_products.quantity - COALESCE(order_products.short, 0) - COALESCE(order_products.return, 0)) as total_sale_quantity'),
                DB::raw('(SUM(order_products.quantity - COALESCE(order_products.short, 0) - COALESCE(order_products.return, 0)) * order_products.sale_price) as sale_price'),
                'order_products.current_price as unit_purchase_price',
                DB::raw('(SUM(order_products.quantity - COALESCE(order_products.short, 0) - COALESCE(order_products.return, 0)) * order_products.current_price) as purchase_amount'),
                DB::raw('(SUM(order_products.quantity - COALESCE(order_products.short, 0) - COALESCE(order_products.return, 0)) * order_products.current_price - (SUM(order_products.quantity - COALESCE(order_products.short, 0) - COALESCE(order_products.return, 0)) * order_products.sale_price)) * (-1) as profit')
            )
            ->join('products', 'products.id', '=', 'order_products.product_id')
            ->join('manufacturing_companies', 'manufacturing_companies.id', '=', 'products.manufacturing_company_id')
            ->join('product_generics', 'product_generics.id', '=', 'products.product_generics_id')
            ->join('product_forms', 'product_forms.id', '=', 'products.product_forms_id')
            ->where('product_id', (int)$this->rq->product_id)
            ->groupBy('sale_date', 'product_id')
            ->orderByDesc('sale_date');
        if($this->rq->start_date||$this->rq->end_date){
            if ($this->rq->start_date) {
                $has_query = true;
                $query->where('order_products.created_at','>=',$this->rq->start_date);
            }
            if ($this->rq->end_date) {
                $has_query = true;
                $query->where('order_products.created_at','<=' ,Carbon::parse($this->rq->end_date)->addDay());
            }
        }
        $data=$query->get();
        // function generator($value)
        // {
        //     $data = ['sales_quantity' => 0, 'total_sale_price' => 0, 'profit' => 0];
        //     $data['sales_quantity'] = $value->sum('sales_quantity');
        //     $data['total_sale_price'] = $value->sum('total_sale_price');
        //     $data['profit'] = $value->sum('profit');
        //     yield $data;
        // }
        // if ($has_query) {
        //     $data = $query->get();
        //     foreach (generator($data) as $value) {
        //         $totals['sales_quantity'] = $value['sales_quantity'];
        //         $totals['sale_amount'] = $value['total_sale_price'];
        //         $totals['profit'] = $value['profit'];
        //     }
        // }
        foreach($data as $row){
            $totals['sales_quantity'] += $row->total_sale_quantity;
            $totals['sale_amount'] += $row->sale_price;
            $totals['profit'] += $row->profit;
            $totals['purchase_amount'] += $row->purchase_amount;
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
    public function trial_balance()
    {
        $transaction_head = TransactionHead::query()->get();
        $data = collect();
        $data1 = collect();
        $totals = collect([
            'total_paid' => 0,
            'total_received' => 0
        ]);
        $query = DB::table('transactions')
            ->selectRaw('id,transaction_head,reference_of,referenced_to,
        transaction_type,payable_amount,SUM(received_amount) as received_amount,due_amount,transaction_parent,user_type,is_complete,transaction_note,created_by,
        DATE(created_at) as date')
            ->groupBy('transaction_head', 'date')
            ->orderByDesc('id');

        $has_query = false;
        if ($this->rq->start_date) {
            $has_query = true;
            $query->where('created_at', '>=', $this->rq->start_date . " 00:00:00");
        }
        if ($this->rq->end_date) {
            $has_query = true;
            $query->where('created_at', '<=', $this->rq->end_date . " 23:59:59");
        }
        if ($this->rq->transaction_head_id) {
            $has_query = true;
            $query->where('transaction_head', '=', $this->rq->transaction_head_id);
        }
        
        if($has_query){
            $data = $query->get();
            $totals['total_paid'] = number_format($data->where('transaction_type', 2)->sum('received_amount'), 2, '.', ',');
            $totals['total_received'] = number_format($data->where('transaction_type', 1)->sum('received_amount'), 2, '.', ',');
            $query = $this->rq->query();
            
            
        }
        else{
            $data = $query->paginate(50);
            // dd($data->items());
            $totals['total_paid'] = number_format($data->where('transaction_type', 2)->sum('received_amount'), 2, '.', ',');
            $totals['total_received'] = number_format($data->where('transaction_type', 1)->sum('received_amount'), 2, '.', ',');
            $query = $this->rq->query();
        }
            $page = 1;
            if ($this->rq->query('page') && $this->rq->query('page') > 1) {
                $page = 1 + ($this->rq->query('page') - 1) * 50;
            }
        
        return view("{$this->viewName}.trial_balance", compact('data', 'totals', 'page', 'query', 'has_query','transaction_head'));
    }
    public function trial_balance_download()
    {

        $totals = collect([
            'total_paid' => 0,
            'total_received' => 0
        ]);
        $query = DB::table('transactions')
            ->selectRaw('id,transaction_head,reference_of,referenced_to,
        transaction_type,payable_amount,SUM(received_amount) as received_amount,due_amount,transaction_parent,user_type,is_complete,transaction_note,created_by,
        DATE(created_at) as date')
            ->groupBy('transaction_head', 'date')
            ->orderByDesc('id');
        
        if ($this->rq->start_date) {
            $query->where('created_at', '>=', $this->rq->start_date . " 00:00:00");
            //$filename = $filename . "_" . $this->rq->start_date;
        }
        if ($this->rq->end_date) {
            $query->where('created_at', '<=', $this->rq->end_date . " 23:59:59");
            //$filename = $filename . "_" . $this->rq->end_date;
        }
        if ($this->rq->transaction_head_id) {
            $query->where('transaction_head', '=', $this->rq->transaction_head_id);
        }
        $filename = 'trial_balance_' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i, &$totals) {
            $columns = [
                "SL.",
                "Date",
                "Transacetion head",
                "Paid (৳)",
                "Received (৳)"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($trial_balances) use ($file, &$i, &$totals) {
                $totals['total_paid'] += $trial_balances->where('transaction_type', 2)->sum('received_amount');
                $totals['total_received'] += $trial_balances->where('transaction_type', 1)->sum('received_amount');
                foreach ($trial_balances as $trial_balance) {
                    $columns = [
                        ++$i,
                        $trial_balance->date,
                        $trial_balance->reference_of,
                        $trial_balance->transaction_type == 2 ? $trial_balance->received_amount : 0,
                        $trial_balance->transaction_type == 1 ? $trial_balance->received_amount : 0
                    ];
                    fputcsv($file, $columns);
                }
            });

            fputcsv($file, [
                "", "", "Totals",
                "Paid: " . number_format($totals['total_paid'], 2),
                "Received: " . number_format($totals['total_received'], 2)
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
                if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date){
                    if ($this->rq->delivery_man_id) {
                        $query->where('d.id', $this->rq->delivery_man_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('t.date','>=', $this->rq->start_date);
                    }
                    if ($this->rq->end_date) {
                        $query->where('t.date','<=', $this->rq->end_date);
                    }
                    $data=$query->get();
                    $has_query = true;
                }
                else  
                {
                    $query->where('t.date','=', now()->format('Y-m-d'));
                    $data = $query->get();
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
        $delivery_men_summary = [];
        foreach ($data as $row) {
            $delivery_man_id = $row->delivery_man_id;
        
            if (!isset($delivery_men_summary[$delivery_man_id])) {
                // Initialize summary for this delivery man
                $delivery_men_summary[$delivery_man_id] = [
                    'delivery_man_id' => $row->delivery_man_id,
                    'delivery_man_name' => $row->delivery_man_name,
                    'delivery_man_code' => $row->delivery_man_code,
                    'delivery_man_phone' => $row->delivery_man_phone,
                    'date' => $row->toplist_date,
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
                    'profit' => 0.00,
                ];
            }
        
            // Add this row's data to the corresponding delivery man's summary
            $delivery_men_summary[$delivery_man_id]['total_invoices'] += $row->total_invoices;
            $delivery_men_summary[$delivery_man_id]['full_short_invoices_no'] += $row->full_short_invoices_no;
            $delivery_men_summary[$delivery_man_id]['full_return_invoices_no'] += $row->full_return_invoices_no;
            $delivery_men_summary[$delivery_man_id]['full_short_invoices_amount'] += $row->full_short_invoices_amount;
            $delivery_men_summary[$delivery_man_id]['full_return_invoices_amount'] += $row->full_return_invoices_amount;
            $delivery_men_summary[$delivery_man_id]['total_order'] += $row->total_order;
            $delivery_men_summary[$delivery_man_id]['total_short'] += $row->total_short;
            $delivery_men_summary[$delivery_man_id]['total_return'] += $row->total_return;
            $delivery_men_summary[$delivery_man_id]['total_discount'] += $row->total_discount;
            $delivery_men_summary[$delivery_man_id]['delivered_amount'] += $row->delivered_amount;
            $delivery_men_summary[$delivery_man_id]['total_purchase'] += $row->total_purchase;
            $delivery_men_summary[$delivery_man_id]['subtotal'] += $row->subtotal;
            $delivery_men_summary[$delivery_man_id]['profit'] = $delivery_men_summary[$delivery_man_id]['delivered_amount'] - $delivery_men_summary[$delivery_man_id]['total_purchase'];
        }
        
        // Reindex the array to make it easier to work with in views
        $delivery_men_summary = array_values($delivery_men_summary);
        
        // Overall totals calculation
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
    //   dd($data);
         $query = $this->rq->query();
         return view("{$this->viewName}.deliveryman_profit_summary", compact('data', 'delivery_men','query','totals'));
    }
    
    
    
    public function deliveryman_profit_summary_download()
    {
         // dd(now()->format('Y-m-d'));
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
                if($this->rq->delivery_man_id||$this->rq->start_date||$this->rq->end_date){
                    if ($this->rq->delivery_man_id) {
                        $query->where('d.id', $this->rq->delivery_man_id);
                    }
                    if ($this->rq->start_date) {
                        $query->where('t.date','>=', $this->rq->start_date);
                    }
                    if ($this->rq->end_date) {
                        $query->where('t.date','<=', $this->rq->end_date);
                    }
                    $data=$query->get();
                    $has_query = true;
                }
                else  
                {
                    $query->where('t.date','=', now()->format('Y-m-d'));
                    $data = $query->get();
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
        $delivery_men_summary = [];
        foreach ($data as $row) {
            $delivery_man_id = $row->delivery_man_id;
        
            if (!isset($delivery_men_summary[$delivery_man_id])) {
                // Initialize summary for this delivery man
                $delivery_men_summary[$delivery_man_id] = [
                    'delivery_man_id' => $row->delivery_man_id,
                    'delivery_man_name' => $row->delivery_man_name,
                    'delivery_man_code' => $row->delivery_man_code,
                    'delivery_man_phone' => $row->delivery_man_phone,
                    'date' => $row->toplist_date,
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
                    'profit' => 0.00,
                ];
            }
        
            // Add this row's data to the corresponding delivery man's summary
            $delivery_men_summary[$delivery_man_id]['total_invoices'] += $row->total_invoices;
            $delivery_men_summary[$delivery_man_id]['full_short_invoices_no'] += $row->full_short_invoices_no;
            $delivery_men_summary[$delivery_man_id]['full_return_invoices_no'] += $row->full_return_invoices_no;
            $delivery_men_summary[$delivery_man_id]['full_short_invoices_amount'] += $row->full_short_invoices_amount;
            $delivery_men_summary[$delivery_man_id]['full_return_invoices_amount'] += $row->full_return_invoices_amount;
            $delivery_men_summary[$delivery_man_id]['total_order'] += $row->total_order;
            $delivery_men_summary[$delivery_man_id]['total_short'] += $row->total_short;
            $delivery_men_summary[$delivery_man_id]['total_return'] += $row->total_return;
            $delivery_men_summary[$delivery_man_id]['total_discount'] += $row->total_discount;
            $delivery_men_summary[$delivery_man_id]['delivered_amount'] += $row->delivered_amount;
            $delivery_men_summary[$delivery_man_id]['total_purchase'] += $row->total_purchase;
            $delivery_men_summary[$delivery_man_id]['subtotal'] += $row->subtotal;
            $delivery_men_summary[$delivery_man_id]['profit'] = $delivery_men_summary[$delivery_man_id]['delivered_amount'] - $delivery_men_summary[$delivery_man_id]['total_purchase'];
        }
        
        // Reindex the array to make it easier to work with in views
        $delivery_men_summary = array_values($delivery_men_summary);
        
        // Overall totals calculation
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
        
        $filename = 'deliveryMan_profit_summary_report' . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use (&$query, &$i, $totals, $data) {
            $columns = [
                "SL.",
                "Delivery Man Code",
                "Delivery Man Name",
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
                        $b['delivery_man_id'],
                        $b['delivery_man_name'],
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
                // "Totals","",
                // "",
                // "Total Invoies: " . $totals['total_invoices'],
                // "Full Short No: " . $totals['full_short_invoices_no'],
                // "Total Full Short Amount: " .number_format($totals['full_short_invoices_amount'],2),
                // "Full Return No: " . $totals['full_return_invoices_no'],
                // "Total Full Return Amount: " . number_format($totals['full_return_invoices_amount'],2),
                // "Total Order Amount: " . number_format($totals['total_order'],2),
                // "Total Short Amount: " . number_format($totals['total_short'],2),
                // "Total Return Amount: " . number_format($totals['total_return'],2),
                // "Total Discount Amount: " . number_format($totals['total_discount'],2),
                // "Total Delivered Amount: " . number_format($totals['delivered_amount'],2),
                // "Total Purchase Amount: " . number_format($totals['total_purchase'],2),
                // "Total Profit After Discount: " . number_format(($totals['total_profit'] + $totals['total_discount']),2),
                // "Total Profit Before Discount: " . number_format($totals['total_profit'],2),
                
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
                    ->havingRaw('MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL 1 MONTH)')
                    ->orderByDesc(DB::raw('MAX(o.order_date)'));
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
                    ->havingRaw('MAX(o.order_date) < DATE_SUB(CURDATE(), INTERVAL 1 MONTH)')
                    ->orderByDesc(DB::raw('MAX(o.order_date)'));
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
                            ->select('pr.purchase_id', 'pr.product_id', 'pr.purchase_price', 'pr.created_at', 'p.sale_price', DB::raw("CONCAT(pf.name,' ',p.commercial_name,' (',p.box_size,'PCS) - ',mf.name) as product_info"), 'p.status')
                            ->join(DB::raw('(SELECT product_id, MAX(created_at) AS latest_purchase_date FROM purchase_product GROUP BY product_id) AS latest_purchase_dates'), function($join) {
                                $join->on('p.id', '=', 'latest_purchase_dates.product_id');
                            })
                            ->join('purchase_product AS pr', function($join) {
                                $join->on('pr.product_id', '=', 'p.id')
                                     ->on('pr.created_at', '=', 'latest_purchase_dates.latest_purchase_date');
                            })
                            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
                            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                            ->where('p.status', '=', 'Active')
                            ->where('pr.product_id', '=', $this->rq->product_id)
                            ->get();
            
        }
        else{
                    $data=DB::table('products AS p')
                            ->select('pr.purchase_id', 'pr.product_id', 'pr.purchase_price', 'pr.created_at', 'p.sale_price', DB::raw("CONCAT(pf.name,' ',p.commercial_name,' (',p.box_size,'PCS) - ',mf.name) as product_info"), 'p.status')
                            ->join(DB::raw('(SELECT product_id, MAX(created_at) AS latest_purchase_date FROM purchase_product GROUP BY product_id) AS latest_purchase_dates'), function($join) {
                                $join->on('p.id', '=', 'latest_purchase_dates.product_id');
                            })
                            ->join('purchase_product AS pr', function($join) {
                                $join->on('pr.product_id', '=', 'p.id')
                                     ->on('pr.created_at', '=', 'latest_purchase_dates.latest_purchase_date');
                            })
                            ->join('manufacturing_companies as mf', 'mf.id', '=', 'p.manufacturing_company_id')
                            ->join('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                            ->where('p.status', '=', 'Active')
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
                                                        AND pr.created_at = latest_purchase_dates.latest_purchase_date AND p.status="Active" ;'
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
                ->get();
            $has_query = true;
        }else{
            $data = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
                ->mergeBindings($unionQuery)
                ->orderBy('sub.date', 'desc')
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
                ->get();
            $has_query = true;
        }else{
            $data = DB::table(DB::raw("({$unionQuery->toSql()}) as sub"))
                ->mergeBindings($unionQuery)
                ->orderBy('sub.date', 'desc')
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
    public function prediction(){
        // $predict_day = (int)date('m', strtotime("next Week"));
        $predict_day = ((int)Carbon::now()->weekOfYear + 1) % 4 + 1;
        //  dd($predict_day);
        $prediction_time = 7;
        $data = collect();
        $products = collect();
        $has_query = false;
        $selectedProduct=null;
        $products = Product::where('status','Active')->get();
        $selectedProduct = $products->where('id', $this->rq->product_id)->first();
        $final_array = [];
        function linearRegression($x, $y) {
            $n = count($x);
            $x_sum = array_sum($x);
            $y_sum = array_sum($y);
            $xx_sum = 0;
            $xy_sum = 0;
        
            for($i = 0; $i < $n; $i++) {
                $xx_sum += $x[$i] * $x[$i];
                $xy_sum += $x[$i] * $y[$i];
            }
            if(($n * $xx_sum - $x_sum * $x_sum) == 0 || $n == 0)return [0, 0];
            $slope = ($n * $xy_sum - $x_sum * $y_sum) / ($n * $xx_sum - $x_sum * $x_sum);
            $intercept = ($y_sum - $slope * $x_sum) / $n;
        
            return [$slope, $intercept];
        }
        function predict($x, $slope, $intercept) {
            return $slope * $x + $intercept;
        }
        foreach($products as $sp){
          $query = collect();
            $query = DB::table('order_products')
                    ->selectRaw('DATE_FORMAT(created_at, "%Y-%m-%w") as month, SUM(quantity) as quantity,YEAR(created_at) AS year,WEEK(created_at) AS week')
                    ->where('product_id',(int)$sp->id)
                    ->where('created_at','>=',Carbon::parse('2023-06-01'))
                    ->groupBy('year', 'week')
                    ->orderBy('year')
                    ->orderBy('week')
                    ->get();
            $query = $query->toArray();
            //dd($query);
            $dates = [];
            $quantities = [];
            $tot = 0;
            $avg;
            $count = 0;
            $total = 0;
            $total_avg;
            foreach ($query as $result) {
                // $dap = explode("-", strval($result->month));
                // $dates[] = (int)$dap[1];
                $dates[] = (int)$result->week % 4 + 1;
                $quantities[] = $result->quantity;
                $total += $result->quantity; 
                if(((int)$result->week % 4 + 1) == $predict_day){
                    $tot += (int)$result->quantity;
                    $count++;
                }
            }
            //dd($dates);
            if($count == 0 || count( $quantities) == 0)continue;
            $avg = $tot / $count;
            $total_avg = $total / count( $quantities);
            $predicted_data = $avg / $total_avg;
            $chance = $count / count( $quantities);
            $normalized_dates = $dates;
            list($slope, $intercept) = linearRegression($normalized_dates, $quantities);
            $future_predictions = [];
            $future_days = 1;
            $current_max_day = max($normalized_dates);
            //dd();
            
            for ($i = 1; $i <= $future_days; $i++) {
                $future_day = 1;
                $predicted_quantity = predict($future_day, $slope, $intercept);
                $final_array[] = [
                    'prediction_chance' => round($chance)."%",
                    'product_id' => $sp->id,
                    'name' => $sp->commercial_name,
                    'predicted_quantity' => floor(($predicted_quantity * $predicted_data)*4)
                 ];
            }
        }
        // dd($final_array);
        $data = $final_array;
        $page = 1;
        return view(
            "{$this->viewName}.prediction",
            compact('data', 'has_query',  'products', 'query', 'page','selectedProduct')
        );
}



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

}