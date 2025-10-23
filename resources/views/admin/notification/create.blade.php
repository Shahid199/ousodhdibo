@extends('layouts.admin')
@section('styles')
    <style>
        .select2-selection__choice {
            color:black !important;
            background-color:white !important;
        }
    </style>
@endsection
@section('content')
<div class="card">
    <div class="card-header">
        {{ trans('global.create') }} {{ trans('cruds.notification.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.notification.store") }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="required" for="name">Title</label>
                <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', '') }}" required>
                @if($errors->has('name'))
                    <span class="text-danger">{{ $errors->first('name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.notification.fields.name_helper') }}</span>
            </div>
            <div class="form-group">
                <label for="description">{{ trans('cruds.notification.fields.description') }}</label>
                <textarea class="form-control {{ $errors->has('description') ? 'is-invalid' : '' }}" name="description" id="description">{{ old('description') }}</textarea>
                @if($errors->has('description'))
                    <span class="text-danger">{{ $errors->first('description') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.notification.fields.description_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required">{{ trans('cruds.notification.fields.status') }}</label>
                <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status" required>
                    <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                    @foreach(App\Models\Notification::STATUS_SELECT as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'Unread') === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.notification.fields.status_helper') }}</span>
            </div>
            <!--<div class="form-group">-->
            <!--    <label class="required" for="user_id">Customer</label>-->

            <!--    <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">-->
            <!--        <select class="form-control {{ $errors->has('user_id') ? 'is-invalid' : '' }}" name="user_id" id="user_id" required></select>-->
            <!--    </div>-->

            <!--    @if($errors->has('user_id'))-->
            <!--        <span class="text-danger">{{ $errors->first('user_id') }}</span>-->
            <!--    @endif-->
            <!--</div>-->
            <div class="form-group">
                <label class="required" for="user_id">Customers</label>
                <div style="padding-bottom: 4px">
                    <span class="btn btn-info btn-xs select-all" style="border-radius: 0;color:black;">{{ trans('global.select_all') }}</span>
                    <span class="btn btn-info btn-xs deselect-all" style="border-radius: 0;color:black;">{{ trans('global.deselect_all') }}</span>
                </div>
                <select style="color:black !important;" class="form-control select2 {{ $errors->has('user_id') ? 'is-invalid' : '' }}" name="user_id[]" id="user_id" multiple required>
                    @foreach($user as $users => $use)
                        <option value="{{ $users }}" {{ in_array($users, old('user_id', [])) ? 'selected' : '' }}>{{ $use }}</option>
                    @endforeach
                </select>
                @if($errors->has('user_id'))
                    <span class="text-danger">{{ $errors->first('user_id') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.user.fields.roles_helper') }}</span>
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

    $(function () {
        $("#user_id").select2({
            placeholder: "Registered by",
            allowClear: true,
            ajax: {
                url: '{{ url('ajax/shop') }}',
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': _token
                },
                processResults: function (data) {

                    data.splice(0, 0, {
                        id:'All Customers',
                        text:"All Customers"
                    });
                    return {
                        results: data
                    };
                }
            }
        });
    });

    Dropzone.options.photoDropzone = {
    url: '{{ route('admin.notification.storeMedia') }}',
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
@if(isset($notification) && $notification->photo)
      var file = {!! json_encode($notification->photo) !!}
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
