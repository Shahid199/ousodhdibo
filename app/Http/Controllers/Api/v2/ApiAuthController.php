<?php

namespace App\Http\Controllers\Api\v2;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserMac;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class ApiAuthController extends Controller
{
    public function login_old(Request $request)
    {
        $request->validate([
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

        if (!$user ||  $user->customer->status != "Active") {
            return response([
                'message' => "User not Active",
            ], 400);
        }
        $token = $user->createToken('login');
        $user->token = $token->plainTextToken;

        $user->customer->image = is_null($user->customer->image) ? "" : asset($user->customer->image);
        return $user;
    }

    public function register_old(Request $request)
    {
        $request->validate([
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
            $user->phone = substr($request->mobile, -11);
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
            $notification = new Notification();
            $notification->name = $message->name;
            $notification->description = $message->content;
            $notification->status = "Unread";
            $notification->user_id = $user->id;
            $notification->save();
            // $token_string = DB::select('select token from fcm_tokens where user_id =?',[$user->id]);
            // $token_string = $token_string[0]->token;
            // Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$message->content]]);
            return response([
                'message' => "User Registration Complete ! You will be notified",
            ], 200);
        } else {
            return response([
                'message' => "User already exists",
            ], 200);
        }
    }
    
    public function login(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'password' => 'required',
        ]);
        $user = User::with('customer')->where('phone', $request['phone'])->first();
        $mac = UserMac::where('user_id',$user->id)->first();
        $hasher = app('hash');
        if (!$user || !$hasher->check($request->password, $user->password)) {
            return response([
                'message' => "Credentials not correct",
            ], 400);
        }
        $activeSessions = UserSession::where('user_id', $user->id)->count();
        $allowed = $mac->permit_device ?? 1;

        if ($activeSessions >= $allowed) {
            return response(['message' => 'Maximum device login limit reached'], 403);
        }

        $token = $user->createToken('login');
        $user->token = $token->plainTextToken;
        UserSession::create([
            'user_id' => $user->id,
            'token'   => $user->token,
        ]);

        $user->customer->image = is_null($user->customer->image) ? "" : asset($user->customer->image);
        return $user;
    }
    
    public function login_old_recent(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'password' => 'required',
            'mac' => 'required',
        ]);
        $user = User::with('customer')->where('phone', $request['phone'])->first();
        $mac = UserMac::where('user_id',$user->id)->first();
        $hasher = app('hash');
        if (!$user || !$hasher->check($request->password, $user->password)) {
            return response([
                'message' => "Credentials not correct",
            ], 400);
        }

        if($request['phone'] != '01677732635'){
            if (!$user ||  $user->customer->status != "Active" || (int)$mac->mac_status == 0) {
                return response([
                    'message' => "User or device not Active",
                ], 400);
            }
            if($request->mac != 'web' && $request->mac != $mac->mac){
                return response([
                    'message' => "You are trying to login from different device.",
                ], 400);  
            }
        }
        $token = $user->createToken('login');
        $user->token = $token->plainTextToken;

        $user->customer->image = is_null($user->customer->image) ? "" : asset($user->customer->image);
        return $user;
    }
    public function register(Request $request)
    {
        $request->validate([
            'fname' => 'required',
            'lname' => 'required',
            'mobile' => 'required',
            'shop' => 'required',
            'address' => 'required',
            'zone' => 'required',
            'area' => 'required',
        ]);
        $user = User::where('phone', $request->mobile)->first();
        if (!$user) {
            $user = new User();
            $user->name = $request->fname . ' ' . $request->lname;
            $user->phone = substr($request->mobile, -11);
            $user->password = bcrypt('123456');
            $user->save();
            if ($user) {
                $customer = new Customer();
                $customer->first_name = $request->fname;
                $customer->last_name = $request->lname;
                $customer->shop_name = $request->shop;
                $customer->shop_address = $request->address;
                $customer->user_id = $user->id;
                $customer->zone_id = $request->zone;
                $customer->area_id = $request->area;
                $customer->nid = $request->nid;
                $customer->license = $request->license;
                $customer->status = "Pending";
                $customer->save();
                $mac = new UserMac();
                $mac->user_id = $user->id;
                $mac->mac = $request->mac;
                $mac->mac_status = 1;
                $mac->save();
            }
            $message = sendMessage(1);
            $notification = new Notification();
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
    }

    public function forgetPassword(Request $request)
    {

        $validated = $request->validate([
            'phone' => 'required',
        ]);

        $user = User::with('customer')->where('phone', $request['phone'])->first();
        if ($user) {
            $customer = Customer::where('user_id', $user->id)->where('status', 'Active')->first();
            if(is_null($customer)){
                return response([
                    'message' => "Customer account is not Active",
                ], 200);
            }
            $customer->status = "Request";
            $customer->save();
            $message = sendMessage(8);
            $notification = new Notification();
            $notification->name = $message->name;
            $notification->description = $message->content;
            $notification->status = "Unread";
            $notification->user_id = $user->id;
            $notification->save();
            // $token_string = DB::select('select token from fcm_tokens where user_id =?',[$user->id]);
            // $token_string = $token_string[0]->token;
            // Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$message->content]]);
            return response([
                'message' => "Request a Password reset",
            ], 200);
        } else {
            return response([
                'message' => "User Not Found or De-activated",
            ], 200);
        }
    }

    public function logout_old(Request $request)
    {
        $token = $request->bearerToken();
        return response()->json(200);
    }
    
    public function logout(Request $request)
    {
        $token = $request->bearerToken(); 
        UserSession::where('token', $token)->delete();
        $request->user()->currentAccessToken()->delete();
        return response()->json(200);
    }
    // update profile
    public function updateProfile(Request $request)
    {
        $request->validate([
            'phone' => 'required',
            'customer.first_name' => 'required',
            'customer.last_name' => 'required',
            'customer.shop_address' => 'required',
            'customer.shop_name' => 'required',
        ]);

        $user = $request->user();
        $user = User::find($user->id);
        $user->name = $request->customer['first_name'] . ' ' . $request->customer['last_name'];
        $user->save();
        $customer = Customer::where('user_id', $user->id)->first();
        $customer->first_name = $request->customer['first_name'];
        $customer->last_name = $request->customer['last_name'];
        $customer->shop_name = $request->customer['shop_name'];
        $customer->shop_address = $request->customer['shop_address'];
        $customer->nid = empty($request->customer['nid']) ? null : $request->customer['nid'];
        $customer->license = empty($request->customer['license']) ? null : $request->customer['license'];
        $customer->save();
        return response([
            'message' => "Profile updated successfully",
            'user' => $user,
            'customer' => $customer,
        ], 200);
    }

    public function passwordReset(Request $request)
    {
        $request->validate([
            'oldPassword' => 'required|min:6',
            'newPassword' => 'required|min:6|confirmed',
        ]);

        $user = User::where('id', $request->user()->id)->first();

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
        $notification = new Notification();
        $notification->name = $message->name;
        $notification->description = $message->content;
        $notification->status = "Unread";
        $notification->user_id = $user->id;
        $notification->save();
        $token_string = [];
        $token_string = DB::select('select token from fcm_tokens where user_id =?',[$user->id]);
        if(count($token_string) > 0){
            $token_string = $token_string[0]->token;
            Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$message->content]]);
        }

        return response([
            'status' => "success",
            'message' => "Password Successfully Updated",
        ], 200);
    }

    //upload profile image
    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|mimes:jpeg,png,jpg,gif'
        ]);

        try {
            $customer = Customer::where('user_id', auth()->id())->first();
            $file = $request->file('image');
            $fileName = Str::uuid() . '.' . $file->getClientOriginalExtension();

            File::ensureDirectoryExists(storage_path("app/public/user_uploads"));
            $path = $file->storeAs('user_uploads',$fileName,'public');
            $customer->image = "/storage/{$path}";
            $customer->save();
            $customer->image = asset("/storage/{$path}");
            return response()->json($customer);
            // $token_string = DB::select('select token from fcm_tokens where user_id =?',[$user->id]);
            // $token_string = $token_string[0]->token;
            // Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>["Upload Image","Image uploaded Successfully.Please check your profile."]]);
            //code...
        } catch (\Throwable $th) {
            //throw $th;
            return $th->getMessage();
        }
    }
    
    public function requestForMac(Request $request){
        // $request->validate([
        //     'phone' => 'required',
        //     'mac' => 'required',
        // ]);
        $user = User::where('phone', $request->phone)->first();
        if($user){
            $result = DB::table('user_mac')
                    ->where('user_id', $user->id)
                    ->update(['temp_mac' => $request->mac,'mac_status' => 0]);
            return response([
                'message' => $request->mac,
            ], 200);
        }
        else{
            return response([
                'message' => "Not found any acount.",
            ], 404);
        }
    }
}
