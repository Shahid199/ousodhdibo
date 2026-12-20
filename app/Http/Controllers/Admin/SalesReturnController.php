<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\InvoiceReturn;
use App\Models\Purchase;
use App\Models\Invoice;
use App\Models\Offer;
use App\Models\PurchaseProduct;
use App\Models\PurchaseReturnProduct;
use App\Models\InvoiceReturnProduct;
use App\Models\RealStock;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\Role;
use App\Models\User;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\UpdatePurchaseReturnRequest;
use Illuminate\Support\Facades\Log;
use Exception;
use Carbon\Carbon;


class SalesReturnController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            if(auth()->id() == 609 || auth()->id() == 887){
                $query = DB::table('invoice_return as ir')
                        ->leftJoin('users as u1', 'ir.created_person', '=', 'u1.id')
                        ->leftJoin('users as u2', 'ir.granted_person', '=', 'u2.id')
                        ->select(
                            'ir.id',
                            'ir.invoice_id',
                            'ir.created_person',
                            'ir.granted_person',
                            'u1.name as created_person_name',
                            'u2.name as granted_person_name',
                            'ir.created_at as date'
                        )
                        ->where('ir.del', 0)
                        ->orderByDesc('ir.created_at');
            }else{
                $query = DB::table('invoice_return as ir')
                        ->leftJoin('users as u1', 'ir.created_person', '=', 'u1.id')
                        ->leftJoin('users as u2', 'ir.granted_person', '=', 'u2.id')
                        ->select(
                            'ir.id',
                            'ir.invoice_id',
                            'ir.created_person',
                            'ir.granted_person',
                            'u1.name as created_person_name',
                            'u2.name as granted_person_name',
                            'ir.created_at as date'
                        )
                        ->where('ir.del', 0)
                        ->where('ir.created_person','=',auth()->id())
                        ->orderByDesc('ir.created_at');
            }
            
            
            $table = Datatables::of($query);
            // $table->editColumn('actions', function ($row) {
            //     $viewGate = 'sales_return_show';
            //     $editGate = 'edited';
            //     $deleteGate = '';
            //     $crudRoutePart = 'sales_return';
            //     return view('partials.datatablesActions', compact(
            //         'viewGate',
            //         'editGate',
            //         'deleteGate',
            //         'crudRoutePart',
            //         'row'
            //     ));
            // });
            
            $table->addColumn('actions', function ($row) {
                return '
                    <a class="btn btn-xs btn-primary" title="View" href="' . route('admin.sales_return.show', $row->id) . '">
                        <i class="fa fa-eye"></i>
                    <a href="javascript:void(0)" 
                       class="btn btn-xs btn-danger return_del" 
                       data-id="' . $row->id . '" 
                       title="Delete">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                ';
            });
            $table->editColumn('id', function ($row) {
                return $row->id ? $row->id : '';
            });
            $table->filterColumn('id', function ($query, $keyword) {
                $query->where('ir.id', 'LIKE', "%{$keyword}%");
            });
            $table->filterColumn('date', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                $date1=explode(' ',$date[0]);
                $date2=explode(' ',$date[1]);
                $query->whereDate('ir.created_at', '>=', $date1)
                        ->whereDate('ir.created_at', '<=', $date2);
            });
            $table->filterColumn('invoice_id', function ($query, $keyword) {
                $query->where('invoice_id', $keyword);
            });
            $table->editColumn('invoice_id', function ($row) {
                return $row->invoice_id ? $row->invoice_id : '';
            });
            $table->editColumn('total_return_value', function ($row) {
                // return $row->total_return_value ? $row->total_return_value : '';
                return 0;
            });
            $table->addColumn('status', function ($row) {
                if($row->granted_person == 0)
                    return 'Pending';
                else return 'Approved';
            });
            $table->filterColumn('status', function ($query, $keyword) {
                if($keyword == "Pending")
                    $query->where('granted_person', 0);
                else
                    $query->where('granted_person','!=', 0);
            });
            $table->editColumn('status', function ($row) {
                if($row->granted_person == 0)
                    return "Pending";
                else return "Approved";
            });
            // $table->editColumn('created_person', function ($row) {
            //         $users = User::where('id',$row->created_person)->first();
            //         // return $users[0]->name;
            //          return $users ? $users->name : '';
            // });
            $table->editColumn('created_person', function ($row) {
                return $row->created_person_name ?? 'Unknown';
            });
            
            
            $table->filterColumn('created_person', function ($query, $keyword) {
                $query->where('created_person', $keyword);
            });
            $table->filterColumn('granted_person', function ($query, $keyword) {
                $query->where('granted_person', $keyword);
            });
            // $table->editColumn('granted_person', function ($row) {
            //     if($row->granted_person == 0)
            //         return "N/G";
            //     else{
            //         $users = User::with(['roles'])->where('id',$row->granted_person)->get();
            //         return $users[0]->name;
            //     }
            // });
            
            // $table->editColumn('granted_person', function ($row) {
            //     if ($row->granted_person == 0) {
            //         return "N/G";
            //     }
            
            //     $user = User::where('id', $row->granted_person)->first();
            //     return $user ? $user->name : '';
            // });
            
            $table->editColumn('granted_person', function ($row) {
                if ($row->granted_person == 0) {
                    return "N/G";
                }
                return $row->granted_person_name ?? 'Unknown';
            });
            $table->rawColumns([ 'actions']);
            return $table->make(true);
        }
        return view('admin.sales_return.index');
    }
    public function create()
    {
        $purchase = Invoice::pluck('id','id')->prepend(trans('global.pleaseSelect'), '');
    //  dd($purchase);
        return view('admin.sales_return.create', compact('purchase'));
    }
    public function store(Request $request)
     {
        $allProducts = $request->returns;
        //  dd($allProducts);
        $checkStatus = Invoice::where('id','=',(int)$allProducts[0]['invoice_id'])->first();
        if ($checkStatus->status != "On The Way") {
            return response()->json([
                'status' => 'error',
                'message' => "Invoice is not in 'On The Way' status."
            ], Response::HTTP_BAD_REQUEST); // 400
        }
         try {
            DB::transaction(function () use ($allProducts) {
                $invoice_return_id = DB::table('invoice_return')->insertGetId([
                    'invoice_id' => (int)$allProducts[0]['invoice_id'],
                    'created_person' => Auth::id(),
                    'granted_person' => 0,
                ]);
                $notFoundProducts = [];
                $items = [];
                foreach ($allProducts as $product) {
                    $items[] = [
                        'invoice_return_id' => $invoice_return_id,
                        'product_id'        => (int)$product['product_id'],
                        'total_qty'       => (int)$product['total_qty'],
                        'return_qty'        => (int)$product['return_qty'],
                        'sale_price'        => (double)$product['sale_price'],
                        'return_value'      => (double)$product['return_amount'],
                    ];
                }
                DB::table('invoice_return_product')->insert($items);
            });
            return response()->json([
                'status' => 'success',
                'message' => 'invoice return saved successfully.'
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('invoice Return Error: ' . $e, [
                'trace' => $e->getTraceAsString()
            ]);
            return response(array(
                'status' => 'error',
                'message' => "fsldkfnsdkfjds"
            ), Response::HTTP_OK);
        }
    }
    public function show(InvoiceReturn $sales_return)
    {
        // $invoice_return = $invoice_return->all()[0];
        
        $sales_return->with('products','products.stock');
        $sales_return->total_return_value = InvoiceReturnProduct::where('invoice_return_id',$sales_return->id)
                                                ->select(DB::raw('SUM(return_value) as total_return_value'))->get();
        $created_person = User::where('id',$sales_return->created_person)->first();
        
        $sales_return->created_person =  User::where('id',$sales_return->created_person)->first(); 
         if($sales_return->granted_person>0){
            $sales_return->granted_person =  User::where('id',$sales_return->granted_person)->first(); 
         }
         else {
             $sales_return->granted_person = (object)['name' => "N/G"];
         }
        //  dd($sales_return->granted_person->name);
        // dd($sales_return->products);
        return view('admin.sales_return.show', compact('sales_return'));
    }
    public function approve($id)
    {
       $offer = Offer::where('id','=',1)
        ->where('status','=',1)
        ->first();
        $offerPercent = 0;
        $offerAmount = 0.00;
        if($offer){
            $offerPercent = $offer->discount;
            $offerAmount = $offer->amount;
        }
        $products = InvoiceReturnProduct::with(['product','product.real_stock','product.stock'])->where('invoice_return_id',$id)->get();
        // dd($products);
        $data = DB::table('invoice_return as ir')
                        ->join('invoices as i','i.id','=','ir.invoice_id')
                        ->select('i.shop_id','i.id as invoice_id','i.status as invoice_status')
                        ->where('ir.id','=',$id)
                        ->first();
        $customer_id = $data->shop_id;
        $invoice_id = $data->invoice_id;
        // dd($supplier_id);
        $notPossible = [];
        $fp = false;
        $fs = false;
        $cases = [];
        $cases2 = [];
        $ids = [];
        $ids2 = [];
        $insertData = [];
        $tod_date = Carbon::now()->format('Y-m-d');
        foreach ($products as $product) {
            $ids[] = $product->product->id;
            $ids2[] = $product->product->id;
            $qty = $product->product->real_stock->quantity + $product->return_qty;
            $qty2 = $product->product->stock->quantity + $product->return_qty;
            $cases[] = "WHEN {$product->product->id} THEN {$qty}";
            $cases2[] = "WHEN {$product->product->id} THEN {$qty2}";
                $insertData[] = [
                    'product_id' => $product->product->id,
                    'customer_id' => $customer_id,
                    'invoice_id' => $invoice_id,
                    'opening_stock' => $product->product->real_stock->quantity,
                    'closing_stock' => $qty,
                    'unit_price' => $product->sale_price,
                    'quantity' => $product->return_qty,
                    'value' => $product->return_qty * $product->sale_price,
                    'remarks' => "SalesReturn ". ($id ?? ''),
                    'date' => $tod_date
                ];
        }
        $ids = implode(',', $ids);
        $cases = implode(' ', $cases);
        $ids2 = implode(',', $ids2);
        $cases2 = implode(' ', $cases2);
        $query = "UPDATE real_stocks SET quantity = CASE product_id {$cases} ELSE quantity END WHERE product_id IN ({$ids})";
        $query2 = "UPDATE stock SET quantity = CASE product_id {$cases2} ELSE quantity END WHERE product_id IN ({$ids2})";
        try {
            DB::beginTransaction();
            $user_id = Auth::id();
            $invoiceReturn = InvoiceReturn::findOrFail($id);
            $invoiceReturn->granted_person = $user_id;
            $invoiceReturn->save();
            $realStockUpdate = DB::update($query);
            $stockUpdate = DB::update($query2);
            DB::table('product_ledger')->insert($insertData);
            $returnProducts = DB::table('invoice_return_product as irp')
                              ->select(
                                  'irp.product_id as product_id',
                                  DB::raw('irp.return_qty as total_return_qty')
                                )
                              ->where('invoice_return_id','=',$id)
                              ->groupBy('irp.product_id')
                              ->get();
            foreach($returnProducts as $product){
                DB::table('invoice_products')
                    ->where('invoice_id','=',$invoice_id)
                    ->where('product_id','=',$product->product_id)
                    ->update([
                        'return_quantity' => DB::raw("return_quantity + {$product->total_return_qty}"),
                        'delivered_quantity' => DB::raw("delivered_quantity - {$product->total_return_qty}")
                    ]);
            }
            $invoiceData = DB::table('invoice_products')
                            ->where('invoice_id', $invoice_id)
                            ->select(
                                DB::raw('SUM(delivered_quantity * mrp) as total_mrp'),
                                DB::raw('SUM(delivered_quantity * discount_amount) as total_discount'),
                                DB::raw('SUM(delivered_quantity) as total_quantity'),
                                DB::raw('SUM(return_quantity * sale_price) as total_return'),
                                DB::raw('SUM(delivered_quantity * sale_price) as total_amount')
                            )
                            ->first();
            // DB::table('invoices')
            //     ->where('id','=',$invoice_id)
            //     ->update([
            //         'total_mrp' => $invoiceData->total_mrp,
            //         'total_discount_amount' =>  $invoiceData->total_discount,
            //         'total_quantity' => $invoiceData->total_quantity,
            //         'return_amount' =>  $invoiceData->total_return,
            //         'total_amount' => $invoiceData->total_amount,
            //         'addi_discount_amount' => DB::raw("CEIL({$invoiceData->total_amount} * (addi_discount / 100))")
            //     ]);
            
            
            DB::table('invoices')
                ->where('id', '=', $invoice_id)
                ->update([
                    'total_mrp' => $invoiceData->total_mrp,
                    'total_discount_amount' => $invoiceData->total_discount,
                    'total_quantity' => $invoiceData->total_quantity,
                    'return_amount' => $invoiceData->total_return,
                    'total_amount' => $invoiceData->total_amount,
                ]);
                DB::table('invoices')
                    ->where('id', '=', $invoice_id)
                    ->update([
                        // Set addi_discount = 0 if total_amount < 4040
                        'addi_discount' => DB::raw("CASE 
                            WHEN discount_type = 3 THEN addi_discount
                            WHEN {$invoiceData->total_amount} < {$offerAmount} THEN 0.00 
                            ELSE addi_discount 
                        END"),
                
                        // Set addi_discount_amount accordingly
                        'addi_discount_amount' => DB::raw("CASE 
                            WHEN discount_type = 3 THEN ROUND({$invoiceData->total_amount} * (addi_discount / 100), 2)
                            WHEN {$invoiceData->total_amount} < {$offerAmount} THEN 0.00
                            ELSE ROUND({$invoiceData->total_amount} * (addi_discount / 100), 2)
                        END"),
                    ]);
            
            DB::table('invoices')
                ->where('id','=',$invoice_id)
                ->update([
                    'delivered_amount_after_discount' => DB::raw("total_amount - addi_discount_amount"),
                    'delivered_amount_after_round' =>  DB::raw("
                                                            CASE
                                                                WHEN MOD(total_amount - addi_discount_amount, 1) >= 0.50
                                                                THEN CEIL(total_amount - addi_discount_amount)
                                                                ELSE FLOOR(total_amount - addi_discount_amount)
                                                            END
                                                        ")
                ]);
            DB::commit();
            return response()->json([
                'status' => 'error',
                'message' => 'Successfully Approved.'
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' =>  $e->getMessage(), 
                'error' => $e
                ], Response::HTTP_OK);
        }
    }
    
    public function disapprove($id)
    {
        $offer = Offer::where('id','=',1)
                ->where('status','=',1)
                ->first();
        $offerPercent = 0;
        $offerAmount = 0.00;
        if($offer){
            $offerPercent = $offer->discount;
            $offerAmount = $offer->amount;
        }
        $products = InvoiceReturnProduct::with(['product','product.real_stock','product.stock'])->where('invoice_return_id',$id)->get();
        // dd($products);
        $data = DB::table('invoice_return as ir')
                        ->join('invoices as i','i.id','=','ir.invoice_id')
                        ->select('i.shop_id','i.id as invoice_id','i.status as invoice_status')
                        ->where('ir.id','=',$id)
                        ->first();
        $customer_id = $data->shop_id;
        $invoice_id = $data->invoice_id;
        $notPossible = [];
        $fp = false;
        $fs = false;
        $cases = [];
        $cases2 = [];
        $ids = [];
        $ids2 = [];
        $insertData = [];
        $tod_date = Carbon::now()->format('Y-m-d');
        try {
            DB::beginTransaction();
            foreach ($products as $product) {
                $ids[] = $product->product->id;
                $ids2[] = $product->product->id;
                $qty = $product->product->real_stock->quantity - $product->return_qty;
                $qty2 = $product->product->stock->quantity - $product->return_qty;
                $cases[] = "WHEN {$product->product->id} THEN {$qty}";
                $cases2[] = "WHEN {$product->product->id} THEN {$qty2}";
                DB::table('product_ledger')
                ->where('product_id', $product->product->id)
                ->where('invoice_id', $invoice_id)
                ->whereRaw('remarks = CONCAT(?, " ", ?)', ['SalesReturn', $id])
                ->delete();
            }
            $ids = implode(',', $ids);
            $cases = implode(' ', $cases);
            $ids2 = implode(',', $ids2);
            $cases2 = implode(' ', $cases2);
            $query = "UPDATE real_stocks SET quantity = CASE product_id {$cases} ELSE quantity END WHERE product_id IN ({$ids})";
            $query2 = "UPDATE stock SET quantity = CASE product_id {$cases2} ELSE quantity END WHERE product_id IN ({$ids2})";
                $user_id = Auth::id();
                $invoiceReturn = InvoiceReturn::findOrFail($id);
                $invoiceReturn->granted_person = 0;
                $invoiceReturn->save();
                $realStockUpdate = DB::update($query);
                $stockUpdate = DB::update($query2);
                $returnProducts = DB::table('invoice_return_product as irp')
                                  ->select(
                                      'irp.product_id as product_id',
                                      DB::raw('irp.return_qty as total_return_qty')
                                    )
                                  ->where('invoice_return_id','=',$id)
                                  ->groupBy('irp.product_id')
                                  ->get();
                foreach($returnProducts as $product){
                    DB::table('invoice_products')
                        ->where('invoice_id','=',$invoice_id)
                        ->where('product_id','=',$product->product_id)
                        ->update([
                            'return_quantity' => DB::raw("return_quantity - {$product->total_return_qty}"),
                            'delivered_quantity' => DB::raw("delivered_quantity + {$product->total_return_qty}")
                        ]);
                }
                $invoiceData = DB::table('invoice_products')
                                ->where('invoice_id', $invoice_id)
                                ->select(
                                    DB::raw('SUM(delivered_quantity * mrp) as total_mrp'),
                                    DB::raw('SUM(delivered_quantity * discount_amount) as total_discount'),
                                    DB::raw('SUM(delivered_quantity) as total_quantity'),
                                    DB::raw('SUM(return_quantity * sale_price) as total_return'),
                                    DB::raw('SUM(delivered_quantity * sale_price) as total_amount')
                                )
                                ->first();
                // DB::table('invoices')
                //     ->where('id','=',$invoice_id)
                //     ->update([
                //         'total_mrp' => $invoiceData->total_mrp,
                //         'total_discount_amount' =>  $invoiceData->total_discount,
                //         'total_quantity' => $invoiceData->total_quantity,
                //         'return_amount' =>  $invoiceData->total_return,
                //         'total_amount' => $invoiceData->total_amount,
                //         'addi_discount_amount' => DB::raw("CEIL({$invoiceData->total_amount} * (addi_discount / 100))")
                //     ]);
                
                DB::table('invoices')
                ->where('id', '=', $invoice_id)
                ->update([
                    'total_mrp' => $invoiceData->total_mrp,
                    'total_discount_amount' => $invoiceData->total_discount,
                    'total_quantity' => $invoiceData->total_quantity,
                    'return_amount' => $invoiceData->total_return,
                    'total_amount' => $invoiceData->total_amount,
                    ]);
                    // Set addi_discount = 0 if total_amount < 4040
                    DB::table('invoices')
                    ->where('id', '=', $invoice_id)
                    ->update([
                        'addi_discount' => DB::raw("CASE 
                            WHEN discount_type = 3 THEN addi_discount
                            WHEN {$invoiceData->total_amount} < {$offerAmount} THEN 0.00 
                            ELSE addi_discount 
                        END"),
                
                        // Set addi_discount_amount accordingly
                        'addi_discount_amount' => DB::raw("CASE 
                            WHEN discount_type = 3 THEN ROUND({$invoiceData->total_amount} * (addi_discount / 100), 2)
                            WHEN {$invoiceData->total_amount} < {$offerAmount} THEN 0.00
                            ELSE ROUND({$invoiceData->total_amount} * (addi_discount / 100), 2)
                        END"),
                    ]);
                
                DB::table('invoices')
                    ->where('id','=',$invoice_id)
                    ->update([
                        'delivered_amount_after_discount' => DB::raw("total_amount - addi_discount_amount"),
                        'delivered_amount_after_round' =>  DB::raw("
                                                                CASE
                                                                    WHEN MOD(total_amount - addi_discount_amount, 1) >= 0.50
                                                                    THEN CEIL(total_amount - addi_discount_amount)
                                                                    ELSE FLOOR(total_amount - addi_discount_amount)
                                                                END
                                                            ")
                    ]);
            DB::commit();
            return response()->json([
                'status' => 'error',
                'message' => 'Successfully DisApproved.'
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' =>  $e->getMessage(), 
                'error' => $e
                ], Response::HTTP_OK);
        }
    }
    
    public function delet($id){
        $invoiceReturn = InvoiceReturn::findorfail($id);
        if($invoiceReturn->granted_person != 0)
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete because already approved. You need to disapprove first.'
            ], Response::HTTP_FORBIDDEN);
        $invoiceReturn->del = 1;
        $invoiceReturn->save();
        return response()->json([
                'status' => 'error',
                'message' => 'Deleted.'
            ], Response::HTTP_OK);
    }

}
