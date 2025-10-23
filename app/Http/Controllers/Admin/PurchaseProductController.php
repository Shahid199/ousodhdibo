<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseProduct;
use App\Models\RealStock;
use App\Models\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseProductController extends Controller
{
    function purchase_qty_edit(Request $request, $id)
    {
        $purchase_line = PurchaseProduct::where('purchase_id', $id)->where('product_id', $request->product_id)->first();
        if (is_null($purchase_line)) {
            return redirect()->back()->withErrors('No entry found');
        }
        if ((int)$request->new_qty === (int)$purchase_line->quantity) {
            return redirect()->back()->withErrors('No changes, provided new quantity and old values are same');
        }
        $oldQty = $purchase_line->quantity;
        $purchase_line->quantity = $request->new_qty;
        $purchase_line->save();
        $stock = Stock::where('product_id', $request->product_id)->first();
        $realStock = RealStock::where('product_id', $request->product_id)->first();
        if ($stock) {
            try {
                DB::beginTransaction();
                $stock->quantity = $stock->quantity + ($request->new_qty - $oldQty);
                $stock->save();

                $realStock->quantity = $realStock->quantity + ($request->new_qty - $oldQty);
                $realStock->save();
                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();
                throw $th;
            }
        }
        return redirect()->back()->with('success', 'Changes have been saved');
    }
}
