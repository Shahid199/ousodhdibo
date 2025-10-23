<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyProductFormRequest;
use App\Http\Requests\StoreProductFormRequest;
use App\Http\Requests\UpdateProductFormRequest;
use App\Models\ProductForm;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class ProductFormsController extends Controller
{
    public function index(Request $request)
    {
        abort_if(Gate::denies('product_form_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = ProductForm::query()->select(sprintf('%s.*', (new ProductForm())->table));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'product_form_show';
                $editGate = 'product_form_edit';
                $deleteGate = 'product_form_delete';
                $crudRoutePart = 'product-forms';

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

        return view('admin.productForms.index');
    }

    public function create()
    {
        abort_if(Gate::denies('product_form_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.productForms.create');
    }

    public function store(StoreProductFormRequest $request)
    {
        $productForm = ProductForm::create($request->all());

        return redirect()->route('admin.product-forms.index');
    }

    public function edit(ProductForm $productForm)
    {
        abort_if(Gate::denies('product_form_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.productForms.edit', compact('productForm'));
    }

    public function update(UpdateProductFormRequest $request, ProductForm $productForm)
    {
        $productForm->update($request->all());

        return redirect()->route('admin.product-forms.index');
    }

    public function show(ProductForm $productForm)
    {
        abort_if(Gate::denies('product_form_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.productForms.show', compact('productForm'));
    }

    public function destroy(ProductForm $productForm)
    {
        abort_if(Gate::denies('product_form_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $productForm->delete();

        return back();
    }

    public function massDestroy(MassDestroyProductFormRequest $request)
    {
        ProductForm::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }
    public function status(Request $request){
        $city = ProductForm::findOrFail($request->id);
        $city->status = $request->status;
        $city->update();
    }
}
