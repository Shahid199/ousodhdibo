@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.show') }} {{ trans('cruds.customer.title') }}
    </div>

    <div class="card-body">
        <div class="form-group">
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.customers.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
            <table class="table table-bordered table-striped">
                <tbody>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.id') }}
                        </th>
                        <td>
                            {{ $customer->id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.full_name') }}
                        </th>
                        <td>
                            {{ $customer->first_name .' '. $customer->last_name}}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.mobile') }}
                        </th>
                        <td>
                            {{ $customer->user->phone }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.zone') }}
                        </th>
                        <td>
                            {{ $customer->zone->zone_name ?? "N/A" }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.area') }}
                        </th>
                        <td>
                            {{ $customer->area->area_name ?? "N/A" }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.shop_name') }}
                        </th>
                        <td>
                            {{ $customer->shop_name }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.shop_address') }}
                        </th>
                        <td>
                            {{ $customer->shop_address ?? "N/A" }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.contact_person') }}
                        </th>
                        <td>
                            {{ $customer->user->name }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.status') }}
                        </th>
                        <td>
                            {{ App\Models\Customer::STATUS_SELECT[$customer->status] ?? '' }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.photo') }}
                        </th>
                        <td>
                            @if($customer->photo)
                                <a href="{{ $customer->photo->getUrl() }}" target="_blank" style="display: inline-block">
                                    <img src="{{ $customer->photo->getUrl('thumb') }}">
                                </a>
                                @else {{ "N/A" }}
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.nid') }}
                        </th>
                        <td>
                            {{ $customer->nid ?? "N/A" }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.customer.fields.register_by') }}
                        </th>
                        <td>
                            {{ $customer->register_by->name ?? 'N/A' }}
                        </td>
                    </tr>
                    @if(count($data)>0)
                    <tr>
                        <td>Password: </td>
                        <td>{{$data[0]->password}}</td>
                    </tr> 
                    @endif
                </tbody>
            </table>
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.customers.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
        </div>
    </div>
    
    @can('device_permit')
    <div class="card-body">
        <form method="POST" action="{{ route("admin.customers.updatedevicepermission", [$customer]) }}" enctype="multipart/form-data">
            @method('PUT')
            @csrf
            <div class="row">
                <div class="col-4">
                    <div class="form-group">
                        <label  class="required"  for="permission">Permission</label>
                        <input class="form-control {{ $errors->has('permission') ? 'is-invalid' : '' }}" type="number" min="1" name="permission" id="permission" value="{{ old('permission', $customer->permission) }}">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <button class="btn btn-danger" type="submit">
                    Update Permisison
                </button>
            </div>
        </form>
    </div>
    @endcan
</div>



@endsection
