<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Product;
use App\Models\PurchaseReturn;
use App\Models\Purchase;
use App\Models\PurchaseProduct;
use App\Models\PurchaseReturnProduct;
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


class PurchaseReturnController extends Controller
{
    public function index(Request $request)
     {
        if ($request->ajax()) {
            $query = DB::table('purchase_return as pr')
                    ->join('purchase_return_product as prt', 'pr.id', '=', 'prt.purchase_return_id')
                    ->select(
                        'pr.id as id',
                        'pr.purchase_id',
                        DB::raw('SUM(prt.purchase_value) as total_return_value'),
                        'pr.created_person',
                        'pr.granted_person',
                        'pr.created_at as date'
                    )
                    ->groupBy('pr.id', 'pr.purchase_id', 'pr.created_person', 'pr.granted_person', 'pr.created_at')
                    ->orderBy('pr.created_at', 'desc');
            $table = Datatables::of($query);
            $table->editColumn('actions', function ($row) {
                $viewGate = 'purchase_return_show';
                $editGate = 'edited';
                $deleteGate = '';
                $crudRoutePart = 'purchase_return';
                return view('partials.datatablesActions', compact(
                    'viewGate',
                     'editGate',
                    'deleteGate',
                    'crudRoutePart',
                    'row'
                ));
            });
            $table->editColumn('id', function ($row) {
                return $row->id ? $row->id : '';
            });
            $table->filterColumn('id', function ($query, $keyword) {
                $query->where('id', $keyword);
            });
            $table->filterColumn('date', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                $date1=explode(' ',$date[0]);
                $date2=explode(' ',$date[1]);
                $query->whereDate('pr.created_at', '>=', $date1)
                        ->whereDate('pr.created_at', '<=', $date2);
            });
            $table->filterColumn('purchase_id', function ($query, $keyword) {
                $query->where('purchase_id', $keyword);
            });
            $table->editColumn('purchase_id', function ($row) {
                return $row->purchase_id ? $row->purchase_id : '';
            });
            $table->editColumn('total_return_value', function ($row) {
                return $row->total_return_value ? $row->total_return_value : '';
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
                    $users = User::where('id',$row->created_person)->get();
                    return $users[0]->name;
            });
            $table->filterColumn('created_person', function ($query, $keyword) {
                $query->where('created_person', $keyword);
            });
            $table->filterColumn('granted_person', function ($query, $keyword) {
                $query->where('granted_person', $keyword);
            });
            $table->editColumn('granted_person', function ($row) {
                if($row->granted_person == 0)
                    return "N/G";
                else{
                    $users = User::with(['roles'])->where('id',$row->granted_person)->get();
                    return $users[0]->name;
                }
            });
            $table->rawColumns([ 'actions']);
            return $table->make(true);
        }
        return view('admin.purchase_return.index');
    }
    public function create()
    {
        $purchase = Purchase::pluck('id','id')->prepend(trans('global.pleaseSelect'), '');
        return view('admin.purchase_return.create', compact('purchase'));
    }
    public function store(Request $request)
     {
        $allProducts = $request->returns;
         try {
            DB::transaction(function () use ($allProducts) {
                $purchaseReturn = new PurchaseReturn();
                $purchaseReturn->purchase_id = (int)$allProducts[0]['purchase_id'];
                $purchaseReturn->created_person = Auth::id();
                $purchaseReturn->granted_person = 0;
                $purchaseReturn->save();
                $notFoundProducts = [];
                foreach ($allProducts as $product) {
                    $purchaseReturnProduct = new PurchaseReturnProduct();
                    $purchaseReturnProduct->purchase_return_id = $purchaseReturn->id;
                    $purchaseReturnProduct->product_id = (int)$product['product_id'];
                    $purchaseReturnProduct->purchase_qty = (int)$product['purchase_qty'];
                    $purchaseReturnProduct->return_qty = (int)$product['return_qty'];
                    $purchaseReturnProduct->mrp = (double)$product['mrp'];
                    $purchaseReturnProduct->discount = (double)$product['discount'];
                    $purchaseReturnProduct->sale_price = (double)$product['sale_price'];
                    $purchaseReturnProduct->purchase_value = (double)$product['purchase_price'];
                    $purchaseReturnProduct->return_value = (double)$product['return_amount']; //amount = return amount total per product
                    $purchaseReturnProduct->save();
                }
            });
            return response()->json([
                'status' => 'success',
                'message' => 'Purchase return saved successfully.'
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Purchase Return Error: ' . $e, [
                'trace' => $e->getTraceAsString()
            ]);
            return response(array(
                'status' => 'error',
                'message' => "fsldkfnsdkfjds"
            ), Response::HTTP_OK);
        }
    }
    public function show(PurchaseReturn $purchase_return)
    {
        $purchase_return->total_return_value = PurchaseReturnProduct::where('purchase_return_id',$purchase_return->id)
                                                ->select(DB::raw('SUM(return_value) as total_return_value'))->get();
        $created_person = User::where('id',$purchase_return->created_person)->first();
        $purchase_return->with('products','products.stock');
        $purchase_return->created_person =  User::where('id',$purchase_return->created_person)->first(); 
         if($purchase_return->granted_person>0){
            $purchase_return->granted_person =  User::where('id',$purchase_return->granted_person)->first(); 
         }
         else {
             $purchase_return->granted_person = (object)['name' => "N/G"];
         }
        return view('admin.purchase_return.show', compact('purchase_return'));
    }
    public function approve($id)
    {
        $products = PurchaseReturnProduct::with(['product','product.real_stock'])->where('purchase_return_id',$id)->get();
        // dd($products);
        $supplier_id = DB::table('purchase_return as pr')
                        ->join('purchases as p','p.id','=','pr.purchase_id')
                        ->select('p.supplier_id')
                        ->where('pr.id','=',$id)
                        ->first()->supplier_id;
        // dd($supplier_id);
        $notPossible = [];
        $fp = false;
        $fs = false;
        foreach ($products as $product) {
            if($product->product->real_stock->quantity < $product->return_qty)
            {
             $notPossible.push($product->product_id->id);
            }
        if(count($notPossible) <= 0){
            $cases = [];        
            $ids = [];
            $insertData = [];
            $tod_date = Carbon::now()->format('Y-m-d');
            foreach ($products as $product) {
                $ids[] = $product->product->id;
                $qty = $product->product->real_stock->quantity - $product->return_qty;
                $cases[] = "WHEN {$product->product->id} THEN {$qty}";
                    $insertData[] = [
                        'product_id' => $product->product->id,
                        'supplier_id' => $supplier_id,
                        'opening_stock' => $product->product->real_stock->quantity,
                        'closing_stock' => $qty,
                        'unit_price' => $product->purchase_value,
                        'quantity' => $product->return_qty,
                        'value' => $product->return_qty * $product->purchase_value,
                        'remarks' => "PurchaseReturn ". ($id ?? ''),
                        'date' => $tod_date
                    ];
            }
            $ids = implode(',', $ids);
            $cases = implode(' ', $cases);
            $query = "UPDATE real_stocks SET quantity = CASE product_id {$cases} ELSE quantity END WHERE product_id IN ({$ids})";
            try {
                DB::beginTransaction();
                $affected = DB::update($query);
                $user_id = Auth::id();
                $purchaseReturn = PurchaseReturn::findOrFail($id);
                $purchaseReturn->granted_person = $user_id;
                $purchaseReturn->save();
                DB::table('product_ledger')->insert($insertData);
                DB::commit();
                return response()->json([
                    'status' => 'error',
                    'message' => 'Successfully Approved.'
                ], Response::HTTP_OK);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json([
                    'message' => 'An error occurred', 
                    'error' => $e->getMessage()
                    ], Response::HTTP_OK);
            }
        }
        else
            return response()->json([
                    'status' => 'error',
                    'message' => $notPossible
                ], Response::HTTP_OK);
        }
    }
}
