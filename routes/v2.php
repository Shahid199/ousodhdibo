<?php

use App\Http\Controllers\Api\v2\ApiAuthController;
use App\Http\Controllers\Api\v2\ApiController;
use Illuminate\Support\Facades\Route;


# Auth
Route::post('/v2/login', [ApiAuthController::class,'login']);
Route::post('/v2/forgot-request',[ApiAuthController::class,'forgetPassword']);
Route::post('/v2/registration', [ApiAuthController::class,'register']);
Route::put('/v2/forget-password',[ApiAuthController::class,'forgetPassword']);
Route::get("/v2/version", function(){
    return response()->json(["message"=>"2.0.4"]);
});
//HomePage
Route::group(['prefix' => 'v2', 'as' => 'api.', 'namespace' => 'Api\\v2' , 'middleware' => ['auth:sanctum']], function () {
    //get profile
    Route::get('/profile_info',[ApiController::class,'getProfile']);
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
    // notifications
    Route::get('/notifications', [ApiController::class, 'notifications']);
    Route::get('/notification-details/{id}', [ApiController::class, 'notificationDetails']);
    Route::get('/unread',[ApiController::class,'unread']);
    Route::post('/markasread', [ApiController::class, 'markasread']);
    Route::post('/register-fcm-token',[ApiController::class,'registerFcmToken']);

});
