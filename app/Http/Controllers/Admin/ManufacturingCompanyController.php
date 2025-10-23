<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyManufacturingCompanyRequest;
use App\Http\Requests\StoreManufacturingCompanyRequest;
use App\Http\Requests\UpdateManufacturingCompanyRequest;
use App\Models\ManufacturingCompany;
use App\Models\User;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class ManufacturingCompanyController extends Controller
{
    public function index(Request $request)
    {
        abort_if(Gate::denies('manufacturing_company_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = ManufacturingCompany::query()->select(sprintf('%s.*', (new ManufacturingCompany())->table));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'manufacturing_company_show';
                $editGate = 'manufacturing_company_edit';
                $deleteGate = 'manufacturing_company_delete';
                $crudRoutePart = 'manufacturing-companies';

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
            $table->editColumn('purchase_executive_id', function ($row) {
                if ($row->purchase_executive_id && $row->purchase_executive_id != 0) {
                    $user = User::find($row->purchase_executive_id);
                    return $user ? $user->name : "Unknown User";
                }
                return "N/A";
            });

            $table->rawColumns(['actions', 'placeholder','status']);

            return $table->make(true);
        }

        return view('admin.manufacturingCompanies.index');
    }

    public function create()
    {
        abort_if(Gate::denies('manufacturing_company_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.manufacturingCompanies.create');
    }

    public function store(StoreManufacturingCompanyRequest $request)
    {

        $manufacturingCompany = ManufacturingCompany::create($request->all());

        return redirect()->route('admin.manufacturing-companies.index');
    }

    public function edit(ManufacturingCompany $manufacturingCompany)
    {
        abort_if(Gate::denies('manufacturing_company_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        // dd($manufacturingCompany);
        $purchase_executive = User::all();
        // dd($purchase_executive[5]);
        return view('admin.manufacturingCompanies.edit', compact('manufacturingCompany','purchase_executive'));
    }

    public function update(UpdateManufacturingCompanyRequest $request, ManufacturingCompany $manufacturingCompany)
    {
    //  dd($request->all());
        // dd($manufacturingCompany);
        $manufacturingCompany->update($request->all());

        return redirect()->route('admin.manufacturing-companies.index');
    }

    public function show(ManufacturingCompany $manufacturingCompany)
    {
        abort_if(Gate::denies('manufacturing_company_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.manufacturingCompanies.show', compact('manufacturingCompany'));
    }

    public function destroy(ManufacturingCompany $manufacturingCompany)
    {
        abort_if(Gate::denies('manufacturing_company_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $manufacturingCompany->delete();

        return back();
    }

    public function massDestroy(MassDestroyManufacturingCompanyRequest $request)
    {
        ManufacturingCompany::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }
    public function status(Request $request){
        $city = ManufacturingCompany::findOrFail($request->id);
        $city->status = $request->status;
        $city->update();
    }
}
