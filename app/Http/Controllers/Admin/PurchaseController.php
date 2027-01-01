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
use App\Models\ManufacturingCompany;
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
            ->latest('purchases.dates')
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
                $editGate = '';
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
            
                if (is_numeric($row->reference)) {
            
                    $company = \App\Models\ManufacturingCompany::find($row->reference);
            
                    return $company ? $company->name : $row->reference;
                }
            
                return $row->reference;
            });
            // $table->editColumn('reference', function ($row) {
            //     return $row->reference ?? 'N/A';
            // });
            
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
        $references = ManufacturingCompany::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $users = User::with(['roles'])->whereHas('roles', function ($query) {
            $query->where('id', 1);
        })->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $receivedBy = User::where('email','!=',null)->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        // dd($receivedBy);
        return view('admin.purchase.create', compact('suppliers', 'users','receivedBy','references'));
    }


    public function store_old(Request $request)
    {
        // return response(array(
        //         'status' => 'error',
        //         'message' => $request->products
        //     ), Response::HTTP_OK);
        
        ini_set('memory_limit', '512M');
        set_time_limit(300);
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
                    $purchaseProduct->sdisc_per = $product['sdisc_per'];
                    $purchaseProduct->sdisc_amount = $product['sdisc_value'];
                    $purchaseProduct->mpodisc_amount = $product['mpodisc_value'];
                    $purchaseProduct->tk_dis_amount = $product['tk_dis_amount'];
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


    // public function store(Request $request)
    // {
    //     // return response(array(
    //     //         'status' => 'error',
    //     //         'message' => $request->products
    //     //     ), Response::HTTP_OK);
        
    //     ini_set('memory_limit', '512M');
    //     set_time_limit(300);
    //     if ($request->has('file') && $request->has('products')) {
    //         return response(array(
    //             'status' => 'error',
    //             'message' => "Can't add both files and products"
    //         ), Response::HTTP_OK);
    //     }
    //     $allProducts = [];
    //     if ($request->hasFile('file')) 
    //     {
        
    //         $file = $request->file('file');
        
    //         if (!$file->isValid()) {
    //             throw new \Exception('Uploaded CSV file is not valid.');
    //         }
            
    //         $path = $file->getRealPath();
        
    //         $rows = array_map(
    //             'str_getcsv',
    //             file($path)
    //         );
        
    //         // Remove empty rows
    //         $rows = array_filter($rows, function ($row) {
    //             return !empty(array_filter($row));
    //         });
        
    //         // First row = header
    //         $header = array_shift($rows);
        
    //         // Normalize header
    //         $header = array_map(function ($value) {
    //             return strtolower(trim($value));
    //         }, $header);
        
    //         // Find column positions
    //         $productIdIndex = array_search('product_id', $header);
    //         $tpIndex        = array_search('tp', $header);
    //         $quantityIndex  = array_search('quantity', $header);
        
    //         // Validate required columns
    //         if (
    //             $productIdIndex === false ||
    //             $tpIndex === false ||
    //             $quantityIndex === false
    //         ) {
    //             throw new \Exception(
    //                 'CSV must contain product_id, tp and quantity columns.'
    //             );
    //         }
        
    //         /*
    //         |--------------------------------------------------------------------------
    //         | Convert CSV rows
    //         |--------------------------------------------------------------------------
    //         */
        
    //         foreach ($rows as $row) {
        
    //             $productId = trim(
    //                 $row[$productIdIndex] ?? ''
    //             );
        
    //             $tp = (float) (
    //                 $row[$tpIndex] ?? 0.00
    //             );
        
    //             $quantity = (int) (
    //                 $row[$quantityIndex] ?? 0
    //             );
        
    //             // Skip empty product
    //             // if ($productId === '') {
    //             //     continue;
    //             // }
    //             if ($productId === '' || $quantity <= 0) {
    //                 continue;
    //             }
        
    //             $allProducts[] = [
        
    //                 // CSV data
    //                 'product_id' => $productId,
    //                 'tp'         => $tp,
    //                 'quantity'   => $quantity,
    //                 // Everything else = 0
    //                 'free_quantity' => 0,
    //                 'total_tp' => $tp * $quantity,
    //                 'vat_per' => 0.00,
    //                 'vat_amount' => 0.00,
    //                 'rdisc_per' => 0.00,
    //                 'rdisc_amount' => 0.00,
    //                 'net_value' => $tp * $quantity,
    //                 'sdisc_per' => 0.00,
    //                 'sdisc_value' => 0.00,
    //                 'mpodisc_value' => 0.00,
    //                 'tk_dis_amount' => 0.00,
    //                 'final_value' => $tp * $quantity,
    //                 'unit_price' => $tp,
    //             ];
    //         }
    //         // dd($allProducts);
    //     }
    //     else{
    //         $allProducts = json_decode($request->products);
    //     }
        
    //     try {
    //         DB::transaction(function () use ($request,$allProducts) {
    //             // $purchase = Purchase::create($request->all());
    //             $purchase = new Purchase();
    //             $purchase->dates = $request->dates;
    //             $purchase->voucher_no = $request->voucher_no;
    //             $purchase->reference = $request->reference;
    //             $purchase->supplier_id = $request->supplier_id;
    //             $purchase->receiver_id = (int)$request->receiver_id;
    //             // $purchase->executive_id = (int)auth()->id();
    //             $purchase->executive_id = (int)$request->executive_id;
    //             // $purchase->quantity_total = $request->quantitytotal;
    //             $purchase->free_quantity_total = $request->freeqtytotal ?? 0;
    //             // $purchase->tp_total = $request->tptotal;
    //             // $purchase->total_tp_total = $request->totaltptotal;
    //             $purchase->vat_total = $request->vattotal ?? 0.00;
    //             $purchase->rdisc_total = $request->rdisctotal ?? 0.00;
    //             // $purchase->net_total = $request->nettotal ?? 0.00;
    //             $purchase->sdisc_per = $request->sdisc ?? 0.00;
    //             $purchase->mpodisc_per = $request->mpodisc ?? 0.00;
    //             $purchase->sdisc_total = $request->sdisctotal ?? 0.00;
    //             $purchase->mpodisc_total = $request->mpodisctotal ?? 0.00;
    //             // $purchase->final_val_total = $request->finalvaltotal;
    //             // $purchase->paid = $request->finalvaltotal;
                
    //             if ($request->hasFile('file')) {
    //                 $purchase->quantity_total = collect($allProducts)
    //                     ->sum('quantity');
    //                 $purchase->paid = collect($allProducts)
    //                     ->sum('total_tp');
    //             $purchase->total_tp_total = collect($allProducts)
    //                     ->sum('total_tp');
    //             $purchase->final_val_total = collect($allProducts)
    //                     ->sum('total_tp');
    //             $purchase->tp_total = collect($allProducts)
    //                     ->sum('tp');
    //             $purchase->net_total = collect($allProducts)
    //                     ->sum('total_tp');
    //             } else {
    //                 $purchase->paid = $request->finalvaltotal;
    //                 $purchase->total_tp_total = $request->totaltptotal;
    //                 $purchase->final_val_total = $request->finalvaltotal;
    //                 $purchase->quantity_total = $request->quantitytotal;
    //                 $purchase->tp_total = $request->tptotal;
    //                 $purchase->net_total = $request->nettotal;
    //             }
    //             $purchase->save();
                
    //             $notFoundProducts = [];
    //             foreach ($allProducts as $product) {
    //                     $product = (array) $product;
    //                 if (is_null(Product::find($product['product_id']))) {
    //                     array_push($notFoundProducts, $product['product_id']);
    //                     continue;
    //                 };
    //                 $purchaseProduct = new PurchaseProduct();
    //                 $purchaseProduct->purchase_id = $purchase->id;
    //                 $purchaseProduct->product_id = $product['product_id'];
    //                 $purchaseProduct->quantity = $product['quantity'];
    //                 $purchaseProduct->free_quantity = $product['free_quantity'];
    //                 $purchaseProduct->tp = $product['tp'];
    //                 $purchaseProduct->total_tp = $product['total_tp'];
    //                 $purchaseProduct->total_quantity = $purchaseProduct->quantity + $purchaseProduct->free_quantity;
    //                 $purchaseProduct->vat_per = $product['vat_per'];
    //                 $purchaseProduct->vat_amount = $product['vat_amount'];
    //                 $purchaseProduct->rdisc_per = $product['rdisc_per'];
    //                 $purchaseProduct->rdisc_amount = $product['rdisc_amount'];
    //                 $purchaseProduct->net_value = $product['net_value'];
    //                 $purchaseProduct->sdisc_per = $product['sdisc_per'];
    //                 $purchaseProduct->sdisc_amount = $product['sdisc_value'];
    //                 $purchaseProduct->mpodisc_amount = $product['mpodisc_value'];
    //                 $purchaseProduct->tk_dis_amount = $product['tk_dis_amount'];
    //                 $purchaseProduct->final_amount = $product['final_value'];
    //                 $purchaseProduct->purchase_price = $product['unit_price'];
    //                 $purchaseProduct->save();
    //                 $stock = Stock::where('product_id', $product['product_id'])->first();
    //                 if ($stock) {
    //                     $stock->quantity = $stock->quantity + ($product['quantity'] + $product['free_quantity']);
    //                     $stock->purchase_date = date('Y-m-d');
    //                     $stock->unite_price = 0.00;
    //                     $stock->save();
    //                 } else {
    //                     $stock = new Stock();
    //                     $stock->purchase_date = date('Y-m-d');
    //                     $stock->product_id = $product['product_id'];
    //                     $stock->quantity = ($product['quantity'] + $product['free_quantity']);
    //                     $stock->unite_price = 0.00;
    //                     $stock->save();
    //                 }
    //                 $realStock = RealStock::where('product_id', $product['product_id'])->first();
    //                 $opening_stock = $realStock->quantity;
    //                 $closing_stock;
    //                 $supplierId = $request->supplier_id;
    //                 $tod_date = Carbon::now()->format('Y-m-d');
    //                 $unit_price = $product['unit_price'];
    //                 $quantity = $product['quantity'] + $product['free_quantity'];
    //                 $value = $quantity * $unit_price;
    //                 $remarks = "Purchase " . ($purchase->id ?? '');
    //                 if ($realStock) {
    //                     $realStock->quantity = $realStock->quantity + ($product['quantity'] + $product['free_quantity']);
    //                     $closing_stock = $realStock->quantity;
    //                     $realStock->purchase_date = date('Y-m-d');
    //                     if ($realStock->unite_price > 0 && $realStock->getRawOriginal('quantity') > 0) {
    //                         $realStock->unite_price = (($realStock->unite_price + $product['unit_price']) / 2);
    //                     } else {
    //                         $realStock->unite_price = $product['unit_price'];
    //                     }
    //                     $realStock->save();
    //                 } else {
    //                     $realStock = new RealStock();
    //                     $realStock->purchase_date = date('Y-m-d');
    //                     $realStock->product_id = $product['product_id'];
    //                     $realStock->quantity = $product['quantity'] + $product['free_quantity'];
    //                     $closing_stock = $realStock->quantity;
    //                     $realStock->unite_price = $product['unit_price'];
    //                     $realStock->save();
    //                 }
    //                 // Check column names match database schema
    //                 DB::table('product_ledger')->insert([
    //                     'product_id' => $product['product_id'],
    //                     'supplier_id' => $supplierId,
    //                     'opening_stock' => $opening_stock,
    //                     'closing_stock' => $closing_stock,
    //                     'date' => $tod_date,
    //                     'unit_price' => $unit_price,
    //                     'quantity' => $quantity,
    //                     'value' => $value,
    //                     'remarks' => $remarks,
    //                 ]);
    //             }
    //             if (sizeof($notFoundProducts) > 0) {
    //                 $notification = new Notification;
    //                 $notification->name = "Purchase Operation Failed";
    //                 $notification->description = "Products not found " . implode(", ", $notFoundProducts);
    //                 $notification->status = "Unread";
    //                 $notification->user_id = auth()->id();
    //                 $notification->save();
    //             }
    //         });
    //     } catch (\Exception $e) {
    //         DB::rollback();
    //         return response(array(
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ), Response::HTTP_OK);
    //     }
    //     return response(array(
    //         'status' => 'success',
    //         'message' => 'Purchase successfully Created'
    //     ), Response::HTTP_OK);
    // }

    public function store(Request $request)
    {
        ini_set('memory_limit', '512M');
        set_time_limit(300);

        if ($request->has('file') && $request->has('products')) {
            return response([
                'status' => 'error',
                'message' => "Can't add both files and products"
            ], Response::HTTP_OK);
        }

        $allProducts = [];

        /*
        |--------------------------------------------------------------------------
        | CSV / JSON Processing
        |--------------------------------------------------------------------------
        */

        if ($request->hasFile('file')) {

            $file = $request->file('file');

            if (!$file->isValid()) {
                throw new \Exception('Uploaded CSV file is not valid.');
            }

            $path = $file->getRealPath();

            $rows = array_map('str_getcsv', file($path));

            $rows = array_filter($rows, function ($row) {
                return !empty(array_filter($row));
            });

            $header = array_shift($rows);

            $header = array_map(function ($value) {
                return strtolower(trim($value));
            }, $header);

            $productIdIndex = array_search('product_id', $header);
            $tpIndex = array_search('tp', $header);
            $quantityIndex = array_search('quantity', $header);

            if (
                $productIdIndex === false ||
                $tpIndex === false ||
                $quantityIndex === false
            ) {
                throw new \Exception(
                    'CSV must contain product_id, tp and quantity columns.'
                );
            }

            foreach ($rows as $row) {

                $productId = trim($row[$productIdIndex] ?? '');
                $tp = (float) ($row[$tpIndex] ?? 0.00);
                $quantity = (int) ($row[$quantityIndex] ?? 0);

                if ($productId === '' || $quantity <= 0) {
                    continue;
                }

                $totalTp = $tp * $quantity;

                $allProducts[] = [
                    'product_id'    => $productId,
                    'tp'            => $tp,
                    'quantity'      => $quantity,
                    'free_quantity' => 0,
                    'total_tp'      => $totalTp,
                    'vat_per'       => 0.00,
                    'vat_amount'    => 0.00,
                    'rdisc_per'     => 0.00,
                    'rdisc_amount'  => 0.00,
                    'net_value'     => $totalTp,
                    'sdisc_per'     => 0.00,
                    'sdisc_value'   => 0.00,
                    'mpodisc_value' => 0.00,
                    'tk_dis_amount' => 0.00,
                    'final_value'   => $totalTp,
                    'unit_price'    => $tp,
                ];
            }

        } else {

            $allProducts = json_decode($request->products);
        }

        try {

            DB::transaction(function () use ($request, $allProducts) {

                $products = collect($allProducts)->map(function ($product) {
                    return (array) $product;
                });

                /*
                |--------------------------------------------------------------------------
                | 1. Purchase Header
                |--------------------------------------------------------------------------
                */

                $purchase = new Purchase();

                $purchase->dates = $request->dates;
                $purchase->voucher_no = $request->voucher_no;
                $purchase->reference = $request->reference;
                $purchase->supplier_id = $request->supplier_id;

                $purchase->receiver_id = (int) $request->receiver_id;
                $purchase->executive_id = (int) $request->executive_id;

                $purchase->free_quantity_total = $request->freeqtytotal ?? 0;
                $purchase->vat_total = $request->vattotal ?? 0.00;
                $purchase->rdisc_total = $request->rdisctotal ?? 0.00;

                $purchase->sdisc_per = $request->sdisc ?? 0.00;
                $purchase->mpodisc_per = $request->mpodisc ?? 0.00;

                $purchase->sdisc_total = $request->sdisctotal ?? 0.00;
                $purchase->mpodisc_total = $request->mpodisctotal ?? 0.00;

                if ($request->hasFile('file')) {

                    $totalTp = $products->sum('total_tp');

                    $purchase->quantity_total = $products->sum('quantity');
                    $purchase->paid = $totalTp;
                    $purchase->total_tp_total = $totalTp;
                    $purchase->final_val_total = $totalTp;
                    $purchase->tp_total = $products->sum('tp');
                    $purchase->net_total = $totalTp;

                } else {

                    $purchase->paid = $request->finalvaltotal;
                    $purchase->total_tp_total = $request->totaltptotal;
                    $purchase->final_val_total = $request->finalvaltotal;
                    $purchase->quantity_total = $request->quantitytotal;
                    $purchase->tp_total = $request->tptotal;
                    $purchase->net_total = $request->nettotal;
                }

                $purchase->save();

                /*
                |--------------------------------------------------------------------------
                | 2. Bulk Fetch Products & Stocks
                |--------------------------------------------------------------------------
                */

                $productIds = $products
                    ->pluck('product_id')
                    ->unique()
                    ->values()
                    ->all();

                $existingProducts = Product::whereKey($productIds)
                    ->get()
                    ->keyBy(function ($product) {
                        return $product->getKey();
                    });

                $stocks = Stock::whereIn('product_id', $productIds)
                    ->get()
                    ->groupBy('product_id')
                    ->map(function ($rows) {
                        return $rows->first();
                    });

                $realStocks = RealStock::whereIn('product_id', $productIds)
                    ->get()
                    ->groupBy('product_id')
                    ->map(function ($rows) {
                        return $rows->first();
                    });

                /*
                |--------------------------------------------------------------------------
                | 3. Bulk Data Arrays
                |--------------------------------------------------------------------------
                */

                $purchaseProductRows = [];
                $stockRows = [];
                $realStockRows = [];
                $ledgerRows = [];

                $notFoundProducts = [];

                $now = now();
                $purchaseProductModel = new PurchaseProduct();

                /*
                |--------------------------------------------------------------------------
                | 4. Process Products
                |--------------------------------------------------------------------------
                */

                foreach ($products as $product) {

                    $productId = $product['product_id'];

                    if (!$existingProducts->has($productId)) {

                        $notFoundProducts[] = $productId;

                        continue;
                    }

                    $quantity = $product['quantity']
                        + $product['free_quantity'];

                    /*
                    |--------------------------------------------------------------------------
                    | Purchase Product Bulk Insert Data
                    |--------------------------------------------------------------------------
                    */

                    $purchaseProductRow = [

                        'purchase_id'    => $purchase->id,
                        'product_id'     => $productId,
                        'quantity'       => $product['quantity'],
                        'free_quantity'  => $product['free_quantity'],
                        'tp'             => $product['tp'],
                        'total_tp'       => $product['total_tp'],
                        'total_quantity' => $quantity,

                        'vat_per'        => $product['vat_per'],
                        'vat_amount'     => $product['vat_amount'],

                        'rdisc_per'      => $product['rdisc_per'],
                        'rdisc_amount'   => $product['rdisc_amount'],

                        'net_value'      => $product['net_value'],

                        'sdisc_per'      => $product['sdisc_per'],
                        'sdisc_amount'   => $product['sdisc_value'],

                        'mpodisc_amount' => $product['mpodisc_value'],
                        'tk_dis_amount'  => $product['tk_dis_amount'],

                        'final_amount'   => $product['final_value'],
                        'purchase_price' => $product['unit_price'],
                    ];

                    // Preserve standard model timestamp columns
                    if ($purchaseProductModel->usesTimestamps()) {

                        if ($purchaseProductModel->getCreatedAtColumn()) {
                            $purchaseProductRow[
                                $purchaseProductModel->getCreatedAtColumn()
                            ] = $now;
                        }

                        if ($purchaseProductModel->getUpdatedAtColumn()) {
                            $purchaseProductRow[
                                $purchaseProductModel->getUpdatedAtColumn()
                            ] = $now;
                        }
                    }

                    $purchaseProductRows[] = $purchaseProductRow;

                    /*
                    |--------------------------------------------------------------------------
                    | Stock Calculation
                    |--------------------------------------------------------------------------
                    */

                    $stock = $stocks->get($productId);

                    if (!$stock) {

                        $stock = new Stock();

                        $stock->product_id = $productId;
                        $stock->quantity = 0;

                        // Same product repeated হলে একই stock ব্যবহার হবে
                        $stocks->put($productId, $stock);
                    }

                    $stock->quantity = $stock->quantity + $quantity;
                    $stock->purchase_date = date('Y-m-d');
                    $stock->unite_price = 0.00;

                    // Final stock data for bulk upsert
                    $stockRows[$productId] = [

                        'id'            => $stock->getKey(),
                        'product_id'    => $productId,
                        'quantity'      => $stock->quantity,
                        'purchase_date' => $stock->purchase_date,
                        'unite_price'   => $stock->unite_price,

                    ];

                    /*
                    |--------------------------------------------------------------------------
                    | RealStock Calculation
                    |--------------------------------------------------------------------------
                    */

                    $realStock = $realStocks->get($productId);

                    $opening_stock = $realStock->quantity ?? 0;

                    $unit_price = $product['unit_price'];

                    if ($realStock) {

                        $realStock->quantity =
                            $realStock->quantity + $quantity;

                        // Original price averaging logic
                        if (
                            $realStock->unite_price > 0 &&
                            $realStock->getRawOriginal('quantity') > 0
                        ) {
                            $realStock->unite_price = (
                                $realStock->unite_price + $unit_price
                            ) / 2;
                            $realStock->real_value = (($realStock->getRawOriginal('quantity') * $realStock->getRawOriginal('unite_price'))
                                                        + ($quantity * $unit_price))/($realStock->getRawOriginal('quantity') + $quantity);
                            $realStock->prev_unit_price = $realStock->getRawOriginal('unite_price');

                        } else {
                            $realStock->unite_price = $unit_price;
                            $realStock->real_value = $unit_price;
                            $realStock->prev_unit_price = $realStock->getRawOriginal('unite_price');

                        }

                    } else {

                        $realStock = new RealStock();

                        $realStock->product_id = $productId;
                        $realStock->quantity = $quantity;
                        $realStock->unite_price = $unit_price;
                        $realStock->real_value = $unit_price;
                        $realStock->prev_unit_price = $realStock->getRawOriginal('unite_price');
                        $realStocks->put($productId, $realStock);
                    }

                    $realStock->purchase_date = date('Y-m-d');

                    $closing_stock = $realStock->quantity;

                    // Final RealStock data for bulk upsert
                    $realStockRows[$productId] = [

                        'id'            => $realStock->getKey(),
                        'product_id'    => $productId,
                        'quantity'      => $realStock->quantity,
                        'purchase_date' => $realStock->purchase_date,
                        'unite_price'   => $realStock->unite_price,
                        'real_value'    => $realStock->real_value,
                        'prev_unit_price' => $realStock->prev_unit_price,
                    ];

                    // Repeated product-এর পরবর্তী calculation-এর জন্য
                    $realStock->syncOriginal();

                    /*
                    |--------------------------------------------------------------------------
                    | Product Ledger Bulk Insert Data
                    |--------------------------------------------------------------------------
                    */

                    $supplierId = $request->supplier_id;
                    $tod_date = Carbon::now()->format('Y-m-d');

                    $value = $quantity * $unit_price;
                    $remarks = "Purchase " . $purchase->id;

                    $ledgerRows[] = [

                        'product_id'    => $productId,
                        'supplier_id'   => $supplierId,

                        'opening_stock' => $opening_stock,
                        'closing_stock' => $closing_stock,

                        'date'          => $tod_date,
                        'unit_price'    => $unit_price,
                        'quantity'      => $quantity,
                        'value'         => $value,
                        'remarks'       => $remarks,

                    ];
                }

                /*
                |--------------------------------------------------------------------------
                | 5. Purchase Products - Bulk Insert
                |--------------------------------------------------------------------------
                */

                if (!empty($purchaseProductRows)) {

                    PurchaseProduct::insert($purchaseProductRows);
                }

                /*
                |--------------------------------------------------------------------------
                | 6. Stock - Bulk Upsert
                |--------------------------------------------------------------------------
                */

                if (!empty($stockRows)) {

                    Stock::upsert(
                        array_values($stockRows),

                        ['id'],

                        [
                            'quantity',
                            'purchase_date',
                            'unite_price',
                        ]
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | 7. RealStock - Bulk Upsert
                |--------------------------------------------------------------------------
                */

                if (!empty($realStockRows)) {

                    RealStock::upsert(
                        array_values($realStockRows),

                        ['id'],

                        [
                            'quantity',
                            'purchase_date',
                            'unite_price',
                            'real_value',
                            'prev_unit_price',
                        ]
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | 8. Product Ledger - Bulk Insert
                |--------------------------------------------------------------------------
                */

                if (!empty($ledgerRows)) {

                    DB::table('product_ledger')->insert($ledgerRows);
                }

                /*
                |--------------------------------------------------------------------------
                | 9. Missing Product Notification
                |--------------------------------------------------------------------------
                */

                if (count($notFoundProducts) > 0) {

                    $notification = new Notification();

                    $notification->name = "Purchase Operation Failed";

                    $notification->description =
                        "Products not found " .
                        implode(", ", $notFoundProducts);

                    $notification->status = "Unread";
                    $notification->user_id = auth()->id();

                    $notification->save();
                }

            });

        } catch (\Exception $e) {

            return response([
                'status' => 'error',
                'message' => $e->getMessage()
            ], Response::HTTP_OK);
        }

        return response([
            'status' => 'success',
            'message' => 'Purchase successfully Created'
        ], Response::HTTP_OK);
    }



    public function edit(purchase $purchase)
    {
        abort_if(Gate::denies('purchase_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $suppliers = Supplier::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $users = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
        return view('admin.purchase.edit', compact('purchase', 'suppliers', 'users'));
    }

    public function update1(UpdatePurchaseRequest $request, Purchase $purchase)
    {
    //             return response(array(
    //         'status' => 'success',
    //         'message' => $request->all()
    //     ), Response::HTTP_OK);
    //     $purchase->update($request->all());
    //     return redirect()->route('admin.purchase.index');

    }
    public function update_old(UpdatePurchaseRequest $request, Purchase $purchase)
    {
        // dd($request->products);
        // dd($purchase->products()->get());
        DB::beginTransaction();
    
        try {
            // 1️⃣ Update Purchase table
            $purchase->update([
                'dates' => $request->dates,
                'voucher_no' => $request->voucher_no,
                'reference' => $request->reference,
                'supplier_id' => $request->supplier_id,
                'executive_id' => $request->executive_id,
                'receiver_id' => $request->receiver_id,
                'quantity_total' => $request->quantity_total,
                'free_quantity_total' => $request->free_quantity_total,
                'tp_total' => $request->tp_total,
                'total_tp_total' => $request->total_tp_total,
                'vat_total' => $request->vat_total,
                'rdisc_total' => $request->rdisc_total,
                'net_total' => $request->net_total,
                'sdisc_total' => $request->sdisc_total,
                'mpodisc_per' => $request->mpodisc_per,
                'mpodisc_total' => $request->mpodisc_total,
                'final_val_total' => $request->final_val_total,
                'paid' => $request->final_val_total,
            ]);
    
            // 2️⃣ Get previous products
            // $prevProducts = $purchase->products()->get()->keyBy('product_id');
            $prevProducts = $purchase->products()
                ->get()
                ->mapWithKeys(function ($item) {
                    return [(int)$item->product_id => $item];
                });
            
            foreach ($prevProducts as $productId => $prevProduct) {
                $totalQty = $prevProduct->total_quantity;
            
                // Reduce from stocks table
                DB::table('stock')->where('product_id', $productId)
                    ->decrement('quantity', $totalQty);
            
                // Reduce from real_stocks table
                $realStock = DB::table('real_stocks')->where('product_id', $productId)->first();
                if ($realStock) {
                    $newQty = $realStock->quantity - $totalQty;
            
                    // Get 2nd last purchase price (previous purchase) if exists, otherwise 0
                    $previousPurchase = PurchaseProduct::where('product_id', $productId)
                        ->where('purchase_id', '<>', $purchase->id)
                        ->orderByDesc('created_at')
                        ->first();
            
                    $unitPrice = $previousPurchase ? $previousPurchase->purchase_price : 0.00;
            
                    DB::table('real_stocks')->where('product_id', $productId)
                        ->update([
                            'quantity' => $newQty,
                            'unite_price' => $unitPrice
                        ]);
                }
            }
    
            // 3️⃣ Process updated products
            // $updatedProducts = collect($request->products)->keyBy('product_id');
            $updatedProducts = collect($request->products)
                ->map(function($item) {
                    $item['product_id'] = (int) $item['product_id']; // ensure integer
                    return $item;
                })
                ->keyBy('product_id');
            // 4️⃣ Handle deleted products (products in previous purchase but not in updated)
            $deletedProducts = $prevProducts->diffKeys($updatedProducts);
            
            dd(count($deletedProducts));
            foreach ($deletedProducts as $productId => $prevProduct) {
                $purchase->products()->where('product_id', $productId)->delete();
            }
            //  dd($updatedProducts[57]);
            // dd($updatedProducts->get(14003));
            // 5️⃣ Add/update new products
            foreach ($updatedProducts as $productId => $prodData) {
    
                $totalQty = $prodData['total_quantity'];
                $pp = $prodData['purchase_price'];
                // New product: increment stock
                DB::table('stock')->where('product_id', $productId)
                    ->increment('quantity', $totalQty);

                // Update or create real_stock
                $realStock = DB::table('real_stocks')->where('product_id', $productId)->first();
                if ($realStock) {
                    $newQty = $realStock->quantity + $totalQty;
                    $unitPrice = $pp;
                    DB::table('real_stocks')->where('product_id', $productId)
                        ->update(['quantity' => $newQty, 'unite_price' => $unitPrice]);
                } else {
                    DB::table('real_stocks')->insert([
                        'product_id' => $productId,
                        'quantity' => $totalQty,
                        'unite_price' => $pp
                    ]);
                }
                PurchaseProduct::updateOrCreate(
                    [
                        'purchase_id' => $purchase->id,
                        'product_id'  => $productId
                    ],
                    $prodData
                );
            }
    
            DB::commit();
    
            return response([
                'status' => 'success',
                'message' => $updatedProducts
            ], Response::HTTP_OK);
    
        } catch (\Exception $e) {
            DB::rollBack();
    
            return response([
                'status' => 'error',
                'message' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    // public function update(UpdatePurchaseRequest $request, Purchase $purchase)
    // {
    //     DB::beginTransaction();
    
    //     try {
    //         // 1️⃣ Update Purchase table
    //         $purchase->update([
    //             'dates' => $request->dates,
    //             'voucher_no' => $request->voucher_no,
    //             'reference' => $request->reference,
    //             'supplier_id' => $request->supplier_id,
    //             'executive_id' => $request->executive_id,
    //             'receiver_id' => $request->receiver_id,
    //             'quantity_total' => $request->quantity_total,
    //             'free_quantity_total' => $request->free_quantity_total,
    //             'tp_total' => $request->tp_total,
    //             'total_tp_total' => $request->total_tp_total,
    //             'vat_total' => $request->vat_total,
    //             'rdisc_total' => $request->rdisc_total,
    //             'net_total' => $request->net_total,
    //             'sdisc_total' => $request->sdisc_total,
    //             'mpodisc_per' => $request->mpodisc_per,
    //             'mpodisc_total' => $request->mpodisc_total,
    //             'final_val_total' => $request->final_val_total,
    //             'paid' => $request->final_val_total,
    //         ]);
    
    //         // 2️⃣ Get previous products (integer-keyed)
    //         $prevProducts = $purchase->products()
    //             ->get()
    //             ->mapWithKeys(function ($item) {
    //                 return [(int) $item->product_id => $item];
    //             });
    
    //         // 3️⃣ Process updated products (integer-keyed)
    //       $updatedProducts = collect($request->products)
    //             ->map(function($item) {
    //                 $item['product_id'] = (int) $item['product_id'];
    //                 return $item;
    //             })
    //             ->keyBy('product_id');
    //         $prevKeys = $prevProducts->keys()->all();
    //         $updatedKeys = $updatedProducts->keys()->all();
            
    //         dd([
    //             'prevKeys' => $prevKeys,
    //             'updatedKeys' => $updatedKeys,
    //         ]);
    //         // 4️⃣ Handle deleted products (only truly deleted)
    //         $deletedIds = array_diff($prevProducts->keys()->all(), $updatedProducts->keys()->all());
    //         // dd(count($deletedIds));
    //         foreach ($deletedIds as $productId) {
    //             $deletedProduct = $prevProducts->get($productId);
    //             // Reduce stock
    //             DB::table('stock')->where('product_id', $productId)
    //                 ->decrement('quantity', $deletedProduct->total_quantity);
                
    //             $realStock = DB::table('real_stocks')->where('product_id', $productId)->first();
    //             if ($realStock) {
    //                 $newQty = $realStock->quantity - $deletedProduct->total_quantity;
    
    //                 // Get previous purchase price
    //                 $prevPurchase = PurchaseProduct::where('product_id', $productId)
    //                     ->where('purchase_id', '<>', $purchase->id)
    //                     ->orderByDesc('created_at')
    //                     ->first();
    //                 $unitPrice = $prevPurchase ? $prevPurchase->purchase_price : 0.00;
    
    //                 DB::table('real_stocks')->where('product_id', $productId)
    //                     ->update([
    //                         'quantity' => $newQty,
    //                         'unite_price' => $unitPrice
    //                     ]);
    //             }
    
    //             // Delete the product from purchase_products
    //             $purchase->products()->where('product_id', $productId)->delete();
    //         }
    
    //         // 5️⃣ Add or update products
    //         foreach ($updatedProducts as $productId => $prodData) {
    //             $totalQty = $prodData['total_quantity'];
    //             $pp = $prodData['purchase_price'];
    
    //             // If product existed before, reduce previous stock first
    //             if ($prevProducts->has($productId)) {
    //                 $prevQty = $prevProducts->get($productId)->total_quantity;
    //                 DB::table('stock')->where('product_id', $productId)
    //                     ->decrement('quantity', $prevQty);
    
    //                 $realStock = DB::table('real_stocks')->where('product_id', $productId)->first();
    //                 if ($realStock) {
    //                     $newQty = $realStock->quantity - $prevQty;
    //                     $prevPurchase = PurchaseProduct::where('product_id', $productId)
    //                         ->where('purchase_id', '<>', $purchase->id)
    //                         ->orderByDesc('created_at')
    //                         ->first();
    //                     $unitPrice = $prevPurchase ? $prevPurchase->purchase_price : 0.00;
    
    //                     DB::table('real_stocks')->where('product_id', $productId)
    //                         ->update([
    //                             'quantity' => $newQty,
    //                             'unite_price' => $unitPrice
    //                         ]);
    //                 }
    //             }
    
    //             // Increment stock for new quantity
    //             DB::table('stock')->where('product_id', $productId)
    //                 ->increment('quantity', $totalQty);
    
    //             $realStock = DB::table('real_stocks')->where('product_id', $productId)->first();
    //             if ($realStock) {
    //                 $newQty = $realStock->quantity + $totalQty;
    //                 DB::table('real_stocks')->where('product_id', $productId)
    //                     ->update(['quantity' => $newQty, 'unite_price' => $pp]);
    //             } else {
    //                 DB::table('real_stocks')->insert([
    //                     'product_id' => $productId,
    //                     'quantity' => $totalQty,
    //                     'unite_price' => $pp
    //                 ]);
    //             }
    
    //             // Update or create purchase product
    //             PurchaseProduct::updateOrCreate(
    //                 [
    //                     'purchase_id' => $purchase->id,
    //                     'product_id' => $productId
    //                 ],
    //                 $prodData
    //             );
    //         }
    
    //         DB::commit();
    
    //         return response([
    //             'status' => 'success',
    //             'message' => 'Purchase updated successfully',
    //             'updated_products' => $updatedProducts
    //         ], Response::HTTP_OK);
    
    //     } catch (\Exception $e) {
    //         DB::rollBack();
    
    //         return response([
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ], Response::HTTP_INTERNAL_SERVER_ERROR);
    //     }
    // }
    
    public function update(UpdatePurchaseRequest $request, Purchase $purchase)
    {
        DB::beginTransaction();
        try {
            // Update main purchase info
            $purchase->update([
                'dates' => $request->dates,
                'voucher_no' => $request->voucher_no,
                // 'reference' => $request->reference,
                'supplier_id' => $request->supplier_id,
                'executive_id' => $request->executive_id,
                'receiver_id' => $request->receiver_id,
                'quantity_total' => $request->quantity_total,
                'free_quantity_total' => $request->free_quantity_total,
                'tp_total' => $request->tp_total,
                'total_tp_total' => $request->total_tp_total,
                'vat_total' => $request->vat_total,
                'rdisc_total' => $request->rdisc_total,
                'net_total' => $request->net_total,
                'sdisc_total' => $request->sdisc_total,
                'mpodisc_per' => $request->mpodisc_per,
                'mpodisc_total' => $request->mpodisc_total,
                'final_val_total' => $request->final_val_total,
                'paid' => $request->final_val_total,
            ]);
    
            // 1️⃣ Reduce stock for all previous products
            $prevProducts = $purchase->products()->get();
            foreach ($prevProducts as $prevProduct) {
                $totalQty = $prevProduct->total_quantity;
    
                DB::table('stock')->where('product_id', $prevProduct->product_id)
                    ->decrement('quantity', $totalQty);
    
                $realStock = DB::table('real_stocks')->where('product_id', $prevProduct->product_id)->first();
                if ($realStock) {
                    $newQty = $realStock->quantity - $totalQty;
                    DB::table('real_stocks')->where('product_id', $prevProduct->product_id)
                        ->update(['quantity' => $newQty]);
                }
            }
    
            // 2️⃣ Delete all previous products (we will reinsert all rows)
            $purchase->products()->delete();
            // dd(json_decode($request->products, true));
            $request->products = json_decode($request->products, true);
            // 3️⃣ Insert/update all products from request (preserves duplicates)
            foreach ($request->products as $prodData) {
                $productId = $prodData['product_id'];
                $totalQty = $prodData['total_quantity'];
                $pp = $prodData['purchase_price']; 
    
                // Add to stock
                DB::table('stock')->where('product_id', $productId)
                    ->increment('quantity', $totalQty);
    
                // Update real_stock
                $realStock = DB::table('real_stocks')->where('product_id', $productId)->first();
                if ($realStock) {
                    $pp = ($pp + $realStock->prev_unit_price) / 2;
                    $newQty = $realStock->quantity + $totalQty;
                    $realValue = (($realStock->quantity * $realStock->real_value) + ($totalQty * $pp)) / ($realStock->quantity + $totalQty);
                    DB::table('real_stocks')->where('product_id', $productId)
                        ->update(['quantity' => $newQty, 'unite_price' => $pp]);
                    DB::table('real_stocks')->where('product_id', $productId)
                        ->update(['real_value' => $realValue]);
                } else {
                    DB::table('real_stocks')->insert([
                        'product_id' => $productId,
                        'quantity' => $totalQty,
                        'unite_price' => $pp,
                        'real_value' => $pp,
                        'prev_unit_price' => $pp
                    ]);
                }
    
                // Insert purchase product row
                PurchaseProduct::create(array_merge($prodData, [
                    'purchase_id' => $purchase->id
                ]));
            }
    
            DB::commit();
    
            return response([
                'status' => 'success',
                'message' => 'Purchase updated successfully'
            ], 200);
    
        } catch (\Exception $e) {
            DB::rollBack();
            return response([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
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
                1 => "Product Name",
                2 => "Quantity",
                3 => "Purchase Price"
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
