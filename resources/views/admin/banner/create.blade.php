@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.create') }} {{ trans('cruds.banner.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.banner.store") }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="required" for="name">{{ trans('cruds.banner.fields.name') }}</label>
                <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', '') }}" required>
                @if($errors->has('name'))
                    <span class="text-danger">{{ $errors->first('name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.banner.fields.name_helper') }}</span>
            </div>
            <div class="row align-items-center">
                <div class="col-md-2 justify-content-end align-items-center flex-row dropdown">
                    <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Product List</button>
                    <div id="myDropdown" class="dropdown-menu dropdown-content">
                        <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                        @foreach ($products as $t_head)
                            <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $t_head->pid }}" href="#">{{ $t_head->product_name }}</a>
                        @endforeach
                    </div>
                </div>
                <div class="form-group">
                    <label class="required" for="product_id">product_id</label>
                    <input class="form-control {{ $errors->has('product_id') ? 'is-invalid' : '' }}" type="text" name="product_id" id="product_id" value="{{ old('product_id', '') }}" required>
                    @if($errors->has('product_id'))
                        <span class="text-danger">{{ $errors->first('product_id') }}</span>
                    @endif
                </div>
            </div>
            <!--<div class="row align-items-center">-->
                <!-- Dropdown -->
            <!--    <div class="col-md-4 d-flex">-->
            <!--        <div class="dropdown w-100">-->
            <!--            <button class="btn btn-danger btn-sm dropdown-toggle w-100">Product List</button>-->
            <!--            <div id="myDropdown" class="dropdown-menu dropdown-content">-->
            <!--                <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">-->
            <!--                @foreach ($products as $t_head)-->
            <!--                    <a class="dropdown-item btn-sm btn-change-status btn-assign-delivery-man" -->
            <!--                       data-id="{{ $t_head->pid }}" href="#">-->
            <!--                       {{ $t_head->product_name }}-->
            <!--                    </a>-->
            <!--                @endforeach-->
            <!--            </div>-->
            <!--        </div>-->
            <!--    </div>-->
            
                <!-- Product ID Input -->
            <!--    <div class="col-md-4">-->
            <!--        <label class="required mb-1" for="product_id">Product ID</label>-->
            <!--        <input class="form-control form-control-sm {{ $errors->has('product_id') ? 'is-invalid' : '' }}" -->
            <!--               type="text" name="product_id" id="product_id" value="{{ old('product_id', '') }}" required>-->
            <!--        @if($errors->has('product_id'))-->
            <!--            <span class="text-danger">{{ $errors->first('product_id') }}</span>-->
            <!--        @endif-->
            <!--    </div>-->
            <!--</div>-->
            
            <div class="form-group">
                <label class="required" for="has_button">has_button</label>
                <input class="form-control {{ $errors->has('has_button') ? 'is-invalid' : '' }}" type="text" name="has_button" id="has_button" value="{{ old('has_button', '') }}" required>
                @if($errors->has('has_button'))
                    <span class="text-danger">{{ $errors->first('has_button') }}</span>
                @endif
            </div>
            <div class="form-group">
                <label for="photo">{{ trans('cruds.banner.fields.photo') }}</label>
                <div class="needsclick dropzone {{ $errors->has('photo') ? 'is-invalid' : '' }}" id="photo-dropzone">
                </div>
                @if($errors->has('photo'))
                    <span class="text-danger">{{ $errors->first('photo') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.banner.fields.photo_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required">{{ trans('cruds.banner.fields.status') }}</label>
                <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status" required>
                    <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                    @foreach(App\Models\Banner::STATUS_SELECT as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'Active') === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.banner.fields.status_helper') }}</span>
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
    url: '{{ route('admin.banner.storeMedia') }}',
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
@if(isset($banner) && $banner->photo)
      var file = {!! json_encode($banner->photo) !!}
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

$(".dropbtn").click(function(event) {
        $(".dropdown-content").toggleClass("show");
        event.preventDefault();
    });
    $(document).click(function(event) {
        if (!$(event.target).closest(".dropdown").length) {
            $(".dropdown-content").removeClass("show");
            $("#myInput").val("");
        }
    });
    $("#myInput").on("keyup", function() {
        var input, filter, div, txtValue;
        input = $(this);
        filter = input.val().toUpperCase();
        div = $("#myDropdown");
        div.find("a").each(function() {
          txtValue = $(this).text();
          if (txtValue.toUpperCase().indexOf(filter) > -1) {
            $(this).show();
          } else {
            $(this).hide();
          }
        }
        );
    });
    $(document).on('click', '.btn-assign-delivery-man', function(e) {
        e.preventDefault();
        //console.log($(this).attr('data-id'));
        var data=$(this).attr('data-id');
        $("#product_id").val(data);
        $(".dropdown-content").removeClass("show");
        $("#myInput").val("");

    });

</script>
@endsection
