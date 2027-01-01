<?php

use App\Http\Controllers\Api\v2\ApiAuthController;
use App\Http\Controllers\Api\v2\ApiController;
use Illuminate\Support\Facades\Route;


# Auth

Route::post('/v2/login', [ApiAuthController::class,'login']);
// Route::post('/v3/login_new', [ApiAuthController::class,'login_new']);
Route::post('/v2/forgot-request',[ApiAuthController::class,'forgetPassword']);
Route::post('/v2/registration', [ApiAuthController::class,'register']);
Route::put('/v2/forget-password',[ApiAuthController::class,'forgetPassword']);
Route::put('/v2/resetdevice',[ApiAuthController::class,'requestForMac']);
// Route::get("/v2/version", function(){
//     return response()->json(["message"=>"1.0.0"]);
// });
Route::get('/v2/version', function () {
    return response()->json([
        'message' => 'Need to be updated.',
        'update_type' => 'major', // or 'optional', 'critical', etc.
        'ios_version' => 1,      // integer version code for iOS
        // 'android_version' => 1,  // integer version code for Android
        // 'android_version' => 1,
        'android_version' => 1,
        'android_store' => 0,
        'url' => "https://admin.oushodhdibo.com/od_1.0.1(1).apk"
    ]);
});
Route::get("/v2/mobile", function(){
    return response()->json(["message"=>"01677732635"]);
});
Route::get('/v2/zones/{zone_id}/areas',[ApiController::class,'get_area']);
Route::get('/v2/zones',[ApiController::class,'get_zone']);
Route::get('/v2/testdata',[ApiController::class,'testData']);

//HomePage
// Route::group(['prefix' => 'v3', 'as' => 'api.', 'namespace' => 'Api\\v2' , 'middleware' => ['auth:sanctum','check.session']], function () {
//     Route::post('/logout_new',[ApiAuthController::class,'logout_new']);
//     Route::get('/profile_info',[ApiController::class,'getProfile']);
// });
Route::group(['prefix' => 'v2', 'as' => 'api.', 'namespace' => 'Api\\v2' , 'middleware' => ['auth:sanctum','check.session']], function () {
    Route::get('/home_product', [ApiController::class, 'homeProduct']);
    //get profile
    Route::get('/discount',[ApiController::class,'getDiscount']);
    Route::get('/offer_products',[ApiController::class,'getProductOffer']);
    Route::get('/profile_info',[ApiController::class,'getProfile']);
    Route::get('/get_order_data',[ApiController::class,'getOrdersData']);
    Route::post('/upload_profile_image',[ApiAuthController::class,'uploadImage']);
    //Home page
    Route::get('/slider',[ApiController::class,'slider']);
    Route::get('/mobile_slider',[ApiController::class,'mobile_slider']);
    Route::get('/trending',[ApiController::class,'trending']);
    //product and filters
    Route::post('/products',[ApiController::class,'products']);
    Route::get('/products/{id}',[ApiController::class,'get_single_product']);
    Route::get('/forms', [ApiController::class, 'forms']);
    Route::get('/mobile_forms', [ApiController::class, 'mobile_forms']);
    Route::get('/company', [ApiController::class, 'company']);
    Route::get('/mobile_company', [ApiController::class, 'mobile_company']);
    // orders
    Route::get('/orders', [ApiController::class, 'orders']);
    Route::get('/orders/{id}', [ApiController::class, 'orderdetails']);
    // user
    Route::put('/profile/update',[ApiAuthController::class,'updateProfile']);
    Route::put('/profile/password-reset',[ApiAuthController::class,'passwordReset']);
    Route::post('/logout',[ApiAuthController::class,'logout']);
    
    // checkout & orders
    Route::post('/checkout', [ApiController::class,'checkout']);
    Route::post('/app_checkout', [ApiController::class,'app_checkout']);
    Route::post('/cancel-order', [ApiController::class,'cancelOrder']);
    Route::post('/cancel-order1', [ApiController::class,'cancelOrder1']);
    Route::post('/request-product', [ApiController::class,'requestProductPost']);
    Route::post('/request-productget', [ApiController::class,'requestProductGet']);
    // notifications
    Route::get('/notifications', [ApiController::class, 'notifications']);
    Route::get('/notification-details/{id}', [ApiController::class, 'notificationDetails']);
    Route::get('/unread',[ApiController::class,'unread']);
    Route::post('/markasread', [ApiController::class, 'markasread']);
    Route::post('/register-fcm-token',[ApiController::class,'registerFcmToken']);
    Route::get('/invoices', [ApiController::class, 'getInvoices']);
        // GET /api/v2/invoices?from_date=2027-01-01&to_date=2027-01-31
    Route::get('/invoice-details/{id}', [ApiController::class, 'invoiceDetaisl'])->whereNumber('id');
    Route::get('/shop-leaderboard', [ApiController::class, 'shopLeaderboard']);
});
