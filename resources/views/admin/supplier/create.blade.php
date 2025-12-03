@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.create') }} {{ trans('cruds.supplier.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.supplier.store") }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="required" for="name">{{ trans('cruds.supplier.fields.name') }}</label>
                <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', '') }}" required>
                @if($errors->has('name'))
                    <span class="text-danger">{{ $errors->first('name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.name_helper') }}</span>
            </div>

            <div class="form-group">
                <label for="phone">{{ trans('cruds.supplier.fields.phone') }}</label>
                <input class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}" type="text" name="phone" id="phone" value="{{ old('phone', '') }}">
                @if($errors->has('phone'))
                    <span class="text-danger">{{ $errors->first('phone') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.phone_helper') }}</span>
            </div>
            
            <div class="form-group">
                <label for="contact_person">{{ trans('cruds.supplier.fields.contact_person') }}</label>
                <input class="form-control {{ $errors->has('contact_person') ? 'is-invalid' : '' }}" type="text" name="contact_person" id="contact_person" value="{{ old('contact_person', '') }}">
                @if($errors->has('contact_person'))
                    <span class="text-danger">{{ $errors->first('contact_person') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.contact_person_helper') }}</span>
            </div>
            
            <div class="form-group">
                <label for="contact_person_address">{{ trans('cruds.supplier.fields.contact_person_address') }}</label>
                <input class="form-control {{ $errors->has('contact_person_address') ? 'is-invalid' : '' }}" type="text" name="contact_person_address" id="contact_person_address" value="{{ old('contact_person_address', '') }}">
                @if($errors->has('contact_person_address'))
                    <span class="text-danger">{{ $errors->first('contact_person_address') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.contact_person_address_helper') }}</span>
            </div>
            
            <div class="form-group">
                        <label for="opening_balance" class="required" >Opening Balance</label>
                        <input class="form-control {{ $errors->has('opening_balance') ? 'is-invalid' : '' }}" type="text" name="opening_balance" id="opening_balance" value="{{ old('opening_balance', '') }}" required>
                        @if($errors->has('opening_balance'))
                            <span class="text-danger">{{ $errors->first('opening_balance') }}</span>
                        @endif
                    </div>
            
            <div class="form-group">
                <label class="required">{{ trans('cruds.supplier.fields.status') }}</label>
                <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status" required>
                    <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                    @foreach(App\Models\Supplier::STATUS_SELECT as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'Active') === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.status_helper') }}</span>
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

@section('scripts')

@endsection