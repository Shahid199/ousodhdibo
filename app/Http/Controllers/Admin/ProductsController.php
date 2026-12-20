<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyProductRequest;
use App\Models\ManufacturingCompany;
use App\Models\Product;
use App\Models\ProductForm;
use App\Models\ProductGeneric;
use App\Models\Stock;
use App\Models\RealStock;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class ProductsController extends Controller
{
    use MediaUploadingTrait;

    public function index(Request $request)
    {
        abort_if(Gate::denies('product_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = Product::with(['manufacturing_company', 'product_forms', 'product_generics'])->select(sprintf('%s.*', (new Product())->table));
            // $table = Datatables::of($query->latest());
            $table = Datatables::of($query->orderBy('id', 'ASC'));

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');


            $table->filterColumn('manufacturing_company.name', function ($query, $keyword) {
                $query->where('manufacturing_company_id', $keyword);
            });

            $table->filterColumn('product_generics.name', function ($query, $keyword) {
                $query->where('product_generics_id', $keyword);
            });

            $table->filterColumn('product_forms.name', function ($query, $keyword) {
                $query->where('product_forms_id', $keyword);
            });

            $table->filterColumn('status', function ($query, $keyword) {
                $query->where('status', $keyword);
            });

            $table->editColumn('actions', function ($row) {
                $viewGate = 'product_show';
                $editGate = 'product_edit';
                $deleteGate = '';
                $crudRoutePart = 'products';

                return view('partials.datatablesActions', compact(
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

            $table->addColumn('name', function ($row) {
                return $row->product_forms->name . ' ' . $row->commercial_name . ' (' . $row->box_size . ' ' . $row->unit_type . ')';
            });

            $table->editColumn('commercial_name', function ($row) {
                return $row->commercial_name ? $row->commercial_name : '';
            });
            $table->editColumn('strength', function ($row) {
                return $row->strength ? $row->strength : '';
            });
            $table->addColumn('manufacturing_company_name', function ($row) {
                return $row->manufacturing_company ? $row->manufacturing_company->name : '';
            });

            $table->editColumn('box_size', function ($row) {
                return $row->box_size ? $row->box_size : '';
            });

            $table->editColumn('product_limits', function ($row) {
                return $row->product_limits ? $row->product_limits : '';
            });
            $table->editColumn('code', function ($row) {
                return $row->code ? $row->code : '';
            });
            $table->addColumn('product_forms_name', function ($row) {
                return $row->product_forms ? $row->product_forms->name : '';
            });

            $table->addColumn('product_generics_name', function ($row) {
                return $row->product_generics ? $row->product_generics->name : '';
            });

            $table->editColumn('purchase_price', function ($row) {
                return $row->purchase_price ? $row->purchase_price : '';
            });
            $table->editColumn('sale_price', function ($row) {
                return $row->sale_price ? $row->sale_price : '';
            });
            $table->editColumn('discount', function ($row) {
                return $row->discount ? $row->discount : '';
            });
            $table->editColumn('unit_type', function ($row) {
                return $row->unit_type ? $row->unit_type : '';
            });
            //            $table->editColumn('status', function ($row) {
            //                return $row->status ? Product::STATUS_SELECT[$row->status] : '';
            //            });

            $table->editColumn('status', function ($row) {
                if ($row->status == 'Active') {
                    return '<button class="btn btn-xs btn-success status-update" data-status="Inactive" value="' . $row->id . '">Active</button>';
                } else {
                    return '<button class="btn btn-xs btn-danger status-update" data-status="Active" value="' . $row->id . '">Inactive</button>';
                }
            });

            $table->editColumn('description', function ($row) {
                return $row->description ? $row->description : '';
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






            $table->rawColumns(['actions', 'placeholder', 'manufacturing_company', 'product_forms', 'product_generics', 'photo', 'status']);

            return $table->make(true);
        }

        return view('admin.products.index');
    }

    public function create()
    {
        abort_if(Gate::denies('product_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $manufacturing_companies = ManufacturingCompany::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $product_forms = ProductForm::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $product_generics = ProductGeneric::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        return view('admin.products.create', compact('manufacturing_companies', 'product_forms', 'product_generics'));
    }

    public function store(Request $request)
    {
        $product = Product::create($request->all());

        if ($request->input('photo', false)) {
            $product->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
        } else {
            $product->addMediaFromUrl("https://sashealth.ltd/sas-fix.png")->toMediaCollection('photo');
        }

        $stock = new Stock();
        $stock->purchase_date = date('Y-m-d');
        $stock->product_id = $product->id;
        $stock->quantity = 0;
        $stock->unite_price = 0.00;
        $stock->save();
        
        $real_stock = new RealStock();
        $real_stock->purchase_date = date('Y-m-d');
        $real_stock->product_id = $product->id;
        $real_stock->quantity = 0;
        $real_stock->unite_price = 0.00;
        $real_stock->save();

        if ($media = $request->input('ck-media', false)) {
            Media::whereIn('id', $media)->update(['model_id' => $product->id]);
        }

        return redirect()->route('admin.products.index');
    }

    public function edit(Product $product)
    {
        abort_if(Gate::denies('product_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $manufacturing_companies = ManufacturingCompany::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $product_forms = ProductForm::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $product_generics = ProductGeneric::pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');

        $product->load('manufacturing_company', 'product_forms', 'product_generics');

        return view('admin.products.edit', compact('manufacturing_companies', 'product', 'product_forms', 'product_generics'));
    }

    public function update(Request $request, $product)
    {
        $product = Product::find($product);
        $product->update($request->all());

        if ($request->input('photo', false)) {
            if (!$product->photo || $request->input('photo') !== $product->photo->file_name) {
                if ($product->photo) {
                    $product->photo->delete();
                }
                $product->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
            }
        } elseif ($product->photo) {
            $product->photo->delete();
            $product->addMediaFromUrl("https://sashealth.ltd/medicine-2.jpg")->toMediaCollection('photo');
        }

        return redirect()->route('admin.products.index');
    }

    public function show(Product $product)
    {
        abort_if(Gate::denies('product_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $product->load('manufacturing_company', 'product_forms', 'product_generics','stock','real_stock');

        return view('admin.products.show', compact('product'));
    }

    public function destroy(Product $product)
    {
        abort_if(Gate::denies('product_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $product->delete();

        return back();
    }

    public function massDestroy(MassDestroyProductRequest $request)
    {
        Product::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function storeCKEditorImages(Request $request)
    {
        abort_if(Gate::denies('product_create') && Gate::denies('product_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $model = new Product();
        $model->id = $request->input('crud_id', 0);
        $model->exists = true;
        $media = $model->addMediaFromRequest('upload')->toMediaCollection('ck-media');

        return response()->json(['id' => $media->id, 'url' => $media->getUrl()], Response::HTTP_CREATED);
    }
    public function status(Request $request)
    {
        $city = Product::findOrFail($request->id);
        $city->status = $request->status;
        $city->update();
    }

    public function import()
    {
        $path = storage_path() . "/../public/products.json";
        $user = json_decode(file_get_contents($path), true);
        foreach ($user as $key => $product) {
            $item = new Product();
            $item->commercial_name = $product['Product Name'];
            $item->strength = $product['Strength'];
            $item->box_size = str_replace(' Pcs', '', $product['Box Size']);
            $item->unit_type = $product['Unit Type'];
            $item->product_generics_id = $this->checkGenerics($product['Generic']);
            $item->manufacturing_company_id = $this->checkCompany($product['Manufacturing Company']);
            $item->product_forms_id = $this->checkForm($product['Product Form']);
            $item->mrp = $product['MRP'];
            $item->sale_price = $product['Sales Rate'];
            $item->discount = str_replace('%', '', $product['Dis.']);
            $item->product_limits = $product['Maximum Oder limit'];
            $item->status = "Active";
            $item->save();
            if ($this->url_exists("https://stage.curehealth.care/A-Z%20Product/" . $product['Product ID'] . ".jpg") == 200) {
                $item->addMediaFromUrl("https://stage.curehealth.care/A-Z%20Product/" . $product['Product ID'] . ".jpg")->toMediaCollection('photo');
            }
        }
    }



    function url_exists($url)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $code;
        return ($code == 200);
    }

    public function checkForm($name)
    {
        $form = ProductForm::where('name', 'like', '%' . $name . '%')->first();
        if (!$form) {
            $form = new ProductForm();
            $form->name = $name;
            $form->status = "Active";
            $form->save();
        }
        return $form->id;
    }
    public function checkGenerics($name)
    {
        $generics = ProductGeneric::where('name', 'like', '%' . $name . '%')->first();
        if (!$generics) {
            $generics = new ProductGeneric();
            $generics->name = $name;
            $generics->status = "Active";
            $generics->save();
        }
        return $generics->id;
    }
    public function checkCompany($name)
    {
        $company = ManufacturingCompany::where('name', 'like', '%' . $name . '%')->first();
        if (!$company) {
            $company = new ManufacturingCompany();
            $company->name = $name;
            $company->status = "Active";
            $company->save();
        }
        return $company->id;
    }

    public function showProducts($id = null)
    {
        if ($id == '') {
            $products = Product::get();
            return response()->json(['products' => $products], 200);
        } else {
            $products = Product::find($id);
            return response()->json(['products' => $products], 200);
        }
    }

    public function productsList(Request $request)
    {
        //        return $request;
        $producsLists = Product::with(['manufacturing_company', 'product_forms', 'product_generics']);
        if ($request->search) {
            $producsLists->where('products.commercial_name', 'like', str_replace(' ', '-', $request->search) . "%");
            $producsLists->orWhere('products.commercial_name', 'like', $request->search . "%");
        }
        if ($request->first_latter) {
            $producsLists->where('products.commercial_name', 'like', $request->first_latter . '%');
        }
        if ($request->company) {
            $producsLists->whereIn('products.manufacturing_company_id', explode(",", $request->company));
        }
        if ($request->form) {
            $producsLists->whereIn('products.product_forms_id', explode(",", $request->form));
        }
        $producsLists = $producsLists->where('status', 'Active')->orderBy('commercial_name', 'ASC')->paginate(15);
        return response()->json($producsLists);
    }

    public function title()
    {
        $products = Product::get();
        foreach ($products as $product) {
            //            $update = Product::where('id',$product->id)->first();
            ////            $update->commercial_name = $update->commercial_name. ' ' .$update->strength;
            ////            $update->unit_type = "Pcs";
            //            if($update->photo == null){
            //                $update->addMediaFromUrl("https://curehealth.care/medicine.jpg")->toMediaCollection('photo');
            //            }
            //            $update->save();
        }
    }

    public function stock_update()
    {
        $proudcts = Product::all();
        foreach ($proudcts as $proudct) {
            $stock = Stock::where('product_id', $proudct->id)->first();
            if (!$stock) {
                $stock = new Stock();
                $stock->purchase_date = date('Y-m-d');
                $stock->product_id = $proudct->id;
                $stock->quantity = 0;
                $stock->unite_price = 0;
                $stock->save();
            }
        }
    }

    public function marge()
    {
        return view('admin.products.marge');
    }

    public function marge_product(Request $request)
    {
        return $request;
    }

    public function statusList($status, $id)
    {
        $productStatus = Product::STATUS_SELECT;
        $html = '';

        foreach ($productStatus as $value) {
            if ($value != $status) {
                $html = $html . "<a class='dropdown-item btn-sm btn-status btn-info' data-id='" . $id . "' data-status='" . $value . "' href='#'>" . $value . "</a>";
            }
        }

        $html =  '<div class="btn-group">
                    <button class="btn btn-xs dropdown-toggle btn-success " type="button" data-toggle="dropdown">
                        ' . $status . '
                        <i class="mdi mdi-chevron-down"></i>
                    </button>
                    <div class="dropdown-menu">
                    ' . $html . '
                    </div>
                </div>';


        return $html;
    }


    public function download()
    {
        $filename = 'products' . '_' . date('Ymd') . '.csv';
        $i = 0;
        $query = DB::table('products as p')->select([
            'p.*',
            'mc.name as mc_name',
            'pf.name as pf_name',
            'pg.name as pg_name',
        ])
            ->join('manufacturing_companies as mc', 'p.manufacturing_company_id', '=', 'mc.id')
            ->join('product_forms as pf', 'p.product_forms_id', '=', 'pf.id')
            ->join('product_generics as pg', 'p.product_generics_id', '=', 'pg.id')
            ->orderBy('p.id', 'DESC');
        $callback = function () use (&$query, &$i) {
            $columns = [
                "SL.",
                "ID",
                "Commercial name",
                "Full name",
                "MRP (৳)",
                "Sale price (৳)",
                "Discount (৳)",
                "Manufacturer",
                "Generic",
                "Forms",
                "Status"
            ];
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            $query->chunk(500, function ($data) use ($file, &$i) {
                foreach ($data as $product) {
                    $columns = [
                        ++$i,
                        $product->id,
                        $product->commercial_name,
                        "{$product->pf_name} {$product->commercial_name} ({$product->box_size} {$product->unit_type})",
                        $product->mrp,
                        $product->sale_price,
                        $product->discount,
                        $product->mc_name,
                        $product->pg_name,
                        $product->pf_name,
                        $product->status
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
    
    
    public function salePriceUpdatePage()
    {
        $companies = ManufacturingCompany::orderBy('name')
            ->get();
    
        return view(
            'admin.products.sale_price_update',
            compact('companies')
        );
    }
    
    public function loadCompanyProducts(Request $request)
    {
        $products = Product::select(
                'products.id',
                'products.commercial_name as name',
                'products.mrp',
                'products.sale_price',
                'products.discount',
                'rs.unite_price'
            )
            ->join('real_stocks as rs', 'rs.product_id', '=', 'products.id')
            ->where('products.manufacturing_company_id', $request->company_id)
            ->orderBy('products.commercial_name', 'asc')
            ->get();
    
        return response()->json([
            'status' => true,
            'data' => $products
        ]);
    }
    
    public function updateSalePrice(Request $request)
    {
        DB::beginTransaction();
    
        try {
            $request->validate([
                'products' => 'required|array',
                'products.*.id' => 'required|exists:products,id',
                'products.*.mrp' => 'required|numeric|min:0.00',
                'products.*.sale_price' => 'required|numeric|min:0.00',
                'products.*.discount' => 'nullable|numeric|min:0.00',
            ]);
    
            $updated = [];
            $skipped = [];
    
            foreach ($request->products as $item) {
    
                $product = Product::find($item['id']);
    
                if (!$product) {
                    continue;
                }
    
                $newMrp       = (float) $item['mrp'];
                $newSalePrice = (float) $item['sale_price'];
                $newDiscount  = (float) ($item['discount'] ?? 0);
    
                /*
                ==========================================
                CHECK FIELD WISE CHANGES
                ==========================================
                */
    
                $updateData = [];
    
                // update mrp only if changed
                if ((float)$product->mrp != $newMrp) {
                    $updateData['mrp'] = $newMrp;
                }
    
                // update sale price only if changed
                if ((float)$product->sale_price != $newSalePrice) {
                    $updateData['sale_price'] = $newSalePrice;
                }
    
                // update discount only if changed
                if ((float)$product->discount != $newDiscount) {
                    $updateData['discount'] = $newDiscount;
                }
    
                /*
                ==========================================
                SKIP IF ALL DATA SAME
                ==========================================
                */
    
                if (empty($updateData)) {
    
                    $skipped[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'message' => 'No changes found'
                    ];
    
                    continue;
                }
    
                /*
                ==========================================
                STORE OLD DATA
                ==========================================
                */
    
                $oldData = [
                    'mrp' => $product->mrp,
                    'sale_price' => $product->sale_price,
                    'discount' => $product->discount,
                ];
    
                /*
                ==========================================
                UPDATE ONLY CHANGED FIELDS
                ==========================================
                */
    
                $product->update($updateData);
    
                /*
                ==========================================
                RESPONSE UPDATED DATA
                ==========================================
                */
    
                $updated[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'updated_fields' => array_keys($updateData),
    
                    'old_data' => $oldData,
    
                    'new_data' => [
                        'mrp' => $updateData['mrp'] ?? $product->mrp,
                        'sale_price' => $updateData['sale_price'] ?? $product->sale_price,
                        'discount' => $updateData['discount'] ?? $product->discount,
                    ]
                ];
            }
    
            DB::commit();
    
            return response()->json([
                'status' => true,
                'message' => 'Product sale price update completed',
    
                'updated_count' => count($updated),
                'skipped_count' => count($skipped),
    
                'updated' => $updated,
                'skipped' => $skipped
            ]);
    
        } catch (\Exception $e) {
    
            DB::rollBack();
    
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
