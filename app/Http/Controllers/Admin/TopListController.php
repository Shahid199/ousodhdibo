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
            $query = TopList::with(['invoice','delivery','transactions'])->latest('id');
            $table = Datatables::of($query);

            $table->addColumn('total', function ($row) {
                return $row->total;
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
                return '<a class="btn btn-xs btn-primary" href="'.route('admin.toplist.show', $row->id).'"><i class="fa fa-eye"></i></a>';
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
        $toplistinvoice = TopListInvoice::with('customer','invoice')->groupBy('shop_id')->selectRaw('*,sum(total) as total')->where('top_list_id',$id)->get();
        // $toplistinvoice = TopListInvoice::with('customer','invoice')->groupBy('shop_id')->selectRaw('*,sum(total) as total')->where('top_list_id',$id)->get();
        // dd($toplistinvoice);
        return view('admin.toplist.print', compact('toplistinvoice','toplist'));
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
}
