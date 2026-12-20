<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DeliveryMan;
use App\Models\Invoice;
use App\Models\ManufacturingCompany;
use App\Models\Order;
use App\Models\Requisition;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\PurchaseProduct;
use App\Models\Purchase;
use App\Models\PurchaseReturnProduct;
use App\Models\PurchaseReturn;
use App\Models\ProductForm;
use App\Models\Supplier;
use App\Models\User;
use App\Models\ProductGeneric;
use App\Models\Stock;
use App\Models\Zone;
use App\Models\Area;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;


class AjaxController extends Controller
{
    public function products(Request $request)
    {
        if(isset($request['q'])){
            $product = Product::with(['manufacturing_company', 'product_forms', 'product_generics','stock','real_stock'])->where('commercial_name','like','%'.$request['q'].'%')->get();
        }else{
            $product = Product::with(['manufacturing_company', 'product_forms', 'product_generics','stock','real_stock'])->get();
        }
        return $product->map(function($item) {
            $stock = "";
            $real_stock = "";
            $mrp = "";
            $unit_price = $item->real_stock->unite_price;
            if($item->stock){
                $stock = '<span class="blue"> Stock : '.$item->stock->quantity .'</span>';
            }
            if($item->real_stock){
                $real_stock = '<span class="red">Real Stock : '.$item->real_stock->quantity .'</span>';
            }
            // if($item->mrp){
            //     $mrp = '<span class="green">MRP : '.$item->mrp .'</span>';
            // }
            if($item->status == "Inactive"){
                $name = "<b>".$item->product_forms->name.' '.$item->commercial_name.' ('.$item->box_size.'
             '.$item->unit_type.')</b><br>'.'<b><div style="color: red;allign:left;">'.$item->status.'</div></b><br>'.'<b>MRP: '.$item->mrp.'</b><br>';
            }
            else 
            {
                $name = "<b>".$item->product_forms->name.' '.$item->commercial_name.' ('.$item->box_size.'
                '.$item->unit_type.')</b><br>'.'<b><div style="color: green;allign:left;">'.$item->status.'</div></b><br>'.'<b>MRP: '.$item->mrp.'</b><br>';
            }

            if($item->product_generics){
                $name =  $name . $item->product_generics->name.'<br>';
            }
            if($item->manufacturing_company){
                $name =  $name . $item->manufacturing_company->name.'<br>';
            }
            return [
                "id" => $item->id,
                "text" => $name . $stock. $real_stock. $mrp,
                "text_name" => $name,
                "image" => $item->getFirstMediaUrl('photo'),
                "mrp" => $item->mrp,
                "commercial_name" => $item->commercial_name,
                "sale_price" => $item->sale_price,
                "discount" => $item->discount,
                "strength" => $item->strength,
                "box_size" => $item->box_size,
                "unit_type" => $item->unit_type,
                "product_limits" => $item->product_limits,
                "manufacturing_company" =>$item->manufacturing_company ? $item->manufacturing_company->name : '',
                "product_forms" =>$item->product_forms ? $item->product_forms->name : '',
                "product_generics" =>$item->product_generics ? $item->product_generics->name : '',
                "stock" => $item->stock,
                "real_stock" => $item->real_stock,
                "unit_price" => $unit_price,
                "sale_price" => $item->sale_price
            ];
        });
    }
    
    
    public function search_products(Request $request)
    {
        if(isset($request['q'])){
            $product = Product::with(['product_forms', 'product_generics'])->where('commercial_name','like','%'.$request['q'].'%')->get();
        }else{
            $product = Product::with(['product_forms', 'product_generics'])->paginate(7000);
        }
        return $product->map(function($item) {
            $name =  "<b>".$item->product_forms->name.' '.$item->commercial_name.' ('.$item->box_size.'
                 '.$item->unit_type.')</b><br>' ;
            if($item->product_generics){
                $name =  $name . $item->product_generics->name.'<br>';
            }
            if($item->manufacturing_company){
                $name =  $name . $item->manufacturing_company->name.'<br>';
            }
            return [
                "id" => $item->id,
                "text" => $name,
                "mrp" => $item->mrp,
                "commercial_name" => $item->commercial_name,
                "sale_price" => $item->sale_price,
                "discount" => $item->discount,
                "strength" => $item->strength,
                "box_size" => $item->box_size,
                "unit_type" => $item->unit_type

            ];
        });
    }


    public function manufacturingCompany(Request $request)
    {
        if(isset($request['q'])){
            $manufacturingCompany = ManufacturingCompany::where('name','like','%'.$request['q'].'%')->get();
        }else{
            $manufacturingCompany = ManufacturingCompany::get();
        }
        return $manufacturingCompany->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name,
            ];
        });
    }
    
    public function salesData(Request $request)
    {
         $query =  DB::table('invoices as i')
                    ->select(['i.date',
                        DB::raw('i.order_amount as order_amount'),
                        DB::raw('i.delivered_amount_after_round as sales_amount'),
                        DB::raw('i.short_amount as total_short')
                    ]);
                    // ->whereIn('i.status', ['Completed']);
        $data = collect();
        $dailyData = [];
        $n=0;
        if($request->tokens == 1){
            $n += 1;
            $lastCompletedDate = DB::table('invoices')
                    ->selectRaw('DATE(date) as completed_date')
                    // ->where('status', 'Completed')
                    ->groupBy(DB::raw('DATE(date)'))
                    ->orderByDesc('completed_date')
                    ->limit(5)
                    ->pluck('completed_date');
            $request->start_date = $lastCompletedDate[4];
            $request->end_date = $lastCompletedDate[0];
            
        }
        $query->whereBetween('i.date', [$request->start_date, $request->end_date]);
        $data = $query->get();
        foreach($data as $row){
            $date = $row->date;
            if (!isset($dailyData[$date])) {
                $dailyData[$date] = [
                    'sale_amount' => 0.00,
                    'order_amount' => 0.00,
                    'short_amount' => 0.00,
                ];
            }
            $dailyData[$date]['sale_amount'] += $row->sales_amount;
            $dailyData[$date]['order_amount'] += $row->order_amount;
            $dailyData[$date]['short_amount'] += $row->total_short;
        }
        $jsonData = collect($dailyData)->map(function ($sale_amount, $date) {
            return [
                'date' => $date,
                'sales_amount' => $sale_amount['sale_amount'],
                'order_amount' => round($sale_amount['order_amount'],2),
                'short_amount' => round($sale_amount['short_amount'],2),
            ];
        })->values();
        return $jsonData;
    }
    public function getOrderData(Request $request){
        if($request->tokens == 1){
            $currentTime = Carbon::now()->format('H:i:s');
            $compareTime = '07:01:00';
            if ($currentTime > $compareTime) {
                $from = Carbon::now()->format('Y-m-d') . ' 07:01:00';
                $to = Carbon::now()->addDay()->format('Y-m-d') . ' 07:00:59';
            }
            else{
                $from = Carbon::now()->subDay()->format('Y-m-d') . ' 07:01:00';
                $to = Carbon::now()->format('Y-m-d') . ' 07:00:59';
            }
                $orderValue = Order::whereBetween('created_at', [$from, $to])->whereIn('status', ['Accepted', 'Pending'])->sum('amount');
                $orderIds = Order::whereBetween('created_at', [$from, $to])->whereIn('status', ['Accepted', 'Pending'])->pluck('id');
                $orders = DB::select("SELECT 
                        	SUM(ordered_quantity * sale_price) AS order_amount,
                            SUM(stock_quantity * current_price) AS stock_amount,
                            SUM(requisition_quantity * current_price) AS req_amount,
                            SUM(ordered_quantity * sale_price)-(SUM(stock_quantity * current_price)+SUM(requisition_quantity * current_price)) as profit
                        FROM (
                            SELECT 
                                sub.product_id,
                                sub.total_ordered_quantity as ordered_quantity,
                            	sub.sale_price,
                                sub.current_price,
                                sub.real_stock,
                                CASE 
                                    WHEN sub.total_ordered_quantity > sub.real_stock THEN sub.total_ordered_quantity - sub.real_stock
                                    ELSE 0
                                END AS requisition_quantity,
                                CASE 
                                    WHEN sub.total_ordered_quantity <= sub.real_stock THEN sub.total_ordered_quantity
                                    ELSE sub.real_stock
                                END AS stock_quantity
                            FROM (
                                SELECT 
                                    op.product_id,
                                    SUM(op.quantity) AS total_ordered_quantity,
                                	op.sale_price,
                                    op.current_price,
                                    rs.quantity AS real_stock
                                FROM order_products AS op
                                JOIN real_stocks AS rs ON rs.product_id = op.product_id
                                WHERE op.order_id IN (
                                    SELECT id 
                                    FROM orders 
                                    WHERE created_at >= ?
                                      AND created_at <= ?
                                      AND status IN ('Accepted', 'Pending')
                                )
                                GROUP BY op.product_id, op.current_price, rs.quantity
                            ) AS sub
                        ) AS final_sub",[$from,$to]);
            return response()->json([
                            'orderValue' => $orderValue,
                            'stockValue' => $orderValue - $orders[0]->req_amount,
                            'requistionValue' => $orders[0]->req_amount,
                            'profit' => $orders[0]->profit,
                        ]);
        }
        else {
            $to = $request->end_date . " 07:00:59";
            $requisition = Requisition::where('date','=',$request->end_date)->first();
            if(!$requisition){
                return response()->json([
                        'orderValue' => "N/A",
                        'stockValue' => "N/A",
                        'requistionValue' => "N/A",
                        'profit' => "N/A",
                    ]);
            }
            $orderValue = Order::whereIn('id', json_decode($requisition->order_ids))
                                    ->whereIn('status', ['Accepted', 'Pending'])
                                    ->sum('amount');
            $saveRequisition = DB::table('save_requisitions')
                                ->where('requisitions_id','=',$requisition->id)
                                ->get();
            $totalReqValue = 0.00;
            $totalStockValue = 0.00;
            $totalPurchase = 0.00;
            $test = collect($saveRequisition);
            foreach ($test as $item) {
                $totalPurchase += (int)$item->order_stock * $item->purchase_price;
                if($item->requisition > 0)
                    $totalReqValue += (int)$item->requisition * $item->purchase_price;
            }
            $totalStockValue = $totalPurchase - $totalReqValue;
            return response()->json([
                            'orderValue' => round($orderValue,2),
                            'stockValue' => round(round($orderValue,2) - round($totalReqValue,2),2),
                            'requistionValue' => round($totalReqValue,2),
                            'profit' => round(($orderValue - $totalPurchase),2),
                        ]);
        }
    }
    public function productForms(Request $request)
    {
        if(isset($request['q'])){
            $productForms = ProductForm::where('name','like','%'.$request['q'].'%')->get();
        }else{
            $productForms = ProductForm::get();
        }
        return $productForms->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name,
            ];
        });
    }

    public function productGenerics(Request $request)
    {
        if(isset($request['q'])){
            $ProductGeneric = ProductGeneric::where('name','like','%'.$request['q'].'%')->get();
        }else{
            $ProductGeneric = ProductGeneric::get();
        }
        return $ProductGeneric->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name,
            ];
        });
    }

    public function shop(Request $request)
    {
        if(isset($request['q'])){
            if(is_numeric($request['q'])){
                $shop = Customer::with('user')->whereHas('user', function (Builder $query) use($request) {
                    $query->where('phone','like', '%'.$request['q'].'%');
                })->get();
            }
            else{
                $shop = Customer::with('user')
                    ->where('shop_name','like','%'.$request['q'].'%')->get();
            }
        }else{
            $shop = Customer::with('user')->get();
        }
        return $shop->map(function($item) {
            return [
                "id" => $item->user->id,
                "text" => $item->shop_name.' ('.$item->user->phone.')',
            ];
        });
    }

    public function orderStatus()
    {
        $status = Order::STATUS_SELECT;
        $list = [];
        foreach ($status as $item){
            // if ($item == 'Pending' ||$item == 'Accepted' ||$item == 'Rejected'){
                $list[] = [
                    "id" => $item,
                    "text" => $item,
                ];
            // }

        }
         return $list;
    }
    public function invoiceStatus()
    {
        $status = Invoice::STATUS_SELECT;
        $list = [];
        foreach ($status as $item){
            $list[] = [
                "id" => $item,
                "text" => $item,
            ];
        }
        return $list;
    }

    public function productStatus()
    {
        $status = Product::STATUS_SELECT;
        $list = [];
        foreach ($status as $item){
            $list[] = [
                "id" => $item,
                "text" => $item,
            ];
        }
        return $list;
    }

    public function supplierStatus()
    {
        $status = Supplier::STATUS_SELECT;
        $list = [];
        foreach ($status as $item){
            $list[] = [
                "id" => $item,
                "text" => $item,
            ];
        }
        return $list;
    }

    public function contact_person(Request $request)
    {
        if(isset($request['q'])){
            $user = User::query()->where('name','like', '%'.$request['q'].'%')->get();

        }else{
            $user = User::query()->get();
        }
        return $user->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name
            ];
        });
    }
    public function employee(Request $request)
    {
        if(isset($request['q'])){
            // $user = User::query()->where('name','like', '%'.$request['q'].'%')->get();
            $user = User::where('email','!=',null)->where('name','like', '%'.$request['q'].'%')->get();

        }else{
            // $user = User::query()->get();
            $user = User::where('email','!=',null)->get();
            
        }
        return $user->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name
            ];
        });
    }
    public function zone(Request $request)
    {
        if(isset($request['q'])){
            $zone = Zone::query()->where('zone_name','like', '%'.$request['q'].'%')->get();

        }else{
            $zone = Zone::query()->get();
        }
        return $zone->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->zone_name
            ];
        });
    }
    
    public function area(Request $request)
    {
        if(isset($request['q'])){
            $area = Area::query()->where('area_name','like', '%'.$request['q'].'%')->get();

        }else{
            $area = Area::query()->get();
        }
        return $area->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->area_name
            ];
        });
    }

    public function customer_status()
    {
        $status = Customer::STATUS_SELECT;
        $list = [];
        foreach ($status as $item){
            $list[] = [
                "id" => $item,
                "text" => $item,
            ];
        }
        return $list;
    }

    public function delivery(Request $request)
    {
        if(isset($request['q'])){
            $delivery = DeliveryMan::query()->where('name','like', '%'.$request['q'].'%')->get();

        }else{
            $delivery = DeliveryMan::query()->get();
        }
        return $delivery->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name
            ];
        });
    }
    
    public function activedelivery(Request $request)
    {
            $delivery = DeliveryMan::query()->where(status,'Active' )->get();
            
        
        return $delivery->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name
            ];
        });
    }


    public function supplier(Request $request)
    {
        if(isset($request['q'])){
            $supplier = Supplier::query()->where('name','like', '%'.$request['q'].'%')->get();

        }else{
            $supplier = Supplier::query()->get();
        }
        return $supplier->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->name
            ];
        });
    }


    /**
     * Render unit_price modal on stock page
     */
    public function render_modal(Request $request){
        $stock = Stock::find($request->query('id'));
        return view('partials.form_modal',['data'=>$stock,'action'=>route('admin.stockUnitPrice.edit',$stock->id)])->render();
    }
    public function purchase_product(Request $request){
        $purchase_id = $request->purchase_id;
        
        $product = PurchaseProduct::with(['product','product.manufacturing_company','product.product_forms'])->where('purchase_id','=',$purchase_id)->get();
        foreach ($product as $p) {
            $p->rq = 0;
        }
        $purchase_ret_prod = collect();
        $purchase_return_ids = PurchaseReturn::where('purchase_id','=',$purchase_id)->pluck('id')->toArray();
        if(!empty($purchase_return_ids)){
            $purchase_ret_prod = PurchaseReturnProduct::whereIn('purchase_return_id',$purchase_return_ids)->get();
        }
        if($purchase_ret_prod){
            $purchase_ret_prod = $purchase_ret_prod->groupBy('product_id')->map(function ($items) {
                return $items->sum('return_qty');
            });
        }
        return $product->map(function ($item) use ($purchase_ret_prod) {
            $rq = $purchase_ret_prod[$item->product_id] ?? 0;
            // $matched = $purchase_ret_prod->firstWhere('product_id', $item->product_id);
            // if ($matched) {
            //     $rq = $matched->return_qty;
            // }
            return [
                "purchase_id" => $item->purchase_id,
                "product_id" => $item->product_id,
                "product_name" => $item->product->commercial_name,
                "purchase_qty" => $item->quantity,
                "purchase_amount" => $item->purchase_price,
                "total_purchase_amount" => number_format($item->quantity * $item->purchase_price, 2),
                "product_mrp" => $item->product->mrp,
                "product_discount" => $item->product->discount,
                "product_sale_price" => $item->product->sale_price,
                "product_form" => $item->product->product_forms->name,
                "product_company" => $item->product->manufacturing_company->name,
                "return_qty" => $rq,
            ];
        });
    }
    public function purchase_id(Request $request)
    {
        if(isset($request['q'])){
            $purchase = Purchase::where('id','like', '%'.$request['q'].'%')->get();

        }else{
            $purchase = Purchase::query()->get();
        }
        
        return $purchase->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->id,
            ];
        });
    }
    
    public function sales_return_id(Request $request)
    {
        $query = Invoice::where('status', 'On The Way'); // status filter always applied

        if ($request->filled('q')) {   // checks if q exists AND not empty
            $query->where('id', 'like', '%' . $request->q . '%');
        }
    
        return $query->get()->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->id,
            ];
        });
    }
    
    public function short_invoice_id(Request $request)
    {
        $query = Invoice::where('status', 'Pending'); // status filter always applied

        if ($request->filled('q')) {   // checks if q exists AND not empty
            $query->where('id', 'like', '%' . $request->q . '%');
        }
    
        return $query->get()->map(function($item) {
            return [
                "id" => $item->id,
                "text" => $item->id,
            ];
        });
    }
    
    public function invoice_product(Request $request){
        $invoice_id = $request->invoice_id;
        
        $product = DB::table('invoice_products')
                ->join('products', 'products.id', '=', 'invoice_products.product_id')
                ->leftJoin('product_forms', 'product_forms.id', '=', 'products.product_forms_id')
                ->leftJoin('manufacturing_companies', 'manufacturing_companies.id', '=', 'products.manufacturing_company_id')
                ->where('invoice_products.invoice_id', $invoice_id)
                ->select(
                    'invoice_products.*',
                    'products.commercial_name',
                    'products.box_size',
                    'products.unit_type',
                    'products.mrp',
                    'invoice_products.discount',
                    // 'products.discount',
                    'invoice_products.sale_price',
                    // 'products.sale_price',
                    'product_forms.name as form_name',
                    'manufacturing_companies.name as company_name'
                )
                ->get();
        foreach ($product as $p) {
            $p->rq = 0;
        }
        $invoice_ret_prod = collect();
        $invoice_return_ids = DB::table('invoice_return')->where('invoice_id','=',$invoice_id)->pluck('id')->toArray();
        if(!empty($invoice_return_ids)){
            $invoice_ret_prod = DB::table('invoice_return_product')->whereIn('invoice_return_id',$invoice_return_ids)->get();
        }
        if($invoice_ret_prod){
            $invoice_ret_prod = $invoice_ret_prod->groupBy('product_id')->map(function ($items) {
                return $items->sum('return_qty');
            });
        }
        return $product->map(function ($item) use ($invoice_ret_prod) {
            $rq = $invoice_ret_prod[$item->product_id] ?? 0;
            return [
                "invoice_id" => $item->invoice_id,
                "product_id" => $item->product_id,
                "product_name" => $item->commercial_name,
                "total_qty" => $item->total_quantity,
                "sale_price" => $item->sale_price,
                "product_form" => $item->form_name,
                "product_company" => $item->company_name,
                "return_qty" => $item->return_quantity,
                "short_qty" => $item->short_quantity
            ];
        });
    }
    
    public function short_invoice_product(Request $request){
        $invoice_id = $request->invoice_id;
        
        $product = DB::table('invoice_products')
                ->join('products', 'products.id', '=', 'invoice_products.product_id')
                ->leftJoin('product_forms', 'product_forms.id', '=', 'products.product_forms_id')
                ->leftJoin('manufacturing_companies', 'manufacturing_companies.id', '=', 'products.manufacturing_company_id')
                ->where('invoice_products.invoice_id', $invoice_id)
                ->select(
                    'invoice_products.*',
                    'products.commercial_name',
                    'products.box_size',
                    'products.unit_type',
                    'products.mrp',
                    'invoice_products.discount',
                    // 'products.discount',
                    'invoice_products.sale_price',
                    // 'products.sale_price',
                    'product_forms.name as form_name',
                    'manufacturing_companies.name as company_name'
                )
                ->get();
        foreach ($product as $p) {
            $p->rq = 0;
        }
        $invoice_ret_prod = collect();
        $invoice_return_ids = DB::table('invoice_short')->where('invoice_id','=',$invoice_id)->pluck('id')->toArray();
        if(!empty($invoice_return_ids)){
            $invoice_ret_prod = DB::table('invoice_short_product')->whereIn('invoice_short_id',$invoice_return_ids)->get();
        }
        if($invoice_ret_prod){
            $invoice_ret_prod = $invoice_ret_prod->groupBy('product_id')->map(function ($items) {
                return $items->sum('short_qty');
            });
        }
        return $product->map(function ($item) use ($invoice_ret_prod) {
            $rq = $invoice_ret_prod[$item->product_id] ?? 0;
            return [
                "invoice_id" => $item->invoice_id,
                "product_id" => $item->product_id,
                "product_name" => $item->commercial_name,
                "total_qty" => $item->total_quantity,
                "sale_price" => $item->sale_price,
                "product_form" => $item->form_name,
                "product_company" => $item->company_name,
                "return_qty" => $item->return_quantity,
                "short_qty" => $item->short_quantity
            ];
        });
    }

}
