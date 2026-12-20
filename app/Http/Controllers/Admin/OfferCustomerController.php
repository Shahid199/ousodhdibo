<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
// use App\Http\Requests\MassDestroyAreaRequest;
// use App\Http\Requests\StoreAreaRequest;
// use App\Http\Requests\UpdateAreaRequest;
// use App\Models\Area;
// use App\Models\DeliveryMan;
use App\Http\Requests\StoreOfferCustomerRequest;
use App\Http\Requests\UpdateOfferCustomerRequest;
use App\Models\OfferCustomer;
use App\Models\Customer;
use App\Models\Notification;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class OfferCustomerController extends Controller
{
    public function __construct()
    {
        // $this->middleware('permissions:offer_customer_show')->only(['index','show']);
        // $this->middleware('permissions:area_edit')->except(['index','show']);
    }
    public function index(Request $request)
    {
        // abort_if(Gate::denies('offer_customer_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = OfferCustomer::with('customer')
                        ->where('del', 0)  // IGNORE del = 1 rows
                        ->select(sprintf('%s.*', (new OfferCustomer())->getTable()));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = null;
                $editGate = 'offer_customer_edit';
                $deleteGate = 'offer_customer_delete';
                $crudRoutePart = 'offer_customer';
                
                

                return view('partials.datatablesOfferCustomer', compact(
                    'viewGate',
                    'editGate',
                    'deleteGate',
                    'crudRoutePart',
                    'row'
                ));
            });
            

            $table->editColumn('id', function ($row) {
                return $row->id ? $row->id : '';
            });
            $table->filterColumn('id', function ($query, $keyword) {
                $query->where('id', $keyword);
            });
            $table->editColumn('customer_info', function ($row) {
                if (!$row->customer) {
                    return '';
                }
                return $row->customer->shop_name . '<br>';
            });
            
            $table->filterColumn('customer_info', function ($query, $keyword) {
                $query->whereHas('customer', function ($q) use ($keyword) {
                    $q->where('user_id', $keyword);
                });
            });
            
            
            
            $table->editColumn('offer_rate', function ($row) {
                return $row->offer_rate ? $row->offer_rate : '';
            });
            
            $table->editColumn('start_date', function ($row) {
                return $row->start_date ? $row->start_date : '';
            });
            
            $table->editColumn('end_date', function ($row) {
                return $row->end_date ? $row->end_date : '';
            });
            
            $table->rawColumns(['actions', 'placeholder','customer_info']);

            return $table->make(true);
        }

        return view('admin.offer_customer.index');
    }

    public function create()
    {
        abort_if(Gate::denies('offer_customer_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        // $customer = Customer::pluck('shop_name','user_id');
        $customer = Customer::join('users', 'users.id', '=', 'customers.user_id')
                    ->orderBy('customers.shop_name')
                    ->get()
                    ->mapWithKeys(function($item) {
                        // key = user_id, value = "shop_name (phone)"
                        return [$item->user_id => $item->shop_name . ' (' . $item->phone . ')'];
                    });
        return view('admin.offer_customer.create', compact('customer'));
    }

    public function store(StoreOfferCustomerRequest $request)
    {
        // dd($request->all());
        $offerCustomer = new OfferCustomer();
        if (OfferCustomer::hasOverlap($request->user_id, $request->start_date, $request->end_date)) {
            return back()->withErrors('Offer date range overlaps with existing offer.')->withInput();
        }
        $customer_name = Customer::where('user_id',$request->user_id)->first()->shop_name;
        $offerCustomer->user_id = $request->user_id;
        $offerCustomer->start_date = $request->start_date;
        $offerCustomer->end_date = $request->end_date;
        $offerCustomer->offer_rate = $request->offer_rate;
        $offerCustomer->del = 0;
        $offerCustomer->status = 1;
    
        $message = sendMessage(10);
        $notification = new Notification();
        $notification->name = $message->name;
        $content  = str_replace('{customer_name}', $customer_name, $message->content);
        $content  = str_replace('{start_date}', $request->start_date, $content);
        $content  = str_replace('{end_date}', $request->end_date, $content);
        $content  = str_replace('{offer_rate}', $request->offer_rate, $content);
        $notification->description = $content;
        $notification->status = "Unread";
        $notification->user_id = $request->user_id;
        $notification->save();
        $token_string = DB::select('select token from fcm_tokens where user_id =?',[$request->user_id]);
        
        DB::beginTransaction();
        $offerCustomer->save();
        if(count($token_string) > 0){
            $token_string = $token_string[0]->token;
            // dd($token_string);
            Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
        }
        DB::commit();

        return redirect()->route('admin.offer_customer.index',compact('request'));
    }

    public function edit(OfferCustomer $offerCustomer)
    {
        abort_if(Gate::denies('offer_customer_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        // $customer = Customer::where('status','Active')->pluck('shop_name','user_id');
        $customer = Customer::join('users', 'users.id', '=', 'customers.user_id')
                    ->orderBy('customers.shop_name')
                    ->get()
                    ->mapWithKeys(function($item) {
                        // key = user_id, value = "shop_name (phone)"
                        return [$item->user_id => $item->shop_name . ' (' . $item->phone . ')'];
                    });
        return view('admin.offer_customer.edit', compact('offerCustomer','customer'));
    }

    public function update(UpdateOfferCustomerRequest $request, OfferCustomer $offerCustomer)
    {
        // if (OfferCustomer::hasOverlap($request->user_id, $request->start_date, $request->end_date)) {
        //     return back()->withErrors('Offer date range overlaps with existing offer.');
        // }
            // Check if date actually changed
        $dateChanged = 
            $request->start_date != $offerCustomer->start_date ||
            $request->end_date != $offerCustomer->end_date ||
            $request->user_id != $offerCustomer->user_id;
    
        if ($dateChanged) {
            if (OfferCustomer::hasOverlap(
                    $request->user_id,
                    $request->start_date,
                    $request->end_date,
                    $offerCustomer->id   // ignore current record
                )) {
                return back()
                    ->withErrors(['overlap' => 'Offer date range overlaps with existing offer.'])
                    ->withInput();
            }
        }
        $offerCustomer->offer_rate = $request->offer_rate;
        $offerCustomer->user_id = $request->user_id;
        $offerCustomer->start_date = $request->start_date;
        $offerCustomer->end_date = $request->end_date;
        $offerCustomer->status = 1;
        // $offerCustomer->save();
        $customer_name = Customer::where('user_id',$request->user_id)->first()->shop_name;
        $message = sendMessage(10);
        $notification = new Notification();
        $notification->name = $message->name;
        $content  = str_replace('{customer_name}', $customer_name, $message->content);
        $content  = str_replace('{start_date}', $request->start_date, $content);
        $content  = str_replace('{end_date}', $request->end_date, $content);
        $content  = str_replace('{offer_rate}', $request->offer_rate, $content);
        $notification->description = $content;
        $notification->status = "Unread";
        $notification->user_id = $request->user_id;
        
        $token_string = DB::select('select token from fcm_tokens where user_id =?',[$request->user_id]);
        
        DB::beginTransaction();
        $offerCustomer->save();
        $notification->save();
        if(count($token_string) > 0){
            // dd($token_string[0]->token);
            $token_string = $token_string[0]->token;
            Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
        }
        DB::commit();
        //  return view('admin.offer_customer.edit');
        return redirect()->route('admin.offer_customer.index');
    }

    public function show(OfferCustomer $offerCustomer)
    {
        abort_if(Gate::denies('offer_customer_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.offer_customer.show', compact('offerCustomer'));
    }
    public function destroy(OfferCustomer $offerCustomer)
    {
        abort_if(Gate::denies('offer_customer_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $offerCustomer->del = 1;
        $offerCustomer->save();
        return back();
    }
}
