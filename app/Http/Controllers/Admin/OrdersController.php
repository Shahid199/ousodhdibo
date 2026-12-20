<?php

namespace App\Http\Controllers\Admin;

use App\Events\OrderEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyOrderRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceOrder;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\Zone;
use Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Artisan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class OrdersController extends Controller
{
    public function index(Request $request)
    {
        abort_if(Gate::denies('order_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $today = Carbon::today()->toDateString();
        if ($request->ajax()) {
            if(Auth::id() == 1 || Auth::id() == 609 || Auth::id() == 887){
                $query = Order::with([
                    'customer', 'customer.roles', 'customer.customer',
                    'customer.customer.media', 'customer.customer.register_by',
                    'shop', 'shop.media', 'shop.zone'
                ])
                ->orderByDesc('orders.id')
                ->select(
                    DB::raw(sprintf('%s.*', (new Order())->getTable())),
                    DB::raw("(
                            SELECT 
                                CASE
                                    WHEN EXISTS (
                                        SELECT 1 FROM orders o2
                                        WHERE o2.shop_id = orders.shop_id
                                        AND DATE(o2.order_date) = '{$today}'
                                    )
                                    THEN (
                                        SELECT MAX(DATE(o1.order_date))
                                        FROM orders o1
                                        WHERE o1.shop_id = orders.shop_id
                                        AND DATE(o1.order_date) < '{$today}'
                                    )
                                    ELSE (
                                        SELECT MAX(DATE(o3.order_date))
                                        FROM orders o3
                                        WHERE o3.shop_id = orders.shop_id
                                    )
                                END
                        ) AS last_order_date")
                    );
            }else{
                $query = Order::with([
                'customer', 'customer.roles', 'customer.customer',
                'customer.customer.media', 'customer.customer.register_by',
                'shop', 'shop.media', 'shop.zone'
                ])
                ->whereHas('customer.customer', function ($q) {
                    $q->where('register_by_id', Auth::id());
                })
                ->orderByDesc('orders.id')
                ->select(
                    DB::raw(sprintf('%s.*', (new Order())->getTable())),
                    DB::raw("(
                            SELECT 
                                CASE
                                    WHEN EXISTS (
                                        SELECT 1 FROM orders o2
                                        WHERE o2.shop_id = orders.shop_id
                                        AND DATE(o2.order_date) = '{$today}'
                                    )
                                    THEN (
                                        SELECT MAX(DATE(o1.order_date))
                                        FROM orders o1
                                        WHERE o1.shop_id = orders.shop_id
                                        AND DATE(o1.order_date) < '{$today}'
                                    )
                                    ELSE (
                                        SELECT MAX(DATE(o3.order_date))
                                        FROM orders o3
                                        WHERE o3.shop_id = orders.shop_id
                                    )
                                END
                        ) AS last_order_date")
                    );
            }
                // ->select(sprintf('%s.*', (new Order())->table));
            $table = Datatables::of($query);

            // $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('placeholder', function ($row) {
                return $row->id;
            });
            $table->addColumn('actions', '&nbsp;');
            
            $table->addColumn('last_order_date', function ($row) {
                return $row->last_order_date ? $row->last_order_date : "";
            });
            $table->editColumn('actions', function ($row) {
                $viewGate = 'order_show';
                $editGate = '';
                $deleteGate = '';
                $crudRoutePart = 'orders';

                return view('partials.datatablesActions', compact(
                    'viewGate',
                    'editGate',
                    'deleteGate',
                    'crudRoutePart',
                    'row'
                ));
            });

            $table->filterColumn('id', function ($query, $keyword) {
                $query->where('id', $keyword);
            });

            $table->filterColumn('shop_details', function ($query, $keyword) {
                $query->where('shop_id', $keyword);
            });

            $table->filterColumn('zone', function ($query, $keyword) {
                $query->whereHas('shop', function (Builder $query) use ($keyword) {
                    $query->where('zone_id', $keyword);
                });
            });

            $table->editColumn('id', function ($row) {
                $flag = " btn-primary";
                $title = "NORMAL ORDER";
                if(!is_null($row->getRawOriginal('order_placed_at'))){
                    $flag = ' btn-warning';
                    $title = "PRE-ORDER";
                }
                return '<a class="btn btn-xs'.$flag.'" data-toggle="tooltip" title='.$title.' href="' . route('admin.orders.show', $row->id) . '">' . $row->id . '</a>';
            });

            $table->editColumn('zone', function ($row) {
                // return $row->shop->zone ? $row->shop->zone->zone_name : "";
                return optional(optional($row->shop)->zone)->zone_name ?? '';
            });

            // $table->addColumn('shop_details', function ($row) {
            //     return '<b>' . $row->customer->customer->shop_name . '</b><br>' . $row->customer->customer->shop_address . '<br>' . $row->customer->phone . '<br><b> Total Order count : ' . $row->shop_order_number . '</b>';
            // });
            $table->addColumn('shop_details', function ($row) {
                return '<b>' . (optional(optional($row->customer)->customer)->shop_name ?? 'N/A') . '</b><br>'
                    . (optional(optional($row->customer)->customer)->shop_address ?? 'N/A') . '<br>'
                    . (optional($row->customer)->phone ?? 'N/A') . '<br>'
                    . '<b>Total Order count : ' . ($row->shop_order_number ?? 0) . '</b>';
            });

            $table->filterColumn('created_at', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                $query->whereBetween('created_at', [$date[0] . ':00', $date[1] . ':00']);
            });

            $table->addColumn('shop_address', function ($row) {
                return $row->customer ? $row->customer->shop_address : '';
            });

            $table->filterColumn('status', function($query, $status){
                if($status == "Pre-Order"){
                    return $query->whereNotNull('order_placed_at');
                }
                return $query->where('status',$status);
            });

            $table->editColumn('amount', function ($row) {
                return $row->amount ? $row->amount : '';
            });
            $table->editColumn('status', function ($row) {
                if ($row->status == 'Completed' || $row->status == 'Partially Delivered' || $row->status == 'On The Way' || $row->status == 'Full Short' || $row->status == 'Full Return') {
                    return "<span class='text-danger'>" . $row->status . "</span>";
                }
                return $this->statusList($row->status, $row->id);
            });
            $table->addColumn('shop_added_by', function ($row) {
                // return $row->customer->customer->register_by ? $row->customer->customer->register_by->name : "Registered From App";
                return optional(
                   optional(
                       optional($row->customer)->customer
                   )->register_by
               )->name ?? 'Registered From App';
            });
            

            $table->editColumn('shop_order_number', function ($row) {
                return $row->shop_order_number ? $row->shop_order_number : '';
            });

            $table->rawColumns(['actions', 'placeholder', 'shop', 'status', 'shop_details', 'id']);

            return $table->make(true);
        }
        $statuses = [
            "",
            "Pre-Order",
            "Pending",
            "Accepted",
            "On The Way",
            "Completed",
            "Canceled",
            "Rejected",
            "Partially Delivered",
            "Reordered by Admin",
            "Full Short",
            "Full Return"
        ];
        return view('admin.orders.index', compact('statuses'));
    }

    public function create()
    {
        abort_if(Gate::denies('order_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $shops = Customer::pluck('shop_name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $zones = Zone::pluck('zone_name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.orders.create', compact('shops', 'zones'));
    }

    public function store(Request $request)
    {

        $latestOrderID = Order::query()->where('shop_id', $request->shop_id)->OrderBy('id','desc')->first();
        //dd($latestOrderID);
        if ($latestOrderID) {
            $request['shop_order_number'] = $latestOrderID->shop_order_number + 1;
        } else {
            $request['shop_order_number'] = 1;
        }
        $request['status'] = "Pending";

        $order = Order::create($request->all());

        foreach ($request->products as $product) {
            $orderProduct =  new OrderProduct();
            $orderProduct->order_id = $order->id;
            $orderProduct->product_id = $product['id'];
            $orderProduct->quantity = $product['product_quantity'];
            $orderProduct->price = $product['sale_price'];
            $orderProduct->mrp = $product['mrp'];
            $orderProduct->discount = $product['discount'];
            $orderProduct->sale_price = $product['sale_price'];
            $orderProduct->save();
        }


        return response(array(
            'status' => 'success',
            'message' => 'Order successfully Created'
        ), Response::HTTP_OK);
    }

    public function edit($order)
    {
        abort_if(Gate::denies('order_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $shops = Customer::pluck('shop_name', 'id')->prepend(trans('global.pleaseSelect'), '');
        $zones = Zone::pluck('zone_name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $order = Order::with('products')->where('id', $order)->first();

        return view('admin.orders.edit', compact('order', 'shops', 'zones'));
    }

    public function update(UpdateOrderRequest $request, Order $order)
    {
        $order->update($request->all());

        return redirect()->route('admin.orders.index');
    }

    public function show(Order $order)
    {
        abort_if(Gate::denies('order_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $order->load('customer', 'products');

        return view('admin.orders.show', compact('order'));
    }

    public function destroy(Order $order)
    {
        abort_if(Gate::denies('order_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $order->delete();

        return back();
    }

    public function massDestroy(MassDestroyOrderRequest $request)
    {
        Order::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function products(Request $request)
    {
        if (isset($request['q'])) {
            $product = Product::with(['manufacturing_company', 'product_forms', 'product_generics'])->where('commercial_name', 'like', '%' . $request['q'] . '%')->get();
        } else {
            $product = Product::with(['manufacturing_company', 'product_forms', 'product_generics'])->get();
        }
        $product = $product->map(function ($item) {
            return [
                "id" => $item->id,
                "text" => $item->product_forms->name . ' ' . $item->commercial_name . ' ' . $item->strength . ' (' . $item->box_size . ' ' . $item->unit_type . ')',
                "image" => $item->getFirstMediaUrl('photo'),
                "mrp" => $item->mrp,
                "sale_price" => $item->sale_price,
                "discount" => $item->discount,
                "strength" => $item->strength,
                "box_size" => $item->box_size,
                "unit_type" => $item->unit_type,
                "manufacturing_company" => $item->manufacturing_company ? $item->manufacturing_company->name : '',
                "product_forms" => $item->product_forms ? $item->product_forms->name : '',
                "product_generics" => $item->product_generics ? $item->product_generics->name : '',
            ];
        });
        return $product;
    }

    public function invoiceGenerate()
    {

        $shops = Order::groupBy('shop_id')->get();

        foreach ($shops as $shop) {
            $shopsOrder = Order::where('shop_id', $shop->shop_id)->get();

            $invoice = new Invoice();
            $invoice->shop_id = $shop->shop_id;
            $invoice->save();
            foreach ($shopsOrder as $item) {

                DB::table('invoice_order')->insert([
                    'invoice_id' => $invoice->id,
                    'order_id' => $item->id
                ]);
            }
        }
    }

    public function statusList($status, $id)
    {
        $allStatus = array(
            "Pending" => array(
                "name" => "Pending",
                "icon" => "fe-tag",
                "color" => "btn-primary"
            ),
            "Accepted" => array(
                "name" => "Accepted",
                "icon" => "far fa-stop-circle",
                "color" => "btn-warning"
            ),
            "Rejected" => array(
                "name" => "Rejected",
                "color" => "btn-danger"
            ),
            "On The Way" => array(
                "name" => "On The Way",
                "icon" => "fe-tag",
                "color" => "btn-info"
            ),
            "Completed" => array(
                "name" => "Completed",
                "color" => "btn-danger"
            ),
            "Canceled" => array(
                "name" => "Canceled",
                "color" => "btn-danger"
            ),
            "Partially Delivered" => array(
                "name" => "Partially Delivered",
                "color" => "btn-danger"
            ),
            "Reordered by Admin" => array(
                "name" => "Reordered by Admin",
                "color" => "btn-danger"
            ),
            "Full Return" => array(
                "name" => "Full Return",
                "color" => "btn-danger"
            ),
            "Full Short" => array(
                "name" => "Full Short",
                "color" => "btn-danger"
            ),


        );
        $html = '';
        if (auth()->user()->can('order_edit')) {
            foreach ($allStatus as $value) {
                if ($allStatus[$status]['name'] != $value['name']) {
                    if ($value['name'] == 'Pending'  || $value['name'] == 'Rejected') {
                        $html = $html . "<a class='dropdown-item btn-sm btn-status' data-id='" . $id . "' data-status='" . $value['name'] . "' href='#'>" . $value['name'] . "</a>";
                    }
                }
            }
        }

        $html =  '<div class="btn-group">
                    <button class="btn btn-xs dropdown-toggle ' . $allStatus[$status]['color'] . '" type="button" data-toggle="dropdown">
                        ' . $allStatus[$status]['name'] . '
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
        $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1','value2'])->find(SiteSetting::PREORDER);

        // pending e aina then accepte korbe order
        // cancel hoile sob shesh
        DB::beginTransaction();
        $order = Order::findOrFail($request->id);
        if ($order->status == "Rejected" && $request->status == "Pending" && $preOrder->value2 == false) {
            OrderEvent::dispatch($order, 'created');
        
        }
        $order->status = $request->status;
        $order->save();
        DB::commit();
        
        if ($request->status == 'Rejected' && $preOrder->value2 == false) {
            OrderEvent::dispatch($order, 'cancel');
        }
        $customer = Customer::where('id', $order->shop_id)->first();
        // $message = sendMessage(3);
        // $notification = new Notification();
        // $notification->name = $message->name;
        // $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
        // $content  = str_replace('{status}', $request->status, $content);
        // $notification->description = $content;
        // $notification->status = "Unread";
        // $notification->user_id = $order->shop_id;
        // $token_string = [];
        // $notification->save();
        // $token_string = DB::select('select token from fcm_tokens where user_id = (select shop_id from orders where id = ?)',[$order->id]);
        // if(count($token_string) > 0){
        //     $token_string = $token_string[0]->token;
        //     Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
        // }
        return response([
            'message' => "Order status Change to " .$request->status
        ], 200);
    }

    public function mass_status_update_old(Request $request)
    {
       // dd($request->all());
        Order::whereIn('id', $request->order_ids)
            ->whereIn('status', [ORDER::STATUS_SELECT['Pending'], ORDER::STATUS_SELECT['Accepted'], ORDER::STATUS_SELECT['Rejected']])
            ->update([
                'status' => $request->status
            ]);
            for($i=0;$i<count($request->order_ids);$i++){
                $message = sendMessage(3);
                $notification = new Notification();
                $notification->name = $message->name;
                $content  = str_replace('{order_id}', '#' . $request->order_ids[$i], $message->content);
                $content  = str_replace('{status}', $request->status, $content);
                $notification->description = $content;
                $notification->status = "Unread";
                $notification->user_id = $request->order_ids[$i];
                $token_string = [];
                $token_string = DB::select('select token from fcm_tokens where user_id = (select shop_id from orders where id = ?)',[$request->order_ids[$i]]);
                if(count($token_string) > 0){
                    $token_string = $token_string[0]->token;
                    Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                }
                $notification->save();
            }
        return response()->json(['message' => 'Mass Status update successful'], 201);
    }
    
    public function mass_status_update_old_new(Request $request)
    {
        foreach ($request->order_ids as $orderId) {
            $singleRequest = new Request([
                'id'     => $orderId,
                'status' => $request->status
            ]);
            $this->status($singleRequest);
        }
        
       $ordersQuery = Order::whereIn('id', $request->order_ids);
    
        $from = $ordersQuery->min('created_at');
        $to   = $ordersQuery->max('created_at');
    
        if (!$from || !$to) {
            return response()->json([
                'message' => 'No valid order dates found'
            ], 400);
        }
        Artisan::call('invoiceonorder:generate', [
            'from' => $from,
            'to'   => $to,
        ]);
    
        return response()->json([
            'message' => 'Mass Status update successful'
        ], 200);
    }
    
    public function mass_status_update(Request $request)
    {
        DB::beginTransaction();
    
        try {
    
            foreach ($request->order_ids as $orderId) {
                $singleRequest = new Request([
                    'id'     => $orderId,
                    'status' => $request->status
                ]);
    
                $this->status($singleRequest);
            }
    
            $ordersQuery = Order::whereIn('id', $request->order_ids);
    
            $from = $ordersQuery->min('created_at');
            $to   = $ordersQuery->max('created_at');
    
            if (!$from || !$to) {
                throw new \Exception('No valid order dates found');
            }
    
            Artisan::call('invoiceonorder:generate', [
                'from' => $from,
                'to'   => $to,
            ]);
    
            DB::commit();
    
            return response()->json([
                'message' => 'Mass Status update successful'
            ], 200);
    
        } catch (\Exception $e) {
    
            DB::rollBack();
    
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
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
    public function adjust_old(Request $request)
    {
        $date = now()->format('Y-m-d');
        $prodShort = "(Order Id #".$request['order_id'].")"."Sorry for short some product.Below is the product list.\n";
        $prodReturn = "(Order Id #".$request['order_id'].")"."Below is the return product list.\n";
        $shop_id = DB::select('select shop_id from orders where id = ?',[$request['order_id']]);
        $shop_id = $shop_id[0]->shop_id;
        $flagShort = 0;
        $flagReturn = 0;
        for ($i = 0; $i < $request->orders_count; $i++) {
            $prodId = $request['product_id'][$i];
            $orderId = $request['order_id'];
            $invoice = InvoiceOrder::where('order_id', '=' , (int)$orderId)->first()->invoice_id;
            $returnQ = 0;
            $orderProduct = OrderProduct::with('product')->where('order_id', $request['order_id'])->where('product_id', $request['product_id'][$i])->first();
            if ($request['short'][$i] != null) {
                $flagShort = 1;
                $orderProduct->short = $request['short'][$i];
                $prodShort = $prodShort." ".$orderProduct->product->commercial_name." "."short quantity"." ".$orderProduct->short."\n";
            }
            if ($request['return'][$i] != null) {
                $orderProduct->return = $request['return'][$i];
                $flagReturn = 1;
                $returnQ = (int)$request['return'][$i];
                $prodReturn = $prodReturn." ".$orderProduct->product->commercial_name." "."return quantity"." ".$orderProduct->return."\n";
            }
            $orderProduct->save();
            $this->recalculateInvoice($invoice);
            // $orderProduct->save();
            if($flagReturn == 1){
                if ($returnQ > 0) {
                    DB::table('return_product')->upsert(
                        [
                            [
                                'product_id'  => $prodId,
                                'order_id'    => $orderId,
                                'date'        => $date,
                                'invoice_id'  => (int)$invoice,
                                'quantity'    => $returnQ,
                                'updated_at'  => now(),
                                'created_at'  => now(),
                            ]
                        ],
                        ['product_id', 'order_id'],
                        ['date', 'invoice_id', 'quantity', 'updated_at']
                    );
                } else {
                    DB::table('return_product')
                    ->where('product_id', $prodId)
                    ->where('order_id', $orderId)
                    ->update([
                        'date'        => $date,
                        'invoice_id'  => (int)$invoice,
                        'quantity'    => $returnQ,
                        'updated_at'  => now(),
                    ]);
                }
            }
        }
        if($flagShort == 1){
            $token_string = [];
            $message = sendMessage(3);
            $notification = new Notification();
            $notification->name = "Short Product";
            $content = $prodShort;
            $notification->description = $content;
            $notification->status = "Unread";
            $notification->user_id = $shop_id;
            $token_string = DB::select('select token from fcm_tokens where user_id = (select shop_id from orders where id = ?)',[$request['order_id']]);
            $notification->save();
            if(count($token_string) > 0){
                $token_string = $token_string[0]->token;
                Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
            }
        }
        if($flagReturn == 1){
            $token_string = [];
            $message = sendMessage(3);
            $notification = new Notification();
            $notification->name = "Return Product";
            $content = $prodReturn;
            $notification->description = $content;
            $notification->status = "Unread";
            $notification->user_id = $shop_id;
            $token_string = DB::select('select token from fcm_tokens where user_id = (select shop_id from orders where id = ?)',[$request['order_id']]);
            $notification->save();
            if(count($token_string) > 0){
                $token_string = $token_string[0]->token;
                Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
            }
        }
        return back();
    }
    
    public function adjust(Request $request)
    {
        dd($request->all());
        $date = now()->format('Y-m-d');
        $prodShort = "(Order Id #".$request['order_id'].")"."Sorry for short some product.Below is the product list.\n";
        $prodReturn = "(Order Id #".$request['order_id'].")"."Below is the return product list.\n";
        $shop_id = DB::select('select shop_id from orders where id = ?',[$request['order_id']]);
        $shop_id = $shop_id[0]->shop_id;
        $flagShort = 0;
        $flagReturn = 0;
        for ($i = 0; $i < $request->orders_count; $i++) {
            $prodId = $request['product_id'][$i];
            $orderId = $request['order_id'];
            $invoice = InvoiceOrder::where('order_id', '=' , (int)$orderId)->first()->invoice_id;
            $returnQ = 0;
            $orderProduct = OrderProduct::with('product')->where('order_id', $request['order_id'])->where('product_id', $request['product_id'][$i])->first();
            if ($request['short'][$i] != null) {
                $flagShort = 1;
                $orderProduct->short = $request['short'][$i];
                $prodShort = $prodShort." ".$orderProduct->product->commercial_name." "."short quantity"." ".$orderProduct->short."\n";
            }
            if ($request['return'][$i] != null) {
                $orderProduct->return = $request['return'][$i];
                $flagReturn = 1;
                $returnQ = (int)$request['return'][$i];
                $prodReturn = $prodReturn." ".$orderProduct->product->commercial_name." "."return quantity"." ".$orderProduct->return."\n";
            }
            $orderProduct->save();
            $this->recalculateInvoice($invoice);
            // $orderProduct->save();
            if($flagReturn == 1){
                if ($returnQ > 0) {
                    DB::table('return_product')->upsert(
                        [
                            [
                                'product_id'  => $prodId,
                                'order_id'    => $orderId,
                                'date'        => $date,
                                'invoice_id'  => (int)$invoice,
                                'quantity'    => $returnQ,
                                'updated_at'  => now(),
                                'created_at'  => now(),
                            ]
                        ],
                        ['product_id', 'order_id'],
                        ['date', 'invoice_id', 'quantity', 'updated_at']
                    );
                } else {
                    DB::table('return_product')
                    ->where('product_id', $prodId)
                    ->where('order_id', $orderId)
                    ->update([
                        'date'        => $date,
                        'invoice_id'  => (int)$invoice,
                        'quantity'    => $returnQ,
                        'updated_at'  => now(),
                    ]);
                }
            }
        }
        if($flagShort == 1){
            $token_string = [];
            $message = sendMessage(3);
            $notification = new Notification();
            $notification->name = "Short Product";
            $content = $prodShort;
            $notification->description = $content;
            $notification->status = "Unread";
            $notification->user_id = $shop_id;
            $token_string = DB::select('select token from fcm_tokens where user_id = (select shop_id from orders where id = ?)',[$request['order_id']]);
            $notification->save();
            if(count($token_string) > 0){
                $token_string = $token_string[0]->token;
                Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
            }
        }
        if($flagReturn == 1){
            $token_string = [];
            $message = sendMessage(3);
            $notification = new Notification();
            $notification->name = "Return Product";
            $content = $prodReturn;
            $notification->description = $content;
            $notification->status = "Unread";
            $notification->user_id = $shop_id;
            $token_string = DB::select('select token from fcm_tokens where user_id = (select shop_id from orders where id = ?)',[$request['order_id']]);
            $notification->save();
            if(count($token_string) > 0){
                $token_string = $token_string[0]->token;
                Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
            }
        }
        return back();
    }

    public function updatePrice()
    {
        //        $orderProducts = OrderProduct::with('product')->get();
        //        foreach ($orderProducts as $orderProduct) {
        //
        //            $temp = OrderProduct::where('product_id',$orderProduct->product_id)->update([
        //                'mrp' =>$orderProduct->product->mrp,
        //                'discount' =>$orderProduct->product->discount,
        //                'sale_price' =>$orderProduct->product->sale_price,
        //            ]);
        //        }

    }

    public function reOrder($id)
    {

        $oldOrder = Order::with('customer', 'products')->where('orders.id', $id)->first();
        if ($oldOrder) {
            $latestOrderID = Order::query()->where('shop_id', $oldOrder->shop_id)->latest()->first();
            $order = new Order();
            $order->shop_order_number = $latestOrderID->shop_order_number + 1;
            $order->profit = $oldOrder->profit;
            $order->amount = $oldOrder->amount;
            $order->shop_id = $oldOrder->shop_id;
            $order->order_date = date('Y-m-d');
            $order->status = "Pending";
            $order->save();

            foreach ($oldOrder->products as $product) {
                $stock = DB::table('stock')->where('product_id', $product->product_id)->first();
                $current_price = $product->mrp;
                if ($stock) {
                    $current_price = $stock->unite_price;
                }
                $orderProduct = new OrderProduct();
                $orderProduct->order_id = $order->id;
                $orderProduct->product_id = $product->product_id;
                $orderProduct->quantity = $product->quantity;
                // $orderProduct->short = $product->short;
                // $orderProduct->return = $product->return;
                $orderProduct->price = $product->sale_price;
                $orderProduct->mrp = $product->mrp;
                $orderProduct->current_price = $current_price;
                $orderProduct->purchase = $product->purchase;
                $orderProduct->discount = $product->discount;
                $orderProduct->sale_price = $product->sale_price;
                $orderProduct->save();
            }

            return response([
                'message' => $order->id . " Order has been created"
            ], 200);
        }
    }
}
