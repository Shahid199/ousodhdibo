@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.edit') }} {{ trans('cruds.manufacturingCompany.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.manufacturing-companies.update", [$manufacturingCompany->id]) }}" enctype="multipart/form-data">
            @method('PUT')
            @csrf
            <div class="form-group">
                <label class="required" for="name">{{ trans('cruds.manufacturingCompany.fields.name') }}</label>
                <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', $manufacturingCompany->name) }}" required>
                @if($errors->has('name'))
                    <span class="text-danger">{{ $errors->first('name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.manufacturingCompany.fields.name_helper') }}</span>
            </div>
            <div class="form-group">
                <label for="description">{{ trans('cruds.manufacturingCompany.fields.description') }}</label>
                <textarea class="form-control {{ $errors->has('description') ? 'is-invalid' : '' }}" name="description" id="description">{{ old('description', $manufacturingCompany->description) }}</textarea>
                @if($errors->has('description'))
                    <span class="text-danger">{{ $errors->first('description') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.manufacturingCompany.fields.description_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required">{{ trans('cruds.manufacturingCompany.fields.status') }}</label>
                <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status" required>
                    <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                    @foreach(App\Models\ManufacturingCompany::STATUS_SELECT as $key => $label)
                        <option value="{{ $key }}" {{ old('status', $manufacturingCompany->status) === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.manufacturingCompany.fields.status_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required" for="purchase_executive">Purchase Executive</label>
                <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                    <select name="purchase_executive_id" id="purchase_executive_id" class="form-control select2">
                        @foreach($purchase_executive as $id => $entry)
                            <option value="{{ $entry->id }}"
                                {{ (old('purchase_executive_id') ?? ($manufacturingCompany->purchase_executive_id && $manufacturingCompany->purchase_executive_id != 0 ? $manufacturingCompany->purchase_executive_id : null)) == $entry->id ? 'selected' : '' }}>
                                {{ $entry->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            
            
            
            <div class="form-group">
                <button class="btn btn-danger" type="submit">
                    {{ trans('global.save') }}
                </button>
            </div>
        </form>
    </div>
</div>



@endsection