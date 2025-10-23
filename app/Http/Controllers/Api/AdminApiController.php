<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Gate;
use Symfony\Component\HttpFoundation\Response;

class AdminApiController extends Controller
{
    public function find_purchase(Request $request){
        abort_if(Gate::denies('purchase_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $purchase = Purchase::with('products','supplier','products.product','products.product.product_forms')->find($request->purchaseId);
        if(is_null($purchase)){
            return response()->json("No data found",404);
        }
        return response()->json([
            'purchase' => view('admin.purchase.partials.purchased_products',compact('purchase'))->render(),
            'form' => view('admin.purchase.partials.revert_form',compact('purchase'))->render()
        ]);
    }
}
