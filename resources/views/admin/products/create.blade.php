@extends('layouts.admin')
@section('content')

<div class="card w-75 m-auto">
    <div class="card-header">
        <h4 class="m-0">{{ trans('global.create') }} {{ trans('cruds.product.title_singular') }}</h4>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.products.store") }}" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="commercial_name">{{ trans('cruds.product.fields.commercial_name') }}</label>
                        <input class="form-control {{ $errors->has('commercial_name') ? 'is-invalid' : '' }}" type="text" name="commercial_name" id="commercial_name" value="{{ old('commercial_name', '') }}" required>
                        @if($errors->has('commercial_name'))
                            <span class="text-danger">{{ $errors->first('commercial_name') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.commercial_name_helper') }}</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label for="strength">{{ trans('cruds.product.fields.strength') }}</label>
                        <input class="form-control {{ $errors->has('strength') ? 'is-invalid' : '' }}" type="text" name="strength" id="strength" value="{{ old('strength', '') }}" >
                        @if($errors->has('strength'))
                            <span class="text-danger">{{ $errors->first('strength') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.strength_helper') }}</span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="manufacturing_company_id">{{ trans('cruds.product.fields.manufacturing_company') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control {{ $errors->has('manufacturing_company') ? 'is-invalid' : '' }}" name="manufacturing_company_id" id="manufacturing_company_id" required></select>
                            <span  class="input-group-addon btn btn-light">
                                <a href="{{ url('admin/manufacturing-companies/create') }}" target="_blank">
                                    <span class="input-group-text">
                                        <i class="fa fa-plus"></i>
                                    </span>
                                </a>
                            </span>
                        </div>


                        @if($errors->has('manufacturing_company'))
                            <span class="text-danger">{{ $errors->first('manufacturing_company') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.manufacturing_company_helper') }}</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label for="product_forms_id" class="required" >{{ trans('cruds.product.fields.product_forms') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control {{ $errors->has('product_forms') ? 'is-invalid' : '' }}" name="product_forms_id" id="product_forms_id" required></select>
                            <span  class="input-group-addon btn btn-light">
                               <a href="{{ url('admin/product-forms/create') }}" target="_blank">
                                    <span class="input-group-text">
                                        <i class="fa fa-plus"></i>
                                    </span>
                                </a>
                            </span>
                        </div>

                        @if($errors->has('product_forms'))
                            <span class="text-danger">{{ $errors->first('product_forms') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.product_forms_helper') }}</span>
                    </div>
                </div>
            </div>


            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label for="product_generics_id" >{{ trans('cruds.product.fields.product_generics') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control {{ $errors->has('product_generics') ? 'is-invalid' : '' }}" name="product_generics_id" id="product_generics_id"></select>
                            <span  class="input-group-addon btn btn-light">
                                <a href="{{ url('admin/product-generics/create') }}" target="_blank">
                                    <span class="input-group-text">
                                        <i class="fa fa-plus"></i>
                                    </span>
                                </a>
                            </span>
                        </div>

                        @if($errors->has('product_generics'))
                            <span class="text-danger">{{ $errors->first('product_generics') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.product_generics_helper') }}</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" >{{ trans('cruds.product.fields.unit_type') }}</label>
                        <select class="form-control {{ $errors->has('unit_type') ? 'is-invalid' : '' }}" name="unit_type" id="unit_type" required>
                            <option value disabled {{ old('unit_type', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                            @foreach(App\Models\Product::UNIT_TYPE_SELECT as $key => $label)
                                <option value="{{ $key }}" {{ old('unit_type', 'Pcs') === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if($errors->has('unit_type'))
                            <span class="text-danger">{{ $errors->first('unit_type') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.unit_type_helper') }}</span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="box_size">{{ trans('cruds.product.fields.box_size') }}</label>
                        <input class="form-control {{ $errors->has('box_size') ? 'is-invalid' : '' }}" type="number" name="box_size" id="box_size" value="{{ old('box_size', '') }}" required>
                        @if($errors->has('box_size'))
                            <span class="text-danger">{{ $errors->first('box_size') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.box_size_helper') }}</span>
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="product_limits">{{ trans('cruds.product.fields.product_limits') }}</label>
                        <input class="form-control {{ $errors->has('product_limits') ? 'is-invalid' : '' }}" type="number" name="product_limits" id="product_limits" value="{{ old('product_limits', '') }}" required>
                        @if($errors->has('product_limits'))
                            <span class="text-danger">{{ $errors->first('product_limits') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.product_limits_helper') }}</span>
                    </div>
                </div>
            </div>


            <div class="row">
                <div class="col-4">
                    <div class="form-group">
                        <label for="purchase_price" class="required" >{{ trans('cruds.product.fields.mrp') }}</label>
                        <input class="form-control {{ $errors->has('mrp') ? 'is-invalid' : '' }}" type="text" name="mrp" id="mrp" value="{{ old('mrp', '') }}" required>
                        @if($errors->has('mrp'))
                            <span class="text-danger">{{ $errors->first('mrp') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.mrp_helper') }}</span>
                    </div>
                </div>

                <div class="col-4">
                    <div class="form-group">
                        <label class="required" for="discount">{{ trans('cruds.product.fields.discount') }}</label>
                        <input class="form-control {{ $errors->has('discount') ? 'is-invalid' : '' }}" type="text" name="discount" id="discount" value="{{ old('discount', '') }}" required>
                        @if($errors->has('discount'))
                            <span class="text-danger">{{ $errors->first('discount') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.discount_helper') }}</span>
                    </div>
                </div>
                <div class="col-4">
                    <div class="form-group">
                        <label class="required" for="sale_price">{{ trans('cruds.product.fields.sale_price') }}</label>
                        <input class="form-control {{ $errors->has('sale_price') ? 'is-invalid' : '' }}" type="text" name="sale_price" id="sale_price" value="{{ old('sale_price', '') }}" required>
                        @if($errors->has('sale_price'))
                            <span class="text-danger">{{ $errors->first('sale_price') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.product.fields.sale_price_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="required">{{ trans('cruds.product.fields.status') }}</label>
                <select class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" name="status" id="status" required>
                    <option value disabled {{ old('status', null) === null ? 'selected' : '' }}>{{ trans('global.pleaseSelect') }}</option>
                    @foreach(App\Models\Product::STATUS_SELECT as $key => $label)
                        <option value="{{ $key }}" {{ old('status', 'Active') === (string) $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.product.fields.status_helper') }}</span>
            </div>

            <div class="form-group">
                <label for="description">{{ trans('cruds.product.fields.description') }}</label>
                <textarea class="form-control {{ $errors->has('description') ? 'is-invalid' : '' }}" name="description" id="description">{{ old('description') }}</textarea>
                @if($errors->has('description'))
                    <span class="text-danger">{{ $errors->first('description') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.product.fields.description_helper') }}</span>
            </div>
            <div class="form-group">
                <label class="required" for="photo">{{ trans('cruds.product.fields.photo') }}</label>
                <div class="needsclick dropzone {{ $errors->has('photo') ? 'is-invalid' : '' }}" id="photo-dropzone">
                </div>
                @if($errors->has('photo'))
                    <span class="text-danger">{{ $errors->first('photo') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.product.fields.photo_helper') }}</span>
            </div>
            <div class="form-group">
                <button class="btn btn-success btn-block" type="submit">
                    <i class="fa fa-save"></i> {{ trans('global.save') }}
                </button>
            </div>
        </form>
    </div>
</div>



@endsection

@section('scripts')
<script>

    $(function() {
        $("#manufacturing_company_id").select2({
            placeholder: "Select a Manufacturing Company",
            allowClear: true,
            ajax: {
                url: '{{ url('ajax/manufacturingCompany') }}',
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                }
            }
        });

        $("#product_forms_id").select2({
            placeholder: "Select a Product Forms",
            allowClear: true,
            ajax: {
                url: '{{ url('ajax/productForms') }}',
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                }
            }
        });
        $("#product_generics_id").select2({
            placeholder: "Select a Product Generics",
            allowClear: true,
            ajax: {
                url: '{{ url('ajax/productGenerics') }}',
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}"
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                }
            }
        });

    });


    Dropzone.options.photoDropzone = {
    url: '{{ route('admin.products.storeMedia') }}',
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
@if(isset($product) && $product->photo)
      var file = {!! json_encode($product->photo) !!}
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
    $(document).ready(function () {
        $(document).on("change", "#discount", function () {
            let mrp = +$("#mrp").val();
            let discount = +$("#discount").val();
            $("#sale_price").val(Math.round(mrp-((discount/ 100) * mrp).toFixed(2)).toFixed(2));
        });
        $(document).on("change", "#sale_price", function () {
            let mrp = +$("#mrp").val();
            let sale_price = +$("#sale_price").val();
            $("#discount").val((((mrp-sale_price)/mrp)*100).toFixed(2));
        });
    });
</script>
@endsection
