@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.create') }} {{ trans('cruds.area.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.areas.store") }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="required" for="area_name">{{ trans('cruds.area.fields.area_name') }}</label>
                <input class="form-control {{ $errors->has('area_name') ? 'is-invalid' : '' }}" type="text" name="area_name" id="area_name" value="{{ old('area_name', '') }}" required>
                @if($errors->has('area_name'))
                    <span class="text-danger">{{ $errors->first('area_name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.area.fields.area_name_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required">{{ trans('cruds.area.fields.status') }}</label>
                <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status" required>
                    <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                    @foreach(App\Models\Area::STATUS_SELECT as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'Active') === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.area.fields.status_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required" for="delivery">Delivery Man</label>
                <div style="padding-bottom: 4px">
                </div>
                <select class="form-control select2 {{ $errors->has('delivery') ? 'is-invalid' : '' }}" name="delivery" id="delivery" required>
                    @foreach($delivery as $id => $del)
                        <option value="{{ $id }}" {{ old('delivery') == $id ? 'selected' : '' }}>
                                        {{ $del }}</option>
                    @endforeach
                </select>
                @if($errors->has('delivery'))
                    <span class="text-danger">{{ $errors->first('delivery') }}</span>
                @endif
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