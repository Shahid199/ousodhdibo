<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
// use App\Http\Requests\MassDestroyAreaRequest;
// use App\Http\Requests\StoreAreaRequest;
// use App\Http\Requests\UpdateAreaRequest;
// use App\Models\Area;
// use App\Models\DeliveryMan;
use App\Http\Requests\StoreOfferProductRequest;
use App\Http\Requests\UpdateOfferProductRequest;
use App\Models\OfferCustomer;
use App\Models\OfferProduct;
use App\Models\Product;
use App\Models\Media;
use App\Models\Customer;
use App\Models\Notification;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Intervention\Image\ImageManager;
// use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

use App\Services\BannerGenerator;


class OfferProductController extends Controller
{
    protected $bannerService;
    public function __construct(BannerGenerator $bannerService)
    {
        $this->bannerService = $bannerService;
        // $this->middleware('permissions:offer_customer_show')->only(['index','show']);
        // $this->middleware('permissions:area_edit')->except(['index','show']);
    }
    public function index(Request $request)
    {
        // abort_if(Gate::denies('offer_customer_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = OfferProduct::with('product')
                        // ->where('del', 0)  // IGNORE del = 1 rows
                        ->select(sprintf('%s.*', (new OfferProduct())->getTable()));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = null;
                $editGate = 'offer_product_edit';
                $deleteGate = 'offer_product_delete';
                $crudRoutePart = 'offer_product';
                
                

                return view('partials.datatablesOfferProduct', compact(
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
            $table->editColumn('product_info', function ($row) {
                if (!$row->product) {
                    return '';
                }
                $productLink = route('admin.products.show', $row->product->id);
                return '<a href="'.$productLink.'" target="_blank">'.$row->product->id.'</a><br>'
                       .$row->product->commercial_name . '<br>' 
                       .$row->product->mrp. '<br>' 
                       .$row->product->discount. '<br>' 
                       .$row->product->sale_price;
            });
            
            $table->filterColumn('product_info', function ($query, $keyword) {
                $query->whereHas('product', function ($q) use ($keyword) {
                    $q->where('product_id', $keyword);
                });
            });
            
            $table->editColumn('offer_quantity', function ($row) {
                return $row->offer_quantity ? $row->offer_quantity : '';
            });
            
            // $table->editColumn('banner_id', function ($row) {
            //     return $row->banner_id ? $row->banner_id : '';
            // });
            
            $table->editColumn('offer_price', function ($row) {
                return $row->offer_price ? $row->offer_price : '';
            });
            
            $table->editColumn('offer_discount', function ($row) {
                return $row->offer_discount ? $row->offer_discount : '';
            });
            
            // $table->editColumn('start_date', function ($row) {
            //     return $row->start_date ? $row->start_date : 'N/A';
            // });
            
            // $table->editColumn('end_date', function ($row) {
            //     return $row->end_date ? $row->end_date : 'N/A';
            // });
            
            $table->editColumn('start_date', function ($row) {
                return $row->start_date
                    ? Carbon::parse($row->start_date)->format('Y-m-d')
                    : 'N/A';
            });
            
            $table->editColumn('end_date', function ($row) {
                return $row->end_date
                    ? Carbon::parse($row->end_date)->format('Y-m-d')
                    : 'N/A';
            });
            // $table->editColumn('status', function ($row) {
            //     return $row->status ? $row->status : 0;
            // });
            $table->editColumn('status', function ($row) {
                if ($row->status == 0) {
                    return 'Inactive Product';
                } elseif ($row->status == 1) {
                    return 'Previous Rate';
                } else {
                    return '-'; // fallback for unexpected values
                }
            });
            
            $table->editColumn('disable_status', function ($row) {
                if ($row->disable_status == 0) {
                    return 'Inactive';
                } else {
                    return 'Active';
                }
            });
            
            $table->rawColumns(['actions', 'placeholder','product_info']);

            return $table->make(true);
        }

        return view('admin.offer_product.index');
    }

    public function create()
    {
        // abort_if(Gate::denies('offer_customer_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $product = Product::with(['product_forms', 'product_generics'])
                    ->get();
        return view('admin.offer_product.create', compact('product'));
    }

    public function store(StoreOfferProductRequest $request)
    {
        // dd($request->all());
        $exist = OfferProduct::where('product_id', $request->product_id)
                     ->where('disable_status', 1)
                     ->first();
        
        if ($exist) {
            return redirect()->back()
                             ->withInput($request->all()) // Keep old input
                             ->withErrors(['product_id' => 'An active offer for this product already exists.']);
        }
        $product = Product::with(['product_forms'])->where('id', $request->product_id)->first();

        $product_name = optional($product->product_forms)->name . ' '    // Product form name
                        . $product->commercial_name                    // Commercial name
                        . ' (' . $product->box_size . ' Pcs)'; 
        $offerProduct = new OfferProduct();
        $offerProduct->product_id = $request->product_id;
        $offerProduct->mrp = $product->mrp;
        $offerProduct->offer_price = $request->offer_rate;
        $offerProduct->offer_discount = $request->offer_discount;
        $offerProduct->disable_status = $request->disable_status;
        $offerProduct->status = $request->status;
        if($request->offer_type == "quantity"){
            $offerProduct->offer_quantity = $request->offer_quantity;
        }else{
            $offerProduct->start_date = $request->start_date;
            $offerProduct->end_date = $request->end_date;
        }
        $offerProduct->save();
        // Get all active customers
        $customers = Customer::where('status', 'Active')->get();
        
        

        return redirect()->route('admin.offer_product.index',compact('request'));
    }

    public function edit(OfferProduct $offerProduct)
    {
        // dd($offerProduct);
        abort_if(Gate::denies('offer_product_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        // $customer = Customer::where('status','Active')->pluck('shop_name','user_id');
        $product = Product::with(['product_forms', 'product_generics'])
                    ->get();
        return view('admin.offer_product.edit', compact('offerProduct','product'));
    }

    public function update(UpdateOfferProductRequest $request, OfferProduct $offerProduct)
    {
        // dd($request->all());
        DB::beginTransaction();
        try {
            $offerId = $offerProduct->id;
            $productId = $request->product_id;
            
            if ($request->disable_status == 1) {
                OfferProduct::where('product_id', $productId)
                    ->where('id', '!=', $offerId)
                    ->update(['disable_status' => 0]);
            }
            $offerProduct->product_id = $request->product_id;
            $offerProduct->offer_price = $request->offer_rate;
            $offerProduct->offer_discount = $request->offer_discount;
            $offerProduct->disable_status = $request->disable_status;
            $offerProduct->status = $request->status;
            if($request->offer_type == "quantity"){
                $offerProduct->offer_quantity = $request->offer_quantity;
            }else{
                $offerProduct->start_date = $request->start_date;
                $offerProduct->end_date = $request->end_date;
            }
            $offerProduct->save();
            if($request->status == 0){
                DB::table('products')
                ->where('id', $request->product_id)
                ->update(['status' => 'inactive']);
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Something went wrong: ' . $e->getMessage());
        }
        
        return redirect()->route('admin.offer_product.index');
    }

    public function show(OfferProduct $offerProduct)
    {
        abort_if(Gate::denies('offer_product_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.offer_product.show', compact('offerProduct'));
    }
    public function destroy(OfferProduct $offerProduct)
    {
        abort_if(Gate::denies('offer_product_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $offerProduct->del = 1;
        $offerProduct->save();
        return back();
    }
}
