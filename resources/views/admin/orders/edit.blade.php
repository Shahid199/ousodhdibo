@extends('layouts.admin')
@section('content')
<div class="card w-75 m-auto">
    <div class="card-header">
        <h4 class="m-0">
            {{ trans('global.edit') }} {{ trans('cruds.order.title_singular') }}
        </h4>
        </div>

    <div class="card-body">
        <form method="POST" action="{{ route("admin.orders.update", [$order->id]) }}" enctype="multipart/form-data">
            @method('PUT')
            @csrf

            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="order_date">Date</label>
                        <input class="form-control date {{ $errors->has('order_date') ? 'is-invalid' : '' }}"
                               type="text" name="order_date" id="order_date"
                               value="{{ old('order_date', $order->order_date) }}" required>
                        @if($errors->has('shop'))
                            <span class="text-danger">{{ $errors->first('order_date') }}</span>
                        @endif
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="shop_id">{{ trans('cruds.order.fields.shop') }}</label>
                        <select class="form-control select2 {{ $errors->has('shop') ? 'is-invalid' : '' }}"
                                name="shop_id" id="shop_id" required>
                            @foreach($shops as $id => $entry)
                                <option value="{{ $id }}" {{ (old('shop_id') ? old('shop_id') : $order->customer->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                            @endforeach
                        </select>
                        @if($errors->has('shop'))
                            <span class="text-danger">{{ $errors->first('shop') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.order.fields.shop_helper') }}</span>
                    </div>
                </div>

            </div>


            <div class="row">
                <div class="col-12">
                    <div class="form-group">
                        <label class="required" for="product_id">Products</label>
                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control {{ $errors->has('shop') ? 'is-invalid' : '' }}" name="product_id" id="product_id"></select>
                            <span  class="input-group-addon btn btn-light">
                                <span class="input-group-text"><a href="{{ url('admin/products/create') }}" target="_blank">
                                        <i class="fa fa-plus"></i></a>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <table class="table productTable table-blue">
                        <thead>
                        <tr>
                            <th>SL</th>
                            <th>Product Code</th>
                            <th>Product Name</th>
                            <th>MRP</th>
                            <th>Discount</th>
                            <th>Sale Price</th>
                            <th>Quantity</th>
                            <th>Net Payable</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>

                        @php
                            $subTotal = 0;
                            @endphp
                        @foreach($order->products as $key=>$product)
                            <tr>
                                <td>{{ $key+1 }}</td>
                                <td class="id">{{ $product->product->id }}</td>
                                <td>{{ $product->product->commercial_name }}</td>
                                <td class="mrp">{{ $product->product->mrp }}</td>
                                <td class="discpunt">{{ $product->product->discount }}</td>
                                <td class="sale_price">{{ $product->price }}</td>
                                <td><input type="number" class="product_quantity form-control" style="width:80px;" value="{{ $product->quantity }}"></td>
                                <td class="product_sub">{{ $product->price*$product->quantity }}</td>
                                <td><button class="btn btn-sm btn-danger delete-btn"><i class="fa fa-trash"></i></button></td>
                            </tr>
                            @php
                                $subTotal = $subTotal + ($product->price*$product->quantity );
                            @endphp
                        @endforeach

                        </tbody>
                    </table>
                </div>

            </div>

            <div class="row">
                <div class="col-8">

                </div>
                <div class="col-4">
                    <table class="table">
                        <tr>
                            <th>Sub Total</th>
                            <td><input type="number" class="form-control subtotal border-0" value="{{ $subTotal }}" readonly></td>
                        </tr>
                        <tr>
                            <th>Discount</th>
                            <td><input type="number" class="form-control discount" value="0"></td>
                        </tr>
                        <tr>
                            <th>Round (-)</th>
                            <td><input type="number" class="form-control round" value="0"></td>
                        </tr>
                        <tr>
                            <th>Net Amount</th>
                            <td><input type="number" class="form-control total border-0" name="amount" id="amount"
                                       value="0" readonly></td>
                        </tr>
                    </table>
                </div>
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
        $(function () {
            $("#product_id").select2({
                placeholder: "Select a Product",
                allowClear: true,
                templateResult: function (state) {
                    if (!state.id) {
                        return state.text;
                    }
                    var $state = $(
                        '<span><img width="60px" src="' +
                        state.image +
                        '" class="img-flag" /> ' +
                        state.text +
                        "</span>"
                    );
                    return $state;
                },
                ajax: {
                    url: '{{ url('admin/orders/products') }}',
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
                let updatedQuantity = 0;
                $(".productTable tbody tr").each(function (index) {
                    if (+$(this).find(".id").text() == e.params.data.id) {
                        updatedQuantity = +$(this).find(".product_quantity").val() + 1;
                        $(this).find(".product_quantity").val(updatedQuantity);
                    }
                });
                if (updatedQuantity == 0) {
                    let len = +$(".productTable tbody tr").length;
                    $(".productTable tbody").append(
                        "<tr>" +
                        '<td>' + (len + 1) + '</td>' +
                        '<td class="id">' + e.params.data.id + '</td>' +
                        '<td>' + e.params.data.text + '</td>' +
                        '<td class="mrp">' + e.params.data.mrp + '</td>' +
                        '<td class="discpunt">' + e.params.data.discount + '</td>' +
                        '<td class="sale_price">' + e.params.data.sale_price + '</td>' +
                        '<td><input type="number" class="product_quantity form-control" style="width:80px;" value="1"></td>' +
                        '<td class="product_sub">' + e.params.data.sale_price + '</td>' +
                        '<td><button class="btn btn-sm btn-danger delete-btn"><i class="fa fa-trash"></i></button></td>\n' +
                        "</tr>"
                    );
                }
                calculation();
            });


            $(document).on("change", ".product_quantity", function () {
                calculation();
            });
            calculation();

            function calculation() {

                let subtotal = 0;
                let discount = +$(".discount").val();
                let round = +$(".round").val();

                $(".productTable tbody tr").each(function (index) {
                    let product_sub = +$(this).find(".product_quantity").val() * (+$(this).find(".sale_price").text());
                    $(this).find(".product_sub").text(product_sub);
                    subtotal = subtotal + product_sub;
                });

                $('.subtotal').val(subtotal);


                subtotal = +subtotal - (discount + round);
                $('.total').val(subtotal);
            }

            $(document).on("click", ".delete-btn", function () {
                $(this).closest("tr").remove();
                calculation();
            });
        });
    </script>
@endsection
