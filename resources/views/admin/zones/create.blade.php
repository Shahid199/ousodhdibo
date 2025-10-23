@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.create') }} {{ trans('cruds.zone.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.zones.store") }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="required" for="zone_name">{{ trans('cruds.zone.fields.zone_name') }}</label>
                <input class="form-control {{ $errors->has('zone_name') ? 'is-invalid' : '' }}" type="text" name="zone_name" id="zone_name" value="{{ old('zone_name', '') }}" required>
                @if($errors->has('zone_name'))
                <span class="text-danger">{{ $errors->first('zone_name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.zone.fields.zone_name_helper') }}</span>
            </div>
            <div class="form-group d-none">
                <label for="zone_code">{{ trans('cruds.zone.fields.zone_code') }}</label>
                <input class="form-control {{ $errors->has('zone_code') ? 'is-invalid' : '' }}" type="text" name="zone_code" id="zone_code" value="{{ old('zone_code', '') }}">
                @if($errors->has('zone_code'))
                <span class="text-danger">{{ $errors->first('zone_code') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.zone.fields.zone_code_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required" for="areas">{{ trans('cruds.zone.fields.areas') }}</label>
                <div style="padding-bottom: 4px">
                    <span class="btn btn-info btn-xs select-all" style="border-radius: 0">{{ trans('global.select_all') }}</span>
                    <span class="btn btn-info btn-xs deselect-all" style="border-radius: 0">{{ trans('global.deselect_all') }}</span>
                </div>
                <select class="form-control select2 {{ $errors->has('areas') ? 'is-invalid' : '' }}" name="areas[]" id="areas" multiple required>
                    @foreach($areas as $id => $area)
                        <option value="{{ $id }}" {{ in_array($id, old('areas', [])) ? 'selected' : '' }}>{{ $area }}</option>
                    @endforeach
                </select>
                @if($errors->has('areas'))
                    <span class="text-danger">{{ $errors->first('areas') }}</span>
                @endif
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
