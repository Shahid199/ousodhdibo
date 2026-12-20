<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Models\Offer;
use App\Models\DeliveryMan;
use App\Models\Invoice;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\RealStock;
use App\Models\Stock;
use App\Models\TopList;
use App\Models\TopListInvoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Artisan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    public function __construct()
    {
        // $this->middleware('permissions:invoice_show')->only('index');
    }
    public function index(Request $request)
    {

        // abort_if(Gate::denies('invoice_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $today = date('Y-m-d');
        if ($request->ajax()) {
            $query = Invoice::with('orders', 'customer', 'customer.customer', 'customer.customer.media', 'delivery', 'delivery.media')
                        // ->leftJoin('customers', 'customers.id', '=', 'invoices.shop_id')
                        ->orderByDesc('date')
                        ->orderBy('shop_id')
                        ->latest('id')
                        ->select(sprintf('%s.*', (new Invoice())->table));

            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');


            $table->filterColumn('date', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                $query->whereBetween('date', [$date[0], $date[1]]);
            });



            $table->editColumn('id', function ($row) {
                return $row->id;
            });

            $table->filterColumn('invoice', function ($query, $keyword) {
                $query->where('id', 'like', '%' . $keyword . '%');
            });
            // $table->editColumn('invoice', function ($row) {
            //     return '<a class="btn btn-xs btn-primary" href="' . route('admin.invoice.show', $row->id) . '">' . $row->id . '</a>';
            // });
            
            $table->editColumn('invoice', function ($row) {
                $links = [];
            
                // Always show View link
                $links[] = '<a class="btn btn-xs btn-primary" href="' . route('admin.invoice.show', $row->id) . '">' . $row->id . '</a>';
            
                // Conditionally show Edit link
                if (Gate::allows('invoice_data_edit')) {
                    $links[] = '<a class="btn btn-xs btn-warning" href="' . route('admin.invoice.invoice_edit', $row->id) . '">Edit</a>';
                }
            
                // Join links with a space
                return implode(' ', $links);
            });

            $table->editColumn('status', function ($row) {
                if ($row->status == "Completed" || $row->status == "Canceled" || $row->status == "Full Short" || $row->status == "Full Return") {
                    return $row->status;
                } else {
                    return $this->statusList($row->status, $row->id);
                }
            });

            $table->filterColumn('status', function ($query, $keyword) {
                $query->where('status', $keyword);
            });

            $table->editColumn('total_amount', function ($row) {
                return number_format($row->total_amount, 2, '.', '');
            });
            
            $table->filterColumn('total_amount', function ($query, $keyword) {
                $query->where('total_amount', '>=', "{$keyword}");
            });

            // $table->editColumn('orders', function ($row) {
            //     $links = '';
            //     foreach ($row->orders as $order) {
            //         $CssClass = "btn btn-xs btn-primary mb-1";
            //         if (!is_null($order->getRaworiginal("order_placed_at"))) {
            //             $CssClass = "btn btn-xs btn-warning mb-1";
            //         }
            //         $links =  $links . '<a class="' . $CssClass . '" target="_blank" href="' . url('admin/orders/' . $order->pivot->order_id) . '">' . $order->pivot->order_id . '</a>';
            //     }
            //     return $links;
            // });

            $table->filterColumn('shop_details', function ($query, $keyword) {
                $query->whereHas('customer', function (Builder $query) use ($keyword) {
                    if (is_numeric($keyword)) {
                        $query->where('phone', 'like', '%' . $keyword . '%');
                    } else {
                        $query->whereHas('customer', function (Builder $query) use ($keyword) {
                            $query->where('shop_name', 'like', '%' . $keyword . '%');
                        });
                    }
                });
            });

            $table->filterColumn('zone', function ($query, $keyword) {
                $query->whereHas('customer', function (Builder $query) use ($keyword) {
                    $query->whereHas('customer', function (Builder $query) use ($keyword) {
                        $query->where('zone_id', $keyword);
                    });
                });
            });
            
            $table->filterColumn('area', function ($query, $keyword) {
                $query->whereHas('customer', function (Builder $query) use ($keyword) {
                    $query->whereHas('customer', function (Builder $query) use ($keyword) {
                        $query->where('area_id', $keyword);
                    });
                });
            });


            $table->addColumn('zone', function ($row) {
                return $row->customer->customer->zone ? $row->customer->customer->zone->zone_name : "";
                // return optional(optional(optional($row->customer)->customer)->zone)->zone_name ?? 'N/A';
            });
            
            $table->addColumn('area', function ($row) {
                return $row->customer->customer->area ? $row->customer->customer->area->area_name : "";
                // return optional(optional(optional($row->customer)->customer)->zone)->zone_name ?? 'N/A';
            });


            $table->filterColumn('delivery', function ($query, $keyword) {
                $query->whereHas('delivery', function (Builder $query) use ($keyword) {
                    $query->where('delivery_man_id', $keyword);
                });
            });


            $table->editColumn('addi_discount', function ($row) {
                return auth()->user()->can('discount_edit') ? '<a href="javascript: void(0);" class="discount" data-type="text" data-pk="' . $row->id . '" data-title="Enter Discount">' . $row->addi_discount . '</a>' : $row->addi_discount;
                //  return $row->addi_discount;
                
            });
            $table->editColumn('discount_type', function ($row) {
                if ($row->discount_type == 1) {
                    return 'Regular';
                }
                if ($row->discount_type == 2) {
                    return 'Pre-Month';
                }
                if ($row->discount_type == 3) {
                    return 'Special';
                }
            
                return 'Prev Data';
            });
            $table->filterColumn('discount_type', function ($query, $keyword) {
                    $query->where('discount_type','=', $keyword);
                
            });
            $table->filterColumn('addi_discount', function ($query, $keyword) {
                $query->where('addi_discount', 'like', "{$keyword}%");
            });

            $table->addColumn('delivery', function ($row) {
                $disabled = auth()->user()->can('invoice_edit') ? "" : "disabled";
                return $row->delivery ? '<button type="button" ' . $disabled . ' class="btn btn-danger btn-xs remove-delivery-man" data-id="' . $row->id . '" data-delivery_man_id="' . $row->delivery->id . '"><i class="fa fa-times"></i></button><br>' . $row->delivery->name . '<br>' . $row->delivery->code . '<br>' . $row->delivery->phone : '';
                //                if($row->status == 'Pending'){
                //                    return $row->delivery ? '<button type="button" class="btn btn-danger btn-xs remove-delivery-man" data-id="'.$row->id.'" data-delivery_man_id="'.$row->delivery->id.'"><i class="fa fa-times"></i></button>'.$row->delivery->name : '';
                //                }else{
                //                    return $row->delivery ? $row->delivery->name : '';
                //                }


            });

            $table->addColumn('shop_details', function ($row) {
                return '<b>' . $row->customer->customer->shop_name . '</b><br>' . $row->customer->customer->shop_address . '<br>' . $row->customer->phone;
                // return '<b>' . optional(optional($row->customer)->customer)->shop_name ?? "N/A" . '</b><br>' . optional(optional($row->customer)->customer)->shop_address ?? "N/A" . '<br>' . optional($row->customer)->phone ?? N/A; 

            });

            $table->addColumn('actions', function ($row) {
                return '<a class="btn btn-xs btn-primary" href="' . route('admin.invoice.show', $row->id) . '"><i class="fa fa-eye"></i></a>';
            });
            // $table->addColumn('actions', function ($row) {
            //     return '
            //         <a class="btn btn-xs btn-primary" title="View" href="' . route('admin.invoice.show', $row->id) . '">
            //             <i class="fa fa-eye"></i>
            //         </a>
            //         <a class="btn btn-xs btn-success" title="Print" href="' . route('admin.invoice.print', $row->id) . '">
            //             <i class="fa fa-print"></i>
            //         </a>
            //     ';
            // });

            return $table->escapeColumns([])->make();
        }

        $delivery_man = DeliveryMan::query()->where('status','like','Active')->get();
       // $delivery_man=DB::table('DeliveryMan')->where('status','Active')->get();
        return view('admin.invoice.index', compact('delivery_man'));
    }

    public function show1($id)
    {
        $grandTotals = (object)[
            'total_qty' => 0,
            'total_mrp' => 0.00,
            'total_discount' => 0.00,
            'total_value' => 0.00,
            'net_pay' => 0.00,
            'round' => 0.00,
            'net_pay_after_round' => 0.00,
        ];
        $invoice_discount = (object)[
            'invoice_discount' => 0.00,
            'invoice_discount_percent' => 0.00,
        ];
        $invocie = Invoice::with('delivery')->where('id', $id)->first();
    //     $zone = Customer::with('zone','area')->where('user_id',(int)$invocie->shop_id)->first();
        
        $orders = Order::with('products', 'products.product')
            ->whereIn('id', json_decode($invocie->shop_orders))->get();
        //   dd($zone);
    //     return view('admin.invoice.print', compact('orders', 'invocie', 'id','zone'));
    
    
            $invoices = DB::select("
                SELECT 
                    invoices.id as invoice_id,
                    invoices.date,
                    invoices.shop_orders,
                    invoices.order_amount,
                    invoices.total_amount,
                    invoices.short_amount,
                    invoices.return_amount,
                    invoices.discount,
                    invoices.delivery_man_id,
                    invoices.shop_id as shops_id,
            
                    -- shop info (from invoices.shop_id â†’ users.id)
                    customers.shop_name as shop_name,
                    customers.shop_address as shop_address,
                    u1.phone as shop_phone,
            
                    -- customer info
                    customers.id as customer_id,
                    customers.zone_id as customer_zone_id,
                    customers.area_id as customer_area_id,
            
                    zones.id as zone_id,
                    zones.zone_name as zone,
                    areas.area_name as area,
            
                    delivery_men.name as dname,
                    delivery_men.code as dcode,
                    delivery_men.phone as dphone
            
                FROM invoices
                JOIN users u1 ON invoices.shop_id = u1.id       -- shop user
                LEFT JOIN customers ON customers.user_id = u1.id
                LEFT JOIN zones ON customers.zone_id = zones.id
                LEFT JOIN areas ON customers.area_id = areas.id
                LEFT JOIN delivery_men ON invoices.delivery_man_id = delivery_men.id
                WHERE invoices.id = ?
            ", [$id]);
        foreach ($invoices as $invoice) {
            $orderIds = json_decode($invoice->shop_orders, true) ?? [];
            $invoice->orders = Order::with(['products.product', 'products.product.product_forms'])
                ->whereIn('id', $orderIds)
                ->get();
            // Collect all products from all orders
            $allProducts = $invoice->orders->flatMap(function ($order) {
                return $order->products;
            });
        
            // Group by product_id and merge
            $invoice->merged_products = $allProducts->groupBy('product_id')->map(function ($group) {
                $first = $group->first();
        
                $merged = new \stdClass();
                $merged->id = $first->product_id;
                $merged->commercial_name = $first->product->commercial_name ."(".$first->product->box_size."Pcs)";
                $merged->form_name = optional($first->product->product_forms->first())->name ?? '';
                $merged->mrp = $first->mrp;
                $merged->sale_price = $first->sale_price;
                $merged->discount = ($first->discount * $merged->mrp)/100;
                $merged->qty = $group->sum('quantity');
                $merged->total_short = $group->sum('short');
                $merged->total_qty = $group->sum('quantity') - $group->sum('short');
                $merged->total_mrp = $merged->total_qty * $merged->mrp;
                $merged->total_discount = $merged->total_qty * $merged->discount;
                $merged->total_value = $merged->total_qty * $merged->sale_price;
                // $merged->total_qty = 0;
                return $merged;
            })
            ->sortBy('commercial_name')
            ->values();
            // ðŸ”¹ Add to grand totals directly from merged_products
            $grandTotals->total_qty += $invoice->merged_products->sum('total_qty');
            $grandTotals->total_mrp += $invoice->merged_products->sum('total_mrp');
            $grandTotals->total_discount += $invoice->merged_products->sum('total_discount');
            $grandTotals->total_value += $invoice->merged_products->sum('total_value');
            $invoice_discount->invoice_discount_percent = $invoice->discount ?? 0.00;
            $invoice_discount->invoice_discount = ($grandTotals->total_value * $invoice_discount->invoice_discount_percent)/100 ?? 0.00;
        }
        $grandTotals->net_pay = $grandTotals->total_value - $invoice_discount->invoice_discount;
        $d = round($grandTotals->net_pay);
        if($d > $grandTotals->net_pay){
            $grandTotals->round = $d - $grandTotals->net_pay;
            $grandTotals->net_pay_after_round = $d; 
            }
        else if($d < $grandTotals->net_pay){
            $grandTotals->round = $grandTotals->net_pay - $d;
            $grandTotals->net_pay_after_round = $d;
        }
        else{
            $grandTotals->round = 0.00;
            $grandTotals->net_pay_after_round = $d;
        }
        // dd($invoice_discount);
        return view('admin.invoice.print', compact('invoices', 'id', 'orders','grandTotals','invoice_discount'));
        
    }
    
    public function show($id)
    {
        $invoice = Invoice::where('id','=',$id)->with('delivery')->first();
        // dd($invoice);
        $userId = User::where('id','=',$invoice->shop_id)->first()->id;
        $customerPhone = User::where('id','=',$invoice->shop_id)->first()->phone;
        $customerInfo = Customer::where('user_id','=',$userId)->with('zone','area')->first();
        $invoice_products =  DB::table('invoice_products')
                            ->join('products', 'invoice_products.product_id', '=', 'products.id')
                            ->leftJoin('product_forms', 'products.product_forms_id', '=', 'product_forms.id')
                            ->leftJoin('manufacturing_companies', 'products.manufacturing_company_id', '=', 'manufacturing_companies.id')
                            ->where('invoice_products.invoice_id', '=', $id)
                            ->select(
                                'invoice_products.*',
                                'products.commercial_name',
                                'products.box_size',
                                'product_forms.name as form_name',
                                'manufacturing_companies.name as company_name'
                            )->orderBy('products.commercial_name','ASC')->get();
        //dd($invoice_products);
        $invoice->products = $invoice_products;
        $invoice->customer_info = $customerInfo;
        $invoice->phone = $customerPhone;
        $invoices = [$invoice];
        // dd($invoices[0]->total_quantity);
        
        return view('admin.invoice.print', compact('invoices'));
    }

    public function data()
    {
        $invocie = Invoice::where('id', 50)->first();
        $orders = Order::with('products')->whereIn('id', json_decode($invocie->shop_orders))->get();
        return view('admin.invoice.show', compact('orders', 'invocie'));
    }

    public function statusList($status, $id)
    {
        $invoiceStatus = Invoice::STATUS_SELECT;
        $html = '';
        if (auth()->user()->can('invoice_edit')) {
            foreach ($invoiceStatus as $value) {
                if ($value != $status) {
                    $html = $html . "<a class='dropdown-item btn-sm btn-status btn-info' data-id='" . $id . "' data-status='" . $value . "' href='#'>" . $value . "</a>";
                }
            }
        }
        $html =  '<div class="btn-group">
                    <button class="btn btn-xs dropdown-toggle btn-success " type="button" data-toggle="dropdown">
                        ' . $status . '
                        <i class="mdi mdi-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu">
                    ' . $html . '
                    </div>
                </div>';


        return $html;
    }

    public function status(Request $request)
    {

        $result = $this->statusChanged($request->id, $request->status);
        if (!$result) {
            return response()->json([
                'message' => "new status found."
            ], 422);
        }

        return response([
            'message' => $result
        ], 200);
    }

    public function generateInvoice(Request $request)
    {
        $from = $request->from . ' 07:01:00';
        $to = $request->to . " 07:00:59";
        $shops = Order::whereBetween('created_at', [$from, $to])->where('status', 'Accepted')->groupBy('shop_id')->get();
        $invoice = '';
        try {
            DB::beginTransaction();
            $productsData = [];
            foreach ($shops as $shop) {
                $orders = Order::whereBetween('created_at', [$from, $to])
                    ->where('status', 'Accepted')
                    ->where('shop_id', $shop->shop_id)
                    ->pluck('id')
                    ->toArray();
                $products = OrderProduct::whereIn('order_id', $orders)
                    ->leftJoin('real_stocks', 'real_stocks.product_id', '=', 'order_products.product_id')
                    ->select(
                        'order_products.product_id',
                        DB::raw('SUM(order_products.quantity) AS total_qty'),
                        DB::raw('MAX(order_products.mrp) AS mrp'),
                        DB::raw('MAX(order_products.discount) AS discount'),
                        DB::raw('MAX(order_products.sale_price) AS sale_price'),
                        DB::raw('MAX(real_stocks.unite_price) AS purchase_price'),
                        DB::raw('(MAX(order_products.mrp) - MAX(order_products.sale_price)) AS discount_amount'),
                        DB::raw('(SUM(order_products.quantity) * MAX(real_stocks.unite_price)) AS total_purchase'),
                        DB::raw('(SUM(order_products.quantity) * MAX(order_products.sale_price)) AS total_sale'),
                        DB::raw('(SUM(order_products.quantity) * (MAX(order_products.mrp) - MAX(order_products.sale_price))) AS total_discount'),
                        DB::raw('(SUM(order_products.quantity) * MAX(order_products.mrp)) AS total_mrp')
                    )
                    ->groupBy('order_products.product_id')
                    ->get();
                $totals = [
                    'total_purchase'  => $products->sum('total_purchase'),
                    'total_sale'      => $products->sum('total_sale'),
                    'total_mrp'       => $products->sum('total_mrp'),
                    'total_discount'  => $products->sum('total_discount'),
                    'total_qty'       => $products->sum('total_qty'),
                ];
                $delvId = Customer::with('zone')->where('user_id', $shop->shop_id)->first()->zone->delivery_man_id ?? 1;
                $orderProducts = OrderProduct::whereIn('order_id', $orders)
                            ->selectRaw('
                                SUM(quantity) as total_quantity, 
                                SUM(sale_price * quantity) as order_amount
                            ')
                            ->first();
                $totalQuantity = $orderProducts->total_quantity ?? 0;
                $orderAmount = $orderProducts->order_amount ?? 0;
                $totalAmount = ($totals['total_sale'] - floor($totals['total_sale'])) <= 0.50
                    ? floor($totals['total_sale'])
                    : ceil($totals['total_sale']);
                $invoice = new Invoice();
                $invoice->date = date('Y-m-d');
                $invoice->shop_id = $shop->shop_id;
                $invoice->total_quantity = $totals['total_qty'];
                $invoice->total_mrp = $totals['total_mrp'];
                $invoice->total_discount_amount = $totals['total_discount'];
                $invoice->total_amount = $totals['total_sale'];
                $invoice->order_amount = $totals['total_sale'];
                $invoice->delivered_amount_after_discount = $totals['total_sale'];
                $invoice->delivered_amount_after_round = $totalAmount;
                $invoice->delivery_man_id = $delvId;
                $invoice->shop_orders = json_encode($orders);
                $invoice->status = "Pending";
                $invoice->save();
                foreach ($products as $product) {
                    $productsData[] = [
                        'invoice_id' => $invoice->id,
                        'product_id'   => $product->product_id,
                        'total_quantity' =>$product->total_qty,
                        'delivered_quantity' =>$product->total_qty,
                        'purchase_price' => $product->purchase_price,
                        'mrp' => $product->mrp,
                        'discount' => $product->discount,
                        'discount_amount' => $product->discount_amount,
                        'sale_price' => $product->sale_price,
                        'total_ordered' => $product->total_sale,
                    ];
                }
                foreach ($orders as $order) {
                    DB::table('invoice_order')->insert([
                        'invoice_id' => $invoice->id,
                        'order_id' => $order
                    ]);
                }
            }
            DB::table('invoice_products')->insert($productsData);
            DB::commit();
            if ($invoice) {
                return redirect()->back()->with("success", "Invoice Generated Successfully");
            }
            return redirect()->back()->withErrors("No invoice generated");
        } catch (\Throwable $th) {
            DB::rollBack();
            \Log::debug($th);
            return redirect()->back()->withErrors($th->getMessage());
        }
    }

    public function assign_user(Request $request)
    {
        $invoice_ids = $request->invoice_ids;
        if ($invoice_ids) {
            foreach ($invoice_ids as $id) {

                $invoice = Invoice::findOrFail($id);
                //&& $invoice->status == 'Pending'
                if ($invoice->delivery_man_id < 1) {
                    $invoice->delivery_man_id = $request->delivery_man_id;
                    $invoice->save();
                    $checkTopList = TopList::query()->where('delivery_man_id', $request->delivery_man_id)->where('date', date('Y-m-d'))->first();
                    if (!$checkTopList) {
                        $checkTopList = new TopList();
                        $checkTopList->delivery_man_id = $request->delivery_man_id;
                        $checkTopList->date = date('Y-m-d');
                        $checkTopList->save();
                    }
                    $checkTopListInvoice = TopListInvoice::query()->where('top_list_id', $checkTopList->id)->where('invoice_id', $invoice->id)->first();
                    if (!$checkTopListInvoice) {
                        $topListInvoice = new TopListInvoice();
                        $topListInvoice->top_list_id = $checkTopList->id;
                        $topListInvoice->invoice_id = $invoice->id;
                        $topListInvoice->shop_id = $invoice->shop_id;
                        $topListInvoice->total = $invoice->total_amount;
                        $topListInvoice->save();
                    }
                } else {
                    //                    return response([
                    //                        'status' => 300,
                    //                        'message' => "Unsuccessful to Assign User to this Invoice"
                    //                    ]);
                }
            }
            return response([
                'status' => 200,
                'message' => "Successfully Assign User to this Invoice"
            ]);
        }
        return response([
            'status' => 300,
            'message' => "Unsuccessful to Assign User to this Invoice"
        ]);
        // $invoice_ids = $request->invoice_ids;
        // $delivery_man_id = $request->delivery_man_id;
        // $today = date('Y-m-d');
    
        // if (!$invoice_ids || !$delivery_man_id) {
        //     return response([
        //         'status' => 300,
        //         'message' => "Invalid request data."
        //     ]);
        // }
    
        // DB::beginTransaction();
    
        // try {
        //     // Fetch or create the toplist for today
        //     $topList = TopList::firstOrCreate([
        //         'delivery_man_id' => $delivery_man_id,
        //         'date' => $today,
        //     ]);
    
        //     foreach ($invoice_ids as $id) {
        //         $invoice = Invoice::find($id);
    
        //         if ($invoice && $invoice->delivery_man_id < 1) {
        //             $invoice->delivery_man_id = $delivery_man_id;
        //             $invoice->save();
    
        //             TopListInvoice::firstOrCreate(
        //                 ['top_list_id' => $topList->id, 'invoice_id' => $invoice->id],
        //                 ['shop_id' => $invoice->shop_id, 'total' => $invoice->total_amount]
        //             );
        //         }
        //     }
    
        //     DB::commit();
    
        //     return response([
        //         'status' => 200,
        //         'message' => "Invoices successfully assigned."
        //     ]);
    
        // } catch (\Exception $e) {
        //     DB::rollBack();
    
        //     return response([
        //         'status' => 500,
        //         'message' => "Assignment failed. Please try again.",
        //         'error' => $e->getMessage()
        //     ]);
        // }
        die();
    }

    public function remove_user(Request $request)
    {
        $invoice = Invoice::findOrFail($request->id);
        $invoice->delivery_man_id = null;
        $invoice->save();
        $toplist = TopList::query()->where('delivery_man_id', $request->delivery_man_id)->where('date', date('Y-m-d'))->first();
        $topListInvoice = TopListInvoice::query()->where('top_list_id', $toplist->id)->where('invoice_id', $invoice->id)->delete();
        return response([
            'status' => 200,
            'message' => "Successful to Remove User to this Invoice"
        ]);


        die();
    }

    public function update_discount(Request $request)
    {
        // $offer = Offer::where('id','=',1)
        //                 ->where('status','=',1)
        //                 ->first();
        // $offerPercent = 0;
        // $offerAmount = 0.00;
        // if($offer){
        //     $offerPercent = $offer->discount;
        //     $offerAmount = $offer->amount;
        // }
        $invoice = Invoice::findOrFail($request->pk);
        $invoice->addi_discount = $request->value;
        $totalAmount = $invoice->total_amount ?? 0;
        $invoice->discount_type = 3;
        $invoice->addi_discount_amount = round(($totalAmount * $invoice->addi_discount) / 100,2);
        $invoice->delivered_amount_after_discount = $totalAmount - $invoice->addi_discount_amount;
        $invoice->delivered_amount_after_round = 
            ($invoice->delivered_amount_after_discount - floor($invoice->delivered_amount_after_discount)) >= 0.50
            ? ceil($invoice->delivered_amount_after_discount)
            : floor($invoice->delivered_amount_after_discount);
        $invoice->save();
        
        return response()->json(['status' => 'Success']);
    }

    public function recalculateInvoice($invoice)
    {
        $orderIds = Invoice::where('id', '=' , $invoice)->first()->shop_orders;
        $orderIds = json_decode($orderIds, true);
        $orders =  OrderProduct::whereIn('order_id', $orderIds)
                    ->selectRaw('
                        SUM(COALESCE(short, 0) * COALESCE(sale_price, 0)) as total_short_amount,
                        SUM(COALESCE(`return`, 0) * COALESCE(sale_price, 0)) as total_return_amount,
                        SUM(quantity - COALESCE(short, 0)) as total_quantity,
                        SUM(quantity * sale_price) as order_amount
                    ')
                    ->first();
        Invoice::where('id', $invoice)->update([
            'short_amount' => $orders->total_short_amount,
            'return_amount' => $orders->total_return_amount,
            'total_quantity' => $orders->total_quantity,
            'order_amount' => $orders->order_amount
        ]);
    }
    
    
    public function statusChanged($id, $status){
        $invoice = Invoice::findOrFail($id);
        if (!allowed_status($invoice->getRawOriginal('status'), $status)) {
            return false;
        }
        try {
            DB::beginTransaction();
            $invoiceProducts = DB::table('invoice_products')
                                ->where('invoice_id','=',$invoice->id)
                                ->get();
            $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
            $invoice->status = $status;
            $customer = Customer::where('user_id', $invoice->shop_id)->first();
            $oldStatus = $invoice->getRawOriginal('status');
            if ($status == "On The Way" && $oldStatus == "Pending") {
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $item->status = "On The Way";
                    $item->save();
                }
                foreach ($invoiceProducts as $product) {
                    $realStock = RealStock::where('product_id', $product->product_id)->first();
                    $opening_stock = $realStock->quantity;
                    $realStock->quantity = $realStock->quantity - $product->delivered_quantity;
                    $closing_stock = $realStock->quantity;
                    $realStock->save();
                    // $stock = Stock::where('product_id', $product->product_id)->first();
                    // $stock->quantity = $stock->quantity - $product->delivered_quantity;
                    // $stock->save();
                    $product_price = $product->purchase_price;
                    if($product_price == 0.00){
                       $product_price = DB::table('purchase_product')
                                        ->where('product_id', $product->product_id)
                                        ->orderBy('created_at', 'desc')
                                        ->first();
                        $product_price = $product_price->purchase_price ?? 0.00;
                    }
                    if($product->delivered_quantity > 0)
                        DB::table('product_ledger')->insert([
                        'product_id' => $product->product_id,
                        'customer_id' => $customer->id,
                        'supplier_id' => 0,
                        'invoice_id' => $id,
                        'opening_stock' => $opening_stock,
                        'closing_stock' => $closing_stock,
                        'date' => Carbon::now()->format('Y-m-d'),
                        'unit_price' => $product_price,
                        'quantity' => $product->delivered_quantity,
                        'value' => $product->delivered_quantity * $product_price,
                        'remarks' => "Sales " . ($id ?? ''),
                    ]);
                }
                $message = sendMessage(3);
                $notification = new Notification();
                $notification->name = $message->name;
                $content  = str_replace('{order_id}', '#' . $invoice->id, $message->content);
                $content  = str_replace('{status}', "On The Way", $content);
                $notification->description = $content;
                $notification->status = "Unread";
                $notification->user_id = $invoice->shop_id;
                $notification->save();
                $token_string = [];
                $token_string = DB::select('select token from fcm_tokens where user_id =?',[$invoice->shop_id]);
                // return $token_string;
                if(count($token_string) > 0){
                    $token_string = $token_string[0]->token;
                    Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                }
                $invoice->save();
            }
            if ($status == "Pending" && $oldStatus == "On The Way") {
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $item->status = "Pending";
                    $item->save();
                }
                foreach ($invoiceProducts as $product) {
                    $deleted = DB::table('product_ledger')
                        ->where('product_id', $product->product_id)
                        ->where('invoice_id', $invoice->id)
                        ->whereRaw('remarks = CONCAT("Sales ", invoice_id)')
                        ->delete();
                    $realStock = RealStock::where('product_id', $product->product_id)->first();
                    $realStock->quantity = $realStock->quantity + $product->delivered_quantity;
                    $realStock->save();
                }
                $invoice->save();
            }
            if ($status == "Completed" && $oldStatus == "On The Way") {
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $item->status = "Completed";
                    $item->save();
                }
                $message = sendMessage(3);
                $notification = new Notification();
                $notification->name = $message->name;
                $content  = str_replace('{order_id}', '#' . $invoice->id, $message->content);
                $content  = str_replace('{status}', "Completed", $content);
                $notification->description = $content;
                $notification->status = "Unread";
                $notification->user_id = $invoice->shop_id;
                $notification->save();
                $token_string = [];
                $token_string = DB::select('select token from fcm_tokens where user_id =?',[$invoice->shop_id]);
                if(count($token_string) > 0){
                    $token_string = $token_string[0]->token;
                    Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                }
                $invoice->save();
            }
            // if ($status == "On The Way" && $oldStatus == "Completed") {
            //     foreach ($orders as $order) {
            //         $item = Order::findOrFail($order->id);
            //         $item->status = "On The Way";
            //         $item->save();
            //     }
            //     $message = sendMessage(3);
            //     $notification = new Notification();
            //     $notification->name = $message->name;
            //     $content  = str_replace('{order_id}', '#' . $invoice->id, $message->content);
            //     $content  = str_replace('{status}', "On The Way", $content);
            //     $notification->description = $content;
            //     $notification->status = "Unread";
            //     $notification->user_id = $invoice->shop_id;
            //     $notification->save();
            //     $token_string = [];
            //     $token_string = DB::select('select token from fcm_tokens where user_id =?',[$invoice->shop_id]);
            //     if(count($token_string) > 0){
            //         $token_string = $token_string[0]->token;
            //         Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
            //     }
                
            // }
            
            DB::commit();
            return true;
        }catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
    public function statusChanged1($id, $status)
    {
        $invoice = Invoice::findOrFail($id);

        if (!allowed_status($invoice->getRawOriginal('status'), $status)) {
            return false;
        }
        try {
            DB::beginTransaction();
            $invoice->status = $status;
            $oldStatus = $invoice->getRawOriginal('status');
            if ($status == "On The Way" && $oldStatus != "On The Way") {
                $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
                // $realStockUpdates = [];
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $item->status = "On The Way";
                    $item->save();
                    $customer = Customer::where('user_id', $order->shop_id)->first();
                    $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                    if ($oldStatus == "Completed") {
                        foreach ($orderProducts as $orderProduct) {
                            $stock = Stock::where('product_id', $orderProduct->product_id)->first();
                            $stock->quantity = $stock->quantity - $orderProduct->return;
                            $stock->save();

                            $realStock = RealStock::where('product_id', $orderProduct->product_id)->first();
                            $realStock->quantity = $realStock->quantity - $orderProduct->return;
                            $realStock->save();
                        }
                    } else {
                        foreach ($orderProducts as $orderProduct) {
                            $stock = Stock::where('product_id', $orderProduct->product_id)->first();
                            $stock->quantity = $stock->quantity + $orderProduct->short;
                            $stock->save();
                            $realStock = RealStock::where('product_id', $orderProduct->product_id)->first();
                            $opening_stock = $realStock->quantity;
                            $realStock->quantity = $realStock->quantity - ($orderProduct->quantity - ($orderProduct->short ?? 0));
                            $closing_stock = $realStock->quantity;
                            $realStock->save();
                            $product_price = $orderProduct->current_price;
                            if($product_price == 0.00){
                               $product_price = DB::table('purchase_product')
                                                ->where('product_id', $orderProduct->product_id)
                                                ->orderBy('created_at', 'desc')
                                                ->first();
                                $product_price = $product_price->purchase_price ?? 0.00;
                            }
                            if(($orderProduct->quantity - ($orderProduct->short ?? 0)) > 0)
                                DB::table('product_ledger')->insert([
                                    'product_id' => $orderProduct->product_id,
                                    'customer_id' => $customer->id,
                                    'supplier_id' => 0,
                                    'invoice_id' => $id,
                                    'opening_stock' => $opening_stock,
                                    'closing_stock' => $closing_stock,
                                    'date' => Carbon::now()->format('Y-m-d'),
                                    'unit_price' => $product_price,
                                    'quantity' => $orderProduct->quantity - ($orderProduct->short ?? 0),
                                    'value' => ($orderProduct->quantity - ($orderProduct->short ?? 0)) * $product_price,
                                    'remarks' => "Sales " . ($id ?? ''),
                                ]);
                            }
                            // $delivered = ($orderProduct->quantity - ($orderProduct->short ?? 0));
                            // $realStockUpdates[$orderProduct->product_id] =
                            //     ($realStockUpdates[$orderProduct->product_id] ?? 0) + $delivered;
                        }
                    }
                    $message = sendMessage(3);
                    $notification = new Notification();
                    $notification->name = $message->name;
                    $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
                    $content  = str_replace('{status}', "On The Way", $content);
                    $notification->description = $content;
                    $notification->status = "Unread";
                    $notification->user_id = $order->shop_id;
                    $notification->save();
                    $token_string = [];
                    $token_string = DB::select('select token from fcm_tokens where user_id =?',[$order->shop_id]);
                    if(count($token_string) > 0){
                        $token_string = $token_string[0]->token;
                        Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                    }
                // if (!empty($realStockUpdates)) {
                //     $caseSql = "";
                //     $ids = [];
                //     foreach ($realStockUpdates as $productId => $totalDiff) {
                //         $caseSql .= " WHEN {$productId} THEN quantity - {$totalDiff}";
                //         $ids[] = $productId;
                //     }
                //     $idsList = implode(',', $ids);
                //     $sql = "UPDATE real_stocks SET quantity = CASE product_id {$caseSql} END WHERE product_id IN ({$idsList})";
                //     DB::statement($sql);
                // }
                }
            if ($status == "Pending" && $oldStatus == "On The Way") {
                $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $item->status = "Pending";
                    $item->save();

                    $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                    foreach ($orderProducts as $orderProduct) {
                        $stock = Stock::where('product_id', $orderProduct->product_id)->first();
                        $stock->quantity = $stock->quantity - $orderProduct->short;
                        $stock->save();


                        $realStock = RealStock::where('product_id', $orderProduct->product_id)->first();
                        if($orderProduct->short != NULL)
                        {
                            $realStock->quantity = $realStock->quantity + ($orderProduct->quantity - $orderProduct->short);
                        }
                        else
                        {
                             $realStock->quantity = $realStock->quantity + $orderProduct->quantity;
                        
                        }
                        
                        $realStock->save();
                    }

                    // $customer = Customer::where('id', $order->shop_id)->first();
                    $message = sendMessage(3);
                    $notification = new Notification();
                    $notification->name = $message->name;
                    $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
                    $content  = str_replace('{status}', "Pending", $content);
                    $notification->description = $content;
                    $notification->status = "Unread";
                    $notification->user_id = $order->shop_id;
                    $notification->save();
                    $token_string = [];
                    $token_string = DB::select('select token from fcm_tokens where user_id =?',[$order->shop_id]);
                    if(count($token_string) > 0){
                        $token_string = $token_string[0]->token;
                        Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                    }
                }
            }
            if ($status == "Pending" && $oldStatus == "Full Short") {
                $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $item->status = "Pending";
                    $item->save();

                    $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                    foreach ($orderProducts as $orderProduct) {
                        $stock = Stock::where('product_id', $orderProduct->product_id)->first();
                        $stock->quantity = $stock->quantity - $orderProduct->quantity;
                        $stock->save();
                    }

                    // $customer = Customer::where('id', $order->shop_id)->first();
                    $message = sendMessage(3);
                    $notification = new Notification();
                    $notification->name = $message->name;
                    $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
                    $content  = str_replace('{status}', "Pending", $content);
                    $notification->description = $content;
                    $notification->status = "Unread";
                    $notification->user_id = $order->shop_id;
                    $notification->save();
                    $token_string = [];
                    $token_string = DB::select('select token from fcm_tokens where user_id =?',[$order->shop_id]);
                    if(count($token_string) > 0){
                        $token_string = $token_string[0]->token;
                        Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                    }
                }
            }
            if ($status == "Full Short") {
                $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
                foreach ($orders as $order) {

                    $item = Order::findOrFail($order->id);
                    $item->status = "Full Short";
                    $item->save();

                    $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                    foreach ($orderProducts as $orderProduct) {
                        $product = OrderProduct::where('id', $orderProduct->id)->first();
                        $product->short = $product->quantity;
                        $product->save();

                        $stock = Stock::where('product_id', $orderProduct->product_id)->first();
                        $stock->quantity = $stock->quantity + $orderProduct->quantity;
                        $stock->save();
                    }
                    $customer = Customer::where('id', $order->shop_id)->first();
                    $message = sendMessage(3);
                    $notification = new Notification();
                    $notification->name = $message->name;
                    $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
                    $content  = str_replace('{status}', "Full Short", $content);
                    $notification->description = $content;
                    $notification->status = "Unread";
                    $notification->user_id = $order->shop_id;
                    $notification->save();
                    $token_string = [];
                    $token_string = DB::select('select token from fcm_tokens where user_id =?',[$order->shop_id]);
                    if(count($token_string) > 0){
                        $token_string = $token_string[0]->token;
                        Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                    }
                }
                $this->recalculateInvoice($id);
            }
            if ($status == "Full Return") {
                $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $item->status = "Full Return";
                    $item->save();

                    $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                    foreach ($orderProducts as $orderProduct) {

                        $product = OrderProduct::where('id', $orderProduct->id)->first();
                        $product->return = ($product->quantity - $product->short);
                        $product->save();

                        $stock = Stock::where('product_id', $orderProduct->product_id)->first();
                        $stock->quantity = $stock->quantity + ($orderProduct->quantity - $orderProduct->short);
                        $stock->save();


                        $realStock = RealStock::where('product_id', $orderProduct->product_id)->first();
                        $realStock->quantity = $realStock->quantity  + ($orderProduct->quantity - $orderProduct->short);
                        $realStock->save();
                    }

                    $customer = Customer::where('id', $order->shop_id)->first();
                    $message = sendMessage(3);
                    $notification = new Notification();
                    $notification->name = $message->name;
                    $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
                    $content  = str_replace('{status}', "Full Return", $content);
                    $notification->description = $content;
                    $notification->status = "Unread";
                    $notification->user_id = $order->shop_id;
                    $notification->save();
                    $token_string = [];
                    $token_string = DB::select('select token from fcm_tokens where user_id =?',[$order->shop_id]);
                    if(count($token_string) > 0){
                        $token_string = $token_string[0]->token;
                        Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                    }
                }
                $this->recalculateInvoice($id);
            }
            if ($status == "Completed" && $oldStatus != "Completed") {
                $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
                foreach ($orders as $order) {
                    $item = Order::findOrFail($order->id);
                    $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                    $shortOrReturn = 0;
                    $customer = Customer::where('user_id', $order->shop_id)->first();
                    Log::info('Customer fetched for order '.$order->id, [
                        'customer' => $customer ? $customer->toArray() : null
                    ]);
                    // dd($customer);
                    foreach ($orderProducts as $orderProduct) {
                        $stock = Stock::where('product_id', $orderProduct->product_id)->first();
                        $stock->quantity = $stock->quantity + ($orderProduct->return ?? 0);
                        $stock->save();
                        $shortOrReturn = $orderProduct->return + $orderProduct->short;
                        $realStock = RealStock::where('product_id', $orderProduct->product_id)->first();
                        $opening_stock = $realStock->quantity;
                        $realStock->quantity = $realStock->quantity + ($orderProduct->return ?? 0);
                        $closing_stock = $realStock->quantity;
                        $realStock->save();
                        $ret_quantity = $orderProduct->return ?? 0;
                        $product_price = $orderProduct->current_price;
                        if($product_price == 0.00){
                           $product_price = DB::table('purchase_product')
                                            ->where('product_id', $orderProduct->product_id)
                                            ->orderBy('created_at', 'desc')
                                            ->first();
                            $product_price = $product_price->purchase_price ?? 0.00;
                        }
                        if($ret_quantity > 0)
                            DB::table('product_ledger')->insert([
                                'product_id' => $orderProduct->product_id,
                                'customer_id' => $customer->id,
                                'supplier_id' => 0,
                                'invoice_id' => $id,
                                'opening_stock' => $opening_stock,
                                'closing_stock' => $closing_stock,
                                'date' => Carbon::now()->format('Y-m-d'),
                                'unit_price' => $product_price,
                                'quantity' => $ret_quantity,
                                'value' => $ret_quantity * $product_price,
                                'remarks' => "SalesReturn " . ($id ?? ''),
                            ]);
                        }
                    }
                    $message = sendMessage(3);
                    $notification = new Notification();
                    $notification->name = $message->name;
                    $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
                    // $token_string = DB::select('select token from fcm_tokens where user_id =?',[$order->shop_id]);
                    // $token_string = $token_string[0]->token;
                    if ($shortOrReturn > 0) {
                        $item->status = "Partially Delivered";
                        $content  = str_replace('{status}', "Partially Delivered", $content);
                    } else {
                        $item->status = "Completed";
                        $content  = str_replace('{status}', "Completed", $content);
                    }
                    $content  = str_replace('{status}', "On The Way", $content);
                    $notification->description = $content;
                    $notification->status = "Unread";
                    $notification->user_id = $order->shop_id;
                    $notification->save();
                    $item->save();
                    $token_string = [];
                    $token_string = DB::select('select token from fcm_tokens where user_id =?',[$order->shop_id]);
                    if(count($token_string) > 0){
                        $token_string = $token_string[0]->token;
                        Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                    }
                }
            $invoice->save();
            DB::commit();
            return true;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }


    public function mass_change_status(Request $request)
    {
        $invoice_ids = $request->invoice_ids;
        if ($invoice_ids) {
            foreach ($invoice_ids as $id) {
                $this->statusChanged($id, $request->status);
            }
            // return response([
            //     'message' => "Order status Change to " . $request->status
            // ], 200);
             return response()->json([
                'status' => 200,
                'message' => "Order status Change to " . $request->status
            ]);
        }
    }


    public function statusReChanged($id, $status)
    {
        $invoice = Invoice::findOrFail($id);
        //        $invoice->status = $status;
        //        $invoice->save();
        //
        //        if($status == "On The Way"){
        //            $orders = Order::with('products')->whereIn('id',json_decode($invoice->shop_orders))->get();
        //            foreach ($orders as $order) {
        //                $item = Order::findOrFail($order->id);
        //                $item->status = "On The Way";
        //                $item->save();
        //
        //                $orderProducts = OrderProduct::where('order_id',$order->id)->get();
        //                foreach ($orderProducts as $orderProduct) {
        //                    $stock = Stock::where('product_id',$orderProduct->product_id)->first();
        //                    $stock->quantity = $stock->quantity - ($orderProduct->quantity - $orderProduct->short);
        //                    $stock->save();
        //                }
        //
        //                $customer = Customer::where('id',$order->shop_id)->first();
        //                $message = sendMessage(3);
        //                $notification = New Notification();
        //                $notification->name = $message->name;
        //                $content  = str_replace('{order_id}','#'.$order->id ,$message->content);
        //                $content  = str_replace('{status}',"On The Way" ,$content);
        //                $notification->description = $content;
        //                $notification->status = "Unread";
        //                $notification->user_id = $order->shop_id;
        //                $notification->save();
        //            }
        //        }

        if ($status == "Pending" && $invoice->status == "Full Short") {

            $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
            foreach ($orders as $order) {

                $item = Order::findOrFail($order->id);
                $item->status = $status;
                $item->save();

                $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                foreach ($orderProducts as $orderProduct) {
                    $product = OrderProduct::where('id', $orderProduct->id)->first();
                    $product->short = '';
                    $product->save();
                }
                //                $customer = Customer::where('id',$order->shop_id)->first();
                //                $message = sendMessage(3);
                //                $notification = New Notification();
                //                $notification->name = $message->name;
                //                $content  = str_replace('{order_id}','#'.$order->id ,$message->content);
                //                $content  = str_replace('{status}',"Full Short" ,$content);
                //                $notification->description = $content;
                //                $notification->status = "Unread";
                //                $notification->user_id = $order->shop_id;
                //                $notification->save();
            }
        }
        if ($status == "Pending" && $invoice->status == "Full Short") {

            $orders = Order::with('products')->whereIn('id', json_decode($invoice->shop_orders))->get();
            foreach ($orders as $order) {

                $item = Order::findOrFail($order->id);
                $item->status = $status;
                $item->save();

                $orderProducts = OrderProduct::where('order_id', $order->id)->get();
                foreach ($orderProducts as $orderProduct) {
                    $product = OrderProduct::where('id', $orderProduct->id)->first();
                    $product->short = '';
                    $product->save();
                }
                //                $customer = Customer::where('id',$order->shop_id)->first();
                //                $message = sendMessage(3);
                //                $notification = New Notification();
                //                $notification->name = $message->name;
                //                $content  = str_replace('{order_id}','#'.$order->id ,$message->content);
                //                $content  = str_replace('{status}',"Full Short" ,$content);
                //                $notification->description = $content;
                //                $notification->status = "Unread";
                //                $notification->user_id = $order->shop_id;
                //                $notification->save();
            }
        }

        //        if($status == "Full Return"){
        //            $orders = Order::with('products')->whereIn('id',json_decode($invoice->shop_orders))->get();
        //            foreach ($orders as $order) {
        //                $item = Order::findOrFail($order->id);
        //                $item->status = "Full Return";
        //                $item->save();
        //
        //                $orderProducts = OrderProduct::where('order_id',$order->id)->get();
        //                foreach ($orderProducts as $orderProduct) {
        //
        //                    $product = OrderProduct::where('id',$orderProduct->id)->first();
        //                    $product->return = ($product->quantity - $product->short);
        //                    $product->save();
        //
        //                    $stock = Stock::where('product_id',$orderProduct->product_id)->first();
        //                    $stock->quantity = $stock->quantity + ($orderProduct->quantity - $orderProduct->short);
        //                    $stock->save();
        //                }
        //
        //                $customer = Customer::where('id',$order->shop_id)->first();
        //                $message = sendMessage(3);
        //                $notification = New Notification();
        //                $notification->name = $message->name;
        //                $content  = str_replace('{order_id}','#'.$order->id ,$message->content);
        //                $content  = str_replace('{status}',"Full Return" ,$content);
        //                $notification->description = $content;
        //                $notification->status = "Unread";
        //                $notification->user_id = $order->shop_id;
        //                $notification->save();
        //            }
        //        }
        //
        //        if($status == "Completed"){
        //            $orders = Order::with('products')->whereIn('id',json_decode($invoice->shop_orders))->get();
        //            foreach ($orders as $order) {
        //                $item = Order::findOrFail($order->id);
        //                $orderProducts = OrderProduct::where('order_id',$order->id)->get();
        //                $shortOrReturn = 0;
        //                foreach ($orderProducts as $orderProduct) {
        //                    $stock = Stock::where('product_id',$orderProduct->product_id)->first();
        //                    $stock->quantity = $stock->quantity + $orderProduct->return;
        //                    $stock->save();
        //                    $shortOrReturn = $orderProduct->return + $orderProduct->short;
        //                }
        //                $customer = Customer::where('id',$order->shop_id)->first();
        //                $message = sendMessage(3);
        //                $notification = New Notification();
        //                $notification->name = $message->name;
        //                $content  = str_replace('{order_id}','#'.$order->id ,$message->content);
        //
        //
        //                if($shortOrReturn > 0) {
        //                    $item->status = "Partially Delivered";
        //                    $content  = str_replace('{status}',"Partially Delivered" ,$content);
        //                }else{
        //                    $item->status = "Completed";
        //                    $content  = str_replace('{status}',"Completed" ,$content);
        //                }
        //                $content  = str_replace('{status}',"On The Way" ,$content);
        //                $notification->description = $content;
        //                $notification->status = "Unread";
        //                $notification->user_id = $order->shop_id;
        //                $notification->save();
        //                $item->save();
        //            }
        //
        //        }

        return response([
            'message' => "Order status Change to " . $status
        ], 200);
    }

    public function re_change_status(Request $request)
    {

        $invoice_ids = $request->invoice_ids;
        if ($invoice_ids) {
            foreach ($invoice_ids as $id) {
                $this->statusChanged($id, $request->status);
            }
            return response([
                'message' => "Order status Change to " . $request->status
            ], 200);
        }
    }
    
    public function all(){
        ini_set('memory_limit', '-1');
         $date = Carbon::now()->format('Y-m-d');
        // $date = Carbon::create(2025, 11, 19)->format('Y-m-d');
        $invoice = Invoice::where('date','=',$date)
                    ->with('delivery')
                    ->orderBy('delivery_man_id', 'asc')
                    ->orderBy('shop_id', 'asc')
                    ->get();
        // dd($invoice);
        // if(count())
        $invoices = [];
        foreach($invoice as $inv){
        $userId = User::where('id','=',$inv->shop_id)->first()->id;
        $customerPhone = User::where('id','=',$inv->shop_id)->first()->phone;
        $customerInfo = Customer::where('user_id','=',$userId)->with('zone','area')->first();
        $inv->products =  DB::table('invoice_products')
                            ->join('products', 'invoice_products.product_id', '=', 'products.id')
                            ->leftJoin('product_forms', 'products.product_forms_id', '=', 'product_forms.id')
                            ->leftJoin('manufacturing_companies', 'products.manufacturing_company_id', '=', 'manufacturing_companies.id')
                            ->where('invoice_products.invoice_id', '=', $inv->id)
                            ->select(
                                'invoice_products.*',
                                'products.commercial_name',
                                'products.box_size',
                                'product_forms.name as form_name',
                                'manufacturing_companies.name as company_name'
                            )->orderBy('products.commercial_name')->get();
        $inv->customer_info = $customerInfo;
        $inv->phone = $customerPhone;
        $invoices[] = $inv; 
        }
        return view('admin.invoice.all', compact('invoices'));
    }
    
    public function print_merge(Request $request){
        // dd($request->all());
        // $invoices = $request->invoice_ids;
        
        // $invoice = Invoice::whereIn('id', $request->invoice_ids)->with('delivery')->get();
        // dd($invoice);
        // if(count())
        $invoice = Invoice::whereIn('id', $request->invoice_ids)
                    ->with('delivery')
                    ->get();
        if ($invoice->isEmpty()) {
            return back()->with('error', 'No invoices found.');
        }
        
        // Get unique shop IDs
        $uniqueShopIds = $invoice->pluck('shop_id')->unique();
        
        if ($uniqueShopIds->count() > 1) {
            return back()->with('error', 'Selected invoices do not belong to the same shop.');
        }
        $invoices = [];
        foreach($invoice as $inv){
            $userId = User::where('id','=',$inv->shop_id)->first()->id;
            $customerPhone = User::where('id','=',$inv->shop_id)->first()->phone;
            $customerInfo = Customer::where('user_id','=',$userId)->with('zone','area')->first();
            $inv->products =  DB::table('invoice_products')
                                ->join('products', 'invoice_products.product_id', '=', 'products.id')
                                ->leftJoin('product_forms', 'products.product_forms_id', '=', 'product_forms.id')
                                ->leftJoin('manufacturing_companies', 'products.manufacturing_company_id', '=', 'manufacturing_companies.id')
                                ->where('invoice_products.invoice_id', '=', $inv->id)
                                ->select(
                                    'invoice_products.*',
                                    'products.commercial_name',
                                    'products.box_size',
                                    'product_forms.name as form_name',
                                    'manufacturing_companies.name as company_name'
                                )->orderBy('products.commercial_name')->get();
            $inv->customer_info = $customerInfo;
            $inv->phone = $customerPhone;
            $invoices[] = $inv; 
        }
        return view('admin.invoice.print_merge', compact('invoices'));
    }
    
    public function invoice_edit($id){
        
        $invoice = DB::table('invoice_products')
                            ->join('products', 'invoice_products.product_id', '=', 'products.id')
                            ->leftJoin('product_forms', 'products.product_forms_id', '=', 'product_forms.id')
                            ->leftJoin('manufacturing_companies', 'products.manufacturing_company_id', '=', 'manufacturing_companies.id')
                            ->where('invoice_products.invoice_id','=',$id)
                            ->where('invoice_products.delivered_quantity','>',0)
                            ->select(
                                'invoice_products.*',
                                'products.commercial_name',
                                'products.box_size',
                                'product_forms.name as form_name',
                                'manufacturing_companies.name as company_name'
                            )
                            ->orderBy('invoice_products.id')
                            ->get();
        // dd($invoice);
        return view('admin.invoice.invoice_edit', compact('invoice','id'));
    }
    
    public function row_update(request $request){
        try {
            $offer = Offer::where('id','=',1)
                    ->where('status','=',1)
                    ->first();
            $offerPercent = 0.00;
            $offerAmount = 0.00;
            $addi_discount = 0.00;
            $addi_discount_amount = 0.00;
            if($offer){
                $offerPercent = $offer->discount;
                $offerAmount = $offer->amount;
            }
        
            // ✅ Sanitize & format numbers
            $mrp = round((float) $request->mrp, 2);
            $discount = round((float) $request->discount, 2);
            $sale_price = round((float) $request->sale_price, 2);
            $purchase_price = round((float) $request->purchase_price, 2);
            $total_mrp = round((float) $request->total_mrp, 2);
            $total_discount = round((float) $request->total_discount, 2);
            $net_payble = round((float) $request->net_payable, 2);
            $total_ordered = round((float) $request->total_order, 2);
            if($net_payble >= $offerAmount){
                $addi_discount = $offerPercent;
                $addi_discount_amount = round(($net_payble * $offerPercent)/100,2);
            }
            else{
                $addi_discount = 0.00;
                $addi_discount_amount = 0.00;
            }
            // ✅ Get existing quantity from DB (important)
            $row = DB::table('invoice_products')
                ->where('id', $request->id)
                ->first();
    
            if (!$row) {
                return response()->json([
                    'status' => false,
                    'message' => 'Row not found'
                ]);
            }
    
            $total_qty = $row->total_quantity;
            $delivered_qty = $row->delivered_quantity;
    
            // ✅ Calculations
            $discount_amount = round(($mrp * $discount) / 100, 2);
            $total_amount = round($net_payble, 2);
            $total_ordered_product = round($sale_price * $total_qty,2);
            // ✅ Update only allowed fields
            DB::table('invoice_products')
                ->where('id', $request->id)
                ->update([
                    'mrp' => $mrp,
                    'discount' => $discount,
                    'discount_amount' => $discount_amount,
                    'sale_price' => $sale_price,
                    'purchase_price' => $purchase_price,
                    'total_ordered' => $total_ordered_product,
                    'updated_at' => now(),
                ]);
            
            DB::table('invoices')
                ->where('id', '=', $request->invoice_id)
                ->update([
                    'total_mrp' => $total_mrp,
                    'total_discount_amount' => $total_discount,
                    'total_amount' => $net_payble,
                    'order_amount' => $total_ordered,
                    'addi_discount' => $addi_discount,
                    'addi_discount_amount' => $addi_discount_amount,
                    'updated_at' => now(),
                ]);
            
            DB::table('invoices')
                ->where('id','=',$request->invoice_id)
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
    
            return response()->json([
                'status' => true,
                'message' => $net_payble,
            ]);
        
            } catch (\Exception $e) {
        
                return response()->json([
                    'status' => false,
                    'message' => $e->getMessage(),
                    'error' => $e->getMessage()
                ], 500);
            }
    }
}
