@extends('layouts.admin')
@section('content')

    <div class="card">
        <div class="card-header">
           <h4 class="m-0"> {{ trans('global.create') }} {{ trans('cruds.order.title_singular') }}</h4>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="order_date">Date</label>
                        <input class="form-control date {{ $errors->has('order_date') ? 'is-invalid' : '' }}"
                               type="text" name="order_date" id="order_date"
                               value="{{ old('order_date', date('Y-m-d')) }}" required>
                        @if($errors->has('shop'))
                            <span class="text-danger">{{ $errors->first('order_date') }}</span>
                        @endif
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label class="required" for="shop_id">{{ trans('cruds.order.fields.shop') }}</label>
                        <select class="form-control select2 {{ $errors->has('shop') ? 'is-invalid' : '' }}"
                                name="shop_id" id="shop_id" required></select>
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
                            <td>Total</td>
                            <td><input type="number" class="form-control subtotal border-0" value="0" readonly></td>
                        </tr>
                    </table>
                </div>
            </div>


            <div class="form-group">
                <button class="btn btn-success btn-block" id="submit" type="button">
                    <i class="fa fa-save"></i> Create Order
                </button>
            </div>
        </div>
    </div>

@endsection

@section('scripts')

    <script>
        $(function () {
            $("#shop_id").select2({
                placeholder: "Select a Shop",
                ajax: {
                    url: '{{ url('ajax/shop') }}',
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
                let updatedQuantity = 0;
                $(".productTable tbody tr").each(function (index) {
                    if (+$(this).find(".id").text() == e.params.data.id) {
                        updatedQuantity = +$(this).find(".product_quantity").val() + 1;
                        $(this).find(".product_quantity").val(updatedQuantity);
                    }
                });
                if (updatedQuantity == 0) {
                    let len = +$(".productTable tbody tr").length;
                    $(".productTable tbody").prepend(
                        "<tr>" +
                        '<td>' + (len + 1) + '</td>' +
                        '<td class="id">' + e.params.data.id + '</td>' +
                        '<td>' + e.params.data.text + '</td>' +
                        '<td class="mrp">' + e.params.data.mrp + '</td>' +
                        '<td class="discount">' + e.params.data.discount + '</td>' +
                        '<td class="sale_price">' + e.params.data.sale_price + '</td>' +
                        '<td><input type="number" class="product_quantity form-control" style="width:80px;" value="1" max="'+e.params.data.product_limits+'"></td>' +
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
                    $(this).find(".product_sub").text(product_sub.toFixed(2));
                    subtotal = subtotal + product_sub;
                });

                $('.subtotal').val(subtotal.toFixed(2));

            }

            $(document).on("click", ".delete-btn", function () {
                $(this).closest("tr").remove();
                calculation();
            });


            $(document).on("click", "#submit", function () {


                var order_date = $("#order_date");
                var shop_id = $("#shop_id");
                var amount = $(".subtotal");

                var product = [];
                var productCount = 0;
                $(".productTable tbody tr").each(function (index, value) {
                    var currentRow = $(this);
                    var obj = {};
                    obj.id = currentRow.find(".id").text();
                    obj.sale_price = currentRow.find(".sale_price").text();
                    obj.product_quantity = currentRow.find(".product_quantity").val();
                    obj.mrp = +currentRow.find(".mrp").text();
                    obj.discount = +currentRow.find(".discount").text();
                    product.push(obj);
                    productCount++;
                });


                if (order_date.val() == '') {
                    toastr.error('Order Date Not Be Empty');
                    order_date.css('border', '1px solid red');
                    return;
                }
                order_date.css('border', '1px solid #ced4da');


                // if (shop_id.val() == '') {
                //     toastr.error('Shop Should Not Be Empty');
                //     shop_id.closest('.form-group').find('.select2-selection').css('border', '1px solid red');
                //     return;
                // }
                // shop_id.closest('.form-group').find('.select2-selection').css('border', '1px solid #ced4da');
                
                   if (!shop_id.val()) {
                        toastr.error('Shop Should Not Be Empty');
                
                        shop_id.next('.select2-container')
                            .find('.select2-selection')
                            .css('border', '1px solid red');
                
                        shop_id.select2('open');
                        return;
                    }
                    shop_id.next('.select2-container')
                        .find('.select2-selection')
                        .css('border', '1px solid #ced4da');


                if (productCount == 0) {
                    toastr.error('Product Should Not Be Empty');
                    return;
                }
                $.ajax({
                    type: "POST",
                    url: '{{ url('admin/orders') }}',
                    data: {
                        'order_date': order_date.val(),
                        'shop_id': shop_id.val(),
                        'amount': amount.val(),
                        'products': product,
                        '_token': _token
                    },
                    success: function (response) {
                        if (response["status"] === "success") {
                            toastr.success(response["message"]);
                            window.location.href = "{{ route('admin.orders.index') }}";

                        } else {
                            toastr.error(response["message"])
                        }
                    }
                });

            });

        });
    </script>
@endsection
