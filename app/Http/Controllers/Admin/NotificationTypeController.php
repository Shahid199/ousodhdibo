<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyNotificationTypeRequest;
use App\Http\Requests\StoreNotificationTypeRequest;
use App\Http\Requests\UpdateNotificationTypeRequest;
use App\Models\NotificationType;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class NotificationTypeController extends Controller
{
    use MediaUploadingTrait;

    public function index(Request $request)
    {

//        abort_if(Gate::denies('notificationtype_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = NotificationType::query()->select(sprintf('%s.*', (new NotificationType())->table));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'notificationtype_show';
                $editGate = 'notificationtype_edit';
                $deleteGate = 'notificationtype_delete';
                $crudRoutePart = 'notificationtype';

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
            $table->editColumn('content', function ($row) {
                return $row->content ? $row->content : '';
            });
            $table->editColumn('status', function ($row) {
                return $row->status ? NotificationType::STATUS_SELECT[$row->status] : '';
            });

            $table->rawColumns(['actions', 'placeholder']);

            return $table->make(true);
        }

        return view('admin.notificationtype.index');

}




public function create()
{
//    abort_if(Gate::denies('notificationtype_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    return view('admin.notificationtype.create');
}


public function store(Request $request)
{
    $notificationtype = NotificationType::create($request->all());

    return redirect()->route('admin.notificationtype.index');
}



public function edit(NotificationType $notificationtype)
{
//    abort_if(Gate::denies('notificationtype_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    return view('admin.notificationtype.edit', compact('notificationtype'));
}

public function update(Request $request,$notificationtype)
{
    $notificationtype = NotificationType::where('id',$notificationtype)->first();
    $notificationtype->update($request->all());
    return redirect()->route('admin.notificationtype.index');
}

public function show(NotificationType $notificationtype)
{
//    abort_if(Gate::denies('notificationtype_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    return view('admin.notificationtype.show', compact('notificationtype'));
}

public function destroy(NotificationType $notificationtype)
{
//    abort_if(Gate::denies('notificationtype_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    $notificationtype->delete();

    return back();
}

public function massDestroy(MassDestroyNotificationTypeRequest $request)
{
    NotificationType::whereIn('id', request('ids'))->delete();

    return response(null, Response::HTTP_NO_CONTENT);
}
}
