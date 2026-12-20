<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\TopList;
use App\Models\TopListInvoice;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Artisan;
use Carbon\Carbon;
use App\Models\Requisition;
use Illuminate\Support\Facades\DB;

class TopListController extends Controller
{
    public function __construct()
    {
        $this->middleware('permissions:toplist_access')->only(['index','show']);
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // $query = TopList::with(['invoice','delivery','transactions'])->latest('id');
            $query = TopList::with([
                    'topListInvoices.invoice',
                    'delivery',
                    'transactions'
                ])
                ->withSum(
                    'invoices as total',
                    'delivered_amount_after_round'
                )
                ->latest('id');
            $table = Datatables::of($query);

            $table->addColumn('total', function ($row) {
                return $row->total;
                // return $row->total;
            });
            
            $table->filterColumn('id', function ($query, $keyword) {
                $query->where('id', $keyword);
            });
            
            $table->filterColumn('delivery', function ($query, $keyword) {
                $query->where('delivery_man_id', $keyword);
            });

            $table->filterColumn('date', function ($query, $keyword) {
                $date = explode(' - ', $keyword);
                $date1=explode(' ',$date[0]);
                $date2=explode(' ',$date[1]);
                $query->whereBetween('date', [$date1[0], $date2[0]]);
            });
            $table->editColumn('transactions',function($row){
                if($row->transactions->count() == 0) return null;
                $links = "";
                $row->transactions->map(function($trx) use(&$links){
                    $links .= "<a href=".route('admin.transaction.show',$trx->id)." target='_blank'>".$trx->id."</a>, ";
                });
                return rtrim($links,", ");
            });
            $table->addColumn('delivery', function ($row) {
                return $row->delivery->name.'<br>'.$row->delivery->code.'<br>'."(".$row->delivery->phone.")";
            });

            $table->addColumn('delivery', function ($row) {
                return $row->delivery->name.'<br>'.$row->delivery->code.'<br>'."(".$row->delivery->phone.")";
            });

            $table->addColumn('actions', function ($row) {
                return 
                '
                    <a class="btn btn-xs btn-primary" href="'.route('admin.toplist.show', $row->id).'"><i class="fa fa-eye"></i></a>
                    <a class="btn btn-xs btn-success" href="'.route('admin.toplist.print_product', $row->id).'"><i class="fa fa-print"></i></a>
                ';
            });


            $table->rawColumns(['actions','transactions']);

            return $table->escapeColumns([])->make();
        }
        return view('admin.toplist.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show_old($id)
    {
        $toplist = TopList::with('delivery')->where('id',$id)->first();
        $toplistinvoice = TopListInvoice::with('customer','invoice')->groupBy('shop_id')->selectRaw('*,sum(total) as total')->where('top_list_id',$id)->get();
         //dd($toplistinvoice);
        return view('admin.toplist.print', compact('toplistinvoice','toplist'));
    }
    
    public function show($id)
    {
        $toplist = TopList::with('delivery')->where('id',$id)->first();
        $toplistinvoice = TopListInvoice::with('customer', 'invoice')
                            ->where('top_list_id', $id)
                            ->orderBy('shop_id') // sort by shop_id
                            ->get();
        // $toplistinvoice = TopListInvoice::with('customer','invoice')->groupBy('shop_id')->selectRaw('*,sum(total) as total')->where('top_list_id',$id)->get();
        return view('admin.toplist.print', compact('toplistinvoice','toplist'));
    }
    
   public function generateToplist(){
       
        // 2️⃣ Get today's requisition (only one row)
        $now = Carbon::now();
        // 2️⃣ Check if any toplist already exists for today
        $exists = TopList::whereDate('date', $now->toDateString())->exists();
    
        if ($exists) {
            return response()->json([
                'message' => 'Toplist for today has already been generated.',
            ], 400);
        }
        $requisition = Requisition::whereDate('date', $now->toDateString())->first();
    
        if (!$requisition) {
            return response()->json([
                'message' => 'No data found for today.',
            ], 400);
        }
    
        // 3️⃣ Get order IDs from array
        $orderIds = json_decode($requisition->order_ids, true);
    
        if (empty($orderIds)) {
            return response()->json([
                'message' => 'No orders in today\'s requisition',
            ], 400);
        }
    
        $hasPending = Order::whereIn('id', $orderIds)
            ->where('status', 'Pending') // only check pending
            ->exists();
    
        if ($hasPending) {
            return response()->json([
                'message' => 'Cannot generate toplist. Some orders are still pending.',
            ], 400);
        }
        Artisan::call('toplists:generate');
        return response()->json([
            'message' => 'Toplists generated successfully',
        ]);
   }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
    public function print_product($id){
        // 'ip.product_id',
        //         'p.box_size',
        //         'rs.quantity as stock_quantity',
        //         DB::raw('CONCAT(pf.name, " ", p.commercial_name, " (", p.box_size, " Pcs)") as product_name'),
        //         DB::raw('SUM(ip.total_quantity) as total_quantity'),
        //         DB::raw('SUM(ip.short_quantity) as short_quantity'),
        //         DB::raw('SUM(ip.return_quantity) as return_quantity'),
        //         DB::raw('SUM(ip.delivered_quantity) as delivered_quantity'),
        //         DB::raw('SUM(ip.total_quantity * ip.sale_price) as total_sale_amount'),
        
            // ->join('products as p', 'p.id', '=', 'ip.product_id')
            // ->join('real_stocks as rs','rs.product_id','=','p.id')
            // ->leftJoin('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
            // ->leftJoin('manufacturing_companies as mf', 'p.manufacturing_company_id', '=', 'mf.id')
            // ->groupBy(
            //     'ip.product_id',
            //     'p.commercial_name',
            //     'p.box_size'
            // )
            // // ->orderByDesc('delivered_quantity')
            // ->orderBy('p.commercial_name')
        $missingPrice = DB::table('top_list_invoices as tli')
            ->join('invoice_products as ip', 'ip.invoice_id', '=', 'tli.invoice_id')
            ->where('tli.top_list_id', $id)
            ->where('ip.delivered_quantity','>', 0)
            ->where('ip.purchase_price', 0.00)
            ->select('ip.invoice_id', 'ip.product_id')
            ->first();
        $delivery = DB::table('top_lists as tl')
            ->join('delivery_men as d', 'd.id', '=', 'tl.delivery_man_id')
            ->where('tl.id', $id)
            ->first();
        
        if ($missingPrice) {
            $cogs = (object) [
                'cogs' => "Invoice ID {$missingPrice->invoice_id}, Product ID {$missingPrice->product_id} purchase price missing"
            ];
        } else {
        
                $cogs = DB::table('top_list_invoices as tli')
                    ->select(
                        DB::raw('SUM(ip.delivered_quantity * ip.purchase_price) as cogs')
                    )
                    ->join('invoice_products as ip', 'ip.invoice_id', '=', 'tli.invoice_id')
                    ->where('tli.top_list_id', $id)
                    ->first();
            }   
        
        // $data = DB::table('toplist_products')
        //     ->where('top_list_id', $id)
        //     ->get();
        $data = DB::table('toplist_products as tp')
                ->join('products as p', 'tp.product_id', '=', 'p.id')
                ->where('tp.top_list_id', $id)
                ->orderBy('p.commercial_name', 'asc')
                ->select('tp.*', 'p.commercial_name') // optional but recommended
                ->get();
        
        //  dd($cogs);
        return view('admin.toplist.print_product',compact('id','data','cogs','delivery'));
    }
}
