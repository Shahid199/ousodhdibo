<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\InvoiceReturn;
use App\Models\InvoiceShort;
use App\Models\Offer;
use App\Models\Purchase;
use App\Models\Invoice;
use App\Models\PurchaseProduct;
use App\Models\PurchaseReturnProduct;
use App\Models\InvoiceReturnProduct;
use App\Models\InvoiceShortProduct;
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
use Illuminate\Support\Facades\Artisan;


class ShortInvoiceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            if(auth()->id() == 609 || auth()->id() == 887){
                $query = DB::table('invoice_short as is')
                        ->leftJoin('users as u1', 'is.created_person', '=', 'u1.id')
                        ->leftJoin('users as u2', 'is.granted_person', '=', 'u2.id')
                        ->select(
                            'is.id',
                            'is.invoice_id',
                            'is.created_person',
                            'is.granted_person',
                            'u1.name as created_person_name',   // ✅ ADD THIS
                            'u2.name as granted_person_name',  
                            'is.created_at as date'
                        )
                        ->where('is.del','=',0)
                        ->orderBy('is.created_at', 'desc');
            }else{
                $query = DB::table('invoice_short as is')
                        ->leftJoin('users as u1', 'is.created_person', '=', 'u1.id')
                        ->leftJoin('users as u2', 'is.granted_person', '=', 'u2.id')
                        ->select(
                            'is.id',
                            'is.invoice_id',
                            // DB::raw('SUM(ist.short_value) as total_short_value'),
                            'is.created_person',
                            'is.granted_person',
                            'u1.name as created_person_name',   // ✅ ADD THIS
                            'u2.name as granted_person_name',  
                            'is.created_at as date'
                        )
                        ->where('is.del','=',0)
                        ->where('is.created_person','=',auth()->id())
                        ->orderBy('is.created_at', 'desc');
                
            }
            $table = Datatables::of($query);
            $table->addColumn('actions', function ($row) {
                return '
                    <a class="btn btn-xs btn-primary" title="View" href="' . route('admin.short_invoice.show', $row->id) . '">
                        <i class="fa fa-eye"></i>
                    <a href="javascript:void(0)" 
                       class="btn btn-xs btn-danger short_del" 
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
                $query->where('is.id', 'LIKE', "%{$keyword}%");
            });
            $table->filterColumn('date', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                $date1=explode(' ',$date[0]);
                $date2=explode(' ',$date[1]);
                $query->whereDate('ir.created_at', '>=', $date1)
                        ->whereDate('ir.created_at', '<=', $date2);
            });
            $table->filterColumn('invoice_id', function ($query, $keyword) {
                $query->where('is.invoice_id', $keyword);
            });
            $table->editColumn('invoice_id', function ($row) {
                return $row->invoice_id ? $row->invoice_id : '';
            });
            $table->editColumn('total_short_value', function ($row) {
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
            $table->editColumn('created_person', function ($row) {
                return $row->created_person_name ?? 'Unknown';
            });
            $table->filterColumn('created_person', function ($query, $keyword) {
                $query->where('created_person', $keyword);
            });
            $table->filterColumn('granted_person', function ($query, $keyword) {
                $query->where('granted_person', $keyword);
            });
            
            $table->editColumn('granted_person', function ($row) {
                if ($row->granted_person == 0) {
                    return "N/G";
                }
                return $row->granted_person_name ?? 'Unknown';
            });
            $table->rawColumns([ 'actions']);
            return $table->make(true);
        }
        return view('admin.short_invoice.index');
    }
    public function create()
    {
        $purchase = Invoice::pluck('id','id')->prepend(trans('global.pleaseSelect'), '');
    //  dd($purchase);
        return view('admin.short_invoice.create', compact('purchase'));
    }
    public function store(Request $request)
     {
        $allProducts = $request->returns;
        //  dd($allProducts);
        // $checkStatus = Invoice::where('id','=',(int)$allProducts[0]['invoice_id'])->first();
        // if ($checkStatus->status != "Pendiing") {
        //     return response()->json([
        //         'status' => 'error',
        //         'message' => "Invoice is not in 'On The Way' status."
        //     ], Response::HTTP_BAD_REQUEST); // 400
        // }
         try {
            DB::transaction(function () use ($allProducts) {
                $invoice_short_id = DB::table('invoice_short')->insertGetId([
                    'invoice_id' => (int)$allProducts[0]['invoice_id'],
                    'created_person' => Auth::id(),
                    'granted_person' => 0,
                ]);
                $notFoundProducts = [];
                $items = [];
                foreach ($allProducts as $product) {
                    $items[] = [
                        'invoice_short_id' => $invoice_short_id,
                        'product_id'        => (int)$product['product_id'],
                        'total_qty'       => (int)$product['total_qty'],
                        'short_qty'        => (int)$product['return_qty'],
                        'sale_price'        => (double)$product['sale_price'],
                        'short_value'      => (double)$product['return_amount'],
                    ];
                }
                DB::table('invoice_short_product')->insert($items);
            });
            return response()->json([
                'status' => 'success',
                'message' => 'invoice short saved successfully.'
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
    public function show(InvoiceShort $sales_return)
    {
        // $invoice_return = $invoice_return->all()[0];
        
        $sales_return->with('products','products.stock');
        $sales_return->total_return_value = InvoiceShortProduct::where('invoice_short_id',$sales_return->id)
                                                ->select(DB::raw('SUM(short_value) as total_return_value'))->get();
                                                
                                                
        // dd($sales_return->products);
        $created_person = User::where('id',$sales_return->created_person)->first();
        
        $sales_return->created_person =  User::where('id',$sales_return->created_person)->first(); 
         if($sales_return->granted_person>0){
            $sales_return->granted_person =  User::where('id',$sales_return->granted_person)->first(); 
         }
         else {
             $sales_return->granted_person = (object)['name' => "N/G"];
         }
        //  dd($sales_return->granted_person->name);
        return view('admin.short_invoice.show', compact('sales_return'));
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
        $products = InvoiceShortProduct::with(['product','product.real_stock','product.stock'])->where('invoice_short_id',$id)->get();
        // dd($products);
        $data = DB::table('invoice_short as is')
                        ->join('invoices as i','i.id','=','is.invoice_id')
                        ->select('i.shop_id','i.id as invoice_id','i.status as invoice_status')
                        ->where('is.id','=',$id)
                        ->first();
        $customer_id = $data->shop_id;
        $invoice_id = $data->invoice_id;
        $cases2 = [];
        $ids2 = [];
        $tod_date = Carbon::now()->format('Y-m-d');
        foreach ($products as $product) {
            $ids2[] = $product->product->id;
            $qty2 = $product->product->stock->quantity + $product->short_qty;
            $cases2[] = "WHEN {$product->product->id} THEN {$qty2}";
        }
        $ids2 = implode(',', $ids2);
        $cases2 = implode(' ', $cases2);
        $query2 = "UPDATE stock SET quantity = CASE product_id {$cases2} ELSE quantity END WHERE product_id IN ({$ids2})";
        try {
            DB::beginTransaction();
            $user_id = Auth::id();
            $invoiceShort = InvoiceShort::findOrFail($id);
            $invoiceShort->granted_person = $user_id;
            $invoiceShort->save();
            $stockUpdate = DB::update($query2);
            $shortProducts = DB::table('invoice_short_product as isp')
                            ->join('products as p', 'p.id', '=', 'isp.product_id')
                            ->leftJoin('product_forms as pf', 'pf.id', '=', 'p.product_forms_id')
                            ->select(
                                  'isp.product_id as product_id',
                                  DB::raw('isp.short_qty as total_short_qty'),
                                  DB::raw("
                                            CONCAT(
                                                COALESCE(pf.name, ''),
                                                ' ',
                                                COALESCE(p.commercial_name, ''),
                                                ' (',
                                                COALESCE(p.box_size, ''),
                                                ')'
                                            ) as product_name
                                        ")
                                    )
                            ->where('invoice_short_id','=',$id)
                            ->groupBy('isp.product_id')
                            ->get();
            foreach($shortProducts as $product){
                DB::table('invoice_products')
                    ->where('invoice_id','=',$invoice_id)
                    ->where('product_id','=',$product->product_id)
                    ->update([
                        'short_quantity' => DB::raw("short_quantity + {$product->total_short_qty}"),
                        'delivered_quantity' => DB::raw("delivered_quantity - {$product->total_short_qty}")
                    ]);
            }
            $invoiceData = DB::table('invoice_products')
                            ->where('invoice_id', $invoice_id)
                            ->select(
                                DB::raw('SUM(delivered_quantity * mrp) as total_mrp'),
                                DB::raw('SUM(delivered_quantity * discount_amount) as total_discount'),
                                DB::raw('SUM(delivered_quantity) as total_quantity'),
                                DB::raw('SUM(short_quantity * sale_price) as total_short'),
                                DB::raw('SUM(delivered_quantity * sale_price) as total_amount')
                            )
                            ->first();
            DB::table('invoices')
                ->where('id','=',$invoice_id)
                ->update([
                    'total_mrp' => $invoiceData->total_mrp,
                    'total_discount_amount' =>  $invoiceData->total_discount,
                    'total_quantity' => $invoiceData->total_quantity,
                    'short_amount' =>  $invoiceData->total_short,
                    'total_amount' => $invoiceData->total_amount,
                    // 'addi_discount_amount' => DB::raw("CEIL({$invoiceData->total_amount} * (addi_discount / 100))")
                    ]);
                    // Set addi_discount = 0 if total_amount < 4040
                    DB::table('invoices')
                    ->where('id','=',$invoice_id)
                    ->update([
                        'addi_discount' => DB::raw("CASE 
                            WHEN discount_type = 3 THEN addi_discount
                            ELSE addi_discount 
                        END"),
                
                        // Set addi_discount_amount accordingly
                        'addi_discount_amount' => DB::raw("CASE 
                            WHEN discount_type = 3 THEN ROUND({$invoiceData->total_amount} * (addi_discount / 100), 2)
                            ELSE ROUND({$invoiceData->total_amount} * (addi_discount / 100), 2)
                        END"),
                    ]);
            // WHEN {$invoiceData->total_amount} < {$offerAmount} THEN 0.00
            // WHEN {$invoiceData->total_amount} < {$offerAmount} THEN 0.00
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
            $short_message = '[#' . $invoice_id . '] Short products: ' .
                $shortProducts->map(function ($item) {
                    return $item->product_name . ' (' . $item->total_short_qty . ' Pcs)';
                })->implode(', ');
            $token_string = [];
            $notification = new Notification();
            $notification->name = "⚠️ Invoice Product Shortage";
            $content = $short_message;
            $notification->description = $content;
            $notification->status = "Unread";
            $notification->user_id = $customer_id;
            $notification->save();
            $token_string = DB::select('select token from fcm_tokens where user_id =?',[$customer_id]);
            if(count($token_string) > 0){
                $token_string = $token_string[0]->token;
                Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$notification->name,$content]]);
            }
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
        $products = InvoiceShortProduct::with(['product','product.real_stock','product.stock'])->where('invoice_short_id',$id)->get();
        // dd($products);
        $data = DB::table('invoice_short as is')
                        ->join('invoices as i','i.id','=','is.invoice_id')
                        ->select('i.shop_id','i.id as invoice_id','i.status as invoice_status')
                        ->where('is.id','=',$id)
                        ->first();
        $customer_id = $data->shop_id;
        $invoice_id = $data->invoice_id;
        $cases2 = [];
        $ids2 = [];
        $tod_date = Carbon::now()->format('Y-m-d');
        foreach ($products as $product) {
            $ids2[] = $product->product->id;
            $qty2 = $product->product->stock->quantity - $product->short_qty;
            $cases2[] = "WHEN {$product->product->id} THEN {$qty2}";
        }
        $ids2 = implode(',', $ids2);
        $cases2 = implode(' ', $cases2);
        $query2 = "UPDATE stock SET quantity = CASE product_id {$cases2} ELSE quantity END WHERE product_id IN ({$ids2})";
        try {
            DB::beginTransaction();
            $user_id = Auth::id();
            $invoiceShort = InvoiceShort::findOrFail($id);
            $invoiceShort->granted_person = 0;
            $invoiceShort->save();
            $stockUpdate = DB::update($query2);
            $shortProducts = DB::table('invoice_short_product as isp')
                              ->select(
                                  'isp.product_id as product_id',
                                  DB::raw('isp.short_qty as total_short_qty')
                                )
                              ->where('invoice_short_id','=',$id)
                              ->groupBy('isp.product_id')
                              ->get();
            foreach($shortProducts as $product){
                DB::table('invoice_products')
                    ->where('invoice_id','=',$invoice_id)
                    ->where('product_id','=',$product->product_id)
                    ->update([
                        'short_quantity' => DB::raw("short_quantity - {$product->total_short_qty}"),
                        'delivered_quantity' => DB::raw("delivered_quantity + {$product->total_short_qty}")
                    ]);
            }
            $invoiceData = DB::table('invoice_products')
                            ->where('invoice_id', $invoice_id)
                            ->select(
                                DB::raw('SUM(delivered_quantity * mrp) as total_mrp'),
                                DB::raw('SUM(delivered_quantity * discount_amount) as total_discount'),
                                DB::raw('SUM(delivered_quantity) as total_quantity'),
                                DB::raw('SUM(short_quantity * sale_price) as total_short'),
                                DB::raw('SUM(delivered_quantity * sale_price) as total_amount')
                            )
                            ->first();
            DB::table('invoices')
                ->where('id','=',$invoice_id)
                ->update([
                    'total_mrp' => $invoiceData->total_mrp,
                    'total_discount_amount' =>  $invoiceData->total_discount,
                    'total_quantity' => $invoiceData->total_quantity,
                    'short_amount' =>  $invoiceData->total_short,
                    'total_amount' => $invoiceData->total_amount,
                    // 'addi_discount_amount' => DB::raw("CEIL({$invoiceData->total_amount} * (addi_discount / 100))")
                ]);
            DB::table('invoices')
                ->where('id','=',$invoice_id)
                ->update([
                    'addi_discount' => DB::raw("CASE 
                        WHEN discount_type = 3 THEN addi_discount
                        ELSE addi_discount 
                    END"),
            
                    // Set addi_discount_amount accordingly
                    'addi_discount_amount' => DB::raw("CASE 
                        WHEN discount_type = 3 THEN ROUND({$invoiceData->total_amount} * (addi_discount / 100), 2)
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
        $invoiceShort = InvoiceShort::findorfail($id);
        if($invoiceShort->granted_person != 0)
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete because already approved. You need to disapprove first.'
            ], Response::HTTP_FORBIDDEN);
        $invoiceShort->del = 1;
        $invoiceShort->save();
        return response()->json([
                'status' => 'error',
                'message' => 'Deleted.'
            ], Response::HTTP_OK);
    //     $invoiceShort = InvoiceShort::findOrFail($id);

    //     if ($invoiceShort->granted_person != 0) {
    //         return redirect()->to('/admin/short_invoice')
    //             ->with('error', 'Can’t delete because already approved. Disapprove first.');
    //     }
        
    //     $invoiceShort->del = 1;
    //     $invoiceShort->save();
        
    //     return redirect()->to('/admin/short_invoice')
    //         ->with('success', 'Deleted successfully.');
    }

}
