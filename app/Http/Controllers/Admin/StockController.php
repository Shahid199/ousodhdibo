<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RealStock;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class StockController extends Controller
{
    public function __construct()
    {
        $this->middleware('permissions:stock_access')->only('index','real_stock');
    }
    public function index(Request $request)
    {
        $totalStockValue = DB::table('stock')->select(DB::raw('SUM(quantity*unite_price) as totSum'))->first()->totSum;
        if ($request->ajax()) {
            $query = Stock::with(['product',
                'last_purchase_price', 'product.product_forms', 'product.manufacturing_company', 'product.product_generics', 'product.media'
            ])->select(sprintf('%s.*', (new Stock())->table));

            if ($request->manufacturing_company_id) {
                $query->whereHas('product', function (Builder $query) use ($request) {
                    $query->whereIn('manufacturing_company_id', $request->manufacturing_company_id);
                });
            }

            if ($request->product_generics_id) {
                $query->whereHas('product', function (Builder $query) use ($request) {
                    $query->whereIn('product_generics_id', $request->product_generics_id);
                });
            }
            //            if($request->product_id){
            //                $query->where('product_id', $request->product_id);
            //            }

            //            if($request->product_name){
            //                $query->whereHas('product', function (Builder $query) use($request) {
            //                    $query->where('commercial_name','like', '%'.$request->product_name.'%');
            //                });
            //            }
            //            if($request->quantity != 'All'){
            //                if($request->quantity == "-1"){
            //                    $query->where('quantity','<=',$request->quantity);
            //                }else if($request->quantity == "1"){
            //                    $query->where('quantity','>=',$request->quantity);
            //                }else if($request->quantity == "0"){
            //                    $query->where('quantity','=',$request->quantity);
            //                }
            //            }

            $table = DataTables::of($query->latest());


            $table->filterColumn('product_id', function ($query, $keyword) {
                $query->where('product_id', 'like', '%' . $keyword . '%');
            });

            $table->filterColumn('product_name', function ($query, $keyword) {
                $query->whereHas('product', function (Builder $query) use ($keyword) {
                    $query->where('commercial_name', 'like', '%' . $keyword . '%');
                });
            });

            $table->filterColumn('quantity', function ($query, $keyword) {
                if ($keyword == "-1") {
                    $query->where('quantity', '<=', $keyword);
                } else if ($keyword == "1") {
                    $query->where('quantity', '>=', $keyword);
                } else if ($keyword == "0") {
                    $query->where('quantity', '=', $keyword);
                }
            });


            $table->addColumn('product_name', function ($row) {
                $html = "";
                if ($row->product) {
                    $html  = $row->product->product_forms->name . ' ' . $row->product->commercial_name . ' (' . $row->product->box_size . ' ' . $row->product->unit_type . ')';
                    if ($row->product->manufacturing_company) {
                        $html  = $html . '<br>' . $row->product->manufacturing_company->name;
                    }
                    if ($row->product->product_generics) {
                        $html  = $html . '<br>' . $row->product->product_generics->name;
                    }
                }
                return $html;
            });

            $table->addColumn('latest_purchase_price', function ($row) {
                return $row->last_purchase_price ? $row->last_purchase_price->purchase_price : 0;
            });

            $table->addColumn('unite_type', function ($row) {
                return $row->product ? $row->product->unit_type : '';
            });

            $table->rawColumns(['product_name']);

            return $table->make(true);
        }

        return view('admin.stock.index', ['totalStockValue' => $totalStockValue]);
    }

    public function backup(Request $request)
    {
        $table = $request->db_table;
        if (is_null($table)) {
            return redirect()->back()->withErrors("no table provided");
        }
        $filename = $table . '_' . date('Y-m-d') . '.sql';
        if (!file_exists(storage_path('backups/database/'))) {
            mkdir(storage_path('backups/database/'), 0755, true);
        }
        $tableData = DB::select(DB::raw('SELECT * FROM ' . $table));
        $newLine = "\n";

        $cnt = 0;
        $content = (!isset($content) ?  '' : $content) . $newLine;

        foreach ($tableData as $row) {
            $subContent = "";
            $firstQueryPart = "";
            if ($cnt == 0 || $cnt % 100 == 0) {
                $firstQueryPart .= "INSERT INTO {$table} VALUES ";
                if (count($tableData) > 1) {
                    $firstQueryPart .= $newLine;
                }
            }

            $valuesQuery = "(";
            foreach ($row as $key => $value) {
                $valuesQuery .= htmlentities("'$value'") . ", ";
            }

            $subContent = $firstQueryPart . rtrim($valuesQuery, ", ") . ")";

            if ((($cnt + 1) % 100 == 0 && $cnt != 0) || $cnt + 1 == count($tableData)) {
                $subContent .= ";" . $newLine;
            } else {
                $subContent .= ",";
            }

            $content .= $subContent;
            $cnt++;
        }

        $content .= $newLine;

        $content = trim($content);


        $dbBackupFile = storage_path('backups/database/');


        $dbBackupFile .= $filename;

        $handle = fopen($dbBackupFile, "w+");
        fwrite($handle, $content);
        fclose($handle);

        // exec("mysqldump --no-tablespaces --no-create-info --no-create-db --no-tablespaces -u".env('DB_USERNAME')." -p".env('DB_PASSWORD')." ".env('DB_DATABASE')." stock > ".public_path('backups/'.$filename));
        $header = [
            'Content-Description' => 'File Transfer',
            'Content-Disposition' => 'attachment',
            'Content-Type' => 'application/sql'
        ];
        return response()->download(storage_path('backups/database/' . $filename), $filename, $header);
    }


    public function download()
    {
        $filename = 'stock_list' . '_' . date('Ymd') . '.csv';
        $i = 0;
        $query = DB::table('stock as s')
            ->selectRaw("s.*,
                 MAX(pp.id) as pp_id,pp.product_id,
                p.*, mc.name as mc_name, pf.name as pf_name, pg.name as pg_name")
            ->join('purchase_product as pp', 's.product_id', '=', 'pp.product_id')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
            ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
            ->join('product_generics as pg', 'p.product_generics_id', '=', 'pg.id')
            // ->where('pp.product_id', 12074)
            ->groupBy('pp.product_id')
            ->orderBy('pp.product_id','DESC');
            
        $callback = function () use (&$query, &$i) {
            $columns = [
                "SL.",
                "ID",
                "Product Full name",
                "Purchase Date",
                "Previous Purchase Price (৳)",
                "Quantity",
                "Unit Price (৳)",
                "Stock Value"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($data) use ($file, &$i) {
                foreach ($data as $product) {
                    $pp_data = DB::table('purchase_product')->where('id',$product->pp_id)->first();
                    $columns = [
                        ++$i,
                        $product->id,
                        "{$product->pf_name} {$product->commercial_name} ({$product->box_size} {$product->unit_type}) \n{$product->mc_name} \n{$product->pg_name}",
                        $product->purchase_date,
                        $pp_data->purchase_price,
                        $product->quantity,
                        $product->unite_price,
                        number_format($product->quantity * $product->unite_price, 2)
                    ];
                    fputcsv($file, $columns);
                }
            });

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
    }


    public function real_stock(Request $request){

        // $totalStockValue = DB::table('real_stocks')->select(DB::raw('SUM(quantity*unite_price) as totSum'))->first()->totSum;
        $totalStockValue = DB::table('real_stocks')
                            ->where('quantity', '>', 0)
                            ->selectRaw('SUM(quantity * unite_price) as totSum')
                            ->first()
                            ->totSum;
        if ($request->ajax()) {
            $query = RealStock::with(['product',
                'last_purchase_price', 'product.product_forms', 'product.manufacturing_company', 'product.product_generics', 'product.media'
            ])->orderBy('quantity', 'desc')->select(sprintf('%s.*', (new RealStock())->table));

            if ($request->manufacturing_company_id) {
                $query->whereHas('product', function (Builder $query) use ($request) {
                    $query->whereIn('manufacturing_company_id', $request->manufacturing_company_id);
                });
            }

            if ($request->product_generics_id) {
                $query->whereHas('product', function (Builder $query) use ($request) {
                    $query->whereIn('product_generics_id', $request->product_generics_id);
                });
            }
            //            if($request->product_id){
            //                $query->where('product_id', $request->product_id);
            //            }

            //            if($request->product_name){
            //                $query->whereHas('product', function (Builder $query) use($request) {
            //                    $query->where('commercial_name','like', '%'.$request->product_name.'%');
            //                });
            //            }
            //            if($request->quantity != 'All'){
            //                if($request->quantity == "-1"){
            //                    $query->where('quantity','<=',$request->quantity);
            //                }else if($request->quantity == "1"){
            //                    $query->where('quantity','>=',$request->quantity);
            //                }else if($request->quantity == "0"){
            //                    $query->where('quantity','=',$request->quantity);
            //                }
            //            }

            $table = DataTables::of($query->latest());


            $table->filterColumn('product_id', function ($query, $keyword) {
                $query->where('product_id', 'like', '%' . $keyword . '%');
            });


            $table->filterColumn('product_name', function ($query, $keyword) {
                $query->whereHas('product', function (Builder $query) use ($keyword) {
                    $query->where('commercial_name', 'like', '%' . $keyword . '%');
                });
            });

            $table->filterColumn('quantity', function ($query, $keyword) {
                if ($keyword == "-1") {
                    $query->where('quantity', '<=', $keyword);
                } else if ($keyword == "1") {
                    $query->where('quantity', '>=', $keyword);
                } else if ($keyword == "0") {
                    $query->where('quantity', '=', $keyword);
                }
            });


            $table->addColumn('product_name', function ($row) {
                $html = "";
                if ($row->product) {
                    $html  = $row->product->product_forms->name . ' ' . $row->product->commercial_name . ' (' . $row->product->box_size . ' ' . $row->product->unit_type . ')';
                    if ($row->product->manufacturing_company) {
                        $html  = $html . '<br>' . $row->product->manufacturing_company->name;
                    }
                    if ($row->product->product_generics) {
                        $html  = $html . '<br>' . $row->product->product_generics->name;
                    }
                }
                return $html;
            });

            $table->addColumn('latest_purchase_price', function ($row) {
                return $row->last_purchase_price ? $row->last_purchase_price->purchase_price : 0;
            });

            $table->addColumn('unite_type', function ($row) {
                return $row->product ? $row->product->unit_type : '';
            });
            $table->addColumn('sale_price', function ($row) {
                return $row->product ? $row->product->sale_price : '';
            });
            $table->addColumn('status', function ($row) {
                return $row->product->status ? $row->product->status : '';
            });
            // $table->filterColumn('status', function ($query, $keyword) {
            //     $query->where('status',  $keyword );
            // });
            $table->filterColumn('status', function ($query, $keyword) {
                if($keyword != "All")
                    $query->whereHas('product', function (Builder $query) use ($keyword) {
                        $query->where('status',$keyword);
                    });
                else 
                    $query->whereHas('product', function (Builder $query) use ($keyword) {
                        $query->where('status','like','%'."ctive");
                    });
            });
            
            $table->filterColumn('sale_price', function ($query, $keyword) {
                $query->whereHas('product', function (Builder $query) use ($keyword) {
                    $query->where('sale_price', 'like',  $keyword . '%');
                });
            });

            $table->rawColumns(['product_name','sale_price','status']);

            return $table->make(true);
        }
        return view('admin.stock.real_stock',compact('totalStockValue'));
    }

    public function real_stock_download_prev()
    {
        $filename = 'real_stock' . '_' . date('Ymd') . '.csv';
        $i = 0;
        $query = DB::table('real_stocks as s')
            ->selectRaw("s.*,
                 MAX(pp.id) as pp_id,pp.product_id,
                p.*, mc.name as mc_name, pf.name as pf_name, pg.name as pg_name")
            ->join('purchase_product as pp', 's.product_id', '=', 'pp.product_id')
            ->join('products as p', 'p.id', '=', 's.product_id')
            ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
            ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
            ->join('product_generics as pg', 'p.product_generics_id', '=', 'pg.id')
            // ->where('pp.product_id', 12074)
            ->groupBy('pp.product_id')
            ->orderBy('pp.product_id','DESC');
            
        $callback = function () use (&$query, &$i) {
            $columns = [
                "SL.",
                "ID",
                "Product Full name",
                "Purchase Date",
                "Previous Purchase Price (৳)",
                "Quantity",
                "Unit Price (৳)",
                "Stock Value"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($data) use ($file, &$i) {
                foreach ($data as $product) {
                    $pp_data = DB::table('purchase_product')->where('id',$product->pp_id)->first();
                    $columns = [
                        ++$i,
                        $product->id,
                        "{$product->pf_name} {$product->commercial_name} ({$product->box_size} {$product->unit_type}) \n{$product->mc_name} \n{$product->pg_name}",
                        $product->purchase_date,
                        $pp_data->purchase_price,
                        $product->quantity,
                        $product->unite_price,
                        number_format($product->quantity * $product->unite_price, 2)
                    ];
                    fputcsv($file, $columns);
                }
            });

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
    }
    
        public function real_stock_download()
    {
        $filename = 'real_stock' . '_' . date('Ymd') . '.csv';
        $i = 0;
        // $query = DB::table('stock as s')
        //     ->selectRaw("s.*,
        //         p.*, mc.name as mc_name, pf.name as pf_name, pg.name as pg_name")
        //     // ->join('purchase_product as pp', 's.product_id', '=', 'pp.product_id')
        //     ->join('products as p', 'p.id', '=', 's.product_id')
        //     ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
        //     ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
        //     ->join('product_generics as pg', 'p.product_generics_id', '=', 'pg.id')
        //     // ->where('pp.product_id', 12074)
        //     // ->groupBy('pp.product_id')
        //     // ->orderBy('pp.product_id','DESC');
        //     ->where('p.id','=','s.product_id')
        //     ->orderBy('s.product_id','DESC');
        $query = DB::table('real_stocks as s')
                    ->select(
                        's.*',
                        'p.id as product_id', 
                        'p.commercial_name', 
                        'mc.name as mc_name', 
                        'pf.name as pf_name', 
                        'pg.name as pg_name',
                        'p.box_size',
                        'p.unit_type',
                        'p.status as prod_status',
                        'p.sale_price as prod_sale'
                    )
                    ->join('products as p', 'p.id', '=', 's.product_id')
                    ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
                    ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
                    ->join('product_generics as pg', 'p.product_generics_id', '=', 'pg.id')
                    ->orderBy('s.product_id', 'DESC');
       
            
        $callback = function () use (&$query, &$i) {
            $columns = [
                "SL.",
                "ID",
                "Product Full name",
                "Purchase Date",
                "Previous Purchase Price (৳)",
                "Quantity",
                "Unit Price (৳)",
                "Stock Value",
                "Sale Price",
                "status"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($data) use ($file, &$i) {
                foreach ($data as $product) {
                    $pp_data = DB::table('purchase_product')->where('id',$product->product_id)->first();
                    $columns = [
                        ++$i,
                        $product->product_id,
                        "{$product->pf_name} {$product->commercial_name} ({$product->box_size} {$product->unit_type}) \n{$product->mc_name} \n{$product->pg_name}",
                        $product->purchase_date,
                        $pp_data->purchase_price ?? 0.00,
                        $product->quantity,
                        $product->unite_price,
                        number_format($product->quantity * $product->unite_price, 2),
                        $product->prod_sale,
                        $product->prod_status
                    ];
                    fputcsv($file, $columns);
                }
            });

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
    }
}
