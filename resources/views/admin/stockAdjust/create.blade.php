@extends('layouts.admin')
@section('content')

<div class="card">
    <div class="card-header">
        Create  Stock Adjust
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.stock-adjust.store") }}">
            @csrf
            <div class="form-group">
                <label class="required" for="title">Adjust Date</label>
                <input class="form-control date {{ $errors->has('date') ? 'is-invalid' : '' }}" type="text" name="date" id="date" value="{{ old('date', '') }}" required>
            </div>
            <div class="form-group">
                <label class="required" for="title">Adjust Type</label>
                <select name="stockAdjustType" id="stockAdjustType" class="form-control">
                    <option value="IN">IN</option>
                    <option value="OUT">OUT</option>
                </select>
            </div>
            <div class="form-group">
                <label class="required" for="title">Product Name</label>
                <select class="form-control {{ $errors->has('shop') ? 'is-invalid' : '' }}" name="product_id" id="product_id"></select>
            </div>
            <div class="form-group">
                <label class="required" for="title">Current Stock</label>
                <input class="form-control {{ $errors->has('currentStock') ? 'is-invalid' : '' }}" type="text" name="currentStock" id="currentStock" value="{{ old('currentStock', '') }}" disabled readonly>
            </div>
            <div class="form-group">
                <label class="required" for="title">Quantity</label>
                <input class="form-control {{ $errors->has('quantity') ? 'is-invalid' : '' }}" type="text" name="quantity" id="quantity" value="{{ old('quantity', '') }}" required>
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
            $("#product_id").select2({
                placeholder: "Select a Product",
                allowClear: true,
                escapeMarkup: function(markup) {
                    return markup;
                },
                templateResult: function(data) {
                    return data.text;
                },
                ajax: {
                    url: '{{ url('ajax/products') }}',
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
                $('#currentStock').val(e.params.data.real_stock.quantity);
            });
        });
    </script>
@endsection
