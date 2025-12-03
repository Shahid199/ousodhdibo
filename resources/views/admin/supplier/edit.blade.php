@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.edit') }} {{ trans('cruds.supplier.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.supplier.update", [$supplier->id]) }}" enctype="multipart/form-data">
            @method('PUT')
            @csrf
            <div class="form-group">
                <label class="required" for="name">{{ trans('cruds.supplier.fields.name') }}</label>
                <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', $supplier->name) }}" required>
                @if($errors->has('name'))
                    <span class="text-danger">{{ $errors->first('name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.name_helper') }}</span>
            </div>
            
            <div class="form-group">
                <label for="phone">{{ trans('cruds.supplier.fields.name') }}</label>
                <input class="form-control {{ $errors->has('phone') ? 'is-invalid' : '' }}" type="text" name="phone" id="phone" value="{{ old('phone', $supplier->phone) }}" required>
                @if($errors->has('phone'))
                    <span class="text-danger">{{ $errors->first('phone') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.phone_helper') }}</span>
            </div>
            
            
            <div class="form-group">
                <label for="contact_person">{{ trans('cruds.supplier.fields.name') }}</label>
                <input class="form-control {{ $errors->has('contact_person') ? 'is-invalid' : '' }}" type="text" name="contact_person" id="contact_person" value="{{ old('contact_person', $supplier->contact_person) }}" required>
                @if($errors->has('contact_person'))
                    <span class="text-danger">{{ $errors->first('contact_person') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.contact_person_helper') }}</span>
            </div>
            
            <div class="form-group">
                <label  for="contact_person_address">{{ trans('cruds.supplier.fields.name') }}</label>
                <input class="form-control {{ $errors->has('contact_person_address') ? 'is-invalid' : '' }}" type="text" name="contact_person_address" id="contact_person_address" value="{{ old('contact_person_address', $supplier->contact_person_address) }}" required>
                @if($errors->has('contact_person_address'))
                    <span class="text-danger">{{ $errors->first('contact_person_address') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.supplier.fields.contact_person_address_helper') }}</span>
            </div>
            <div class="form-group">
                <label  for="contact_person_address">BIN</label>
                <input class="form-control {{ $errors->has('bin') ? 'is-invalid' : '' }}" type="text" name="bin" id="bin" value="{{ old('bin', $supplier->bin) }}">
                @if($errors->has('bin'))
                    <span class="text-danger">{{ $errors->first('bin') }}</span>
                @endif
            </div>
            <div class="form-group">
                <label for="opening_balance" class="required" >Opening Balance</label>
                <input class="form-control {{ $errors->has('opening_balance') ? 'is-invalid' : '' }}" type="text" name="opening_balance" id="opening_balance" value="{{ old('opening_balance', $supplier->opening_balance) }}" required>
                @if($errors->has('opening_balance'))
                    <span class="text-danger">{{ $errors->first('opening_balance') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label class="required">{{ trans('cruds.supplier.fields.status') }}</label>
                <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status" required>
                    <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                    @foreach(App\Models\supplier::STATUS_SELECT as $key => $label)
                        <option value="{{ $key }}" {{ old('status', $supplier->status) === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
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
<script>
    Dropzone.options.photoDropzone = {
    url: '{{ route('admin.supplier.storeMedia') }}',
    maxFilesize: 2, // MB
    acceptedFiles: '.jpeg,.jpg,.png,.gif',
    maxFiles: 1,
    addRemoveLinks: true,
    headers: {
      'X-CSRF-TOKEN': "{{ csrf_token() }}"
    },
    params: {
      size: 2,
      width: 4096,
      height: 4096
    },
    success: function (file, response) {
      $('form').find('input[name="photo"]').remove()
      $('form').append('<input type="hidden" name="photo" value="' + response.name + '">')
    },
    removedfile: function (file) {
      file.previewElement.remove()
      if (file.status !== 'error') {
        $('form').find('input[name="photo"]').remove()
        this.options.maxFiles = this.options.maxFiles + 1
      }
    },
    init: function () {
@if(isset($supplier) && $supplier->photo)
      var file = {!! json_encode($supplier->photo) !!}
          this.options.addedfile.call(this, file)
      this.options.thumbnail.call(this, file, file.preview ?? file.preview_url)
      file.previewElement.classList.add('dz-complete')
      $('form').append('<input type="hidden" name="photo" value="' + file.file_name + '">')
      this.options.maxFiles = this.options.maxFiles - 1
@endif
    },
    error: function (file, response) {
        if ($.type(response) === 'string') {
            var message = response //dropzone sends it's own error messages in string
        } else {
            var message = response.errors.file
        }
        file.previewElement.classList.add('dz-error')
        _ref = file.previewElement.querySelectorAll('[data-dz-errormessage]')
        _results = []
        for (_i = 0, _len = _ref.length; _i < _len; _i++) {
            node = _ref[_i]
            _results.push(node.textContent = message)
        }

        return _results
    }
}

</script>

@endsection