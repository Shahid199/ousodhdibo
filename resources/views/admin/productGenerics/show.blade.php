@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.show') }} {{ trans('cruds.productGeneric.title') }}
    </div>

    <div class="card-body">
        <div class="form-group">
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.product-generics.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
            <table class="table table-bordered table-striped">
                <tbody>
                    <tr>
                        <th>
                            {{ trans('cruds.productGeneric.fields.id') }}
                        </th>
                        <td>
                            {{ $productGeneric->id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.productGeneric.fields.name') }}
                        </th>
                        <td>
                            {{ $productGeneric->name }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.productGeneric.fields.description') }}
                        </th>
                        <td>
                            {{ $productGeneric->description }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                        {{ trans('cruds.productGeneric.fields.status') }}
                        </th>
                        <td>
                        {{ App\Models\ProductGeneric::STATUS_SELECT[$productGeneric->status] ?? '' }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.product-generics.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
        </div>
    </div>
</div>



@endsection