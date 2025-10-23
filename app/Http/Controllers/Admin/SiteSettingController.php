<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class SiteSettingController extends Controller
{
    public function preOrder()
    {
        $preorder = SiteSetting::where('id', SiteSetting::PREORDER)->first();
        if (!is_null($preorder->activation_time)) {
            $preorder->activation_time = date('Y-m-d', strtotime($preorder->activation_time));
        }
        if (!is_null($preorder->deactivation_time)) {
            $preorder->deactivation_time = date('Y-m-d', strtotime($preorder->deactivation_time));
        }
        return view('admin.settings.preorder', compact('preorder'));
    }

    public function storePreOrder(Request $request)
    {
        try {

            if ((int)$request->id === 0) {
                $settings = new SiteSetting;
            } else {
                $settings = SiteSetting::find((int)$request->id);
            }
            
            $settings->name = $request->name;
            $settings->setting_value = $request->setting_value;
            if(!is_null($request->activation_time)){
                $settings->activation_time = $request->activation_time." 07:00:00";
            }else{
                $settings->activation_time = null;
            }
            if(!is_null($request->deactivation_time)){
                $settings->deactivation_time = $request->deactivation_time." 07:00:59";
            }else{
                $settings->deactivation_time = null;
            }
            $settings->is_active = $request->is_active;
            $settings->value1 = $request->value1;
            $settings->value2 = $request->value2;
            $settings->recurring_event = $request->recurring_event;
            $settings->last_modified_by = auth()->id();
            $settings->save();
            return redirect()->back()->with("success", "Operation Successful");
        } catch (\Throwable $th) {
            //throw $th;
            return redirect()->back()->withErrors($th->getMessage());
        }
    }
}
