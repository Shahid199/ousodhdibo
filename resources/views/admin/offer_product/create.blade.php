@extends('layouts.admin')
@section('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
.select2-container--default .select2-selection--single {
    height: 42px;
    padding: 6px 12px;
    border-radius: 6px;
    border: 1px solid #ced4da;
}

.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 28px;
}

.select2-container--default .select2-results__option {
    padding: 8px 12px;
}

.select2-container--default .select2-results__option--highlighted {
    background-color: #007bff;
    color: white;
}
</style>
@endsection
@section('content')

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<div class="card">
    <div class="card-header">
        {{ trans('global.create') }} {{ trans('cruds.offer_product.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.offer_product.store") }}" enctype="multipart/form-data">
            @csrf

            {{-- Product Dropdown --}}
            <div class="form-group">
           <label class="required" for="product_id">Product ID</label>
               <select name="product_id" id="product_id" class="form-control select2">
                    <option value="">Please Select</option>
                
                    @foreach($product as $item)
                        <option value="{{ $item->id }}"
                            data-mrp="{{ $item->mrp }}"
                            data-price="{{ $item->sale_price }}"
                            data-discount="{{ $item->discount }}"
                            {{ old('product_id') == $item->id ? 'selected' : '' }}>
                
                            {{ optional($item->product_forms)->name }}
                            {{ $item->commercial_name }}
                            ({{ $item->box_size }} {{ $item->unit_type }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Offer Rate --}}
            <div class="form-group">
                <label class="required" for="offer_rate">{{ trans('cruds.offer_product.fields.offer_rate') }}</label>
                <input type="number" step="0.01" name="offer_rate" id="offer_rate"
                       class="form-control offer_rate {{ $errors->has('offer_rate') ? 'is-invalid' : '' }}"
                       value="{{ old('offer_rate') }}" required>
                @if($errors->has('offer_rate'))
                    <span class="text-danger">{{ $errors->first('offer_rate') }}</span>
                @endif
            </div>
            
            <div class="form-group">
                <label class="required" for="offer_discount">{{ trans('cruds.offer_product.fields.offer_discount') }}</label>
                <input type="number" step="0.01" name="offer_discount" id="offer_discount"
                       class="form-control offer_discount {{ $errors->has('offer_discount') ? 'is-invalid' : '' }}"
                       value="{{ old('offer_discount') }}" required>
                @if($errors->has('offer_discount'))
                    <span class="text-danger">{{ $errors->first('offer_discount') }}</span>
                @endif
            </div>
            
            <div class="form-group">
                <label class="required" for="status">
                    {{ trans('cruds.offer_product.fields.status') }}
                </label>
            
                <select name="status" id="status"
                    class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" required>
            
                    <option value="">-- Select Status --</option>
            
                    <option value="0" {{ old('status') == '0' ? 'selected' : '' }}>
                        Inactive Product
                    </option>
            
                    <option value="1" {{ old('status') == '1' ? 'selected' : '' }}>
                        Previous Rate
                    </option>
            
                </select>
            
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
            </div>
            <div class="form-group">
                <label class="required" for="disable_status">
                    Dsiable Status
                </label>
            
                <select name="disable_status" id="disable_status"
                    class="form-control {{ $errors->has('disable_status') ? 'is-invalid' : '' }}" required>
            
                    <!--<option value="">-- Select disable Status --</option>-->
            
                    <!--<option value="0" {{ old('disable_status') == '0' ? 'selected' : '' }}>-->
                    <option value="1" {{ old('disable_status') !== null && old('disable_status') == '1' ? 'selected' : '' }}>Active</option>
            
                    <option value="0" {{ old('disable_status') == '0' ? 'selected' : '' }}>
                        Inactive
                    </option>
            
                </select>
            
                @if($errors->has('disable_status'))
                    <span class="text-danger">{{ $errors->first('disable_status') }}</span>
                @endif
            </div>
            
            <div class="form-group">
                <label>Offer Type:</label><br>
            
                <input type="radio" name="offer_type" value="quantity" id="offer_qty_radio" checked>
                <label for="offer_qty_radio">Offer Quantity</label>
            
                <input type="radio" name="offer_type" value="date" id="offer_date_radio">
                <label for="offer_date_radio">Date Offer</label>
            </div>
            <div class="form-group offer_quantity_group">
                <label for="offer_quantity">{{ trans('cruds.offer_product.fields.offer_quantity') }}</label>
                <input type="number" name="offer_quantity" id="offer_quantity"
                       class="form-control {{ $errors->has('offer_quantity') ? 'is-invalid' : '' }}"
                       value="{{ old('offer_quantity') }}">
                @if($errors->has('offer_quantity'))
                    <span class="text-danger">{{ $errors->first('offer_quantity') }}</span>
                @endif
            </div>
            {{-- Start Date --}}
            <div class="form-group offer_date_group">
                <label for="start_date">{{ trans('cruds.offer_product.fields.start_date') }}</label>
                <input type="date" name="start_date" id="start_date"
                       class="form-control start_date {{ $errors->has('start_date') ? 'is-invalid' : '' }}"
                       value="{{ old('start_date') }}">
                @if($errors->has('start_date'))
                    <span class="text-danger">{{ $errors->first('start_date') }}</span>
                @endif

            {{-- End Date --}}
                <label for="end_date">{{ trans('cruds.offer_product.fields.end_date') }}</label>
                <input type="date" name="end_date" id="end_date"
                       class="form-control end_date {{ $errors->has('end_date') ? 'is-invalid' : '' }}"
                       value="{{ old('end_date') }}">
                @if($errors->has('end_date'))
                    <span class="text-danger">{{ $errors->first('end_date') }}</span>
                @endif
            </div>

            {{-- Submit --}}
            <div class="form-group">
                <button class="btn btn-danger" type="submit">
                    {{ trans('global.save') }}
                </button>
            </div>

        </form>
    </div>
</div>

@endsection
<!-- jQuery FIRST -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Then Select2 (if using) -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@section('scripts')
@parent
<script>
$(function () {
    $(document).ready(function() {
    
        // Get today's date in YYYY-MM-DD format
        let today = new Date();
        let yyyy = today.getFullYear();
        let mm = String(today.getMonth() + 1).padStart(2, '0'); 
        let dd = String(today.getDate()).padStart(2, '0');
    
        let todayStr = `${yyyy}-${mm}-${dd}`;
    
        // Set min for start_date
        $('#start_date').attr('min', todayStr);
        $('#start_date').prop('required', true);
        // When start_date changes
        $('#start_date').on('change', function() {
            let start = $(this).val();
    
            if (start) {
                // Set min for end_date to start_date
                $('#end_date').attr('min', start);
                // Make end_date required
                $('#end_date').prop('required', true);
    
                // If end_date is before start_date, clear it
                if ($('#end_date').val() && $('#end_date').val() < start) {
                    $('#end_date').val('');
                }
            } else {
                // If start_date cleared, remove requirement from end_date
                $('#end_date').prop('required', false);
            }
        });
    
    });
    function toggleOfferFields() {
        let type = $('input[name="offer_type"]:checked').val();

        if(type === 'quantity') {
            $('#offer_quantity').prop('disabled', false);
            $('#start_date, #end_date').prop('disabled', true).val('');
        } else {
            $('#offer_quantity').prop('disabled', true).val('');
            $('#start_date, #end_date').prop('disabled', false);
        }
    }

    // On page load
    toggleOfferFields();

    // On radio change
    $('input[name="offer_type"]').on('change', toggleOfferFields);

    // Ensure correct fields disabled before submit
    $('form').on('submit', toggleOfferFields);
    $(document).on('input', '.offer_rate', function () {
    
        let offer_price = parseFloat($(this).val()) || 0;
        // get selected product
        let selected = $('#product_id').find(':selected');
    
        let mrp = parseFloat(selected.data('mrp')) || 0;
    
        if (mrp > 0) {
    
            let discount = ((mrp - offer_price) / mrp) * 100;
    
            $('.offer_discount').val(discount.toFixed(2));
    
        } else {
            $('.offer_discount').val(0);
        }
    });
    $('#product_id').select2({
    
        templateResult: function(data) {
            if (!data.id) return data.text;
    
            let el = $(data.element);
    
            return $(`
                <div>
                    <strong>${data.text}</strong><br>
                    MRP: ${el.data('mrp')}<br>
                    Sale_Price: ${el.data('price')}<br>
                    Discount: ${el.data('discount')}
                </div>
            `);
        },
    
        templateSelection: function(data) {
            return data.text;
        }
    });

});
</script>
@endsection