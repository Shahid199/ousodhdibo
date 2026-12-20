@extends('layouts.admin')
@section('content')
<style>
        .last-name-column {
            display: none !important;
        }
    /* Make form fully mobile-friendly */
    @media (max-width: 767px) {

        /* Stack columns vertically */
        .col-4, .col-6, .col-3, .col-12 {
            width: 100% !important;
            max-width: 100% !important;
            display: block !important;
        }

        /* Reduce padding for mobile */
        .form-group {
            margin-bottom: 12px !important;
        }

        /* Reduce label and input sizes */
        label {
            font-size: 14px !important;
        }

        input.form-control, select.form-control {
            font-size: 14px;
            padding: 8px;
        }
        .last-name-column {
            display: none !important;
        }
        /* Hide Last Name on mobile */


        /* Make buttons full width */
        .btn {
            width: 100% !important;
            margin-top: 8px;
        }
    }
</style>
<div class="card">
    <div class="card-header">
        <h4 class="m-0"> {{ trans('global.create') }} {{ trans('cruds.customer.title_singular') }}</h4>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.customers.store") }}" enctype="multipart/form-data">
            @csrf

            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label  class="required"  for="first_name">Name</label>
                        <input class="form-control {{ $errors->has('first_name') ? 'is-invalid' : '' }}" type="text" name="first_name" id="first_name" value="{{ old('first_name', '') }}">
                        @if($errors->has('first_name'))
                            <span class="text-danger">{{ $errors->first('first_name') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12 last-name-column">
                    <div class="form-group">
                        <label  class="required"  for="last_name">Last Name</label>
                        <input class="form-control {{ $errors->has('last_name') ? 'is-invalid' : '' }}" type="text" name="last_name" id="last_name" value="{{ old('last_name', '') }}">
                        @if($errors->has('last_name'))
                            <span class="text-danger">{{ $errors->first('last_name') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label  class="required"  for="mobile">{{ trans('cruds.customer.fields.mobile') }}</label>
                        <input class="form-control {{ $errors->has('mobile') ? 'is-invalid' : '' }}" type="text" name="phone" id="phone" value="{{ old('phone', '') }}">
                        @if($errors->has('phone'))
                            <span class="text-danger">{{ $errors->first('phone') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.customer.fields.mobile_helper') }}</span>
                    </div>
                </div>
            </div>


            <div class="row last-name-column">
                <div class="col-12">
                    <div class="form-group">
                        <label for="contact_person">{{ trans('cruds.customer.fields.contact_person') }}</label>
                        <input class="form-control {{ $errors->has('contact_person') ? 'is-invalid' : '' }}" type="text" name="contact_person" id="contact_person" value="{{ old('contact_person', '') }}" >
                        @if($errors->has('contact_person'))
                            <span class="text-danger">{{ $errors->first('contact_person') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.customer.fields.contact_person_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label for="email_address">Email Address</label>
                        <input class="form-control {{ $errors->has('email') ? 'is-invalid' : '' }}" type="text" name="email" id="email" value="{{ old('email', '') }}">
                        @if($errors->has('email'))
                            <span class="text-danger">{{ $errors->first('email') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label class="required" for="shop_name">{{ trans('cruds.customer.fields.shop_name') }}</label>
                        <input class="form-control {{ $errors->has('shop_name') ? 'is-invalid' : '' }}" type="text" name="shop_name" id="shop_name" value="{{ old('shop_name', '') }}" required>
                        @if($errors->has('shop_name'))
                            <span class="text-danger">{{ $errors->first('shop_name') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.customer.fields.shop_name_helper') }}</span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label class="required" for="shop_address">{{ trans('cruds.customer.fields.shop_address') }}</label>
                        <input class="form-control {{ $errors->has('shop_address') ? 'is-invalid' : '' }}" type="text" name="shop_address" id="shop_address" value="{{ old('shop_address', '') }}" required>
                        @if($errors->has('shop_address'))
                            <span class="text-danger">{{ $errors->first('shop_address') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.customer.fields.shop_address_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label for="nid">{{ trans('cruds.customer.fields.nid') }}</label>
                        <input class="form-control {{ $errors->has('nid') ? 'is-invalid' : '' }}" type="text" name="nid" id="nid" value="{{ old('nid', '') }}">
                        @if($errors->has('nid'))
                            <span class="text-danger">{{ $errors->first('nid') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.customer.fields.nid_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label for="nid">{{ trans('cruds.customer.fields.license') }}</label>
                        <input class="form-control {{ $errors->has('license') ? 'is-invalid' : '' }}" type="text" name="license" id="license" value="{{ old('license', '') }}">
                        @if($errors->has('license'))
                            <span class="text-danger">{{ $errors->first('license') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.customer.fields.license_helper') }}</span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label for="area_id">{{ trans('cruds.customer.fields.area') }}</label>

                        <select class="form-control" name="area_id" id="area_id" ></select>

                        @if($errors->has('area_id'))
                            <span class="text-danger">{{ $errors->first('area_id') }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label for="zone_id">{{ trans('cruds.customer.fields.zone') }}</label>

                        <select class="form-control" name="zone_id" id="zone_id" readonly ></select>

                        @if($errors->has('zone_id'))
                            <span class="text-danger">{{ $errors->first('zone_id') }}</span>
                        @endif
                    </div>
                </div>
            </div>



                <!--<div class="col-4">-->
                <!--    <div class="form-group">-->
                <!--        <label for="register_by_id">{{ trans('cruds.customer.fields.register_by') }}</label>-->
                <!--        <select class="form-control select2 {{ $errors->has('register_by') ? 'is-invalid' : '' }}" name="register_by_id" id="register_by_id">-->
                <!--            @foreach($register_bies as $id => $entry)-->
                <!--                <option value="{{ $id }}" {{ old('register_by_id') == $id ? 'selected' : '' }}>{{ $entry }}</option>-->
                <!--            @endforeach-->
                <!--        </select>-->
                <!--        @if($errors->has('register_by'))-->
                <!--            <span class="text-danger">{{ $errors->first('register_by') }}</span>-->
                <!--        @endif-->
                <!--        <span class="help-block">{{ trans('cruds.customer.fields.register_by_helper') }}</span>-->
                <!--    </div>-->
                <!--</div>-->


        <div class="row last-name-column">
            <div class="col-12 form-group">
                <label for="photo">{{ trans('cruds.customer.fields.photo') }}</label>
                <div class="needsclick dropzone {{ $errors->has('photo') ? 'is-invalid' : '' }}" id="photo-dropzone">
                </div>
                @if($errors->has('photo'))
                    <span class="text-danger">{{ $errors->first('photo') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.customer.fields.photo_helper') }}</span>
            </div>
        </div>

            <div class="row d-none last-name-column">
            <div class="col-12">
                    <div class="form-group">
                        <label class="required">{{ trans('cruds.customer.fields.status') }}</label>
                        <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status">
                            <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                            @foreach(App\Models\Customer::STATUS_SELECT as $key => $label)
                                <option value="{{ $key }}" {{ old('status', 'Pending') === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if($errors->has('status'))
                            <span class="text-danger">{{ $errors->first('status') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.customer.fields.status_helper') }}</span>
                    </div>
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

@section('scripts')
<script>
    Dropzone.options.photoDropzone = {
    url: '{{ route('admin.customers.storeMedia') }}',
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
@if(isset($customer) && $customer->photo)
      var file = {!! json_encode($customer->photo) !!}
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
    $(function () {
        $("#zone_id").select2({
            minimumResultsForSearch: -1,
            placeholder: "Select a Zone",
            ajax: {
                url:'{{ url('/admin/customers/zone') }}',
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': _token
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                }
            }
        });
    });
    // $('#zone_id').prop('disabled', true);
    $('#zone_id').on('select2:opening', function (e) {
    e.preventDefault();
});

    $(function () {
        $("#area_id").select2({
            placeholder: "Select a Area",
            ajax: {
                url:'{{ url('/admin/customers/area') }}',
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': _token
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                }
            }
        }).trigger("change").on("select2:select", function (e) {
            $("#zone_id").empty().html('<option value="'+e.params.data.zone_id+'">'+e.params.data.zone_name+'</option>');
        });
    });

</script>
@endsection
