@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.show') }} {{ trans('cruds.productForm.title') }}
    </div>

    <div class="card-body">
        <div class="form-group">
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.product-forms.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
            <table class="table table-bordered table-striped">
                <tbody>
                    <tr>
                        <th>
                            {{ trans('cruds.productForm.fields.id') }}
                        </th>
                        <td>
                            {{ $productForm->id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.productForm.fields.name') }}
                        </th>
                        <td>
                            {{ $productForm->name }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.productForm.fields.description') }}
                        </th>
                        <td>
                            {{ $productForm->description }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                        {{ trans('cruds.productForm.fields.status') }}
                        </th>
                        <td>
                        {{ App\Models\ProductForm::STATUS_SELECT[$productForm->status] ?? '' }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.product-forms.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
        </div>
    </div>
</div>



@endsection