<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyRequisitionRequest;
use App\Http\Requests\StoreRequisitionRequest;
use App\Http\Requests\UpdateRequisitionRequest;
use App\Models\ManufacturingCompany;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\Requisition;
use App\Models\SaveRequisition;
use App\Models\User;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class RequisitionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permissions:requisition_access')->except(['generateRequisition']);
        $this->middleware('permissions:requisition_edit')->only(['generateRequisition']);
    }
    public function index(Request $request)
    {
        //abort_if(Gate::denies('requisition_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = Requisition::query()->latest()->select(sprintf('%s.*', (new Requisition())->table));
            $table = Datatables::of($query);

            $table->editColumn('id', function ($row) {
                return $row->id ? $row->id : '';
            });
            $table->editColumn('selling_price', function ($row) {
                return $row->selling_price ? $row->selling_price : '';
            });
            $table->addColumn('action', function ($row) {
                // $exportBtn = '<form method="POST" action="' . route("admin.requisition.exportCsv") . '">' . csrf_field() . '<input type="hidden" name="requisition_id" value="' . $row->id . '"/><button type="submit" class="btn btn-sm btn-dark btn-flat" data-id=' . $row->id . '>Export</button></form>';
                // $exportBtnNew = '<form method="POST" action="' . route("admin.requisition.exportCsvNew") . '">' . csrf_field() . '<input type="hidden" name="requisition_id" value="' . $row->id . '"/><button type="submit" class="btn btn-sm btn-warning btn-flat" data-id=' . $row->id . '>Export New</button></form>';
                // return  '<div class="btn-group btn-group-sm"><a class="btn btn-sm btn-primary" href="' . route('admin.requisition.show', $row->id) . '">View</a>' . $exportBtn . '</div><div class="btn-group btn-group-sm"><a class="btn btn-sm btn-success" href="' . route('admin.requisition.print', $row->id) . '">Print</a><a class="btn btn-sm btn-danger" href="' . route('admin.requisition.print0', $row->id) . '">Print 0</a></div>
                // <div class="btn-group btn-group-sm">' . $exportBtnNew . '<a class="btn btn-sm btn-success" href="' . route('admin.requisition.print_new', $row->id) . '">Print New</a><a class="btn btn-sm btn-success" href="' . route('admin.requisition.printnew0', $row->id) . '">Print New 0</a></div>
                // ';
                
            $exportBtn = '<form method="POST" action="' . route("admin.requisition.exportCsv") . '" style="display:inline;">' 
                . csrf_field() . 
                '<input type="hidden" name="requisition_id" value="' . $row->id . '"/>
                <button type="submit" class="btn btn-sm btn-dark btn-flat" data-id="' . $row->id . '">Export</button></form>';
            
            $exportBtnNew = '<form method="POST" action="' . route("admin.requisition.exportCsvNew") . '" style="display:inline;">' 
                . csrf_field() . 
                '<input type="hidden" name="requisition_id" value="' . $row->id . '"/>
                <button type="submit" class="btn btn-sm btn-warning btn-flat" data-id="' . $row->id . '">Export New</button></form>';
            
            $purchaseExecutiveBtn = '<a class="btn btn-sm btn-info" href="' . route('admin.requisition.purchase_executive', $row->id) . '">Purchase Executive</a>';
            
            return '
            <div class="btn-group btn-group-sm">
                <a class="btn btn-sm btn-primary" href="' . route('admin.requisition.show', $row->id) . '">View</a>
                ' . $exportBtn . '
            </div>
            <div class="btn-group btn-group-sm">
                <a class="btn btn-sm btn-success" href="' . route('admin.requisition.print', $row->id) . '">Print</a>
                <a class="btn btn-sm btn-danger" href="' . route('admin.requisition.print0', $row->id) . '">Print 0</a>
            </div>
            <div class="btn-group btn-group-sm">
                ' . $exportBtnNew . '
                <a class="btn btn-sm btn-success" href="' . route('admin.requisition.print_new', $row->id) . '">Print New</a>
                <a class="btn btn-sm btn-success" href="' . route('admin.requisition.printnew0', $row->id) . '">Print New 0</a>
            </div>
            <div class="btn-group btn-group-sm">
                ' . $purchaseExecutiveBtn . '
            </div>';
            });
            return $table->make(true);
        }

        return view('admin.requisition.index');
    }

    public function show($id)
    {
        // dd($id);
        // $saveReq = SaveRequisition::where('requisitions_id', $id)->get()->groupBy('company_name')
        //             ->sortKeys()
        //             ->map(function ($group) {
        //                 return $group->sortBy('product_name'); // sort each group
        //                 }
        //             );
        $saveReq = SaveRequisition::where('requisitions_id', $id)
                            ->get()
                            ->groupBy('company_name')            // 1st level: company
                            ->map(function($companyGroup) {
                                return $companyGroup
                                    ->sortBy('product_name')
                                    ->values();        // re‑index the inner collection
                                }
                            );
        // dd($saveReq["ACI Limited"]);
        if (count($saveReq) > 0) {
            return view('admin.requisition.saved', compact('saveReq', 'id'));
        } else {
            $requisition = Requisition::where('id', $id)->first();
            if (!$requisition) {
                return back();
            }
            $orderProducts = OrderProduct::with('product')->groupBy('product_id')
                ->selectRaw('*, sum(quantity) as quantity')
                ->whereIn('order_id', json_decode($requisition->order_ids))
                ->get();

            $orders = $orderProducts->map(function ($product) {
                $product['commercial_name'] =  $product->product->commercial_name;
                $temp = $product;

                $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
                

                $temp['stock'] =  $product->product->stock;
                return $temp;
            });

            $test = collect($orders)->groupBy('manufacturing_company');
            return view('admin.requisition.show', compact('test', 'id'));
        }
    }

    public function generateRequisition(Request $request)
    {

        $preOrder = SiteSetting::select(['id', 'activation_time', 'deactivation_time', 'setting_value', 'is_active', 'value1', 'value2'])->find(SiteSetting::PREORDER);

        $preOrderOn = false;

        if (!is_null($preOrder)) {
            $preOrderOn = isPreOrderOn($preOrder);
        }

        try {

            $from = $request->from . ' 07:01:00';
            $to = $request->to . " 07:00:59";
            if ($preOrderOn  && !$preOrder->value2) {
                $orders = Order::select('id')->whereNotNUll('order_placed_at')->whereBetween('order_placed_at', [$from, $to])->where('status', 'Accepted')->pluck('id');
            } else {
                $orders = Order::select('id')->whereBetween('created_at', [$from, $to])->where('status', 'Accepted')->pluck('id');
            }

            /**
             * disable it after 5-mar-2024 and enable above code
             */
            // $form = date('Y-m-d') . ' 07:01:00';
            // if (date('D') == 'Sat') {
            //     $to = date('Y-m-d', strtotime('-2 day', strtotime(date('Y-m-d')))) . ' 07:00:59';
            // } else {
            //     $to = date('Y-m-d', strtotime('-1 day', strtotime(date('Y-m-d')))) . ' 07:00:59';
            // }
            // $orders = Order::select('id')->whereBetween('created_at', [$to, $form])->where('status', 'Accepted')->pluck('id');
            $requisition = new Requisition();
            $requisition->date = date('Y-m-d');
            $requisition->order_ids = json_encode($orders);
            $requisition->save();

            $saved = $this->saveDatabase($requisition->id);
            if ($requisition) {
                return redirect()->back()->with("success", "Requisition Generated Successfully");
            }
            return redirect()->back()->withErrors("No Requisition generated");
        } catch (\Throwable $th) {
            \Log::debug($th);
            return redirect()->back()->withErrors($th->getMessage());
        }

        // if ($requisition) {
        //     return response([
        //         'status' => "success",
        //         'message' => "Requisition Has Been created"
        //     ], 200);
        // } else {
        //     return response([
        //         'status' => "failed",
        //         'message' => "Something goes wrong"
        //     ], 200);
        // }
    }

    /**
     * Export to csv of specific requisition id
     * @param Request $request Form Data
     * @return File $csv
     */
    public function exportCsv(Request $request)
    {
        $requisition = Requisition::find($request->requisition_id);
        if (is_null($requisition)) {
            return redirect()->back()->withErrors("No requisition found");
        }
        try {
            $orderProducts = OrderProduct::groupBy('product_id')
                ->selectRaw('*, sum(quantity) as quantity')
                ->whereIn('order_id', json_decode($requisition->order_ids))
                ->get();
            $orders = $orderProducts->map(function ($product) {
                $temp = $product;
                $temp['commercial_name'] =  $product->product->commercial_name;
                $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
                $temp['stock'] =  $product->product->stock;
                return $temp;
            });
            $test = collect($orders)->groupBy('manufacturing_company');
            // dd($test->first()->toArray());
            unset($orders);
            $filename = 'Requisition_' . $request->requisition_id . '_' . date('Y-m-d') . '.csv';
            $columns = [
                "SL",
                "Product ID",
                "Product Name",
                "Company Name",
                "Ordered Quantity",
                "Stock Quantity",
                "Requisition",
                "Previous Purchase Price",
                "Selling Price",
                "New Purchase Unit",
                "New Purchase Price",
            ];
            $file = fopen($filename, 'w');
            fputcsv($file, $columns);
            $i = 0;
            foreach ($test as $items) {
                foreach ($items as $item) {
                    if ($item->stock->quantity < $item->quantity) {
                        $columns = [
                            ++$i,
                            $item->product->id,
                            $item->product->product_forms->name . ' ' . $item->product->commercial_name . ' (' . $item->product->box_size . ' ' . $item->product->unit_type . ')',
                            $item->product->manufacturing_company->name,
                            $item->quantity,
                            $item->stock->quantity,
                            $item->stock->quantity > $item->quantity ? 0 : $item->quantity - $item->stock->quantity,
                            $item->stock->last_purchase_price ? $item->stock->last_purchase_price->purchase_price : '0',
                            $item->product->sale_price,
                            "",
                            "",
                        ];
                        fputcsv($file, $columns);
                    }
                }
            }
            fclose($file);
            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );
            return response()->download(public_path($filename), $filename, $headers)->deleteFileAfterSend(true);
        } catch (\Throwable $th) {
            Log::error("requisition_export:" . $th);
        }
        return redirect()->back();
    }
    /**
     * Export to csv of specific requisition id
     * @param Request $request Form Data
     * @return File $csv
     */
    public function exportCsvNew(Request $request)
    {
        $requisition = Requisition::find($request->requisition_id);
        if (is_null($requisition)) {
            return redirect()->back()->withErrors("No requisition found");
        }
        try {
            $orderProducts = OrderProduct::groupBy('product_id')
                ->selectRaw('*, sum(quantity) as quantity')
                ->whereIn('order_id', json_decode($requisition->order_ids))
                ->get();
            $orderProducts->load('product_real_stock');
            $orders = $orderProducts->map(function ($product) {
                $temp = $product;
                $temp['commercial_name'] =  $product->product->commercial_name;
                $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
                $temp['stock'] =  $product->product_real_stock;
                return $temp;
            });
            $test = collect($orders)->groupBy('manufacturing_company');
            // dd($test->first()->toArray());
            unset($orders);
            $filename = 'RequisitionNew_' . $request->requisition_id . '_' . date('Y-m-d') . '.csv';

            $i = 0;
            $callback = function () use (&$test, &$i) {
                $columns = [
                    "SL",
                    "Product ID",
                    "Product Name",
                    "Company Name",
                    "Ordered Quantity",
                    "Real Stock Quantity",
                    "Requisition",
                    "Previous Purchase Price",
                    "Selling Price",
                    "New Purchase Unit",
                    "New Purchase Price",
                ];
                $file = fopen('php://output', 'w');
                fputcsv($file, $columns);
                foreach ($test as $items) {
                    foreach ($items as $item) {
                        if (!is_null($item->stock) &&  $item->stock->quantity < $item->quantity) {
                            $columns = [
                                ++$i,
                                $item->product->id,
                                $item->product->product_forms->name . ' ' . $item->product->commercial_name . ' (' . $item->product->box_size . ' ' . $item->product->unit_type . ')',
                                $item->product->manufacturing_company->name,
                                $item->quantity,
                                $item->stock->quantity,
                                $item->stock->quantity > $item->quantity ? 0 : $item->quantity - $item->stock->quantity,
                                $item->stock->last_purchase_price ? $item->stock->last_purchase_price->purchase_price : '0',
                                $item->product->sale_price,
                                "",
                                "",
                            ];
                            fputcsv($file, $columns);
                        }
                    }
                }
                fclose($file);
            };
            $headers = array(
                "Content-type"        => "text/csv",
                "Content-Disposition" => "attachment; filename=$filename",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            );
            // return response()->download(public_path($filename), $filename, $headers)->deleteFileAfterSend(true);
            return response()->streamDownload($callback, $filename, $headers);
        } catch (\Throwable $th) {
            //echo($item);
            Log::error("requisition_export:" . $th);
        }
        //return redirect()->back();
    }

    public function print($id)
    {
         dd("dsds");
        $requisition = Requisition::where('id', $id)->first();
        if (!$requisition) {
            return back();
        }
        $orderProducts = OrderProduct::with(['product', 'product.manufacturing_company', 'product.stock', 'product.product_forms'])
            ->groupBy('product_id')
            ->selectRaw('*, sum(quantity) as quantity')
            ->whereIn('order_id', json_decode($requisition->order_ids))
            ->get();
       
        $orders = $orderProducts->map(function ($product) {
            $temp = $product;
            $temp['commercial_name'] =  $product->product->commercial_name;
            $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
            $temp['stock'] =  $product->product->stock;
            return $temp;
        });

        $test = collect($orders)->groupBy('manufacturing_company');
        
        return view('admin.requisition.print', compact('test'));
    }
    public function printNew($id)
    {
        // dd($id);
        $requisition = Requisition::where('id', $id)->first();
        if (!$requisition) {
            return back();
        }
        // $orderProducts = OrderProduct::with(['product', 'product.manufacturing_company', 'product_real_stock', 'product.product_forms'])
        //     ->groupBy('product_id')
        //     ->selectRaw('*, sum(quantity) as quantity')
        //     ->whereIn('order_id', json_decode($requisition->order_ids))
        //     ->get();

        // $orders = $orderProducts->map(function ($product) {
        //     $temp = $product;
        //     $temp['commercial_name'] =  $product->product->commercial_name;
        //     $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
        //     $temp['stock'] =  $product->product_real_stock;
        //     return $temp;
        // });
        $orderProducts = DB::table('save_requisitions')
                ->selectRaw('ROW_NUMBER() OVER (PARTITION BY company_name ORDER BY product_name) AS serial_number,
                            CONCAT(product_forms, " ",product_name) AS commercial_name,
                            company_name as manufacturing_company,
                            order_stock,stock_quantity as stock,requisition,purchase_price,sale_price')
                ->where('requisitions_id', $id)
                ->where('requisition','>',0)
                ->get();
        
        $test = collect($orderProducts)->groupBy('manufacturing_company');
        //echo($test);
        //  dd($test);

        return view('admin.requisition.print', compact('test'));
    }
    public function print00($id)
    {
        $requisitions = SaveRequisition::where('requisitions_id', $id)->where('requisition', '=', 0)->get();
        if (!$requisitions) {
            return back();
        }
        // $orderProducts = OrderProduct::with(['product', 'product.manufacturing_company', 'product.stock'])
        //     ->groupBy('product_id')
        //     ->selectRaw('*, sum(quantity) as quantity')
        //     ->whereIn('order_id', json_decode($requisition->order_ids))
        //     ->get();
        // $orders = $orderProducts->map(function ($product) {
        //     $temp = $product;
        //     $temp['commercial_name'] =  $product->product->commercial_name;
        //     $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
        //     $temp['stock'] =  $product->product->stock;
        //     return $temp;
        // });

        // $test = collect($orders)->groupBy('manufacturing_company');
        // dd($requisitions[0]);
        return view('admin.requisition.print0', compact('requisitions'));
    }
    public function print0($id)
    {
        $requisition = Requisition::where('id', $id)->first();
        if (!$requisition) {
            return back();
        }
        $orderProducts = OrderProduct::with(['product', 'product.manufacturing_company', 'product.stock'])
            ->groupBy('product_id')
            ->selectRaw('*, sum(quantity) as quantity')
            ->whereIn('order_id', json_decode($requisition->order_ids))
            ->get();
            //echo($orderProducts);
        $orders = $orderProducts->map(function ($product) {
            $temp = $product;
            $temp['commercial_name'] =  $product->product->commercial_name;
            $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
            $temp['stock'] =  $product->product->stock;
            return $temp;
        });

        $test = collect($orders)->groupBy('manufacturing_company');

        return view('admin.requisition.print0', compact('test'));
    }
    public function printnew0($id)
    {
        $requisition = Requisition::where('id', $id)->first();
        if (!$requisition) {
            return back();
        }
        // $orderProducts = OrderProduct::with(['product', 'product.manufacturing_company', 'product_real_stock'])
        //     ->groupBy('product_id')
        //     ->selectRaw('*, sum(quantity) as quantity')
        //     ->whereIn('order_id', json_decode($requisition->order_ids))
        //     ->get();
        //     //echo($orderProducts);
        // $orders = $orderProducts->map(function ($product) {
        //     $temp = $product;
        //     $temp['commercial_name'] =  $product->product->commercial_name;
        //     $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
        //     $temp['stock'] =  $product->product->real_stock;
        //     return $temp;
        // });

        // $test = collect($orders)->groupBy('manufacturing_company');
        
        $orderProducts = DB::table('save_requisitions')
        ->selectRaw('ROW_NUMBER() OVER (PARTITION BY company_name ORDER BY product_name) AS serial_number,
                    CONCAT(product_forms, " ",product_name) AS commercial_name,
                    company_name as manufacturing_company,
                    order_stock,stock_quantity as stock,requisition,purchase_price,sale_price')
        ->where('requisitions_id', $id)
        ->where('requisition','=',0)
        ->get();
        
        $test = collect($orderProducts)->groupBy('manufacturing_company');

        return view('admin.requisition.printnew0', compact('test'));
    }
    public function saveDatabase($id)
    {

        $requisition = Requisition::where('id', $id)->first();
        if (!$requisition) {
            return back();
        }
        $orderProducts = OrderProduct::with('product')->groupBy('product_id')
            ->selectRaw('*, sum(quantity) as quantity')
            ->whereIn('order_id', json_decode($requisition->order_ids))
            ->get();

        $orders = $orderProducts->map(function ($product) {
            $product['product_id'] = $product->product->id;
            $product['commercial_name'] =  $product->product->commercial_name;
            $product['product_forms'] =  $product->product->product_forms->name;
            $temp = $product;
            $temp['manufacturing_company_id'] =  $product->product->manufacturing_company->id;
            $temp['manufacturing_company'] =  $product->product->manufacturing_company->name;
            //$temp['stock'] =  $product->product->stock;
            $temp['purchase_executive_id'] = $product->product->manufacturing_company->purchase_executive_id ?? 0;
            $temp['stock'] =  $product->product->real_stock;
            return $temp;
        });

        $test = collect($orders)->groupBy('manufacturing_company');

        foreach ($test as $key => $items) {

            $items = collect($items)->sortBy('commercial_name');

            $quantity = 0;
            $stock = 0;
            $req = 0;
            $pvp = 0;
            $sale = 0;

            foreach ($items as $item) {

                $saved = new SaveRequisition();
                $saved->requisitions_id = $id;
                $saved->company_name = $key;
                $saved->purchase_executive_id = $item->purchase_executive_id ?? 0;
                $saved->product_id = $item->product->id;
                $saved->product_name = $item->commercial_name;
                $saved->product_forms = $item->product_forms;
                $saved->order_stock = $item->quantity;
                $saved->stock_quantity = $item->stock->quantity;
                $saved->requisition = $item->stock->quantity > $item->quantity ? 0 : $item->quantity - $item->stock->quantity;
                $saved->purchase_price = $item->stock->last_purchase_price ? $item->stock->last_purchase_price->purchase_price : 0;
                $saved->sale_price = $item->product->sale_price;
                $saved->new_purchase_price = '';
                $saved->save();
            }
        }
        return response([
            'status' => "success",
            'message' => "Requisition Saved Successfully"
        ], 200);
    }
    
    public function purchaseExecutive($id){
        
        $data =  DB::table('save_requisitions')
                    ->select(
                        'users.id as user_id',
                        'users.name as executive_name'
                    )
                    ->join('users', 'save_requisitions.purchase_executive', '=', 'users.id')
                    ->where('save_requisitions.requisitions_id', $id)
                    ->groupBy('users.id', 'users.name') // Add both if using strict mode
                    ->get();
        // dd($data);
        return view('admin.requisition.purchase_executive',compact('data','id'));
    }
    
    public function printUser($user_id, $requisition_id)
    {
        $user = User::find($user_id);
        $name = $user ? $user->name : 'No Name';
        $data = SaveRequisition::where('purchase_executive', $user_id)
                    ->where('requisitions_id', $requisition_id)
                    ->where('requisition','>',0)
                    ->get();
        // Sum of requisition
        $totalRequisition = $data->sum('requisition');
        $oq = $data->sum('order_stock');
        
        // Sum of requisition * purchase_price
        $totalAmount = $data->sum(function($item) {
            return $item->requisition * $item->purchase_price;
        });
        
        $date = $data[0]->created_at->format('Y-m-d');
        return view('admin.requisition.print_exe', compact('data','name','totalRequisition','totalAmount','date','oq'));
    }
    
    public function print0User($user_id, $requisition_id)
    {
        $user = User::find($user_id);
        $name = $user ? $user->name : 'No Name';
        $data = SaveRequisition::where('purchase_executive', $user_id)
                    ->where('requisitions_id', $requisition_id)
                    ->where('requisition','=',0)
                    ->get();
        $date = $data[0]->created_at->format('Y-m-d');
        $oq = $data->sum('order_stock');
        // Sum of requisition
        $totalRequisition = $data->sum('requisition');
        
        // Sum of requisition * purchase_price
        $totalAmount = $data->sum(function($item) {
            return $item->order_stock * $item->purchase_price;
        });
    
        return view('admin.requisition.print0_exe', compact('data','name','totalRequisition','totalAmount','date','oq'));
    }
    
    public function printdown($user_id, $requisition_id)
    {
        $user = User::find($user_id);
        $name = $user ? $user->name : 'No Name';
        $data = SaveRequisition::where('purchase_executive', $user_id)
                    ->where('requisitions_id', $requisition_id)
                    ->where('requisition','>',0)
                    ->get();
        $date = $data[0]->created_at->format('Y-m-d');
        $oq = $data->sum('order_stock');
        $totalRequisition = $data->sum('requisition');
        $totalAmount = $data->sum(function($item) {
            return $item->requisition * $item->purchase_price;
        });
        
        $filename = $name . date('Y-m-d') . '.csv';
        $i = 0;
        $callback = function () use ($data, $oq, $totalRequisition, $totalAmount, $i) {
            $columns = [
                "SL.",
                "Product Id",
                "Product Name",
                "Company Name",
                "Order Quantity",
                "Stock Quantity",
                "Requisition",
                "Previous Purchase Price",
                "Total Amount",
                "Sale Price",
                "New Purchase Price",
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
                foreach ($data as $d) {
                    $columns = [
                        ++$i,
                        $d->product_id,
                        $d->product_forms." ".$d->product_name,
                        $d->company_name,
                        $d->order_stock,
                        $d->stock_quantity,
                        $d->requisition,
                        $d->purchase_price,
                        $d->requisition * $d->purchase_price,
                        $d->sale_price,
                        $d->new_purchase_price
                    ];
                    fputcsv($file, $columns);
                };

            fputcsv($file, [
                "", "","", "Totals",
                $oq,"",$totalRequisition,"",$totalAmount,"",""
            ]);
            fclose($file);
        };

        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        return response()->streamDownload($callback, $filename, $headers);
    
        // return view('admin.requisition.print0_exe', compact('data','name','totalRequisition','totalAmount','date','oq'));
    }
}
