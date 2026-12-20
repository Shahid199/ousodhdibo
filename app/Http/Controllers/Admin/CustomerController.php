<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyCustomerRequest;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\User;
use App\Models\Zone;
use App\Models\Area;
use App\Models\UserMac;
use App\Models\UserSession;
use Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use App\Models\Permission;

class CustomerController extends Controller
{
    use MediaUploadingTrait;

    public function index(Request $request)
    {
        abort_if(Gate::denies('customer_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            if(auth()->id() == 1 || auth()->id() == 609 || auth()->id() == 927){
                $query = Customer::with(['register_by', 'user', 'zone', 'area'])->where('del',0)->select(sprintf('%s.*', (new Customer())->table))->orderBy('id', 'desc');
            }else{
                $query = Customer::with(['register_by', 'user', 'zone', 'area'])
                ->where('del',0)->where('register_by_id', auth()->id())->select(sprintf('%s.*', (new Customer())->table))->orderBy('id', 'desc');
            }

            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'customer_show';
                $editGate = 'customer_edit';
                $deleteGate = 'customer_delete';
                $crudRoutePart = 'customers';

                return view('partials.datatableCustomer', compact(
                    'viewGate',
                    'editGate',
                    'deleteGate',
                    'crudRoutePart',
                    'row'
                ));
            });

            $table->filterColumn('contact_person', function ($query, $keyword) {
                $query->where('user_id', $keyword);
            });
            $table->filterColumn('zone', function ($query, $keyword) {
                $query->whereIn('zone_id', [$keyword]);
            });

            $table->filterColumn('mobile', function ($query, $keyword) {
                $query->whereHas('user', function (Builder $query) use ($keyword) {
                    $query->where('phone', 'like', '%' . $keyword . '%');
                });
            });

            $table->filterColumn('register_by.name', function ($query, $keyword) {
                if ($keyword == "Registered From App") {
                    $query->where('register_by_id', null);
                } else {
                    $query->where('register_by_id', $keyword);
                }
            });

            $table->editColumn('id', function ($row) {
                return $row->id ? $row->id : '';
            });
            $table->editColumn('created_at', function ($row) {
                return $row->created_at ? $row->created_at : '';
            });
            $table->editColumn('first_name', function ($row) {
                return $row->first_name ? $row->first_name : '';
            });
            $table->editColumn('last_name', function ($row) {
                return $row->last_name ? $row->last_name : '';
            });
            $table->editColumn('mobile', function ($row) {
                return $row->user ? $row->user->phone : '';
            });
            $table->editColumn('zone', function ($row) {
                // if ($row->zone && $row->zone->id == 18) {
                //     // Fetch customers having zone_id NULL
                //     $nullZoneCustomers = Customer::whereNull('zone_id')->toArray();
            
                //     // Show them as comma-separated (you can customize)
                //     return !empty($nullZoneCustomers) 
                //         ? 'No Zone: ' . implode(', ', $nullZoneCustomers)
                //         : 'No Zone Customers';
                // }
                    $html = $row->zone ? $row->zone->zone_name : '';
                    if ($row->area) {
                        $html = $html . ' > ' . $row->area->area_name;
                    }
                    return $html;
            });
            $table->editColumn('area', function ($row) {
                return $row->area ? $row->area->area_name : '';
            });
            $table->editColumn('shop_name', function ($row) {
                return $row->shop_name ? $row->shop_name : '';
            });
            $table->editColumn('shop_address', function ($row) {
                return $row->shop_address ? $row->shop_address : '';
            });
            $table->editColumn('contact_person', function ($row) {
                return $row->user->name ? $row->user->name : '';
            });
            $table->editColumn('status', function ($row) {

                return $this->statusList($row->status, $row->id);

                //                return '<div class="btn-group dropdown">
                //            <a href="javascript: void(0);" class="table-action-btn dropdown-toggle arrow-none btn bg-primary btn-xs" data-toggle="dropdown" aria-expanded="false">Processing <i class="mdi mdi-chevron-down"></i></a>
                //            <div class="dropdown-menu dropdown-menu-right">
                //            <a class="dropdown-item btn-status" data-id="6453" data-status="On Hold" href="#">On Hold</a><a class="dropdown-item btn-status" data-id="6453" data-status="Payment Pending" href="#">Payment Pending</a><a class="dropdown-item btn-status" data-id="6453" data-status="Canceled" href="#">Canceled</a><a class="dropdown-item btn-status" data-id="6453" data-status="Completed" href="#">Completed</a>
                //            </div>
                //        </div>';
                //
                //
                //
                //                return $row->status ? Customer::STATUS_SELECT[$row->status] : '';
            });
            $table->editColumn('photo', function ($row) {
                if ($photo = $row->photo) {
                    return sprintf(
                        '<a href="%s" target="_blank"><img src="%s" width="50px" height="50px"></a>',
                        $photo->url,
                        $photo->thumbnail
                    );
                }

                return '';
            });
            $table->editColumn('nid', function ($row) {
                return $row->nid ? $row->nid : '';
            });
            $table->addColumn('register_by_name', function ($row) {
                return $row->register_by ? $row->register_by->name : 'Registered From App';
            });
            $table->addColumn('permit_device', function ($row) {
                return $row->usermac
                    ? $row->usermac->permit_device
                    : 1; // default when relation not exists
            });
            $table->editColumn('usermac', function ($row) {
                if($row->usermac != null){
                    if ($row->usermac->mac_status == 1) {
                        return '<button class="btn btn-xs btn-success status-update" data-status="Active" value="' . $row->usermac->mac_status . '" disabled>Active</button>';
                    }
                    else {
                    $row->usermac->mac_status = 0;
                    return '<button class="btn btn-xs btn-danger status-update" data-status="Inactive" value="' . $row->usermac->mac_status . '">Inactive</button>';
                    }
                }
            });
            $table->rawColumns(['actions', 'placeholder', 'photo', 'register_by', 'status','usermac','permit_device']);

            return $table->make(true);
        }


        return view('admin.customers.index');
    }


    public function create()
    {

        abort_if(Gate::denies('customer_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $register_bies = User::with(['roles'])->whereHas('roles', function ($query) {
            $query->where('id', 1);
        })->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.customers.create', compact('register_bies'));
    }

    public function store(Request $request)
    {
        if (!$request->last_name) {
            $request->merge(['last_name' => 'sas']);
        }
        if (!$request->contact_person) {
            $request->merge(['contact_person' => $request->first_name]);
        }
        $validated = $request->validate([
            'first_name' => 'required',
            'last_name' => 'required',
            'phone' => ['required', 'unique:users', 'regex:/(01)[0-9]{9}/'],
            'shop_name' => ['required', 'unique:customers'],
            'contact_person' => 'required',
            'shop_address' => 'required',
        ]);
        // dd($request->all());
        DB::beginTransaction();
        try {
            $user = new User();
            $user->name = $request->first_name;
            $user->phone = $request->phone;
            $user->email = $request->email;
            $user->password = bcrypt('password');
            $user->save();
            $userMac = new UserMac();
            $userMac->user_id = $user->id;
            $userMac->save();
            $request['user_id'] = $user->id;
            $request['register_by_id'] = Auth::id();
    
            if ($user) {
                $customer = Customer::create($request->except(['phone']));
            }
    
            if ($request->input('photo', false)) {
                $customer->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
            }
    
            if ($media = $request->input('ck-media', false)) {
                Media::whereIn('id', $media)->update(['model_id' => $customer->id]);
            }
    
            DB::commit();  // ✅ Commit all changes
            // return redirect()->route('admin.customers.index');
        
            return redirect()->back()->with('success', 'customer added successfully.');
    
        } catch (\Exception $e) {
            DB::rollBack(); // ❌ Rollback if any error
            return response(['message' => 'Something went wrong', 'error' => $e->getMessage()], 500);
        }
    }



    public function edit($id)
    {

        abort_if(Gate::denies('customer_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $register_bies = User::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $customer = Customer::with(['register_by', 'user', 'zone', 'area'])->where('id', $id)->first();
        
        // dd($customer);
        return view('admin.customers.edit', compact('customer', 'register_bies'));
    }



    public function update(Request $request, $id)
    {
        $customer =  Customer::with('user')->find($id);
        // dd($customer);
        $reg_id = $customer->register_by_id;
        // dd($reg_id);
        // dd($request->all());
        $user = $customer->user;
        
        if(is_null($user)){
            return redirect()->back()->withErrors('User not found for the customer');
        }
        // dd($user->id, $request->phone);
        $validator = Validator::make($request->toArray(),[
            'first_name' => 'required',
            // 'last_name' => 'required',
            'phone' => ['required', 'unique:users,phone,'.$user->id, 'regex:/(01)[0-9]{9}/'],
            'shop_name' => ['required','exclude_unless:customers,status,Active','unique:customers,shop_name,'.$id],
            'contact_person' => 'required',
            'shop_address' => 'required',
        ]);
        // dd($validator->fails());
        if($validator->fails()){
            return redirect()->back()
                        ->withErrors($validator)
                        ->withInput();
        }

        $user->name = $request->contact_person;
        $user->phone = $request->phone;
        $user->email = $request->email;
        // $user->password = bcrypt('password');
        $user->save();
        $request['user_id'] = $user->id;
        $request['register_by_id'] = $reg_id;

        if ($user) {
            // $customer->update($request->all());
            $customer->update($request->except(['phone']));
        }

        if ($request->input('photo', false)) {
            if (!$customer->photo || $request->input('photo') !== $customer->photo->file_name) {
                if ($customer->photo) {
                    $customer->photo->delete();
                }
                $customer->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
            }
        } elseif ($customer->photo) {
            $customer->photo->delete();
        }

        return redirect()->back()->with('success','Customer updated successfully');
    }


    public function show(Customer $customer)
    {
        abort_if(Gate::denies('customer_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $customer->load('register_by','zone','area');
        $data=DB::select('select * from crp where user_id=? order by created_at desc limit 1',[$customer->id]);
        $customer->permission = UserMac::where('user_id',$customer->user_id)->first()->permit_device;
        return view('admin.customers.show', compact('customer','data'));
    }


    public function destroy(Customer $customer)
    {
        abort_if(Gate::denies('customer_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $customer->del = 1;
        $customer->save();
        return back();
    }


    // public function massDestroy(MassDestroyCustomerRequest $request)
    // {
    //     Customer::whereIn('id', request('ids'))->delete();

    //     return response(null, Response::HTTP_NO_CONTENT);
    // }


    public function storeCKEditorImages(Request $request)
    {
        abort_if(Gate::denies('customer_create') && Gate::denies('customer_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $model         = new Customer();
        $model->id     = $request->input('crud_id', 0);
        $model->exists = true;
        $media         = $model->addMediaFromRequest('upload')->toMediaCollection('ck-media');

        return response()->json(['id' => $media->id, 'url' => $media->getUrl()], Response::HTTP_CREATED);
    }


    public function zone(Request $request)
    {
        if (isset($request['q'])) {
            $zone = Zone::query()->where('zone_name', 'like', '%' . $request['q'] . '%')->get();
        } else {
            $zone = Zone::all();
        }
        $zone = $zone->map(function ($item) {
            return [
                "id" => $item->id,
                "text" => $item->zone_name
            ];
        });
        return $zone;
    }

    public function area(Request $request)
    {
        // if (isset($request['q'])) {
        //     $area = Area::whereHas('zone')->with('zone')->where('area_name', 'like', '%' . $request['q'] . '%')->get();
        // } else {
        //     $area = Area::whereHas('zone')->with('zone')->orderByDesc('id')->get();
        // }
        if (isset($request['q'])) {
            $area = Area::select("*")->Zone()->where("areas.status","Active")->where('areas.area_name', 'like', '%' . $request['q'] . '%')->get();
        } else {
            $area = Area::select("*")->Zone()->where("areas.status","Active")->orderByDesc('areas.id')->get();
        }
        $area = $area->map(function ($item) {
            return [
                "id" => $item->id,
                "text" => $item->area_name,
                "zone_name" => $item->zone_name ,
                "zone_id" => $item->zone_id ,
            ];
        });
        return $area;
    }


    public function statusList($status, $id)
    {
        $allStatus = array(
            "Active" => array(
                "name" => "Active",
                "icon" => "fe-tag",
                "color" => "btn-primary"
            ),
            "Deactivate" => array(
                "name" => "Deactivate",
                "icon" => "far fa-stop-circle",
                "color" => "btn-warning"
            ),
            "Pending" => array(
                "name" => "Pending",
                "icon" => "fe-tag",
                "color" => "btn-info"
            ),
            "Rejected" => array(
                "name" => "Rejected",
                "color" => "btn-danger"
            ),
            "Request" => array(
                "name" => "Request",
                "color" => "btn-danger"
            )

        );
        $html = '';

        foreach ($allStatus as $value) {
            if ($allStatus[$status]['name'] != $value['name']) {
                $html = $html . "<a class='dropdown-item btn-sm btn-status' data-id='" . $id . "' data-status='" . $value['name'] . "' href='#'>" . $value['name'] . "</a>";
            }
        }

        $html =  '<div class="btn-group">
                    <button class="btn btn-xs dropdown-toggle ' . $allStatus[$status]['color'] . '" type="button" data-toggle="dropdown">
                        ' . $allStatus[$status]['name'] . '
                        <i class="mdi mdi-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu">
                    ' . $html . '
                    </div>
                </div>';


        return $html;
    }


    public function status(Request $request)
    {

        $customer = Customer::findOrFail($request->id);
        $customer->status = $request->status;
        $user  = User::where('id', $customer->user_id)->first();

        if ($request->status == "Active") {

            $six_digit_random_number = random_int(100000, 999999);
            
            DB::table("crp")->insert([
                "user_id" => $request->id,
                "password" => $six_digit_random_number,
                "created_at" => now(),
                "updated_at" => now(),
                ]);
            $user->password = bcrypt($six_digit_random_number);


            $text = urlencode("Dear " . $user->name . " ,
            Please login with following credentials.
            Mobile : " . $user->phone . "
            Password : " . $six_digit_random_number);
            //file_get_contents("https://bulksmsbd.net/api/smsapi?api_key=aU1y8ej7HMKHgcQKNr4J&type=text&number=" . $user->phone . "&senderid=" . urlencode('Cure Health') . "&message=" . $text);
            try{
            Http::get("https://bulksmsbd.net/api/smsapi?api_key=aU1y8ej7HMKHgcQKNr4J&type=text&number=".$user->phone."&senderid=Cure+Health&message=".$text);
            }catch (\Exception $e) {
                throw $e;
            }
        }
        if ($request->status == "Deactivated") {
            $six_digit_random_number = random_int(100000, 999999);
            $user->password = bcrypt($six_digit_random_number);
        }
        $user->tokens()->delete();
        $user->save();
        $customer->update();
    }
    
    public function product_show_save(Request $request){
        //  dd($request->all());
          DB::table('product_show')
            ->update(['status' => $request->status]);
         return redirect()->route('admin.customers.product_show')->with('success','product Show updated successfully');;
    }
    public function updatemacstatus(Request $request)
    {
         
        $city;
        if($request->status == "Inactive"){
            $id = DB::select('select * from customers where id = ?',[$request->id]);
            $city = DB::select('UPDATE user_mac SET mac = temp_mac,mac_status = 1,temp_mac = null WHERE user_id = ?',[$id[0]->user_id]);
        }
        return $city;
    }
    // public function updatedevicepermission(Request $request)
    // {
    //     if($request->permission){
    //         $user_mac = UserMac::where('user_id',[$request->id])->first();
    //         if($user_mac->permit_device < (int)$request->permission){
                
    //         }else{
    //             $user_mac->permit_device = (int)$request->permission;
    //             $user_mac->save();
    //         }
    //     }
    //     return $user_mac;
    // }
    

    public function updatedevicepermission(Request $request, Customer $customer)
    {
        // dd($customer->user_id);
        if (!$request->permission) {
            return response(['message' => 'Permission required'], 400);
        }
    
        DB::beginTransaction();
    
        try {
            // 1️⃣ Get user's device info
            $user_mac = UserMac::where('user_id', $customer->user_id)->first();
            // dd($customer);
            if (!$user_mac) {
                return response(['message' => 'User device record not found'], 404);
            }
    
            $newPermission = (int)$request->permission;
    
            // 2️⃣ Get active sessions ordered by oldest first (FILO)
            $activeSessions = UserSession::where('user_id', $customer->user_id)
                                         ->orderBy('created_at', 'desc')
                                         ->get();
    
            // 3️⃣ Delete oldest sessions if current active > new permission
            while ($activeSessions->count() > $newPermission) {
                $oldest = $activeSessions->first();
                $oldest->delete();               // delete session
                $activeSessions = $activeSessions->slice(1);
            }
    
            // 4️⃣ Update permit_device
            $user_mac->permit_device = $newPermission;
            $user_mac->save();
    
            DB::commit();  // ✅ Commit all changes
    
            return redirect()->back()->with('success', 'Permission updated successfully.');
    
        } catch (\Exception $e) {
            DB::rollBack(); // ❌ Rollback if any error
            return response(['message' => 'Something went wrong', 'error' => $e->getMessage()], 500);
        }
    }


}

