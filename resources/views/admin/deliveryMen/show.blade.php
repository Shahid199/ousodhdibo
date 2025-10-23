@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.show') }} {{ trans('cruds.deliveryMan.title') }}
    </div>

    <div class="card-body">
        <div class="form-group">
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.delivery-men.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
            <table class="table table-bordered table-striped">
                <tbody>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.id') }}
                        </th>
                        <td>
                            {{ $deliveryMan->id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.name') }}
                        </th>
                        <td>
                            {{ $deliveryMan->name }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.age') }}
                        </th>
                        <td>
                            {{ $deliveryMan->age }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.phone') }}
                        </th>
                        <td>
                            {{ $deliveryMan->phone }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.address') }}
                        </th>
                        <td>
                            {{ $deliveryMan->address }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.sex') }}
                        </th>
                        <td>
                            {{ App\Models\DeliveryMan::SEX_SELECT[$deliveryMan->sex] ?? '' }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.photo') }}
                        </th>
                        <td>
                            @if($deliveryMan->photo)
                                <a href="{{ $deliveryMan->photo->getUrl() }}" target="_blank" style="display: inline-block">
                                    <img src="{{ $deliveryMan->photo->getUrl('thumb') }}">
                                </a>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.nid') }}
                        </th>
                        <td>
                            {{ $deliveryMan->nid }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.nid_photo') }}
                        </th>
                        <td>
                            @if($deliveryMan->nid_photo)
                                <a href="{{ $deliveryMan->nid_photo->getUrl() }}" target="_blank" style="display: inline-block">
                                    <img src="{{ $deliveryMan->nid_photo->getUrl('thumb') }}">
                                </a>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.cv') }}
                        </th>
                        <td>
                            @if($deliveryMan->cv)
                                <a href="{{ $deliveryMan->cv->getUrl() }}" target="_blank">
                                    {{ trans('global.view_file') }}
                                </a>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.deliveryMan.fields.status') }}
                        </th>
                        <td>
                            {{ App\Models\DeliveryMan::STATUS_SELECT[$deliveryMan->status] ?? '' }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.delivery-men.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
        </div>
    </div>
</div>



@endsection