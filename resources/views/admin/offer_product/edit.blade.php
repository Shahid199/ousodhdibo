@extends('layouts.admin')

@section('content')
<div class="card">
    <div class="card-header">
        Edit Offer Product
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.offer_product.update", $offerProduct->id) }}">
            @csrf
            @method('PUT')

            {{-- Product Dropdown --}}
            <div class="form-group">
                <label class="required">Product</label>
                <select name="product_id" id="product_id" class="form-control select2">
                    <option value="">Please Select</option>

                    @foreach($product as $item)
                        <option value="{{ $item->id }}"
                            data-mrp="{{ $item->mrp }}"
                            data-price="{{ $item->sale_price }}"
                            data-discount="{{ $item->discount }}"
                            {{ old('product_id', $offerProduct->product_id) == $item->id ? 'selected' : '' }}>

                            {{ optional($item->product_forms)->name }}
                            {{ $item->commercial_name }}
                            ({{ $item->box_size }} {{ $item->unit_type }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Offer Rate --}}
            <div class="form-group">
                <label>Offer Rate</label>
                <input type="number" step="0.01" name="offer_rate" id="offer_rate"
                       class="form-control offer_rate"
                       value="{{ old('offer_rate', $offerProduct->offer_price) }}">
            </div>

            {{-- Offer Discount --}}
            <div class="form-group">
                <label>Offer Discount</label>
                <input type="number" step="0.01" name="offer_discount"
                       class="form-control offer_discount"
                       value="{{ old('offer_discount', $offerProduct->offer_discount) }}">
            </div>

            {{-- Status --}}
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="0" {{ old('status', $offerProduct->status) == 0 ? 'selected' : '' }}>
                        Inactive Product
                    </option>
                    <option value="1" {{ old('status', $offerProduct->status) == 1 ? 'selected' : '' }}>
                        Previous Rate
                    </option>
                </select>
            </div>

            {{-- Disable Status --}}
            <div class="form-group">
                <label>Disable Status</label>
                <select name="disable_status" class="form-control">
                    <option value="1" {{ old('disable_status', $offerProduct->disable_status) == 1 ? 'selected' : '' }}>
                        Active
                    </option>
                    <option value="0" {{ old('disable_status', $offerProduct->disable_status) == 0 ? 'selected' : '' }}>
                        Inactive
                    </option>
                </select>
            </div>

            {{-- Offer Type --}}
            @php
                $offerType = old('offer_type', $offerProduct->offer_quantity ? 'quantity' : 'date');
            @endphp

            <div class="form-group">
                <label>Offer Type:</label><br>

                <input type="radio" name="offer_type" value="quantity"
                    {{ $offerType == 'quantity' ? 'checked' : '' }}>
                <label>Offer Quantity</label>

                <input type="radio" name="offer_type" value="date"
                    {{ $offerType == 'date' ? 'checked' : '' }}>
                <label>Date Offer</label>
            </div>

            {{-- Quantity --}}
            <div class="form-group offer_quantity_group">
                <label>Offer Quantity</label>
                <input type="number" name="offer_quantity" id="offer_quantity"
                       class="form-control"
                       value="{{ old('offer_quantity', $offerProduct->offer_quantity) }}">
            </div>

            {{-- Date --}}
            <div class="form-group offer_date_group">
                <label>Start Date</label>
                <input type="date" name="start_date" id="start_date"
                       class="form-control"
                       value="{{ old('start_date', optional($offerProduct->start_date)->format('Y-m-d')) ?? null }}">

                <label>End Date</label>
                <input type="date" name="end_date" id="end_date"
                       class="form-control"
                       value="{{ old('end_date', optional($offerProduct->end_date)->format('Y-m-d')) ?? null }}">
            </div>

            <button class="btn btn-primary">Update</button>
        </form>
    </div>
</div>
@endsection
@section('scripts')
@parent
<script>
$(function () {

    function toggleOfferFields() {
        let type = $('input[name="offer_type"]:checked').val();

        if(type === 'quantity') {
            $('#offer_quantity').prop('disabled', false).prop('required', true);
            $('#start_date, #end_date').prop('disabled', true).prop('required', false);
        } else {
            $('#offer_quantity').prop('disabled', true).prop('required', false);
            $('#start_date, #end_date').prop('disabled', false).prop('required', true);
        }
    }

    toggleOfferFields();
    $('input[name="offer_type"]').on('change', toggleOfferFields);

    // Date validation
    let today = new Date().toISOString().split('T')[0];
    $('#start_date').attr('min', today);

    $('#start_date').on('change', function() {
        let start = $(this).val();
        $('#end_date').attr('min', start);

        if ($('#end_date').val() < start) {
            $('#end_date').val('');
        }
    });

    // Offer discount auto calc
    $(document).on('input', '.offer_rate', function () {
        let offer_price = parseFloat($(this).val()) || 0;
        let selected = $('#product_id').find(':selected');
        let mrp = parseFloat(selected.data('mrp')) || 0;

        if (mrp > 0) {
            let discount = ((mrp - offer_price) / mrp) * 100;
            $('.offer_discount').val(discount.toFixed(2));
        }
    });

    // Select2
    $('#product_id').select2({
        templateResult: function(data) {
            if (!data.id) return data.text;

            let el = $(data.element);

            return $(`
                <div>
                    <strong>${data.text}</strong><br>
                    MRP: ${el.data('mrp')}<br>
                    Sale Price: ${el.data('price')}<br>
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