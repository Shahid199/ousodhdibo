<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyAreaRequest;
use App\Http\Requests\StoreAreaRequest;
use App\Http\Requests\UpdateAreaRequest;
use App\Models\Area;
use App\Models\DeliveryMan;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class AreaController extends Controller
{
    public function __construct()
    {
        $this->middleware('permissions:area_show')->only(['index','show']);
        // $this->middleware('permissions:area_edit')->except(['index','show']);
    }
    public function index(Request $request)
    {
        abort_if(Gate::denies('area_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = Area::query()->select(sprintf('%s.*', (new Area())->table));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'area_show';
                $editGate = 'area_edit';
                $deleteGate = 'area_delete';
                $crudRoutePart = 'areas';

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
            $table->editColumn('area_name', function ($row) {
                return $row->area_name ? $row->area_name : '';
            });
            $editArea = auth()->user()->can('area_edit') ?'':'disabled';
            $table->editColumn('status', function ($row) use($editArea) {
                if($row->status == 'Active'){
                    return '<button class="btn btn-xs btn-success status-update" data-status="Inactive" '.$editArea.' value="'.$row->id.'">Active</button>';
                }else{
                    return '<button class="btn btn-xs btn-danger status-update" data-status="Active" '.$editArea.' value="'.$row->id.'">Inactive</button>';
                }
            });
            $table->editColumn('delivery', function ($row) {
                return $row->delivery && $row->delivery->name ? $row->delivery->name.' '. $row->delivery->code: 'Not Assigned';
            });
            $table->rawColumns(['actions', 'placeholder','status']);

            return $table->make(true);
        }

        return view('admin.areas.index');
    }

    public function create()
    {
        abort_if(Gate::denies('area_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $delivery = DeliveryMan::pluck('name','id');
        return view('admin.areas.create', compact('delivery'));
    }

    public function store(StoreAreaRequest $request)
    {
        // $area = Area::create($request->all());
        $area = new Area();
        $area->area_name = $request->area_name;
        $area->delivery_man_id = $request->delivery;
        $area->save();

        return redirect()->route('admin.areas.index');
    }

    public function edit(Area $area)
    {
        abort_if(Gate::denies('area_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $delivery = DeliveryMan::where('status','Active')->pluck('name','id');
        return view('admin.areas.edit', compact('area','delivery'));
    }

    public function update(UpdateAreaRequest $request, Area $area)
    {
        // $area->update($request->all());
        $area->area_name = $request->area_name;
        $area->delivery_man_id = $request->delivery;
        $area->save();

        return redirect()->route('admin.areas.index');
    }

    public function show(Area $area)
    {
        abort_if(Gate::denies('area_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.areas.show', compact('area'));
    }

    public function destroy(Area $area)
    {
        abort_if(Gate::denies('area_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $area->delete();

        return back();
    }

    public function massDestroy(MassDestroyAreaRequest $request)
    {
        Area::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function status(Request $request){
        $city = Area::findOrFail($request->id);
        $city->status = $request->status;
        $city->update();
    }
}
