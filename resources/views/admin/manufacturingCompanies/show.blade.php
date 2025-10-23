@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.show') }} {{ trans('cruds.manufacturingCompany.title') }}
    </div>

    <div class="card-body">
        <div class="form-group">
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.manufacturing-companies.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
            <table class="table table-bordered table-striped">
                <tbody>
                    <tr>
                        <th>
                            {{ trans('cruds.manufacturingCompany.fields.id') }}
                        </th>
                        <td>
                            {{ $manufacturingCompany->id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.manufacturingCompany.fields.name') }}
                        </th>
                        <td>
                            {{ $manufacturingCompany->name }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.manufacturingCompany.fields.description') }}
                        </th>
                        <td>
                            {{ $manufacturingCompany->description }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                        {{ trans('cruds.manufacturingCompany.fields.status') }}
                        </th>
                        <td>
                        {{ App\Models\ManufacturingCompany::STATUS_SELECT[$manufacturingCompany->status] ?? '' }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <div class="form-group">
                <a class="btn btn-default" href="{{ route('admin.manufacturing-companies.index') }}">
                    {{ trans('global.back_to_list') }}
                </a>
            </div>
        </div>
    </div>
</div>



@endsection