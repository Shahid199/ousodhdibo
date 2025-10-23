<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyNotificationRequest;
use App\Http\Requests\StoreBannerRequest;
use App\Http\Requests\UpdateNotificationRequest;
use App\Models\Customer;
use App\Models\Notification;
use App\Models\User;
use Gate;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
class NotificationController extends Controller
{
    use MediaUploadingTrait;

    public function index(Request $request)
    {

        abort_if(Gate::denies('notification_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = Notification::with('user')->select(sprintf('%s.*', (new Notification())->table));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'notification_show';
                $editGate = 'notification_edit';
                $deleteGate = 'notification_delete';
                $crudRoutePart = 'notification';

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
            $table->editColumn('user', function ($row) {
                return $row->user ? $row->user->name : '';
            });

            $table->editColumn('status', function ($row) {
                return $row->status ? Notification::STATUS_SELECT[$row->status] : '';
            });

            $table->rawColumns(['actions', 'placeholder', 'photo']);

            return $table->make(true);
        }

        return view('admin.notification.index');

}




public function create()
{
    abort_if(Gate::denies('notification_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
    // $user = User::query()->pluck('name', 'id')->prepend(trans('global.pleaseSelect'), '');
    $user = User::join('customers', 'customers.user_id', '=', 'users.id')
                         ->pluck('customers.shop_name', 'users.id');
    return view('admin.notification.create',compact('user'));
}


public function store(Request $request)
{
    // dd($request->all());
    for($i=0;$i<count($request->user_id);$i++){
        $notification = new Notification();
        $notification->name = $request->name;
        $notification->description = $request->description;
        $notification->user_id = $request->user_id[$i];
        $notification->status = "Unread";
        $notification->save();
        $token_string = [];
        $token_string = DB::select('select fcm_token from users where id = ?',[(int)$request->user_id[$i]]);
        if(count($token_string) > 0){
            $token_string = $token_string[0]->fcm_token;
            Artisan::call('curehealth:sendpushnotification',['token'=>$token_string,'body'=>[$request->name,$request->description]]);
        }
    }
    return redirect()->route('admin.notification.index');
}



public function edit(Notification $notification)
{
    abort_if(Gate::denies('notification_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    return view('admin.notification.edit', compact('notification'));
}

public function update(UpdateNotificationRequest $request, Notification $notification)
{
    $notification->update($request->all());

    if ($request->input('photo', false)) {
        if (!$notification->photo || $request->input('photo') !== $notification->photo->file_name) {
            if ($notification->photo) {
                $notification->photo->delete();
            }
            $notification->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
        }
    } elseif ($notification->photo) {
        $notification->photo->delete();
    }



    return redirect()->route('admin.notification.index');
}

public function show(Notification $notification)
{
    abort_if(Gate::denies('notification_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');
    if(!is_null($notification)){
        return view('admin.notification.show', compact('notification'));
    }
    abort(404);
}

public function destroy(Notification $notification)
{
    abort_if(Gate::denies('notification_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    $notification->delete();

    return back();
}

public function massDestroy(MassDestroyNotificationRequest $request)
{
    Notification::whereIn('id', request('ids'))->delete();

    return response(null, Response::HTTP_NO_CONTENT);
}

public function storeCKEditorImages(Request $request)
{
    abort_if(Gate::denies('notification_create') && Gate::denies('notification_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

    $model         = new Notification();
    $model->id     = $request->input('crud_id', 0);
    $model->exists = true;
    $media         = $model->addMediaFromRequest('upload')->toMediaCollection('ck-media');

    return response()->json(['id' => $media->id, 'url' => $media->getUrl()], Response::HTTP_CREATED);
}
}
