<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Product;
use App\Models\PurchaseTemp;
use App\Models\Purchase;
use App\Models\PurchaseProduct;
use App\Models\PurchaseTempProduct;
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
use App\Http\Requests\UpdatePurchaseTempRequest;
use Exception;
use Carbon\Carbon;


class PurchaseTempController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
     {
         $auth_id = Auth::id();
         $role_id = User::with('roles')->where('id',$auth_id)->get();
         $permission = [];
         $admin = 0;
         $i=0;
         try{
             for(;$i<$role_id->count();){
                    for($j = 0;$j<$role_id[$i]->roles->count();$j++){
                         $permissions = DB::select('select distinct(p.title) from permission_role as pr join permissions as p 
                                        on p.id = pr.permission_id join roles as r on r.id = pr.role_id where r.id=?',[(int)$role_id[$i]->roles[$j]->id]);
                        foreach ($permissions as $permission) {
                            if ($permission->title === 'Purchase_temp_editBy') {
                                $admin = 1;
                                break;
                            }
                        }
                    if($admin == 1) break;
                    }
                if($admin == 1) break;
                $i++;
             }
         }catch (Exception $e) {
            dd($e->getMessage());
        }
        if ($request->ajax()) {
            if($admin == 1)
            {
                $query = PurchaseTemp::with(['supplier', 'executive'])
                    ->orderBy('created_at', 'desc')
                    ->select(sprintf('%s.*', (new PurchaseTemp())->table));
            }
            else{
                $query = PurchaseTemp::with(['supplier', 'executive'])
                    ->where('executive_id',$auth_id)
                    ->orderBy('created_at', 'desc')
                    ->select(sprintf('%s.*', (new PurchaseTemp())->table));
                }
            $table = Datatables::of($query);
            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');
            $table->editColumn('actions', function ($row) {
                $viewGate = 'purchase_show';
                $editGate = 'edited';
                $deleteGate = '';
                $crudRoutePart = 'purchase_temp';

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
            // $table->editColumn('dates', function ($row) {
            //     return $row->dates ? $row->dates : '';
            // });
            $table->filterColumn('dates', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                $date1=explode(' ',$date[0]);
                $date2=explode(' ',$date[1]);
                $query->whereBetween('dates', [$date1[0], $date2[0]]);
            });
            $table->filterColumn('supplier_id', function ($query, $keyword) {
                $query->where('supplier_id', $keyword);
            });
            $table->filterColumn('voucher_no', function ($query, $keyword) {
                $query->where('voucher_no','like', $keyword.'%');
            });
            $table->filterColumn('reference', function ($query, $keyword) {
                $query->where('reference', 'like', '%' . $keyword . '%');
            });
            
            $table->editColumn('reference', function ($row) {
                return $row->reference ?? 'N/A';
            });
            $table->editColumn('voucher_no', function ($row) {
                return $row->voucher_no ? $row->voucher_no : '';
            });
            $table->editColumn('supplier_id', function ($row) {
                return $row->supplier_id ? $row->supplier->name : '';
            });
            // $table->editColumn('receiver_id', function ($row) {
            //     return $row->receiver ? $row->receiver->name : '';
            // });
            $table->editColumn('executive_id', function ($row) {
                return $row->executive ? $row->executive->name : '';
            });
            $table->editColumn('amount', function ($row) {
                return $row->amount ? $row->amount : '';
            });
            $table->editColumn('status', function ($row) {
                if($row->status == 0)
                    return "Unapproved";
                else return "Approved";
            });
            $table->editColumn('updated_at', function ($row) {
                if($row->status == 0)
                    return "Not approved Yet";
                else return $row->updated_at;
            });
            $table->editColumn('approved_by', function ($row) {
                if($row->status == 0)
                    return "Not Approved";
                else{
                    $users = User::with(['roles'])->where('id',$row->approved_by)->get();
                   // dd($users);
                   //$users = $users->toArray();
                    //return $users["name"]."-".$users->roles->title;
                    return $users[0]->name."--".$users[0]->roles[0]->title;
                    
                }
            });
            $table->editColumn('purchased_id', function ($row) {
                if($row->status == 0)
                    return "Not approved Yet";
                else return $row->purchased_id;
            });
            $table->rawColumns(['actions', 'placeholder']);
            //dd($table);
            return $table->make(true);
        }

        return view('admin.purchase_temp.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $suppliers = Supplier::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $user = Auth::id();
       
        $user = User::find($user);
        // dd($user);
        return view('admin.purchase_temp.create', compact('suppliers', 'user'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      
        if ($request->has('file') && $request->has('products')) {
            return response(array(
                'status' => 'error',
                'message' => "Can't add both files and products"
            ), Response::HTTP_OK);
        }
        try {
            DB::transaction(function () use ($request) {
                // $purchase = PurchaseTemp::create($request->all());
                $purchase = new PurchaseTemp();
                $purchase->dates = $request->dates;
                $purchase->voucher_no = $request->voucher_no;
                $purchase->reference = $request->reference;
                $purchase->supplier_id = $request->supplier_id;
                $purchase->executive_id = (int)auth()->id();
                $purchase->amount = $request->amount;
                $purchase->status = 0;
                $purchase->approved_by = 0;
                $purchase->purchased_id = 0;
                $purchase->save();
                
                
                $allProducts = [];
                if ($request->has('file')) {
                    $file  = $request->file('file');
                    $data = array_map('str_getcsv', file($file->getRealPath()));
                    $allProducts = array_slice($data, 1);
                    $amountSumPaid = array_map(function ($fn) {
                        return (float)$fn[2] * (float)$fn[3];
                    }, $allProducts);
                    $amountSumPaid = array_sum($amountSumPaid);
                    $purchase->amount = $amountSumPaid;
                    $purchase->status = 0;
                    $purchase->save();
                    if (!file_exists(storage_path('backups/purchase'))) {
                        mkdir(storage_path('backups/purchase'), 0755, true);
                    }
                    $file->move(storage_path('backups/purchase'), $file->getClientOriginalName());
                } else {
                    $allProducts = json_decode($request->products);
                }
                $notFoundProducts = [];
                foreach ($allProducts as $product) {
                    if (!$request->has('file')) {
                        $product = (array) $product;
                    } else {
                        $tmp = $product;
                        unset($product);
                        $product["id"] =  (int) $tmp[0];
                        $product["quantity"] =  (int) $tmp[2];
                        $product["purchase_price"] =  (float) $tmp[3];
                    }
                    if (is_null(Product::find($product['id']))) {
                        array_push($notFoundProducts, $product['id']);
                        continue;
                    };

                    $purchaseProduct = new PurchaseTempProduct();
                    $purchaseProduct->purchase_temp_id = $purchase->id;
                    $purchaseProduct->product_id = $product['id'];
                    $purchaseProduct->quantity = $product['quantity'];
                    $purchaseProduct->purchase_price = $product['purchase_price'];
                    $purchaseProduct->save();
                }
                if (sizeof($notFoundProducts) > 0) {
                    $notification = new Notification;
                    $notification->name = "Purchase Temp Operation Failed";
                    $notification->description = "Products not found " . implode(", ", $notFoundProducts);
                    $notification->status = "Unread";
                    $notification->user_id = auth()->id();
                    $notification->save();
                }
            });
        } catch (\Exception $e) {
            DB::rollback();
            return response(array(
                'status' => 'error',
                'message' => $e
            ), Response::HTTP_OK);
        }
        return response(array(
            'status' => 'success',
            'message' => 'Purchase successfully Created'
        ), Response::HTTP_OK);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(PurchaseTemp $purchase)
    {
        //        abort_if(Gate::denies('purchase_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        //        $purchase   = Purchase::query()->get();

        //        foreach ($purchase as $item) {


        //            echo $purchaseProduct = PurchaseProduct::where('created_at',$item->created_at)->update(['purchase_id' =>$item->id],);
        //
        //            foreach ($purchaseProduct as $item) {
        //
        //            }

        //        }

        $suppliers = Supplier::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $purchase->load('products', 'supplier', 'products.product', 'products.product.product_forms','executive');
        // dd($purchase->toArray());
        // $authInfo = User::with(['roles.permissions'])->where('id', 23)->first();
        // $count = 0;
        // foreach ($authInfo->roles as $role) {
        //     foreach ($role->permissions as $permission) {
        //         $count+=1;
        //     }
        // }
        // dd($count);
        return view('admin.purchase_temp.edit', compact('purchase','suppliers','users'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit(PurchaseTemp $purchase)
    {
        $suppliers = Supplier::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $purchase->load('products', 'supplier', 'products.product', 'products.product.product_forms','executive');
        // dd($purchase->toArray());
        return view('admin.purchase_temp.show', compact('purchase','suppliers','users'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(UpdatePurchaseTempRequest $request, PurchaseTemp $purchase)
    {
        abort_if(Gate::denies('Purchase_temp_editBy'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $status = PurchaseTemp::where('id', $purchase->id)->first();
        if($status->status==1)return redirect()->back()->with('success', 'Cant edit already approved.');
        $purchase->update($request->all());
        return redirect()->route('admin.purchase_temp.GetPurchaseTempProduct',$purchase->id);
    }
    function purchase_temp_qty_edit(Request $request, $id)
    {
        abort_if(Gate::denies('Purchase_temp_editBy'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        //  $authInfo = User::with(['roles.permissions'])->where('id', 23)->first();
        // $count = 0;
        // foreach ($authInfo->roles as $role) {
        // //     foreach ($role->permissions as $permission) {
        // //         $count+=1;
        // //     }
        // // }
        // // dd($count);
        
        $status = PurchaseTemp::where('id', $id)->first();
        if($status->status==1)return redirect()->back()->with('success', 'Cant edit already approved.');
        
        $purchase_line = PurchaseTempProduct::where('purchase_temp_id', $id)->where('product_id', $request->product_id)->first();
        if (is_null($purchase_line)) {
            return redirect()->back()->withErrors('No entry found');
        }
        if ((int)$request->new_qty === (int)$purchase_line->quantity && $request->new_price === $purchase_line->purchase_price) {
            return redirect()->back()->withErrors('No changes, provided new quantity and old values are same');
        }
        $oldQty = $purchase_line->quantity;
        $purchase_line->quantity = $request->new_qty;
        $purchase_line->purchase_price = $request->new_price;
        $purchase_line->save();
        $data = PurchaseTempProduct::where('purchase_temp_id', $id)->get();
        $total_price=0.00;
        foreach($data as $row){
            $total_price += $row->purchase_price * $row->quantity;
        }
        PurchaseTemp::where('id',$purchase_line->purchase_temp_id)->update(['amount'=>$total_price]);
        return redirect()->back()->with('success', 'Changes have been saved');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function approve($id)
    {
        abort_if(Gate::denies('Purchase_temp_editBy'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $purchaseTemp = PurchaseTemp::find($id);
        // $data = [
        //     'dates' => $purchaseTemp->dates,
        //     'voucher_no' => $purchaseTemp->voucher_no,
        //     'reference' =>  $purchaseTemp->reference,
        //     'executive_id' => $purchaseTemp->executive_id,
        //     'receiver_id' => Auth::id(),
        //     'supplier_id' => $purchaseTemp->supplier_id,
        //     'amount' => $purchaseTemp->amount,
        //     'paid' => $purchaseTemp->amount
        // ];

        // $purchase = Purchase::create($data);
        $purchase = new Purchase();
        $purchase->dates = $purchaseTemp->dates;
        $purchase->voucher_no = $purchaseTemp->voucher_no;
        $purchase->reference = $purchaseTemp->reference;
        $purchase->supplier_id = $purchaseTemp->supplier_id;
        $purchase->receiver_id = (int)Auth::id();
        $purchase->executive_id = $purchaseTemp->executive_id;
        $purchase->amount = $purchaseTemp->amount;
        $purchase->paid = $purchaseTemp->amount;
        $purchase->save();
        
        
        $purchaseTempProduct = PurchaseTemp::with('products')->find($id);
        $products = $purchaseTempProduct->products;
        //dd($products->toArray()[0]['id']);
        $products = $products->toArray();
        $notFoundProducts = [];
        foreach ($products as $product) {
           
                    // $product = (array) $product;
                     //dd($product);
                    if (is_null(Product::find($product['product_id']))) {
                        array_push($notFoundProducts, $product['product_id']);
                        continue;
                    };

                    $purchaseProduct = new PurchaseProduct();
                    $purchaseProduct->purchase_id = $purchase->id;
                    $purchaseProduct->product_id = $product['product_id'];
                    $purchaseProduct->quantity = $product['quantity'];
                    $purchaseProduct->purchase_price = $product['purchase_price'];
                    $purchaseProduct->save();
                    $stock = Stock::where('product_id', $product['product_id'])->first();
                    if ($stock) {
                        $stock->quantity = $stock->quantity + $product['quantity'];
                        $stock->purchase_date = date('Y-m-d');
                        if ($stock->unite_price > 0 && $stock->getRawOriginal('quantity') > 0) {
                            $stock->unite_price = (($stock->unite_price + $product['purchase_price']) / 2);
                        } else {
                            $stock->unite_price = $product['purchase_price'];
                        }
                        $stock->save();
                    } else {
                        $stock = new Stock();
                        $stock->purchase_date = date('Y-m-d');
                        $stock->product_id = $product['product_id'];
                        $stock->quantity = $product['quantity'];
                        $stock->unite_price = $product['purchase_price'];
                        $stock->save();
                    }
                    $realStock = RealStock::where('product_id', $product['product_id'])->first();
                    $opening_stock = $realStock->quantity;
                    $closing_stock;
                    $supplierId = $purchase->supplier_id;
                    $tod_date = Carbon::now()->format('Y-m-d');
                    $unit_price = $product['purchase_price'];
                    $quantity = $product['quantity'];
                    $value = $quantity * $unit_price;
                    $remarks = "Purchase";
                    if ($realStock) {
                        $realStock->quantity = $realStock->quantity + $product['quantity'];
                        $closing_stock = $realStock->quantity;
                        $realStock->purchase_date = date('Y-m-d');
                        if ($realStock->unite_price > 0 && $realStock->getRawOriginal('quantity') > 0) {
                            $realStock->unite_price = (($realStock->unite_price + $product['purchase_price']) / 2);
                        } else {
                            $realStock->unite_price = $product['purchase_price'];
                        }
                        $realStock->save();
                    } else {
                        $realStock = new RealStock();
                        $realStock->purchase_date = date('Y-m-d');
                        $realStock->product_id = $product['product_id'];
                        $realStock->quantity = $product['quantity'];
                        $closing_stock = $realStock->quantity;
                        $realStock->unite_price = $product['purchase_price'];
                        $realStock->save();
                    }
                    // Check column names match database schema
                    DB::table('product_ledger')->insert([
                        'product_id' => $product['id'],
                        'supplier_id' => $supplierId,
                        'opening_stock' => $opening_stock,
                        'closing_stock' => $closing_stock,
                        'date' => $tod_date,
                        'unit_price' => $unit_price,
                        'quantity' => $quantity,
                        'value' => $value,
                        'remarks' => $remarks,
                    ]);
                }
        //dd($notFoundProducts);
        //dd($purchase->id);
        // $purchaseTemp->update(['status' => 1]);
        // try{
        // $purchaseTemp->update(['approved_by' => 1]);
        // }catch(Exception $e){
        //     dd($e);
        // }
        // $purchaseTemp->update(['purchased_id' => 20]);
        
        DB::update('update purchase_temp set status = 1,approved_by = ?,purchased_id = ?  where id = ?', [Auth::id(), $purchase->id, $purchaseTemp->id]);
        return redirect()->back()->with('success', 'Approved');
    }
    public function uploadCsv(Request $request)
    {
        if ($request->has('file')) {
            $columns = [
                0 => "Product ID",
                1 => "Product Name ",
                2 => "Quantity",
                3 => "Purchase Price "
            ];
            $file  = $request->file('file');
            $data = array_map('str_getcsv', file($file->getRealPath()));
            $csv_data = array_slice($data, 1);
            $pIds = array_column($csv_data, 0);
            $products = Product::with(['manufacturing_company', 'product_forms', 'product_generics', 'stock'])
                ->whereIn('id', $pIds)->get()->map(function ($item) {
                    $stock = "";
                    if ($item->stock) {
                        $stock = '<span> Stock : ' . $item->stock->quantity . '</span>';
                    }
                    $name =  "<b>" . $item->product_forms->name . ' ' . $item->commercial_name . ' (' . $item->box_size . '
                     ' . $item->unit_type . ')</b><br>';
                    if ($item->product_generics) {
                        $name =  $name . $item->product_generics->name . '<br>';
                    }
                    if ($item->manufacturing_company) {
                        $name =  $name . $item->manufacturing_company->name . '<br>';
                    }
                    return [
                        "id" => $item->id,
                        "text" => $name . $stock,
                        "image" => $item->getFirstMediaUrl('photo'),
                        "mrp" => $item->mrp,
                        "commercial_name" => $item->commercial_name,
                        "sale_price" => $item->sale_price,
                        "discount" => $item->discount,
                        "strength" => $item->strength,
                        "box_size" => $item->box_size,
                        "unit_type" => $item->unit_type,
                        "product_limits" => $item->product_limits,
                        "manufacturing_company" => $item->manufacturing_company ? $item->manufacturing_company->name : '',
                        "product_forms" => $item->product_forms ? $item->product_forms->name : '',
                        "product_generics" => $item->product_generics ? $item->product_generics->name : '',
                        "stock" => $item->stock,

                    ];
                });
            dd($products);
            // return response()->json(view('admin.purchase.partials.selected_products',['products'=>$csv_data])->render());
        }
    }
}
