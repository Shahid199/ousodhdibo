<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyDeliveryManRequest;
use App\Http\Requests\StoreDeliveryManRequest;
use App\Http\Requests\UpdateDeliveryManRequest;
use App\Models\DeliveryMan;
use Gate;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;

class DeliveryManController extends Controller
{
    use MediaUploadingTrait;

    public function index(Request $request)
    {
        abort_if(Gate::denies('delivery_man_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = DeliveryMan::query()->select(sprintf('%s.*', (new DeliveryMan())->table));
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                $viewGate = 'delivery_man_show';
                $editGate = 'delivery_man_edit';
                $deleteGate = 'delivery_man_delete';
                $crudRoutePart = 'delivery-men';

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
                return $row->name ? $row->name : '';
            });
            $table->addColumn('code', function ($row) {
                return $row->code ? $row->code : '';
            });
            
            $table->editColumn('age', function ($row) {
                return $row->age ? $row->age : '';
            });
            $table->addColumn('phone', function ($row) {
                return $row->phone ? $row->phone : '';
            });
            $table->editColumn('address', function ($row) {
                return $row->address ? $row->address : '';
            });
            $table->editColumn('sex', function ($row) {
                return $row->sex ? DeliveryMan::SEX_SELECT[$row->sex] : '';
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
            $table->editColumn('nid', function ($row) {
                return $row->nid ? $row->nid : '';
            });
            $table->editColumn('nid_photo', function ($row) {
                if ($photo = $row->nid_photo) {
                    return sprintf(
        '<a href="%s" target="_blank"><img src="%s" width="50px" height="50px"></a>',
        $photo->url,
        $photo->thumbnail
    );
                }

                return '';
            });
            $table->editColumn('cv', function ($row) {
                return $row->cv ? '<a href="' . $row->cv->getUrl() . '" target="_blank">' . trans('global.downloadFile') . '</a>' : '';
            });
       
            
                    
            $table->addColumn('status', function ($row) {
                return $row->status ? $row->status : '';
            });
            // $table->editColumn('status', function ($row) {
            //     return $row->status ? $row->status : '';
            // });
           $table->filterColumn('status', function ($query, $keyword) {
            if ($keyword != "All") {
                $query->where('status', $keyword);
            } else {
                $query->where('status', 'like', '%ctive');
            }
        });
        $table->filterColumn('name', function ($query, $keyword) {
        $query->where('name', 'like', "%{$keyword}%");
        });
        
        $table->filterColumn('phone', function ($query, $keyword) {
            $query->where('phone', 'like', "%{$keyword}%");
        });
        $table->filterColumn('code', function ($query, $keyword) {
            $query->where('code', 'like', "%{$keyword}%");
        });

            $table->rawColumns(['actions', 'placeholder', 'photo', 'nid_photo', 'cv','status','name','phone','code']);

            return $table->make(true);
        }

        return view('admin.deliveryMen.index');
    }

    public function create()
    {
        abort_if(Gate::denies('delivery_man_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.deliveryMen.create');
    }

    public function store(StoreDeliveryManRequest $request)
    {
        $deliveryMan = DeliveryMan::create($request->all());

        $dm = DeliveryMan::find($deliveryMan->id);
        $dm->code = "DM-".$deliveryMan->id;
        $dm->save();

        if ($request->input('photo', false)) {
            $deliveryMan->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
        }

        if ($request->input('nid_photo', false)) {
            $deliveryMan->addMedia(storage_path('tmp/uploads/' . basename($request->input('nid_photo'))))->toMediaCollection('nid_photo');
        }

        if ($request->input('cv', false)) {
            $deliveryMan->addMedia(storage_path('tmp/uploads/' . basename($request->input('cv'))))->toMediaCollection('cv');
        }

        if ($media = $request->input('ck-media', false)) {
            Media::whereIn('id', $media)->update(['model_id' => $deliveryMan->id]);
        }

        return redirect()->route('admin.delivery-men.index');
    }

    public function edit(DeliveryMan $deliveryMan)
    {
        abort_if(Gate::denies('delivery_man_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.deliveryMen.edit', compact('deliveryMan'));
    }

    public function update(UpdateDeliveryManRequest $request, DeliveryMan $deliveryMan)
    {
        $deliveryMan->update($request->all());

        $dm = DeliveryMan::find($deliveryMan->id);
        $dm->code = "DM-".$deliveryMan->id;
        $dm->save();

        if ($request->input('photo', false)) {
            if (!$deliveryMan->photo || $request->input('photo') !== $deliveryMan->photo->file_name) {
                if ($deliveryMan->photo) {
                    $deliveryMan->photo->delete();
                }
                $deliveryMan->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
            }
        } elseif ($deliveryMan->photo) {
            $deliveryMan->photo->delete();
        }

        if ($request->input('nid_photo', false)) {
            if (!$deliveryMan->nid_photo || $request->input('nid_photo') !== $deliveryMan->nid_photo->file_name) {
                if ($deliveryMan->nid_photo) {
                    $deliveryMan->nid_photo->delete();
                }
                $deliveryMan->addMedia(storage_path('tmp/uploads/' . basename($request->input('nid_photo'))))->toMediaCollection('nid_photo');
            }
        } elseif ($deliveryMan->nid_photo) {
            $deliveryMan->nid_photo->delete();
        }

        if ($request->input('cv', false)) {
            if (!$deliveryMan->cv || $request->input('cv') !== $deliveryMan->cv->file_name) {
                if ($deliveryMan->cv) {
                    $deliveryMan->cv->delete();
                }
                $deliveryMan->addMedia(storage_path('tmp/uploads/' . basename($request->input('cv'))))->toMediaCollection('cv');
            }
        } elseif ($deliveryMan->cv) {
            $deliveryMan->cv->delete();
        }

        return redirect()->route('admin.delivery-men.index');
    }

    public function show(DeliveryMan $deliveryMan)
    {
        abort_if(Gate::denies('delivery_man_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.deliveryMen.show', compact('deliveryMan'));
    }

    public function destroy(DeliveryMan $deliveryMan)
    {
        abort_if(Gate::denies('delivery_man_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $deliveryMan->delete();

        return back();
    }

    public function massDestroy(MassDestroyDeliveryManRequest $request)
    {
        DeliveryMan::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function storeCKEditorImages(Request $request)
    {
        abort_if(Gate::denies('delivery_man_create') && Gate::denies('delivery_man_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $model         = new DeliveryMan();
        $model->id     = $request->input('crud_id', 0);
        $model->exists = true;
        $media         = $model->addMediaFromRequest('upload')->toMediaCollection('ck-media');

        return response()->json(['id' => $media->id, 'url' => $media->getUrl()], Response::HTTP_CREATED);
    }
}
