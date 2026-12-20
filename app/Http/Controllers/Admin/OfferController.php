<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
// use App\Http\Requests\MassDestroyAreaRequest;
// use App\Http\Requests\StoreAreaRequest;
// use App\Http\Requests\UpdateAreaRequest;
// use App\Models\Area;
// use App\Models\DeliveryMan;
use App\Http\Requests\StoreOfferRequest;
use App\Http\Requests\UpdateOfferRequest;
use App\Models\OfferCustomer;
use App\Models\Offer;
use App\Models\Customer;
use App\Models\Notification;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;

class OfferController extends Controller
{
    public function __construct()
    {
        // $this->middleware('permissions:offer_customer_show')->only(['index','show']);
        // $this->middleware('permissions:area_edit')->except(['index','show']);
    }
    public function index(Request $request)
    {
        abort_if(Gate::denies('offer_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = DB::table('offers');
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = null;
                $editGate = 'offer_edit';
                $deleteGate = 'offer_delete';
                $crudRoutePart = 'offer';
                
                

                return view('partials.datatablesOffer', compact(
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
            $table->editColumn('name', function ($row) {
                return $row->name ? $row->name : '';
            });

            
            $table->editColumn('amount', function ($row) {
                return $row->amount ? $row->amount : '';
            });
            
            $table->editColumn('discount', function ($row) {
                return $row->discount ? $row->discount : '';
            });
            
            $table->editColumn('status', function ($row) {
                if ($row->status == 1) {
                    return 'Active';
                } elseif ($row->status == 0) {
                    return 'Inactive';
                }
                return '';
            });
            
            $table->editColumn('starting_month', function ($row) {
            
                $months = [
                    0 => 'N/A',
                    1 => 'January',
                    2 => 'February',
                    3 => 'March',
                    4 => 'April',
                    5 => 'May',
                    6 => 'June',
                    7 => 'July',
                    8 => 'August',
                    9 => 'September',
                    10 => 'October',
                    11 => 'November',
                    12 => 'December',
                ];
            
                return $months[$row->starting_month] ?? 'N/A';
            });
            
            $table->rawColumns(['actions', 'placeholder']);

            return $table->make(true);
        }

        return view('admin.offer.index');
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
        return view('admin.offer.create', compact('customer'));
    }

    public function store(StoreOfferRequest $request)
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

        return redirect()->route('admin.offer.index',compact('request'));
    }

    public function edit(Offer $offer)
    {
        abort_if(Gate::denies('offer_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        return view('admin.offer.edit', compact('offer'));
    }

    public function update(UpdateOfferRequest $request, Offer $offer)
    {
        // dd($request->all());
        $offer->name = $request->name;
        $offer->amount = $request->amount;
        $offer->discount = $request->discount;
        $offer->starting_month = $request->starting_month;
        $offer->status = $request->status;
        $offer->save();
        return redirect()->route('admin.offer.index');
    }

    public function show(OfferCustomer $offerCustomer)
    {
        abort_if(Gate::denies('offer_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.offer.show', compact('offerCustomer'));
    }
    public function destroy(OfferCustomer $offerCustomer)
    {
        abort_if(Gate::denies('offer_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $offerCustomer->del = 1;
        $offerCustomer->save();
        return back();
    }
}
