<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\ManufacturingCompany;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\ProductForm;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiController extends Controller
{
    public function forms(Request $request)
    {
        $form = ProductForm::where('name','like','%'.$request->search.'%')->where('status','Active')->orderBy('name','ASC')->get();
        return response()->json($form);
    }

    public function company(Request $request)
    {
        $form = ManufacturingCompany::where('name','like','%'.$request->search.'%')->where('status','Active')->orderBy('name','ASC')->get();
        return response()->json($form);
    }

    public function notification($id)
    {
        $notification = Notification::where('user_id',$id)->orderBy('id','DESC')->paginate(20);
        return response()->json($notification);

    }
    public function notificationDetails($id)
    {
        $notification = Notification::where('id',$id)->first();
        DB::table('notifications')->where('id', $notification->id)->update(['status' => 'Read']);
        return response()->json($notification);
    }

    public function orders($id)
    {
        $order = Order::where('shop_id',$id)->latest()->paginate(20);
        return response()->json($order);
    }

    public function orderdetails($id)
    {
        $order = Order::where('id',$id)->first();
        $orderProducts = OrderProduct::query()->where('order_id',$order->id)->get();

        $orderProducts = $orderProducts->map(function ($products) {
            $product = Product::with(['manufacturing_company', 'product_forms', 'product_generics'])->where('id',$products->product_id)->first();
            $product['quantity'] = $products->quantity;
            $product['sale_price'] = $products->price;
            $product['discount'] = $products->discount;
            $product['mrp'] = $products->mrp;
            return $product;
        });
        $order['products'] = $orderProducts;
        return response()->json($order);

    }

    public function slider()
    {
        // $slider = Banner::query()->where('status','Active')->get();        
        $slider = Banner::with('media')->where('status','Active')->get();
        return response()->json($slider);
    }

    public function unread($id)
    {
        return DB::table('notifications')->where('user_id', $id)->where('status',"Unread")->get()->count();
    }
    public function markasread($id)
    {
        return DB::table('notifications')->where('user_id', $id)->update(['status' => 'Read']);
    }

    public function pushnotification($id)
    {
        $notifications = DB::table('notifications')->where('user_id', $id)->where('push_status',"Unread")->get();
        foreach ($notifications as $notification){
            DB::table('notifications')->where('id', $notification->id)->update(['push_status' => 'Read']);
        }
        return $notifications;
    }

    public function useractive($id)
    {
        $user =  User::with('customer')->where('id',$id)->first();
        return response()->json($user);
    }

    public function trending()
    {
        $toplistinvoice = OrderProduct::with('product','product.media','product.manufacturing_company', 'product.product_forms', 'product.product_generics')->groupBy('product_id')->selectRaw('*,sum(quantity) as total')->orderBy('total','desc')->limit('100')->pluck('product_id');
        $trending = Product::with(['media','manufacturing_company', 'product_forms', 'product_generics'])->whereIn('id',$toplistinvoice)->orderBy('commercial_name','ASC')->where('status','Active')->paginate(50);
        return response()->json($trending);
    }

    public function products(Request $request){
        $producsLists = Product::with(['media','manufacturing_company', 'product_forms', 'product_generics']);
        $producsLists->where('products.status','Active');

        if($request->search){
            $producsLists->where('products.commercial_name','like',str_replace(' ','-',$request->search)."%");
            $producsLists->orWhere('products.commercial_name','like',$request->search."%");
        }
        if($request->first_latter){
            $producsLists->where('products.commercial_name','like',$request->first_latter.'%');
        }
        if($request->company){
            $producsLists->whereIn('products.manufacturing_company_id',explode(",", $request->company));
        }
        if($request->form){
            $producsLists->whereIn('products.product_forms_id',explode(",", $request->form));
        }
        $producsLists = $producsLists->orderBy('commercial_name','ASC')->paginate(30);
        return response()->json($producsLists);

    }

}
