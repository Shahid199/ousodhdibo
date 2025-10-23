<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RealStock;
use App\Models\Stock;
use App\Models\StockAdjust;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;

class StockAdjustController extends Controller
{
    public function index(Request $request)
    {

        if ($request->ajax()) {
            $query = StockAdjust::query()->latest();
            $table = DataTables::of($query);

            $table->addColumn('product_name', function ($row) {
                return $row->product ? $row->product->product_forms->name . ' ' . $row->product->commercial_name . ' (' . $row->product->box_size . ' ' . $row->product->unit_type . ')' : '';
            });

            return $table->make(true);
        }

        return view('admin.stockAdjust.index');
    }


    public function create()
    {
        return view('admin.stockAdjust.create');
    }

    public function store(Request $request)
    {
        if ($request->stockAdjustType == "IN") {
            $stock = Stock::query()->where('product_id', $request->product_id)->first();
            $stock->quantity = $stock->quantity + $request->quantity;
            $stock->save();
            //real_stocks table
            $realStock = RealStock::query()->where('product_id', $request->product_id)->first();
            $realStock->quantity = $realStock->quantity + $request->quantity;
            $realStock->save();
        } else {
            $stock = Stock::query()->where('product_id', $request->product_id)->first();
            $stock->quantity = $stock->quantity - $request->quantity;
            $stock->save();
            //real_stocks table
            $realStock = RealStock::query()->where('product_id', $request->product_id)->first();
            $realStock->quantity = $realStock->quantity - $request->quantity;
            $realStock->save();
        }
        
        $stockAdjust = new StockAdjust();
        $stockAdjust->date = $request->date;
        $stockAdjust->adjust_type = $request->stockAdjustType;
        $stockAdjust->product_id = $request->product_id;
        $stockAdjust->quantity = $request->quantity;
        $stockAdjust->save();

        return redirect()->route('admin.stock-adjust.index');
    }


    public function stockUnitPrice(Request $request, $id)
    {
        try {
            $stock = Stock::find($id);
            $stock->unite_price = $request->unit_price;
            $stock->save();

            $realStock = RealStock::find($id);
            $realStock->unite_price = $request->unit_price;
            $realStock->save();
            
            return redirect()->back()->with('success','Stock Unit Price adjusted for product: '.$stock->product_id);
        } catch (\Throwable $th) {
            //throw $th;
            return redirect()->back()->withErrors($th->getMessage());
        }
    }
}
