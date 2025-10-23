<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroyZoneRequest;
use App\Http\Requests\StoreZoneRequest;
use App\Http\Requests\UpdateZoneRequest;
use App\Models\Zone;
use App\Models\Area;
use App\Models\DeliveryMan;
use Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        abort_if(Gate::denies('zone_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = Zone::with('delivery')->select(sprintf('%s.*', (new Zone())->table));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = '';
                $editGate = 'zone_edit';
                $deleteGate = 'zone_delete';
                $crudRoutePart = 'zones';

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
            $table->editColumn('zone_name', function ($row) {
                return $row->zone_name ? $row->zone_name : '';
            });
            $table->editColumn('zone_code', function ($row) {
                return $row->zone_code ? $row->zone_code : '';
            });

            $table->editColumn('areas', function ($row) {
                $labels = [];
                foreach ($row->areas as $area) {
                    $labels[] = sprintf('<span class="badge bg-secondary text-white p-1" style="font-size:14px">%s</span>', $area->area_name);
                }

                return implode(' ', $labels);
            });
            $table->editColumn('delivery', function ($row) {
                return $row->delivery && $row->delivery->name ? $row->delivery->name.' '. $row->delivery->code: 'Not Assigned';
            });

            $table->rawColumns(['actions', 'placeholder', 'areas']);

            return $table->make(true);
        }

        return view('admin.zones.index');
    }

    public function create()
    {
        abort_if(Gate::denies('zone_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $assignArea = DB::table('area_zone')
            ->select('area_id')
            ->groupBy('area_id')->pluck('area_id');
            

        $areas = Area::whereNotIn('id',$assignArea)->pluck('area_name', 'id');
        $delivery = DeliveryMan::pluck('name','id');

        return view('admin.zones.create', compact('areas','delivery'));
    }

    public function store(Request $request)
    {
        // dd($request->all());
        // $zone = Zone::create($request->all());
        $zone = new Zone();
        $zone->zone_name = $request->zone_name;
        $zone->delivery_man_id = $request->delivery;
        $zone->save();
        $zone->areas()->sync($request->input('areas', []));


        return redirect()->route('admin.zones.index');
    }

    public function edit(Zone $zone)
    {
        $ownArea = $zone->areas->pluck('id');
        abort_if(Gate::denies('zone_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $assignArea = DB::table('area_zone')
            ->select('area_id')
            ->whereNotIn('area_id',$ownArea)
            ->groupBy('area_id')->pluck('area_id');
        $delivery = DeliveryMan::where('status','Active')->pluck('name','id');
        
        $areas = Area::whereNotIn('id',$assignArea)->pluck('area_name', 'id');

        $zone->load('areas');

        // dd($delivery);
        return view('admin.zones.edit', compact('areas', 'zone','delivery'));
    }

    public function update(UpdateZoneRequest $request, Zone $zone)
    {
        // $zone->update($request->all());
        $zone->zone_name = $request->zone_name;
        $zone->delivery_man_id = $request->delivery;
        $zone->save();
        $zone->areas()->sync($request->input('areas', []));

        return redirect()->route('admin.zones.index');
    }

    public function show(Zone $zone)
    {
        abort_if(Gate::denies('zone_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $zone->load('areas');

        return view('admin.zones.show', compact('zone'));
    }

    public function destroy(Zone $zone)
    {
        abort_if(Gate::denies('zone_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $zone->delete();

        return back();
    }

    public function massDestroy(MassDestroyZoneRequest $request)
    {
        Zone::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function status()
    {




    }

}
