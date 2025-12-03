<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyPurchaseRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Models\Notification;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseProduct;
use App\Models\RealStock;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;


class PurchaseController extends Controller
{

    public function index(Request $request)
    {
        abort_if(Gate::denies('purchase_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        if ($request->ajax()) {
            $query = Purchase::with(['supplier', 'receiver', 'executive',
            'transactions'])
            ->latest('purchases.created_at')
            ->select(sprintf('%s.*', (new Purchase())->table));
            $table = Datatables::of($query);
            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');
            $table->editColumn('transactions',function($row){
                if($row->transactions->count() == 0) return null;
                $links = "";
                $row->transactions->map(function($trx) use(&$links){
                    $links .= "<a href=".route('admin.transaction.show',$trx->id)." target='_blank'>".$trx->id."</a>, ";
                });
                return rtrim($links,", ");
            });
            $table->editColumn('actions', function ($row) {
                $viewGate = 'purchase_show';
                $editGate = 'purchase_edit';
                $deleteGate = '';
                $crudRoutePart = 'purchase';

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
            $table->editColumn('voucher_no', function ($row) {
                return $row->voucher_no ? $row->voucher_no : '';
            });
            $table->editColumn('supplier_id', function ($row) {
                return $row->supplier_id ? $row->supplier->name : '';
            });
            $table->editColumn('receiver_id', function ($row) {
                return $row->receiver ? $row->receiver->name : '';
            });
            $table->editColumn('executive_id', function ($row) {
                return $row->executive ? $row->executive->name : '';
            });
            // $table->filterColumn('reference', function ($query, $keyword) {
            //     $query->where('reference','like', $keyword.'%');
            // });
            // $table->editColumn('reference', function ($row) {
            //     if($row->reference != NULL)
            //         return $row->reference;
            //     else return "N/A";
            // });
            
            $table->filterColumn('reference', function ($query, $keyword) {
                $query->where('reference', 'like', '%' . $keyword . '%');
            });
            
            $table->editColumn('reference', function ($row) {
                return $row->reference ?? 'N/A';
            });
            
            $table->editColumn('amount', function ($row) {
                return $row->amount ? $row->amount : '';
            });
            $table->editColumn('paid', function ($row) {
                return $row->paid ? $row->paid : '';
            });

            $table->rawColumns(['actions', 'placeholder','transactions']);

            return $table->make(true);
        }

        return view('admin.purchase.index');
    }



    public function create()
    {
        abort_if(Gate::denies('purchase_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $suppliers = Supplier::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $users = User::with(['roles'])->whereHas('roles', function ($query) {
            $query->where('id', 1);
        })->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $receivedBy = User::where('email','!=',null)->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        // dd($receivedBy);
        return view('admin.purchase.create', compact('suppliers', 'users','receivedBy'));
    }


    public function store(Request $request)
    {
        // return response(array(
        //         'status' => 'error',
        //         'message' => $request->products
        //     ), Response::HTTP_OK);
        if ($request->has('file') && $request->has('products')) {
            return response(array(
                'status' => 'error',
                'message' => "Can't add both files and products"
            ), Response::HTTP_OK);
        }
        try {
            DB::transaction(function () use ($request) {
                // $purchase = Purchase::create($request->all());
                $purchase = new Purchase();
                $purchase->dates = $request->dates;
                $purchase->voucher_no = $request->voucher_no;
                $purchase->reference = $request->reference;
                $purchase->supplier_id = $request->supplier_id;
                $purchase->receiver_id = (int)$request->receiver_id;
                // $purchase->executive_id = (int)auth()->id();
                $purchase->executive_id = (int)$request->executive_id;
                $purchase->quantity_total = $request->quantitytotal;
                $purchase->free_quantity_total = $request->freeqtytotal;
                $purchase->tp_total = $request->tptotal;
                $purchase->total_tp_total = $request->totaltptotal;
                $purchase->vat_total = $request->vattotal;
                $purchase->rdisc_total = $request->rdisctotal;
                $purchase->net_total = $request->nettotal;
                $purchase->sdisc_per = $request->sdisc;
                $purchase->mpodisc_per = $request->mpodisc;
                $purchase->sdisc_total = $request->sdisctotal;
                $purchase->mpodisc_total = $request->mpodisctotal;
                $purchase->final_val_total = $request->finalvaltotal;
                $purchase->paid = $request->finalvaltotal;
                $purchase->save();
                $allProducts = json_decode($request->products);
                $notFoundProducts = [];
                foreach ($allProducts as $product) {
                        $product = (array) $product;
                    if (is_null(Product::find($product['product_id']))) {
                        array_push($notFoundProducts, $product['product_id']);
                        continue;
                    };
                    $purchaseProduct = new PurchaseProduct();
                    $purchaseProduct->purchase_id = $purchase->id;
                    $purchaseProduct->product_id = $product['product_id'];
                    $purchaseProduct->quantity = $product['quantity'];
                    $purchaseProduct->free_quantity = $product['free_quantity'];
                    $purchaseProduct->tp = $product['tp'];
                    $purchaseProduct->total_tp = $product['total_tp'];
                    $purchaseProduct->total_quantity = $purchaseProduct->quantity + $purchaseProduct->free_quantity;
                    $purchaseProduct->vat_per = $product['vat_per'];
                    $purchaseProduct->vat_amount = $product['vat_amount'];
                    $purchaseProduct->rdisc_per = $product['rdisc_per'];
                    $purchaseProduct->rdisc_amount = $product['rdisc_amount'];
                    $purchaseProduct->net_value = $product['net_value'];
                    $purchaseProduct->sdisc_amount = $product['sdisc_value'];
                    $purchaseProduct->mpodisc_amount = $product['mpodisc_value'];
                    $purchaseProduct->final_amount = $product['final_value'];
                    $purchaseProduct->purchase_price = $product['unit_price'];
                    $purchaseProduct->save();
                    $stock = Stock::where('product_id', $product['product_id'])->first();
                    if ($stock) {
                        $stock->quantity = $stock->quantity + ($product['quantity'] + $product['free_quantity']);
                        $stock->purchase_date = date('Y-m-d');
                        $stock->unite_price = 0.00;
                        $stock->save();
                    } else {
                        $stock = new Stock();
                        $stock->purchase_date = date('Y-m-d');
                        $stock->product_id = $product['product_id'];
                        $stock->quantity = ($product['quantity'] + $product['free_quantity']);
                        $stock->unite_price = 0.00;
                        $stock->save();
                    }
                    $realStock = RealStock::where('product_id', $product['product_id'])->first();
                    $opening_stock = $realStock->quantity;
                    $closing_stock;
                    $supplierId = $request->supplier_id;
                    $tod_date = Carbon::now()->format('Y-m-d');
                    $unit_price = $product['unit_price'];
                    $quantity = $product['quantity'] + $product['free_quantity'];
                    $value = $quantity * $unit_price;
                    $remarks = "Purchase " . ($purchase->id ?? '');
                    if ($realStock) {
                        $realStock->quantity = $realStock->quantity + ($product['quantity'] + $product['free_quantity']);
                        $closing_stock = $realStock->quantity;
                        $realStock->purchase_date = date('Y-m-d');
                        if ($realStock->unite_price > 0 && $realStock->getRawOriginal('quantity') > 0) {
                            $realStock->unite_price = (($realStock->unite_price + $product['unit_price']) / 2);
                        } else {
                            $realStock->unite_price = $product['unit_price'];
                        }
                        $realStock->save();
                    } else {
                        $realStock = new RealStock();
                        $realStock->purchase_date = date('Y-m-d');
                        $realStock->product_id = $product['product_id'];
                        $realStock->quantity = $product['quantity'] + $product['free_quantity'];
                        $closing_stock = $realStock->quantity;
                        $realStock->unite_price = $product['unit_price'];
                        $realStock->save();
                    }
                    // Check column names match database schema
                    DB::table('product_ledger')->insert([
                        'product_id' => $product['product_id'],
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
                if (sizeof($notFoundProducts) > 0) {
                    $notification = new Notification;
                    $notification->name = "Purchase Operation Failed";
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
                'message' => $e->getMessage()
            ), Response::HTTP_OK);
        }
        return response(array(
            'status' => 'success',
            'message' => 'Purchase successfully Created'
        ), Response::HTTP_OK);
    }



    public function edit(purchase $purchase)
    {
        abort_if(Gate::denies('purchase_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $suppliers = Supplier::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        return view('admin.purchase.edit', compact('purchase', 'suppliers', 'users'));
    }

    public function update(UpdatePurchaseRequest $request, Purchase $purchase)
    {
        $purchase->update($request->all());
        return redirect()->route('admin.purchase.index');
    }

    public function show(purchase $purchase)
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


        $purchase->load('products', 'supplier', 'products.product', 'products.product.product_forms');
        // dd($purchase->toArray());
        return view('admin.purchase.show', compact('purchase'));
    }

    public function destroy(Purchase $purchase)
    {
        abort_if(Gate::denies('purchase_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $purchase->delete();

        return back();
    }

    public function massDestroy(MassDestroyPurchaseRequest $request)
    {
        Purchase::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function stockUpdate()
    {

        $purchase   = Purchase::whereBetween('id', [37, 38])->get();


        //        foreach ($purchase as $item) {
        //            $purchaseProduct = PurchaseProduct::where('purchase_id',$item->id)->get()->groupBy('product_id');
        //            foreach ( $purchaseProduct as $products) {
        //                foreach ($products as  $key => $product) {
        //                    if($key != 0){
        //                        PurchaseProduct::where('purchase_id',$item->id)->where('id',$product->id)->delete();
        //                    }
        //                }
        //            }
        //
        //            echo dd($purchaseProduct) ;
        //            echo "</br>";
        //            echo $item->id;
        //            echo "</br>";
        //        }
        //
        //        die();
        //
        //        var_dump($purchase);
        //
        //
        foreach ($purchase as $item) {
            $purchaseProduct = PurchaseProduct::where('purchase_id', $item->id)->get();
            foreach ($purchaseProduct as $item) {
                $stock = Stock::where('product_id', $item->product_id)->first();
                $stock->quantity = $stock->quantity + $item->quantity;
                if ($stock->unite_price == 0) {
                    $stock->unite_price = $item->purchase_price;
                } else {
                    $stock->unite_price = (($stock->unite_price + $item->purchase_price) / 2);
                }
                $stock->save();
            }
        }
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

    /**
     * Revert a purchase order
     */
    public function revertShow()
    {

        abort_if(Gate::denies('purchase_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $suppliers = Supplier::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $users = User::with(['roles'])->whereHas('roles', function ($query) {
            $query->where('id', 1);
        })->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        return view('admin.purchase.revert', compact('suppliers', 'users'));
    }

    public function revertStore(Request $request)
    {

        abort_if(Gate::denies('purchase_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        try {
            DB::transaction(function () use ($request) {
                $oldPurchase = Purchase::with('products')->where('id', $request->purchase_id)->first();
                if (is_null($oldPurchase)) {
                    return redirect()->back()->withErrors("NO RECORDS FOUND");
                }
                // dd($oldPurchase);
                $purchase = Purchase::create([
                    'dates' => date('Y-m-d'),
                    'voucher_no' => $oldPurchase->voucher_no . "-revert:" . $oldPurchase->id,
                    'supplier_id' => $oldPurchase->supplier_id,
                    'receiver_id' => $oldPurchase->receiver_id,
                    'executive_id' => $oldPurchase->executive_id,
                    'amount' => $oldPurchase->amount * -1,
                    'paid' => $oldPurchase->paid * -1,
                ]);
                $allProducts = $oldPurchase->products;

                $notFoundProducts = [];
                foreach ($allProducts as $product) {
                    if (is_null(Product::find($product->product_id))) {
                        array_push($notFoundProducts, $product->product_id);
                        continue;
                    };
                    $purchaseProduct = new PurchaseProduct();
                    $purchaseProduct->purchase_id = $purchase->id;
                    $purchaseProduct->product_id = $product->product_id;
                    $purchaseProduct->quantity = $product->quantity*-1;
                    $purchaseProduct->purchase_price = $product->purchase_price;
                    $purchaseProduct->save();
                    $stock = Stock::where('product_id', $product->product_id)->first();
                    if ($stock) {
                        $stock->quantity = $stock->quantity + $product->quantity*-1;
                        // $stock->purchase_date = date('Y-m-d');
                        // if ($stock->unite_price > 0 && $stock->getRawOriginal('quantity') > 0) {
                        //     $stock->unite_price = (($stock->unite_price + $product->purchase_price) / 2);
                        // } else {
                        //     $stock->unite_price = $product->purchase_price*-1;
                        // }
                        $stock->save();
                    } else {
                        $stock = new Stock();
                        $stock->purchase_date = date('Y-m-d');
                        $stock->product_id = $product['id'];
                        $stock->quantity = $product->quantity;
                        $stock->unite_price = $product->purchase_price;
                        $stock->save();
                    }
                    $realStock = RealStock::where('product_id', $product->product_id)->first();
                    if ($realStock) {
                        $realStock->quantity = $realStock->quantity + $product->quantity*-1;
                        $realStock->save();
                    } else {
                        $realStock = new RealStock();
                        $realStock->purchase_date = date('Y-m-d');
                        $realStock->product_id = $product['id'];
                        $realStock->quantity = $product->quantity;
                        $realStock->unite_price = $product->purchase_price;
                        $realStock->save();
                    }
                }
                if (sizeof($notFoundProducts) > 0) {
                    $notification = new Notification;
                    $notification->name = "Purchase Operation Failed";
                    $notification->description = "Products not found " . implode(", ", $notFoundProducts);
                    $notification->status = "Unread";
                    $notification->user_id = auth()->id();
                    $notification->save();
                }
            });
        } catch (\Exception $e) {
            DB::rollback();
            // echo $e;
            return response(array(
                'status' => 'error',
                'message' => $e
            ), Response::HTTP_OK);
        }
        return redirect(route('admin.purchase.index'));
    }
}
