<?php

use App\Http\Controllers\Admin\ProductsController;
use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\ApiController;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderProduct;
use \App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

Route::post('/login', function (Request $request) {

    $validated = $request->validate([
        'phone' => 'required',
        'password' => 'required',
    ]);
    $user = User::with('customer')->where('phone', $request['phone'])->first();
    $hasher = app('hash');
    if (!$user || !$hasher->check($request->password, $user->password)) {
        return response([
            'message' => "Credentials not correct",
        ], 400);
    }

    if (!$user ||  $user->customer->status !="Active") {
        return response([
            'message' => "User not Active",
        ], 400);
    }
    $token = $user->createToken('login');
    $user->token = $token->plainTextToken;
    return $user;
});
Route::post('/forgot-request', function (Request $request) {

    $validated = $request->validate([
        'phone' => 'required',
    ]);

    $user = User::with('customer')->where('phone', $request['phone'])->where('status','Active')->first();
    if($user){
        $customer = Customer::where('user_id',$user->id)->first();
        $customer->status = "Request";
        $customer->save();
        $message = sendMessage(8);
        $notification = New Notification();
        $notification->name = $message->name;
        $notification->description = $message->content;
        $notification->status = "Unread";
        $notification->user_id = $user->id;
        $notification->save();
        return response([
            'message' => "Request a Password reset",
        ], 200);
    }else{
        return response([
            'message' => "User Not Found",
        ], 200);
    }
});
Route::post('/registration', function (Request $request) {
    $validated = $request->validate([
        'fname' => 'required',
        'lname' => 'required',
        'mobile' => 'required',
        'shop' => 'required',
        'address' => 'required',
    ]);
    $user = User::where('phone', $request->mobile)->first();
    if (!$user) {
        $user = new User();
        $user->name = $request->fname . ' ' . $request->lname;
        $user->phone = $request->mobile;
        $user->password = bcrypt('123456');
        $user->save();
        if ($user) {
            $customer = new Customer();
            $customer->first_name = $request->fname;
            $customer->last_name = $request->lname;
            $customer->shop_name = $request->shop;
            $customer->shop_address = $request->address;
            $customer->user_id = $user->id;
            $customer->nid = $request->nid;
            $customer->license = $request->license;
            $customer->status = "Pending";
            $customer->save();
        }
        $message = sendMessage(1);
        $notification = New Notification();
        $notification->name = $message->name;
        $notification->description = $message->content;
        $notification->status = "Unread";
        $notification->user_id = $user->id;
        $notification->save();
        return response([
            'message' => "User Registration Complete ! You will be notified",
        ], 200);
    } else {
        return response([
            'message' => "User already exists",
        ], 200);
    }

});
Route::post('/pushnotification/{id}', [ApiController::class, 'pushnotification'])->name('pushnotification');


Route::get('/newtrending', [ApiController::class, 'trending'])->name('trending');



Route::group(['prefix' => 'v1', 'as' => 'api.', 'namespace' => 'Api', 'middleware' => ['auth:sanctum']], function () {
    Route::post('users', 'UserAuthentication@login')->name('user.login');

    Route::post('/password-reset', function (Request $request) {

        $validated = $request->validate([
            'user_id' => 'required',
            'oldPassword' => 'required',
            'newPassword' => 'required',
            'confirmPassword' => 'required',
        ]);

        $user = User::where('id', $request->user_id)->first();

        $hasher = app('hash');
        if (!$user || !$hasher->check($request->oldPassword, $user->password)) {
            return response([
                'status' => "error",
                'message' => "Old Password not correct",
            ], 400);
        }
        $user->password = bcrypt($request->newPassword);
        $user->save();

        $message = sendMessage(5);
        $notification = New Notification();
        $notification->name = $message->name;
        $notification->description = $message->content;
        $notification->status = "Unread";
        $notification->user_id = $user->id;
        $notification->save();

        return response([
            'status' => "success",
            'message' => "Password Successfully Updated",
        ], 200);
    });

    Route::post('/cancel-order', function (Request $request) {
        $validated = $request->validate([
            'order_id' => 'required',
            'user_id' => 'required',
        ]);
        $order = Order::query()->where('id',$request->order_id)->first();
        $order->status= "Canceled";
        $order->save();
        $message = sendMessage(3);
        $notification = New Notification();
        $notification->name = $message->name;
        $content  = str_replace('{order_id}','#'.$order->id ,$message->content);
        $content  = str_replace('{status}',$order->status ,$content);
        $notification->description = $content;
        $notification->status = "Unread";
        $notification->user_id = $request->user_id;
        $notification->save();
        return response([
            'message' => "Successfully Canceled Order!",
        ], 200);
    });


    Route::post('/updateuser', function (Request $request) {
        $validated = $request->validate([
            'fname' => 'required',
            'lname' => 'required',
            'shop' => 'required',
            'address' => 'required',
            'nid' => 'required',
            'id' => 'required',
        ]);
        $user = User::where('id', $request->id)->first();
        $user->name = $request->fname . ' ' . $request->lname;
        $user->save();
        $customer = Customer::where('user_id',$user->id)->first();
        $customer->first_name = $request->fname;
        $customer->last_name = $request->lname;
        $customer->shop_name = $request->shop;
        $customer->shop_address = $request->address;
        $customer->nid = $request->nid;
        $customer->license = $request->license;
        $customer->save();

        return response([
            'message' => "User Details Updated !",
        ], 200);
    });

    Route::post('/order', function (Request $request) {

        return response(array(
            'status' => 'success',
            'message' => 'Cannot place order, please update the app',
            'order' => []
        ), Response::HTTP_OK);
        $customer = Customer::where('user_id',$request->id)->first();

        if($customer->status == "Active") {

            $latestOrderID = Order::query()->where('shop_id', $request->id)->latest()->first();

            if ($latestOrderID) {
                $shop_order_number = $latestOrderID->shop_order_number + 1;
            } else {
                $shop_order_number = 1;
            }

            $order = new Order();
            $order->shop_order_number = $shop_order_number;
            $order->shop_id = $request->id;
            $order->order_date = date('Y-m-d');
            $order->amount = $request->amount;
            $order->status = "Pending";
            $order->save();

            foreach ($request->cart as $product) {
                $stock = DB::table('stock')->where('product_id',$product["id"])->first();
                $current_price = $product['mrp'];
                if($stock){
                    $current_price = $stock->unite_price;
                }
                $orderProduct = new OrderProduct();
                $orderProduct->order_id = $order->id;
                $orderProduct->product_id = $product['id'];
                $orderProduct->quantity = $product['quantity'];
                $orderProduct->price = $product['sale_price'];
                $orderProduct->mrp = $product['mrp'];
                $orderProduct->current_price = $current_price;
                $orderProduct->discount = $product['discount'];
                $orderProduct->sale_price = $product['sale_price'];
                $orderProduct->save();
            }


            $message = sendMessage(2);
            $notification = new Notification();
            $notification->name = $message->name;
            $content = str_replace('{order_id}', '#' . $order->id, $message->content);
            $content = str_replace('{order_date}', date('Y-m-d'), $content);
            $notification->description = $content;
            $notification->status = "Unread";
            $notification->user_id = $customer->user_id;
            $notification->save();

            return response(array(
                'status' => 'success',
                'message' => 'Order successfully Created',
                'order' => $order
            ), Response::HTTP_OK);
        }else{
            return response(array(
                'status' => 'success',
                'message' => 'Customer Not active!',
            ), Response::HTTP_OK);
        }
        //    return $request;
    });

    Route::post('/user-active/{id}', [ApiController::class, 'useractive'])->name('useractive');

    Route::post('/products/show/{id}', [ProductsController::class, 'showProducts'])->name('products.show');
    Route::post('/forms', [ApiController::class, 'forms'])->name('product.forms');
    Route::post('/company', [ApiController::class, 'company'])->name('product.company');

    Route::post('/notification/{id}', [ApiController::class, 'notification'])->name('notification');

    Route::post('/notification-details/{id}', [ApiController::class, 'notificationDetails'])->name('notificationDetails');
    Route::post('/orders/{id}', [ApiController::class, 'orders'])->name('orders');
    Route::post('/orderdetails/{id}', [ApiController::class, 'orderdetails'])->name('orderdetails');
    Route::post('/slider/', [ApiController::class, 'slider'])->name('slider');
    Route::post('/markasread/{id}', [ApiController::class, 'markasread'])->name('markasread');
    Route::post('/unread/{id}', [ApiController::class, 'unread'])->name('unread');
    Route::post('/trending', [ApiController::class, 'trending'])->name('trending');
    Route::post('/products', [ApiController::class, 'products'])->name('products');
});


// Route::group(['prefix' => 'admin', 'as' => 'admin.', 'namespace' => 'Api', 'middleware' => ['auth']],function () {
//     Route::post('purchase/find',[AdminApiController::class,'find_purchase'])->name('purchase.find');
// });