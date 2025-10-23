<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class EmployeeDetailsController extends Controller
{
    function show(){
        $auth = User::with('detail')->findOrFail(auth()->id());
        
        return view('admin.profile.show',compact('auth'));
    }

    public function update(Request $request){
        return redirect()->back()->with("success","Updated succesfully");
    }
}
