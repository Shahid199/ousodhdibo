<?php

namespace App\Http\Controllers\Api\v2;

use App\Events\OrderEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Banner;
use App\Models\Customer;
use App\Models\ManufacturingCompany;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\ProductForm;
use App\Models\SiteSetting;
use App\Models\Stock;
use App\Models\User;
use App\Models\Zone;
use App\Models\Area;
use App\Models\OfferProduct;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use App\Services\ProductFeedService;

class ApiController extends Controller
{
    public function getDiscount()
    {
        $discount =  DB::select('SELECT * FROM offers');
        return response()->json($discount);
    }

    public function getProductOffer()
    {
        $productOffer = OfferProduct::with(['product', 'product.product_forms'])
            ->where('disable_status', 1)
            ->get();
        return response()->json($productOffer);
    }

    public function get_area($id)
    {
        $area = DB::select('select * from areas as ar join area_zone as az on ar.id=az.area_id where az.zone_id = ?', [(int)$id]);
        return response()->json($area);
    }
    public function get_zone()
    {
        $zone = DB::select('select * from zones');
        return response()->json($zone);
    }
    public function getProfile()
    {
        $user = User::with('customer')->where('id', auth()->id())->first()->makeHidden(['email_verified_at']);
        $user->email = is_null($user->email) ? "" : $user->email;
        $user->customer->makeHidden(['media', 'photo', 'previous_order_date', 'zone_id', 'area_id', 'register_by_id']);
        $user->customer->nid = is_null($user->customer->nid) ? "" : $user->customer->nid;
        $user->customer->license = is_null($user->customer->license) ? "" : $user->customer->license;
        $user->customer->image = is_null($user->customer->image) ? "" : asset($user->customer->image);
        return response()->json(['data' => $user]);
    }
    public function slider()
    {
        // $slider = Banner::with('media')->where('status', 'Active')->get()->makeHidden(['media']);
        // return response()->json($slider);
        $slider = Banner::with([
            'media',
            'product.stock',
            'product.media',
            'product.manufacturing_company',
            'product.product_forms',
            'product.product_generics'
        ])
            ->where('status', 'Active')
            ->orderBy('id', 'desc')
            ->get();
        return response()->json($slider);
    }

    public function mobile_slider()
    {
        $slider = Banner::with(['media'])->where('status', 'Active')->orderBy('id', 'desc')->get()->makeHidden(['media'])
            ->transform(function ($s) {
                return $s->photo->original_url;
            });
        return response()->json(['sliders' => $slider]);
    }


    public function products(Request $request)
    {
        $data =  DB::table('product_show')->first();
        $show = $data->status;
        $obj = (object) [
            "current_page" => 0,
            "data" => [],
            "links" => [
                (object) [
                    "url" => null,
                    "label" => "",
                    "active" => false
                ]
            ]
        ];

        if ($show == 1) {
            $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

            $preOrderOn = false;
            $now = Carbon::now();
            if (!is_null($preOrder)) {
                $preOrderOn = isPreOrderOn($preOrder);
                $preOrder->estimated_delivery = $now->addDays($preOrder->setting_value)->format('d M, Y');
                if ($now->hour >= 7 && $now->minute > 0) {
                    $preOrder->estimated_delivery = $now->addDays(1)->format('d M, Y');
                }
                if ($preOrderOn && !is_null($preOrder->deactivation_time)) {
                    $preOrder->estimated_delivery = Carbon::parse($preOrder->deactivation_time)->addDays($preOrder->setting_value)->format('d M, Y');
                }
            }
            $producsLists = collect();
            // return response($now);
            if (!$preOrderOn && !$preOrder->value1 && !$preOrder->value2) {
                $producsLists = Product::whereHas('stock', function ($stock) {
                    $stock->where('quantity', '>', 0);
                })->with([
                    'media',
                    'manufacturing_company',
                    'product_forms',
                    'product_generics'
                ]);
            } else {
                $producsLists = Product::with(['stock', 'media', 'manufacturing_company', 'product_forms', 'product_generics'])
                    ->select('products.*')
                    ->selectRaw("CONCAT(products.commercial_name, ' (', products.box_size, ' Pcs)') AS commercial_name");
            }
            $producsLists->where('products.status', 'Active');
            if ($request->search) {
                // $producsLists->where('products.commercial_name', 'like', str_replace(' ', '-', $request->search) . "%");
                // $producsLists->orWhere('products.commercial_name', 'like', $request->search . "%");
                $producsLists->where(function ($search) use ($request) {
                    $search->where('products.commercial_name', 'like', str_replace(' ', '-', $request->search) . "%")
                        ->orWhere('products.commercial_name', 'like', $request->search . "%");
                });
            }
            if ($request->htl) {
                $producsLists = $producsLists->orderByRaw('products.discount DESC');
                //  $producsLists = $producsLists->orderByRaw('(products.mrp * products.discount / 100) DESC');
                // $producsLists =$producsLists->$orderByRaw('products.sale_price - (products.sale_price * (products.discount / 100)) DESC');
                // $producsLists = $producsLists->orderByRaw('(products.mrp - (products.sale_price * (products.discount / 100))) DESC');
                $producsLists = $producsLists->paginate(30);
            } else {
                if ($request->first_latter) {
                    $producsLists = $producsLists->where('products.commercial_name', 'like', $request->first_latter . '%');
                }
                if ($request->company) {
                    $producsLists = $producsLists->whereIn('products.manufacturing_company_id', explode(",", $request->company));
                }
                if ($request->form) {
                    $producsLists = $producsLists->whereIn('products.product_forms_id', explode(",", $request->form));
                }
                $producsLists = $producsLists->orderBy('commercial_name', 'ASC')->paginate(30);
            }
            // $producsLists = $producsLists->orderBy('commercial_name', 'ASC')->paginate(30);
            if ($preOrderOn && !$preOrder->value1  && !$preOrder->value2) {
                $producsLists->transform(function ($p) use ($preOrder) {
                    if (($p->stock && $p->stock->quantity <= 0) || (!$p->stock)) {
                        $p->estimated_delivery = $preOrder->estimated_delivery;
                    }
                    return $p;
                });
            }

            // Get only relevant offers (optimized)
            $offers = OfferProduct::where('disable_status', 1)->get();

            $producsLists->getCollection()->transform(function ($p) use ($offers) {

                $offer = $offers->first(function ($o) use ($p) {
                    return $o->product_id == $p->id;
                });

                if ($offer) {
                    $p->sale_price = $offer->offer_price ?? $p->sale_price;
                    $p->discount   = $offer->offer_discount ?? $p->discount;
                }

                return $p;
            });
            return response()->json($producsLists);
        } else {
            $producsLists = $obj;
            return response()->json($producsLists);
        }
    }

    public function products1(Request $request)
    {
        $data =  DB::table('product_show')->first();
        $show = $data->status;
        $obj = (object) [
            "current_page" => 0,
            "data" => [],
            "links" => [
                (object) [
                    "url" => null,
                    "label" => "",
                    "active" => false
                ]
            ]
        ];
        // $show = 1;

        if ($show == 1) {
            $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

            $preOrderOn = false;
            $now = Carbon::now();
            if (!is_null($preOrder)) {
                $preOrderOn = isPreOrderOn($preOrder);
                $preOrder->estimated_delivery = $now->addDays($preOrder->setting_value)->format('d M, Y');
                if ($now->hour >= 7 && $now->minute > 0) {
                    $preOrder->estimated_delivery = $now->addDays(1)->format('d M, Y');
                }
                if ($preOrderOn && !is_null($preOrder->deactivation_time)) {
                    $preOrder->estimated_delivery = Carbon::parse($preOrder->deactivation_time)->addDays($preOrder->setting_value)->format('d M, Y');
                }
            }
            $producsLists = collect();
            // return response($now);
            if (!$preOrderOn && !$preOrder->value1 && !$preOrder->value2) {
                $producsLists = Product::whereHas('stock', function ($stock) {
                    $stock->where('quantity', '>', 0);
                })->with([
                    'media',
                    'manufacturing_company',
                    'product_forms',
                    'product_generics'
                ]);
            } else {
                $producsLists = Product::with(['stock', 'media', 'manufacturing_company', 'product_forms', 'product_generics']);
            }
            $producsLists->where('products.status', 'Active');
            if ($request->search) {
                // $producsLists->where('products.commercial_name', 'like', str_replace(' ', '-', $request->search) . "%");
                // $producsLists->orWhere('products.commercial_name', 'like', $request->search . "%");
                $producsLists->where(function ($search) use ($request) {
                    $search->where('products.commercial_name', 'like', str_replace(' ', '-', $request->search) . "%")
                        ->orWhere('products.commercial_name', 'like', $request->search . "%");
                });
            }
            if ($request->htl) {
                $producsLists = $producsLists->orderByRaw('(products.sale_price * (products.discount / 100)) DESC');
                $producsLists = $producsLists->paginate(30);
            } else {
                if ($request->first_latter) {
                    $producsLists = $producsLists->where('products.commercial_name', 'like', $request->first_latter . '%');
                }
                if ($request->company) {
                    $producsLists = $producsLists->whereIn('products.manufacturing_company_id', explode(",", $request->company));
                }
                if ($request->form) {
                    $producsLists = $producsLists->whereIn('products.product_forms_id', explode(",", $request->form));
                }
                $producsLists = $producsLists->orderBy('commercial_name', 'ASC')->paginate(30);
            }
            if ($preOrderOn && !$preOrder->value1  && !$preOrder->value2) {
                $producsLists->transform(function ($p) use ($preOrder) {
                    if (($p->stock && $p->stock->quantity <= 0) || (!$p->stock)) {
                        $p->estimated_delivery = $preOrder->estimated_delivery;
                    }
                    return $p;
                });
            }
            return response()->json($producsLists);
        } else {
            $producsLists = $obj;
            return response()->json($producsLists);
        }
    }

    /**
     * Get active products with same product generic
     * @param Integer $id product id
     */
    public function get_single_product_old($id)
    {
        $product = Product::with([
            'stock',
            'media',
            'manufacturing_company',
            'product_forms',
            'product_generics'
        ])->where('status', 'Active')->where('id', $id)->first();
        if (is_null($product)) {
            return response()->json(['message' => 'Product Not found or Inactive'], 404);
        }
        $product->similar_generic = ProductResource::collection(
            Product::with([
                'stock',
                'media',
                'manufacturing_company',
                'product_forms',
                'product_generics'
            ])->where([
                ['status', '=', 'Active'],
                ['id', '<>', $product->id],
                ['product_generics_id', '=', $product->product_generics_id]
            ])->limit(20)->get()
        );

        // Get only relevant offers (optimized)
        // $offers = OfferProduct::where('disable_status', 1)->get();

        // $product->getCollection()->transform(function ($p) use ($offers) {

        //     $offer = $offers->first(function ($o) use ($p) {
        //         return $o->product_id == $p->id;
        //     });

        //     if ($offer) {
        //         $p->sale_price = $offer->offer_price ?? $p->sale_price;
        //         $p->discount   = $offer->offer_discount ?? $p->discount;
        //     }

        //     return $p;
        // });

        return response()->json(['data' => new ProductResource($product)], 200);
    }

    public function get_single_product($id)
    {
        // Fetch product with relationships
        $product = Product::with([
            'stock',
            'media',
            'manufacturing_company',
            'product_forms',
            'product_generics'
        ])->where('status', 'Active')->find($id);

        if (is_null($product)) {
            return response()->json(['message' => 'Product Not found or Inactive'], 404);
        }

        // Get all offers for this product and similar generics
        $offers = OfferProduct::where('disable_status', 1)
            ->whereIn('product_id', function ($query) use ($product) {
                $query->select('id')
                    ->from('products')
                    ->where('status', 'Active')
                    ->where(function ($q) use ($product) {
                        $q->where('id', $product->id)
                            ->orWhere('product_generics_id', $product->product_generics_id);
                    });
            })
            ->get();

        // Attach similar generics
        $similarGenerics = Product::with([
            'stock',
            'media',
            'manufacturing_company',
            'product_forms',
            'product_generics'
        ])->where('status', 'Active')
            ->where('id', '<>', $product->id)
            ->where('product_generics_id', $product->product_generics_id)
            ->limit(20)
            ->get();

        // Apply offers to main product
        $offerForProduct = $offers->firstWhere('product_id', $product->id);
        if ($offerForProduct) {
            $product->sale_price = $offerForProduct->offer_price ?? $product->sale_price;
            $product->discount   = $offerForProduct->offer_discount ?? $product->discount;
        }

        // Apply offers to similar generics
        $similarGenerics->transform(function ($p) use ($offers) {
            $offer = $offers->firstWhere('product_id', $p->id);
            if ($offer) {
                $p->sale_price = $offer->offer_price ?? $p->sale_price;
                $p->discount   = $offer->offer_discount ?? $p->discount;
            }
            return $p;
        });

        $product->similar_generic = ProductResource::collection($similarGenerics);

        return response()->json(['data' => new ProductResource($product)], 200);
    }

    public function trending()
    {
        $data =  DB::table('product_show')->first();
        $show = $data->status;
        $obj = (object) [
            "current_page" => 0,
            "data" => [],
            "links" => [
                (object) [
                    "url" => null,
                    "label" => "",
                    "active" => false
                ]
            ]
        ];
        if ($show == 1) {
            $toplistinvoice = OrderProduct::selectRaw('product_id,sum(quantity) as total')
                ->groupBy('product_id')
                ->orderBy('total', 'desc')
                ->limit('100')
                ->pluck('product_id')
                ->toArray();
            $toplistinvoiceImploded = implode(",", $toplistinvoice);

            $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

            $preOrderOn = false;
            if (!is_null($preOrder) && !$preOrder->value2) {
                $preOrderOn = isPreOrderOn($preOrder);
                $preOrder->estimated_delivery = Carbon::now()->addDays($preOrder->setting_value)->format('d M, Y');
            }
            // $trending = Product::with(['media', 'manufacturing_company', 'product_forms', 'product_generics'])
            //     ->where('status', 'Active')
            //     ->whereIn('id', $toplistinvoice)
            //     ->orderByRaw("FIELD(id, $toplistinvoiceImploded)")
            //     ->paginate(25);

            $trending = Product::with(['stock', 'media', 'manufacturing_company', 'product_forms', 'product_generics'])
                ->select('products.*')
                ->selectRaw("CONCAT(products.commercial_name, ' (', products.box_size, ' Pcs)') AS commercial_name")
                ->where('status', 'Active')
                ->whereIn('id', $toplistinvoice)
                ->orderByRaw("FIELD(id, $toplistinvoiceImploded)")
                ->paginate(100);
            if ($preOrderOn && !$preOrder->value2) {
                $trending->transform(function ($p) use ($preOrder) {
                    if (($p->stock && $p->stock->quantity == 0) || (!$p->stock)) {
                        $p->estimated_delivery = $preOrder->estimated_delivery;
                    }
                    return $p;
                });
            }
            // Get only relevant offers (optimized)
            $offers = OfferProduct::where('disable_status', 1)->get();

            $trending->getCollection()->transform(function ($p) use ($offers) {

                $offer = $offers->first(function ($o) use ($p) {
                    return $o->product_id == $p->id;
                });

                if ($offer) {
                    $p->sale_price = $offer->offer_price ?? $p->sale_price;
                    $p->discount   = $offer->offer_discount ?? $p->discount;
                }

                return $p;
            });

            return response()->json($trending);
        } else {
            $trending = $obj;
            return response()->json($trending);
        }
    }

    # Filter page get the product forms
    public function forms(Request $request)
    {
        $forms = ProductForm::select(['id', 'name'])->where('status', 'Active');
        if ($request->has('search') && !empty($request->search)) {
            $forms->where('name', 'like', '%' . $request->search . '%');
        }
        $forms = $forms->orderBy('name', 'ASC')->get();
        return response()->json($forms);
    }
    # Filter page get the product forms for app
    public function mobile_forms(Request $request)
    {
        $forms = ProductForm::select(['id', 'name'])->where('status', 'Active');
        if ($request->has('search') && !empty($request->search)) {
            $forms->where('name', 'like', '%' . $request->search . '%');
        }
        $forms = $forms->orderBy('name', 'ASC')->get();
        return response()->json(['forms' => $forms]);
    }
    # Filter page get the manufacturing companies
    public function company(Request $request)
    {
        $company = ManufacturingCompany::select(['id', 'name'])->where('status', 'Active');
        if ($request->has('search') && !empty($request->search)) {
            $company->where('name', 'like', '%' . $request->search . '%');
        }
        $company = $company->orderBy('name', 'ASC')->get();
        return response()->json($company);
    }
    # Filter page get the manufacturing companies for app
    public function mobile_company(Request $request)
    {
        $company = ManufacturingCompany::select(['id', 'name'])->where('status', 'Active');
        if ($request->has('search') && !empty($request->search)) {
            $company->where('name', 'like', '%' . $request->search . '%');
        }
        $company = $company->orderBy('name', 'ASC')->get();
        return response()->json(['companies' => $company]);
    }

    /**
     * Orders
     */
    public function orders()
    {
        $order = Order::where('shop_id', auth()->id())->orderByDesc('id')->paginate(20);
        return response()->json($order);
    }

    public function orderdetails($id)
    {
        $order = Order::where('id', $id)->first();
        // $order = Order::where('id', $id)->where('shop_id', auth()->id())->first();
        if (is_null($order)) {
            return response()->json("The order not found for the Shop", 404);
        }

        $estimated_delivery_date = $order->created_at;

        // return response($estimated_delivery_date->hour);

        if (!is_null($order->order_placed_at)) {
            $order->estimated_delivery = $estimated_delivery_date->format('d M, Y');
            if ($estimated_delivery_date->hour >= 7 && $estimated_delivery_date->minute > 0) {
                $order->estimated_delivery = $estimated_delivery_date->addDay()->format('d M, Y');
            }
        } else {
            $order->estimated_delivery = $estimated_delivery_date->format('d M, Y');
            if ($estimated_delivery_date->hour >= 7 && $estimated_delivery_date->minute > 0) {
                $order->estimated_delivery = $estimated_delivery_date->addDay()->format('d M, Y');
            }
        }
        $orderProducts = OrderProduct::query()->where('order_id', $order->id)->get();

        $orderProducts = $orderProducts->map(function ($products) {
            $product = Product::with(['manufacturing_company', 'product_forms', 'product_generics'])->where('id', $products->product_id)->first();
            $product['quantity'] = $products->quantity;
            $product['sale_price'] = $products->price;
            $product['discount'] = $products->discount;
            $product['mrp'] = $products->mrp;
            return $product;
        });
        $order['products'] = $orderProducts;
        return response()->json($order);
    }


    /**
     * Checkout and order order actions
     */
    public function checkout(Request $request)
    {

        $customer = Customer::where('user_id', auth()->id())->first();
        if ($customer->status == "Active") {
            $order_created_message = 'Order successfully Created';

            $latestOrderID = Order::query()->where('shop_id', auth()->id())->latest()->first();

            if ($latestOrderID) {
                $shop_order_number = $latestOrderID->shop_order_number + 1;
            } else {
                $shop_order_number = 1;
            }

            $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

            $preOrderOn = false;

            if (!is_null($preOrder)) {
                $preOrderOn = isPreOrderOn($preOrder);
            }

            $pids = array_column($request->cart, 'id');

            $products = [
                'in_stock' => collect([]),
                'out_of_stock' => collect([]),
            ];
            // $stocks = Stock::whereIn('product_id', $pids)->get();
            $stocks = DB::table('real_stocks')->whereIn('product_id', $pids)->get();
            $cartProducts = DB::table('products')->select('id', 'product_limits')->whereIn('id', $pids)->get();

            $cartCollection = collect(array_values($request->cart));

            $cartCollection->transform(function ($cart) use (&$products, $stocks, $cartProducts, $preOrder) {

                $allowedLimit = $cartProducts->where("id", $cart["id"])->first()->product_limits ?? 5;
                if ($cart["quantity"] > $allowedLimit) {
                    $cart["quantity"] = $allowedLimit;
                }
                $maxStock = (int)$stocks->where('product_id', $cart['id'])->first()->quantity ?? 0;
                if (!$preOrder->value2) {
                    if ($maxStock > 0) {
                        if ($maxStock >= (int)$cart['quantity']) {
                            $products['in_stock']->push($cart);
                        } else {
                            $old = $cart['quantity'];
                            $cart['quantity'] = $maxStock;
                            $products['in_stock']->push($cart);
                            $cart['quantity'] = $old - $maxStock;
                            $products['out_of_stock']->push($cart);
                        }
                    } else {
                        $products['out_of_stock']->push($cart);
                    }
                } else {
                    $products['in_stock']->push($cart);
                }
                return $cart;
            });

            if ($preOrderOn && !$preOrder->value1 && !$preOrder->value2) {
                $now = Carbon::now();

                $inStockTotal = 0;

                $outOfStockTotal = 0;
                // return $products;
                DB::beginTransaction();
                if (sizeof($products['in_stock']) > 0) {
                    $inStockTotal = array_sum($products['in_stock']->map(function ($p) {
                        return $p['sale_price'] * $p['quantity'];
                    })->toArray());

                    try {
                        $order = new Order;
                        $order->shop_order_number = $shop_order_number;
                        $order->shop_id = auth()->id();
                        $order->order_date = date('Y-m-d');
                        $order->amount = $inStockTotal;
                        $order->status = "Pending";
                        $order->save();

                        foreach ($products['in_stock'] as $product) {
                            $stock = $stocks->where('product_id', $product["id"])->first();
                            $current_price = $product['mrp'];
                            if ($stock) {
                                $current_price = $stock->unite_price;
                            }
                            $orderProduct = new OrderProduct;
                            $orderProduct->order_id = $order->id;
                            $orderProduct->product_id = $product['id'];
                            $orderProduct->quantity = $product['quantity'];
                            $orderProduct->price = $product['sale_price'];
                            $orderProduct->mrp = $product['mrp'];
                            $orderProduct->current_price = $current_price;
                            $orderProduct->discount = $product['discount'];
                            $orderProduct->sale_price = $product['sale_price'];
                            $orderProduct->in_pre_order = false;
                            $orderProduct->save();
                        }
                        OrderEvent::dispatch($order, 'created');
                    } catch (\Throwable $th) {
                        DB::rollBack();
                        Log::debug("checkout-> " . $th->getMessage());
                        throw $th;
                    }

                    try {
                        $message = sendMessage(2);
                        $notification = new Notification();
                        $notification->name = $message->name;
                        $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                        $content = str_replace('{order_date}', date('Y-m-d'), $content);
                        $notification->description = $content;
                        $notification->status = "Unread";
                        $notification->user_id = $customer->user_id;
                        $notification->save();
                    } catch (\Throwable $th) {
                        Log::debug($th->getMessage());
                    }
                }
                if (sizeof($products['out_of_stock']) > 0) {

                    $outOfStockTotal = array_sum($products['out_of_stock']->map(function ($p) {
                        return $p['sale_price'] * $p['quantity'];
                    })->toArray());


                    try {

                        $order = new Order;
                        $order->shop_order_number = $shop_order_number + 1;
                        $order->shop_id = auth()->id();
                        $order->order_date = date('Y-m-d');
                        $order->amount = $outOfStockTotal;
                        $order->status = "Pending";
                        $order->order_placed_at = $now;
                        //pre-order delivery estimation
                        $order->created_at = $now->addDays($preOrder->setting_value);

                        if ($preOrderOn && !is_null($preOrder->deactivation_time)) {
                            $order->created_at = $now->addDays($now->diffInDays($preOrder->deactivation_time) + $preOrder->setting_value);
                        }

                        $order->save();

                        foreach ($products['out_of_stock'] as $product) {
                            $stock = $stocks->where('product_id', $product["id"])->first();
                            $current_price = $product['mrp'];
                            if ($stock) {
                                $current_price = $stock->unite_price;
                            }
                            $orderProduct = new OrderProduct;
                            $orderProduct->order_id = $order->id;
                            $orderProduct->product_id = $product['id'];
                            $orderProduct->quantity = $product['quantity'];
                            $orderProduct->price = $product['sale_price'];
                            $orderProduct->mrp = $product['mrp'];
                            $orderProduct->current_price = $current_price;
                            $orderProduct->discount = $product['discount'];
                            $orderProduct->sale_price = $product['sale_price'];
                            $orderProduct->in_pre_order = true;
                            $orderProduct->save();
                        }
                        OrderEvent::dispatch($order, 'created');
                    } catch (\Throwable $th) {
                        DB::rollBack();
                        Log::debug("checkout-> " . $th->getMessage());
                        throw $th;
                    }

                    try {

                        $message = sendMessage(9);
                        $notification = new Notification();
                        $notification->name = $message->name;
                        $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                        $content = str_replace('{order_date}', date('Y-m-d'), $content);
                        $notification->description = $content;
                        $notification->status = "Unread";
                        $notification->user_id = $customer->user_id;
                        $notification->save();
                    } catch (\Throwable $th) {
                        Log::debug($th->getMessage());
                    }
                }
                DB::commit();
            } else {
                if ($preOrder->value2) {

                    DB::beginTransaction();
                    try {

                        $outOfStockTotal = array_sum($products['out_of_stock']->map(function ($p) {
                            return $p['sale_price'] * $p['quantity'];
                        })->toArray());
                        $inStockTotal = array_sum($products['in_stock']->map(function ($p) {
                            return $p['sale_price'] * $p['quantity'];
                        })->toArray());
                        $order = new Order();
                        $order->shop_order_number = $shop_order_number;
                        $order->shop_id = auth()->id();
                        $order->order_date = date('Y-m-d');
                        $order->amount = $inStockTotal + $outOfStockTotal;
                        $order->status = "Pending";
                        $order->save();

                        if (sizeof($products['in_stock']) > 0) {

                            foreach ($products['in_stock'] as $product) {
                                // $stock = DB::table('stock')->where('product_id', $product["id"])->first();

                                $stock = Stock::where('product_id', $product["id"])->first();
                                $current_price = $product['mrp'];
                                if ($stock) {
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
                                $orderProduct->in_pre_order = false;
                                $orderProduct->save();
                            }
                        }
                        if (sizeof($products['out_of_stock']) > 0) {
                            foreach ($products['out_of_stock'] as $product) {
                                $stock = $stocks->where('product_id', $product["id"])->first();
                                $current_price = $product['mrp'];
                                if ($stock) {
                                    $current_price = $stock->unite_price;
                                }
                                $orderProduct = new OrderProduct;
                                $orderProduct->order_id = $order->id;
                                $orderProduct->product_id = $product['id'];
                                $orderProduct->quantity = $product['quantity'];
                                $orderProduct->price = $product['sale_price'];
                                $orderProduct->mrp = $product['mrp'];
                                $orderProduct->current_price = $current_price;
                                $orderProduct->discount = $product['discount'];
                                $orderProduct->sale_price = $product['sale_price'];
                                $orderProduct->in_pre_order = false;
                                $orderProduct->save();
                            }
                        }
                    } catch (\Throwable $th) {
                        DB::rollBack();
                        Log::debug("checkout-> " . $th->getMessage());
                        throw $th;
                    }
                    DB::commit();
                    try {
                        $message = sendMessage(2);
                        $notification = new Notification();
                        $notification->name = $message->name;
                        $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                        $content = str_replace('{order_date}', date('Y-m-d'), $content);
                        $notification->description = $content;
                        $notification->status = "Unread";
                        $notification->user_id = $customer->user_id;
                        $notification->save();
                    } catch (\Throwable $th) {
                        Log::debug($th->getMessage());
                    }
                } else {
                    if (sizeof($products['in_stock']) > 0) {
                        if (count($products['out_of_stock']) > 0) {
                            $order_created_message .= ". Ordered product quantity adjusted due to insufficient stock";
                        }
                        $inStockTotal = array_sum($products['in_stock']->map(function ($p) {
                            return $p['sale_price'] * $p['quantity'];
                        })->toArray());

                        DB::beginTransaction();
                        try {
                            $order = new Order();
                            $order->shop_order_number = $shop_order_number;
                            $order->shop_id = auth()->id();
                            $order->order_date = date('Y-m-d');
                            $order->amount = $inStockTotal;
                            $order->status = "Pending";
                            $order->save();

                            foreach ($products['in_stock'] as $product) {
                                // $stock = DB::table('stock')->where('product_id', $product["id"])->first();

                                $stock = Stock::where('product_id', $product["id"])->first();
                                $current_price = $product['mrp'];
                                if ($stock) {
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
                                $orderProduct->in_pre_order = false;
                                $orderProduct->save();
                            }

                            OrderEvent::dispatch($order, 'created');
                        } catch (\Throwable $th) {
                            DB::rollBack();
                            Log::debug("checkout-> " . $th->getMessage());
                            throw $th;
                        }
                        DB::commit();
                        try {
                            $message = sendMessage(2);
                            $notification = new Notification();
                            $notification->name = $message->name;
                            $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                            $content = str_replace('{order_date}', date('Y-m-d'), $content);
                            $notification->description = $content;
                            $notification->status = "Unread";
                            $notification->user_id = $customer->user_id;
                            $notification->save();
                        } catch (\Throwable $th) {
                            Log::debug($th->getMessage());
                        }
                    } else {
                        return response(array(
                            'status' => 'failed',
                            'message' => 'Products are out of stock'
                        ), 400);
                    }
                }
            }

            return response(array(
                'status' => 'success',
                'message' => $order_created_message,
                'order' => $order
            ), 201);
        } else {
            return response(array(
                'status' => 'Unauthorized',
                'message' => 'Customer Not active!',
            ), 401);
        }
    }
    // checkout route for app
    public function app_checkout(Request $request)
    {

        $customer = Customer::where('user_id', auth()->id())->first();
        $token_string = [];
        $token_string = DB::select('select token from fcm_tokens where user_id =?', [auth()->id()]);
        // if(count($token_string) > 0){
        //     $token_string = $token_string[0]->token;
        // }
        //Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);

        if ($customer->status == "Active") {

            $order_created_message = 'Order successfully Created';
            $latestOrderID = Order::query()->where('shop_id', auth()->id())->OrderBy('id', 'desc')->first();

            if ($latestOrderID) {
                $shop_order_number = $latestOrderID->shop_order_number + 1;
            } else {
                $shop_order_number = 1;
            }

            $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

            $preOrderOn = false;
            if (!is_null($preOrder)) {
                $preOrderOn = isPreOrderOn($preOrder);
            }

            // $pids = array_column($request->cart['products'], 'id');
            $pids = array_column($request->cart, 'id');
            $stocks = Stock::whereIn('product_id', $pids)->get();
            $cartProducts = DB::table('products')->select('id', 'product_limits')->whereIn('id', $pids)->get();
            // $cartCollection = collect($request->cart['products']);
            $cartCollection = collect($request->cart);

            $products = [
                'in_stock' => collect([]),
                'out_of_stock' => collect([]),
            ];

            $cartCollection->transform(function ($cart) use (&$products, $stocks, $cartProducts, $preOrder) {

                $allowedLimit = $cartProducts->where("id", $cart["id"])->first()->product_limits ?? 5;
                if ($cart["quantity"] > $allowedLimit) {
                    $cart["quantity"] = $allowedLimit;
                }
                $maxStock = (int)$stocks->where('product_id', $cart['id'])->first()->quantity ?? 0;

                if (!$preOrder->value2) {
                    if ($maxStock > 0) {
                        if ($maxStock >= (int)$cart['quantity']) {
                            $products['in_stock']->push($cart);
                        } else {
                            $old = $cart['quantity'];
                            $cart['quantity'] = $maxStock;
                            $products['in_stock']->push($cart);
                            $cart['quantity'] = $old - $maxStock;
                            $products['out_of_stock']->push($cart);
                        }
                    } else {
                        $products['out_of_stock']->push($cart);
                    }
                } else {
                    $products['in_stock']->push($cart);
                }
                return $cart;
            });
            if ($preOrderOn && !$preOrder->value1  && !$preOrder->value2) {
                $now = Carbon::now();
                $inStockTotal = 0;

                $outOfStockTotal = 0;

                DB::beginTransaction();
                if (sizeof($products['in_stock']) > 0) {
                    $inStockTotal = array_sum($products['in_stock']->map(function ($p) {
                        return $p['sale_price'] * $p['quantity'];
                    })->toArray());

                    try {
                        $order = new Order();
                        $order->shop_order_number = $shop_order_number;
                        $order->shop_id = auth()->id();
                        $order->order_date = date('Y-m-d');
                        $order->amount = $inStockTotal;
                        $order->status = "Pending";
                        $order->save();

                        foreach ($products['in_stock'] as $product) {
                            $stock = $stocks->where('product_id', $product["id"])->first();
                            $current_price = $product['mrp'];
                            if ($stock) {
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
                            $orderProduct->in_pre_order = false;
                            $orderProduct->save();
                        }
                        OrderEvent::dispatch($order, 'created');
                    } catch (\Throwable $th) {
                        DB::rollBack();
                        Log::debug("checkout-> " . $th->getMessage());
                        throw $th;
                    }

                    try {
                        $message = sendMessage(2);
                        $notification = new Notification();
                        $notification->name = $message->name;
                        $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                        $content = str_replace('{order_date}', date('Y-m-d'), $content);
                        $notification->description = $content;
                        $notification->status = "Unread";
                        $notification->user_id = $customer->user_id;
                        $notification->save();
                        if (count($token_string) > 0) {
                            $token_string = $token_string[0]->token;
                            // Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                        }
                    } catch (\Throwable $th) {
                        Log::debug($th->getMessage());
                    }
                }
                if (sizeof($products['out_of_stock']) > 0) {

                    $outOfStockTotal = array_sum($products['out_of_stock']->map(function ($p) {
                        return $p['sale_price'] * $p['quantity'];
                    })->toArray());


                    try {
                        $order = new Order;
                        $order->shop_order_number = $shop_order_number + 1;
                        $order->shop_id = auth()->id();
                        $order->order_date = date('Y-m-d');
                        $order->amount = $outOfStockTotal;
                        $order->status = "Pending";
                        $order->order_placed_at = Carbon::now();
                        $order->created_at = $now->addDays($preOrder->setting_value);

                        if ($preOrderOn && !is_null($preOrder->deactivation_time)) {
                            $order->created_at = $now->addDays($now->diffInDays($preOrder->deactivation_time) + $preOrder->setting_value);
                        }
                        $order->save();

                        foreach ($products['out_of_stock'] as $product) {
                            $stock = $stocks->where('product_id', $product["id"])->first();
                            $current_price = $product['mrp'];
                            if ($stock) {
                                $current_price = $stock->unite_price;
                            }
                            $orderProduct = new OrderProduct;
                            $orderProduct->order_id = $order->id;
                            $orderProduct->product_id = $product['id'];
                            $orderProduct->quantity = $product['quantity'];
                            $orderProduct->price = $product['sale_price'];
                            $orderProduct->mrp = $product['mrp'];
                            $orderProduct->current_price = $current_price;
                            $orderProduct->discount = $product['discount'];
                            $orderProduct->sale_price = $product['sale_price'];
                            $orderProduct->in_pre_order = true;
                            $orderProduct->save();
                        }

                        OrderEvent::dispatch($order);
                    } catch (\Throwable $th) {
                        DB::rollBack();
                        Log::debug("checkout-> " . $th->getMessage());
                        throw $th;
                    }

                    try {
                        $message = sendMessage(9);
                        $notification = new Notification();
                        $notification->name = $message->name;
                        $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                        $content = str_replace('{order_date}', date('Y-m-d'), $content);
                        $notification->description = $content;
                        $notification->status = "Unread";
                        $notification->user_id = $customer->user_id;
                        $notification->save();
                        if (count($token_string) > 0) {
                            $token_string = $token_string[0]->token;
                            // Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                        }
                    } catch (\Throwable $th) {
                        //throw $th;
                        Log::debug($th->getMessage());
                    }
                }
                DB::commit();
            } else {

                if ($preOrder->value2) {

                    DB::beginTransaction();
                    try {

                        $outOfStockTotal = array_sum($products['out_of_stock']->map(function ($p) {
                            return $p['sale_price'] * $p['quantity'];
                        })->toArray());
                        $inStockTotal = array_sum($products['in_stock']->map(function ($p) {
                            return $p['sale_price'] * $p['quantity'];
                        })->toArray());
                        $order = new Order();
                        $order->shop_order_number = $shop_order_number;
                        $order->shop_id = auth()->id();
                        $order->order_date = date('Y-m-d');
                        $order->amount = $inStockTotal + $outOfStockTotal;
                        $order->status = "Pending";
                        $order->save();

                        if (sizeof($products['in_stock']) > 0) {

                            foreach ($products['in_stock'] as $product) {
                                // $stock = DB::table('stock')->where('product_id', $product["id"])->first();

                                $stock = Stock::where('product_id', $product["id"])->first();
                                $current_price = $product['mrp'];
                                if ($stock) {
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
                                $orderProduct->in_pre_order = false;
                                $orderProduct->save();
                            }
                        }
                        if (sizeof($products['out_of_stock']) > 0) {
                            foreach ($products['out_of_stock'] as $product) {
                                $stock = $stocks->where('product_id', $product["id"])->first();
                                $current_price = $product['mrp'];
                                if ($stock) {
                                    $current_price = $stock->unite_price;
                                }
                                $orderProduct = new OrderProduct;
                                $orderProduct->order_id = $order->id;
                                $orderProduct->product_id = $product['id'];
                                $orderProduct->quantity = $product['quantity'];
                                $orderProduct->price = $product['sale_price'];
                                $orderProduct->mrp = $product['mrp'];
                                $orderProduct->current_price = $current_price;
                                $orderProduct->discount = $product['discount'];
                                $orderProduct->sale_price = $product['sale_price'];
                                $orderProduct->in_pre_order = false;
                                $orderProduct->save();
                            }
                        }
                    } catch (\Throwable $th) {
                        DB::rollBack();
                        Log::debug("checkout-> " . $th->getMessage());
                        throw $th;
                    }
                    DB::commit();
                    try {
                        $message = sendMessage(2);
                        $notification = new Notification();
                        $notification->name = $message->name;
                        $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                        $content = str_replace('{order_date}', date('Y-m-d'), $content);
                        $notification->description = $content;
                        $notification->status = "Unread";
                        $notification->user_id = $customer->user_id;
                        $notification->save();
                        if (count($token_string) > 0) {
                            $token_string = $token_string[0]->token;
                            // Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                        }
                    } catch (\Throwable $th) {
                        Log::debug($th->getMessage());
                    }
                } else {

                    if (sizeof($products['in_stock']) > 0) {
                        if (count($products['out_of_stock']) > 0) {
                            $order_created_message .= ". Ordered product quantity adjusted due to insufficient stock";
                        }
                        $inStockTotal = array_sum($products['in_stock']->map(function ($p) {
                            return $p['sale_price'] * $p['quantity'];
                        })->toArray());

                        DB::beginTransaction();
                        try {
                            $order = new Order();
                            $order->shop_order_number = $shop_order_number;
                            $order->shop_id = auth()->id();
                            $order->order_date = date('Y-m-d');
                            $order->amount = $inStockTotal;
                            $order->status = "Pending";
                            $order->save();

                            foreach ($products['in_stock'] as $product) {
                                $stock = Stock::where('product_id', $product["id"])->first();
                                $current_price = $product['mrp'];
                                if ($stock) {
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
                                $orderProduct->in_pre_order = false;
                                $orderProduct->save();
                            }
                            OrderEvent::dispatch($order, 'created');
                            DB::commit();
                        } catch (\Throwable $th) {
                            DB::rollBack();
                            Log::debug("checkout-> " . $th->getMessage());
                            throw $th;
                        }
                        try {
                            $message = sendMessage(2);
                            $notification = new Notification();
                            $notification->name = $message->name;
                            $content = str_replace('{order_id}', '#' . $order->id, $message->content);
                            $content = str_replace('{order_date}', date('Y-m-d'), $content);
                            $notification->description = $content;
                            $notification->status = "Unread";
                            $notification->user_id = $customer->user_id;
                            $notification->save();
                            if (count($token_string) > 0) {
                                $token_string = $token_string[0]->token;
                                // Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
                            }
                        } catch (\Throwable $th) {
                            Log::debug($th->getMessage());
                        }
                    } else {
                        return response(array(
                            'code' => 200,
                            'status' => 'failed',
                            'message' => 'Products are out of stock'
                        ), 200);
                    }
                }
            }
            return response()->json(array(
                'status' => 'success',
                'message' => $order_created_message,
                'order' => $order
            ), 201);
            // return response(array(
            //     'code' => 201,
            //     'status' => 'success',
            //     'message' => $order_created_message,
            // ), 201);
        } else {
            return response(array(
                'code' => 401,
                'status' => 'Unauthorized',
                'message' => 'Customer Not active!',
            ), 401);
        }
    }

    public function app_checkout_new(Request $request)
    {
        $customer = Customer::where('user_id', auth()->id())->first();

        if ($customer->status != "Active") {
            return response([
                'code' => 401,
                'status' => 'Unauthorized',
                'message' => 'Customer Not active!',
            ], 401);
        }

        $tokens = DB::select('select token from fcm_tokens where user_id =?', [auth()->id()]);
        $shopOrderNumber = $this->getShopOrderNumber();

        $products = $this->prepareProducts($request->cart);

        $preOrder = SiteSetting::find(SiteSetting::PREORDER);
        $preOrderOn = !is_null($preOrder) ? isPreOrderOn($preOrder) : false;

        DB::beginTransaction();

        try {

            if ($preOrderOn && !$preOrder->value1 && !$preOrder->value2) {

                if ($products['in_stock']->count()) {
                    $order = $this->createOrder($products['in_stock'], $shopOrderNumber);
                    $this->insertOrderProducts($order, $products['in_stock'], false);
                    $this->sendNotification($order, 2, $tokens);
                }

                if ($products['out_of_stock']->count()) {
                    $order = $this->createPreOrder($products['out_of_stock'], $shopOrderNumber + 1, $preOrder);
                    $this->insertOrderProducts($order, $products['out_of_stock'], true);
                    $this->sendNotification($order, 9, $tokens);
                }
            } else {

                $order = $this->createOrder(
                    $products['in_stock']->merge($products['out_of_stock']),
                    $shopOrderNumber
                );

                $this->insertOrderProducts($order, $products['in_stock'], false);
                $this->insertOrderProducts($order, $products['out_of_stock'], false);

                $this->sendNotification($order, 2, $tokens);
            }

            DB::commit();
        } catch (\Throwable $e) {

            DB::rollBack();
            Log::debug("checkout-> " . $e->getMessage());
            throw $e;
        }

        return response([
            'status' => 'success',
            'message' => 'Order successfully Created',
            'order' => $order
        ], 201);
    }

    private function getShopOrderNumber()
    {
        $latest = Order::where('shop_id', auth()->id())
            ->orderBy('id', 'desc')
            ->first();

        return $latest ? $latest->shop_order_number + 1 : 1;
    }

    private function createOrder($products, $orderNumber)
    {
        $total = $products->sum(function ($p) {
            return $p['sale_price'] * $p['quantity'];
        });

        return Order::create([
            'shop_order_number' => $orderNumber,
            'shop_id' => auth()->id(),
            'order_date' => date('Y-m-d'),
            'amount' => $total,
            'status' => 'Pending'
        ]);
    }

    private function createPreOrder($products, $orderNumber, $preOrder)
    {
        $total = $products->sum(function ($p) {
            return $p['sale_price'] * $p['quantity'];
        });

        $now = Carbon::now();

        return Order::create([
            'shop_order_number' => $orderNumber,
            'shop_id' => auth()->id(),
            'order_date' => date('Y-m-d'),
            'amount' => $total,
            'status' => 'Pending',
            'order_placed_at' => $now,
            'created_at' => $now->addDays($preOrder->setting_value)
        ]);
    }

    private function insertOrderProducts($order, $products, $isPreOrder)
    {
        foreach ($products as $product) {

            $stock = Stock::where('product_id', $product["id"])->first();

            $currentPrice = $stock ? $stock->unite_price : $product['mrp'];

            OrderProduct::create([
                'order_id' => $order->id,
                'product_id' => $product['id'],
                'quantity' => $product['quantity'],
                'price' => $product['sale_price'],
                'mrp' => $product['mrp'],
                'current_price' => $currentPrice,
                'discount' => $product['discount'],
                'sale_price' => $product['sale_price'],
                'in_pre_order' => $isPreOrder
            ]);
        }

        OrderEvent::dispatch($order, 'created');
    }

    private function sendNotification($order, $messageId, $tokens)
    {
        try {

            $message = sendMessage($messageId);

            $content = str_replace('{order_id}', '#' . $order->id, $message->content);
            $content = str_replace('{order_date}', date('Y-m-d'), $content);

            Notification::create([
                'name' => $message->name,
                'description' => $content,
                'status' => 'Unread',
                'user_id' => $order->shop_id
            ]);

            if (count($tokens) > 0) {
                $token = $tokens[0]->token;
                Artisan::call('curehealth:sendpushnotification', [
                    'token' => $token,
                    'body' => [$message->name, $content]
                ]);
            }
        } catch (\Throwable $e) {
            Log::debug($e->getMessage());
        }
    }

    private function prepareProducts($cart)
    {
        $pids = array_column($cart, 'id');

        $stocks = Stock::whereIn('product_id', $pids)->get();
        $cartProducts = DB::table('products')
            ->select('id', 'product_limits')
            ->whereIn('id', $pids)
            ->get();

        $cartCollection = collect($cart);

        $products = [
            'in_stock' => collect([]),
            'out_of_stock' => collect([]),
        ];

        $preOrder = SiteSetting::find(SiteSetting::PREORDER);

        $cartCollection->transform(function ($cart) use (&$products, $stocks, $cartProducts, $preOrder) {

            $allowedLimit = $cartProducts
                ->where("id", $cart["id"])
                ->first()
                ->product_limits ?? 5;

            if ($cart["quantity"] > $allowedLimit) {
                $cart["quantity"] = $allowedLimit;
            }

            $maxStock = (int) optional(
                $stocks->where('product_id', $cart['id'])->first()
            )->quantity;

            if (!$preOrder->value2) {

                if ($maxStock > 0) {

                    if ($maxStock >= (int)$cart['quantity']) {

                        $products['in_stock']->push($cart);
                    } else {

                        $old = $cart['quantity'];

                        $cart['quantity'] = $maxStock;
                        $products['in_stock']->push($cart);

                        $cart['quantity'] = $old - $maxStock;
                        $products['out_of_stock']->push($cart);
                    }
                } else {

                    $products['out_of_stock']->push($cart);
                }
            } else {

                $products['in_stock']->push($cart);
            }

            return $cart;
        });

        return $products;
    }




    public function cancelOrder(Request $request)
    {
        $request->validate([
            'order_id' => 'required'
        ]);

        $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

        DB::beginTransaction();
        $order = Order::where('id', $request->order_id)->first();
        if ($order && $order->shop_id != auth()->id()) {
            return response()->json(["message" => "You're not allowed to cancel another shop order"], 401);
        }
        $order->status = "Canceled";
        $order->save();
        $message = sendMessage(3);
        $notification = new Notification();
        $notification->name = $message->name;
        $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
        $content  = str_replace('{status}', $order->status, $content);
        $notification->description = $content;
        $notification->status = "Unread";
        $notification->user_id = auth()->id();
        $notification->save();
        $token_string = DB::select('select token from fcm_tokens where user_id =?', [auth()->id()]);
        if (count($token_string) > 0) {
            $token_string = $token_string[0]->token;
            // dd($token_string);
            Artisan::call('curehealth:sendpushnotification', ['token' => $token_string, 'body' => [$message->name, $content]]);
        }
        DB::commit();
        if ($preOrder->value2 == false) {
            OrderEvent::dispatch($order, 'cancel');
        }
        return response()->json([
            "message" => "Successfully Canceled Order!",
        ], 200);
    }


    public function cancelOrder1(Request $request)
    {
        $request->validate([
            'order_id' => 'required'
        ]);

        $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

        DB::beginTransaction();
        $order = Order::where('id', $request->order_id)->first();
        if ($order && $order->shop_id != auth()->id()) {
            return response()->json(["message" => "You're not allowed to cancel another shop order"], 401);
        }
        $order->status = "Canceled";
        $order->save();
        $message = sendMessage(3);
        $notification = new Notification();
        $notification->name = $message->name;
        $content  = str_replace('{order_id}', '#' . $order->id, $message->content);
        $content  = str_replace('{status}', $order->status, $content);
        $notification->description = $content;
        $notification->status = "Unread";
        $notification->user_id = auth()->id();
        $notification->save();
        // $token_string = DB::select('select token from fcm_tokens where user_id =?',[auth()->id()]);
        // if(count($token_string) > 0){
        //     $token_string = $token_string[0]->token;
        //     // dd($token_string);
        //     Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$message->name,$content]]);
        // }
        DB::commit();
        // if ($preOrder->value2 == false) {
        //     OrderEvent::dispatch($order, 'cancel');
        // }
        return response()->json([
            "message" => "Successfully Canceled Order!",
        ], 200);
    }

    // notifications
    public function unread()
    {
        return response()->json(['count' => DB::table('notifications')->where('user_id', auth()->id())->where('status', "Unread")->get()->count()]);
    }

    public function notifications()
    {
        $notification = Notification::where('user_id', auth()->id())->orderBy('id', 'DESC')->paginate(20);
        return response()->json($notification);
    }
    public function notificationDetails($id)
    {
        $notification = Notification::where('id', $id)->first();
        if (is_null($notification)) {
            return response()->json(['message' => 'Notification not found', 'status' => 404], 404);
        }
        if ($notification->status === "Unread") {
            $notification->status = 'Read';
            $notification->save();
        }
        if (request()->has('app')) {
            return response()->json(['data' => $notification]);
        }
        return response()->json($notification);
    }

    public function markasread()
    {
        DB::table('notifications')->where('user_id', auth()->id())->update(['status' => 'Read']);
        return response()->json(['message' => 'success']);
    }

    public function registerFcmToken(Request $request)
    {
        //dd($request->all());
        $exists = DB::table('fcm_tokens')->where('user_id', auth()->id())->exists();
        // ->where('token', $request->token)
        $result = 0;
        if (!$exists) {
            $result = DB::table('fcm_tokens')->insert([
                'user_id' => auth()->id(),
                'token' => $request->token
            ]);
        } else {
            $result = DB::table('fcm_tokens')
                ->where('user_id', auth()->id())
                // ->where('token', $request->token)
                ->update(['is_active' => 1, 'token' => $request->token, 'last_used' => now()]);
        }
        $user = User::find(auth()->id());
        $user->fcm_token = $request->token;
        $user->save();
        return response()->json(['message' => 'success']);
        //return [$result, $exists];
    }
    public function getOrdersData()
    {
        // 'user_id', auth()->id()
        $order = Order::select('status', DB::raw('COUNT(id) as total'))
            ->where('shop_id', auth()->id())
            ->groupBy('status')
            ->get();
        return response()->json(['data' => $order]);
    }
    public function requestProductPost(Request $request)
    {
        $id = auth()->id();
        $product = $request->product;
        DB::table('request_product')->insert([
            'user_id'   => $id,
            'product'   => $product,
        ]);
        return response()->json(['message' => 'success']);
    }
    public function requestProductGet(Request $request)
    {
        $id = auth()->id();
        if ($request->search) {
            $response = DB::table('request_product')
                ->where('user_id', $id)
                ->where('product', 'like', $request->search . "%")
                ->orderBy('created_at', 'desc')
                ->get();
        } else {
            $response = DB::table('request_product')
                ->where('user_id', $id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return response()->json([
            'message' => 'success',
            'data' => $response
        ]);
    }


    public function homeProduct(Request $request)
    {
        $type = $request->type ?? '';
        $page = $request->page ?? 1;

        // authenticated shop/user id
        $auth = auth()->id() ?? 0;
        $products = ProductFeedService::getProducts(
            $type,
            $page,
            $auth
        );

        return response()->json([
            'success' => true,
            'type' => $type,
            'data' => $products
        ]);
    }

    public function testData()
    {
        $customer = DB::select('select * from customers');
        return response()->json([
            'customers' => $customer
        ]);
    }

    public function getInvoices(Request $request)
    {


        $request->validate([
            'from_date' => 'nullable|date_format:Y-m-d',
            'to_date'   => 'nullable|date_format:Y-m-d',
        ]);
        $invoices = DB::table('invoices')->get();
        // $invoices = Invoice::where('shop_id', auth()->id())
        //     ->when($request->filled('from_date'), fn($q) =>
        //     $q->whereDate('date', '>=', $request->from_date))
        //     ->when($request->filled('to_date'), fn($q) =>
        //     $q->whereDate('date', '<=', $request->to_date))
        //     ->orderByDesc('id')
        //     ->paginate(50)
        //     ->withQueryString();

        return response()->json(['data' => $invoices]);
    }

    public function invoiceDetails($id)
    {
        $invoice = DB::table('invoices')
            ->where('id', $id)
            ->first();

        if (!$invoice) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice not found',
            ], 404);
        }

        $products = DB::table('invoice_products as d')
            ->leftJoin('products as p', 'p.id', '=', 'd.product_id')
            ->where('d.invoice_id', $id)
            ->select(
                'd.id',
                'd.product_id',
                'p.commercial_name',
                'd.mrp',
                'd.discount',
                'd.discount_amount',
                'd.sale_price',
                'd.purchase_price',
                'd.total_quantity',
                'd.short_quantity',
                'd.return_quantity',
                'd.delivered_quantity',
                'd.total_ordered'
            )
            ->get();

        $deliveredProducts = $products
            ->where('delivered_quantity', '>', 0)
            ->values();

        $shortProducts = $products
            ->where('short_quantity', '>', 0)
            ->values();

        $returnProducts = $products
            ->where('return_quantity', '>', 0)
            ->values();

        $discountTypes = [
            0 => 'No Discount',
            1 => 'Regular',
            2 => 'Pre-Month',
            3 => 'Special',
        ];

        return response()->json([
            'success' => true,

            'invoice' => [
                'id' => $invoice->id,
                'date' => $invoice->date,
                'shop_id' => $invoice->shop_id,
                'shop_orders' => $invoice->shop_orders,
                'status' => $invoice->status,
                'delivery_man_id' => $invoice->delivery_man_id,
                'created_at' => $invoice->created_at,
                'updated_at' => $invoice->updated_at,
            ],

            'summary' => [
                'total_mrp' => $invoice->total_mrp,
                'total_quantity' => $invoice->total_quantity,
                'total_discount_amount' => $invoice->total_discount_amount,
                'total_amount' => $invoice->total_amount,

                'short_amount' => $invoice->short_amount,
                'order_amount' => $invoice->order_amount,
                'return_amount' => $invoice->return_amount,

                'discount_type' => $invoice->discount_type,
                'discount_type_name' => $discountTypes[$invoice->discount_type]
                    ?? 'Unknown',

                'additional_discount' => $invoice->addi_discount,
                'additional_discount_amount' => $invoice->addi_discount_amount,

                'delivered_amount_after_discount' =>
                    $invoice->delivered_amount_after_discount,

                'delivered_amount_after_round' =>
                    $invoice->delivered_amount_after_round,

                'total_purchase' => $invoice->total_purchase,
            ],

            'delivered_products' => $deliveredProducts,

            'short_products' => $shortProducts,

            'return_products' => $returnProducts,

            'product_counts' => [
                'delivered' => $deliveredProducts->count(),
                'short' => $shortProducts->count(),
                'returned' => $returnProducts->count(),
            ],
        ]);
    }

    public function shopLeaderboard(Request $request)
    {
        $request->validate([
            'period' => 'required|in:week,month',
            'shop_id' => 'required|integer',
        ]);

        $period = $request->period;
        $shopId = $request->shop_id;

        $now = Carbon::now();

        if ($period === 'week') {
            $start = $now->copy()->startOfWeek(Carbon::MONDAY);
            $end = $start->copy()->addWeek();
        } else {
            $start = $now->copy()->startOfMonth();
            $end = $start->copy()->addMonth();
        }

        // Aggregate invoice sales per shop
        $sales = DB::table('invoices')
            ->where('date', '>=', $start->toDateString())
            ->where('date', '<', $end->toDateString())
            ->select('shop_id')
            ->selectRaw('SUM(total_amount) as total_sales')
            ->selectRaw('COUNT(*) as invoice_count')
            ->groupBy('shop_id');

        // Join customers using customers.user_id = invoices.shop_id
        $shops = DB::query()
            ->fromSub($sales, 's')
            ->leftJoin('customers as c', 'c.user_id', '=', 's.shop_id')
            ->select(
                's.shop_id',
                's.total_sales',
                's.invoice_count',
                'c.shop_name',
                'c.first_name',
                'c.last_name',
                'c.image'
            )
            ->orderByDesc('s.total_sales')
            ->orderBy('s.shop_id')
            ->get();

        // Assign position before taking the top 10
        $ranking = $shops->map(function ($shop, $index) {
            return [
                'position' => $index + 1,
                'shop_id' => $shop->shop_id,
                'shop_name' => $shop->shop_name,
                'owner_name' => trim(
                    ($shop->first_name ?? '') . ' ' .
                    ($shop->last_name ?? '')
                ),
                'image' => $shop->image,
                'total_sales' => (float) $shop->total_sales,
                'invoice_count' => (int) $shop->invoice_count,
            ];
        });

        $currentShop = $ranking->firstWhere('shop_id', $shopId);

        // Show shop information even when it has no sales
        if (!$currentShop) {
            $customer = DB::table('customers')
                ->where('user_id', $shopId)
                ->first();

            if ($customer) {
                $currentShop = [
                    'position' => null,
                    'shop_id' => $customer->user_id,
                    'shop_name' => $customer->shop_name,
                    'owner_name' => trim(
                        $customer->first_name . ' ' . $customer->last_name
                    ),
                    'image' => $customer->image,
                    'total_sales' => 0,
                    'invoice_count' => 0,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'period' => $period,

            'date_range' => [
                'from' => $start->toDateString(),
                'to' => $end->copy()->subDay()->toDateString(),
            ],

            'total_ranked_shops' => $ranking->count(),

            'top_10' => $ranking->take(10)->values(),

            'current_shop' => $currentShop,
        ]);
    }
}
