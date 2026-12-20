<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\MediaUploadingTrait;
use App\Http\Requests\MassDestroyBannerRequest;
use App\Http\Requests\StoreBannerRequest;
use App\Http\Requests\UpdateBannerRequest;
use App\Models\Banner;
use Gate;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\Response;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
class BannerController extends Controller
{
    use MediaUploadingTrait;


    public function index(Request $request)
    {

        abort_if(Gate::denies('banner_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        if ($request->ajax()) {
            $query = Banner::query()->select(sprintf('%s.*', (new Banner())->table))->orderBy('id', 'desc');
            $table = Datatables::of($query);

            $table->addColumn('placeholder', '&nbsp;');
            $table->addColumn('actions', '&nbsp;');

            $table->editColumn('actions', function ($row) {
                // $viewGate = 'banner_show';
                $viewGate = null;
                $editGate = 'banner_edit';
                $deleteGate = 'banner_delete';
                $crudRoutePart = 'banner';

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
            $table->editColumn('product_id', function ($row) {
                return $row->product_id ? $row->product_id : '';
            });
            // $table->editColumn('has_button', function ($row) {
            //     return $row->has_button ? $row->has_button : '';
            // });
            
            $table->editColumn('has_button', function ($row) {
                if ($row->has_button == 1) {
                    return '<span class="badge badge-success">Active</span>';
                } elseif ($row->has_button == 0) {
                    return '<span class="badge badge-danger">Inactive</span>';
                }
                return '';
            });
            
            $table->filterColumn('has_button', function ($query, $keyword) {
                if (strtolower($keyword) == 'active') {
                    $query->where('has_button', 1);
                } elseif (strtolower($keyword) == 'inactive') {
                    $query->where('has_button', 0);
                }
            });
            $table->editColumn('photo', function ($row) {
                if ($photo = $row->photo) {
                    return sprintf('<a href="%s" target="_blank"><img src="%s" width="50px" height="50px"></a>',
        $photo->url,
        $photo->thumbnail
    );
                }

                return '';
            });
            $table->editColumn('status', function ($row) {
                return $row->status ? Banner::STATUS_SELECT[$row->status] : '';
            });

            $table->rawColumns(['actions', 'placeholder', 'photo', 'nid_photo', 'cv','has_button']);

            return $table->make(true);
        }

        return view('admin.banner.index');
    }



    public function create()
    {
        abort_if(Gate::denies('banner_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $products = DB::select("SELECT p.id as pid, CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' pcs)','-',mf.name) as product_name 
                                FROM products p
                                JOIN product_forms pf on pf.id = p.product_forms_id
                                JOIN manufacturing_companies mf on mf.id = p.manufacturing_company_id");

        return view('admin.banner.create',compact('products'));
    }


    public function store(StoreBannerRequest $request)
    {
        $banner = Banner::create($request->all());

        if ($request->input('photo', false)) {
            $banner->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
        }

        if ($media = $request->input('ck-media', false)) {
            Media::whereIn('id', $media)->update(['model_id' => $banner->id]);
        }
        return redirect()->route('admin.banner.index');
    }



    public function edit(Banner $banner)
    {
        abort_if(Gate::denies('banner_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');
        $products = DB::select("SELECT p.id as pid, CONCAT(pf.name,' ',p.commercial_name,'(',p.box_size,' pcs)','-',mf.name) as product_name 
                                FROM products p
                                JOIN product_forms pf on pf.id = p.product_forms_id
                                JOIN manufacturing_companies mf on mf.id = p.manufacturing_company_id");
        return view('admin.banner.edit', compact('banner','products'));
    }

    public function update(UpdateBannerRequest $request, Banner $banner)
    {
        $banner->update($request->all());

        if ($request->input('photo', false)) {
            if (!$banner->photo || $request->input('photo') !== $banner->photo->file_name) {
                if ($banner->photo) {
                    $banner->photo->delete();
                }
                $banner->addMedia(storage_path('tmp/uploads/' . basename($request->input('photo'))))->toMediaCollection('photo');
            }
        } elseif ($banner->photo) {
            $banner->photo->delete();
        }



        return redirect()->route('admin.banner.index');
    }

    public function show(Banner $banner)
    {
        abort_if(Gate::denies('banner_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.banner.show', compact('banner'));
    }

    public function destroy(Banner $banner)
    {
        abort_if(Gate::denies('banner_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $banner->delete();

        return back();
    }

    public function massDestroy(MassDestroyBannerRequest $request)
    {
        Banner::whereIn('id', request('ids'))->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }

    public function storeCKEditorImages(Request $request)
    {
        abort_if(Gate::denies('banner_create') && Gate::denies('banner_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $model         = new Banner();
        $model->id     = $request->input('crud_id', 0);
        $model->exists = true;
        $media         = $model->addMediaFromRequest('upload')->toMediaCollection('ck-media');

        return response()->json(['id' => $media->id, 'url' => $media->getUrl()], Response::HTTP_CREATED);
    }

}
