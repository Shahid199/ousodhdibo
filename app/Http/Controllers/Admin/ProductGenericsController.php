<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyProductGenericRequest;
use App\Http\Requests\StoreProductGenericRequest;
use App\Http\Requests\UpdateProductGenericRequest;
use App\Models\ProductGeneric;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class ProductGenericsController extends Controller
{
    public function index(Request $request)
    {
        abort_if(Gate::denies('product_generic_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = ProductGeneric::query()->select(sprintf('%s.*', (new ProductGeneric())->table));
            $table = Datatables::of($query->latest());

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'product_generic_show';
                $editGate = 'product_generic_edit';
                $deleteGate = 'product_generic_delete';
                $crudRoutePart = 'product-generics';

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
            $table->editColumn('name', function ($row) {
                return $row->name ? $row->name : '';
            });
            $table->editColumn('description', function ($row) {
                return $row->description ? $row->description : '';
            });


            $table->editColumn('status', function ($row) {
                if($row->status == 'Active'){
                    return '<button class="btn btn-xs btn-success status-update" data-status="Inactive" value="'.$row->id.'">Active</button>';
                }else{
                    return '<button class="btn btn-xs btn-danger status-update" data-status="Active" value="'.$row->id.'">Inactive</button>';
                }
            });


            $table->rawColumns(['actions', 'placeholder','status']);

            return $table->make(true);
        }

        return view('admin.productGenerics.index');
    }

    public function create()
    {
        abort_if(Gate::denies('product_generic_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.productGenerics.create');
    }

    public function store(StoreProductGenericRequest $request)
    {
        $productGeneric = ProductGeneric::create($request->all());

        return redirect()->route('admin.product-generics.index');
    }

    public function edit(ProductGeneric $productGeneric)
    {
        abort_if(Gate::denies('product_generic_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.productGenerics.edit', compact('productGeneric'));
    }

    public function update(UpdateProductGenericRequest $request, ProductGeneric $productGeneric)
    {
        $productGeneric->update($request->all());

        return redirect()->route('admin.product-generics.index');
    }

    public function show(ProductGeneric $productGeneric)
    {
        abort_if(Gate::denies('product_generic_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.productGenerics.show', compact('productGeneric'));
    }

    public function destroy(ProductGeneric $productGeneric)
    {
        abort_if(Gate::denies('product_generic_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $productGeneric->delete();

        return back();
    }

    public function massDestroy(MassDestroyProductGenericRequest $request)
    {
        ProductGeneric::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }
    public function status(Request $request){
        $city = ProductGeneric::findOrFail($request->id);
        $city->status = $request->status;
        $city->update();
    }
}
