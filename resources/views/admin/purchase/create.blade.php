@extends('layouts.admin')
@section('content')
    <style>
        /* Chrome, Safari, Edge, Opera */
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Firefox */
        input[type=number] {
            -moz-appearance: textfield;
        }
    </style>
    <div class="row">

        <div class="col-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="m-0">Purchase Info</h4>
                </div>

                <div class="card-body">

                    <div class="form-group">
                        <label for="trx_id">{{ trans('cruds.purchase.fields.dates') }}</label>
                        <input class="form-control date {{ $errors->has('dates') ? 'is-invalid' : '' }}" type="text"
                            name="text" id="dates" value="{{ old('dates', date('Y-m-d')) }}" required>
                        @if ($errors->has('dates'))
                            <span class="text-danger">{{ $errors->first('dates') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.dates_helper') }}</span>
                    </div>
                    <div class="form-group">
                        <label for="trx_id">Voucher No</label>
                        <input class="form-control {{ $errors->has('trx_id') ? 'is-invalid' : '' }}" type="text"
                            name="voucher_no" id="voucher_no" value="{{ old('voucher_no', '') }}" required>
                        @if ($errors->has('voucher_no'))
                            <span class="text-danger">{{ $errors->first('voucher_no') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.trx_id_helper') }}</span>
                    </div>
                    <div>
                        <label for="trx_id">Reference</label>
                        <input class="form-control {{ $errors->has('reference') ? 'is-invalid' : '' }}" type="text"
                            name="reference" id="reference" value="{{ old('reference', '') }}">
                        @if ($errors->has('reference'))
                            <span class="text-danger">{{ $errors->first('reference') }}</span>
                        @endif
                    </div>
                    <div class="form-group">
                        <label class="required" for="supplier_id">{{ trans('cruds.purchase.fields.supplier_id') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('supplier_id') ? 'is-invalid' : '' }}"
                                name="supplier_id" id="supplier_id" required>
                                @foreach ($suppliers as $id => $entry)
                                    <option value="{{ $id }}" {{ old('supplier_id') == $id ? 'selected' : '' }}>
                                        {{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($errors->has('supplier_id'))
                            <span class="text-danger">{{ $errors->first('supplier_id') }}</span>
                        @endif
                    </div>

                    <div class="form-group">
                        <label class="required" for="supplier_id">Received By</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('receiver_id') ? 'is-invalid' : '' }}"
                                name="receiver_id" id="receiver_id" required>
                                @foreach ($receivedBy as $id => $entry)
                                    <option value="{{ $id }}" {{ "" == $id ? 'selected' : '' }}>
                                        {{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="required"
                            for="supplier_id">{{ trans('cruds.purchase.fields.purchase_executive') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('user_id') ? 'is-invalid' : '' }}"
                                name="executive_id" id="executive_id" required>
                                @foreach ($users as $id => $entry)
                                    <option value="{{ $id }}" {{ 1 == $id ? 'selected' : '' }}>
                                        {{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        <div class="col-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="m-0">Purchase Products</h4>
                </div>

                <div class="card-body">

                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <div class="input-group mb-1">
                                    <div class="custom-file">
                                        <input type="file" class="custom-file-input" id="inputFile">
                                        <label class="custom-file-label" for="inputFile">Choose file</label>
                                    </div>
                                </div>
                                <label class="required" for="product_id">Products</label>
                                <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                                    <select class="form-control {{ $errors->has('shop') ? 'is-invalid' : '' }}"
                                        name="product_id" id="product_id"></select>
                                    <span class="input-group-addon btn btn-light">
                                        <span class="input-group-text"><a href="{{ url('admin/products/create') }}"
                                                target="_blank">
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
                                        <th>Product Name</th>
                                        <th>Unite Type</th>
                                        <th>Quantity</th>
                                        <th>Unite Purchase Price</th>
                                        <th>Amount</th>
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
                                    <th>Total</th>
                                    <td><input type="number" class="form-control border-0" id="total" value="0"
                                            readonly></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="form-group">
                        <button class="btn btn-success btn-block" id="submit" type="button">
                            Save Purchase
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@section('scripts')
    <script src="{{ asset('/js/app.js') }}"></script>
    <script type="text/javascript" src="{{ asset('/assets/js/jquery.blockUI.js') }}"></script>
    <script>
        $(function() {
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
                    url: "{{ url('ajax/products') }}",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': _token
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                }
            }).trigger("change").on("select2:select", function(e) {
                let len = +$(".productTable tbody tr").length;
                $(".productTable tbody").prepend(
                    "<tr>" +
                    '<td>' + (len + 1) + '</td>' +
                    '<td><input type="hidden" class="product_id form-control" value="' + e.params.data
                    .id + '">' + e.params.data.text + '<br>' + e.params.data.id + '</td>' +
                    '<td class="mrp">' + e.params.data.unit_type + '</td>' +
                    '<td><input type="number" pattern="[0-9]" class="quantity form-control" style="width:80px;" value=""></td>' +
                    '<td><input type="number" class="purchase_price form-control" style="width:80px;" value=""></td>' +
                    '<td class="product_sub">0</td>' +
                    '<td><button class="btn btn-sm btn-danger delete-btn"><i class="fa fa-trash"></i></button></td>\n' +
                    "</tr>"
                );
                calculation();
            });
            $(document).on('change', '.quantity', function(e) {
                let quantity = +$(this).val().replace('e|+|-', '');
                $(this).val(quantity);
                calculation();
            });

            $(document).on("change", ".purchase_price", function() {
                let purchase_price = +$(this).val().replace('e|+|-', '');
                $(this).val(purchase_price)
                calculation();
            });


            calculation();

            function calculation() {

                let subtotal = 0;
                $(".productTable tbody tr").each(function(index) {
                    let product_sub = +$(this).find(".quantity").val() * (+$(this).find(".purchase_price")
                        .val());
                    $(this).find(".product_sub").text(product_sub.toFixed(2));
                    subtotal = subtotal + product_sub;
                });
                $('#total').val(subtotal.toFixed(2));
            }


            $("input#inputFile").on('change', function(e) {
                var fileName = e.target.files[0].name;
                $('.custom-file-label').html(fileName);
                $("select#product_id").prop("disabled", "disabled");
            });

            $(document).on("click", ".delete-btn", function() {
                $(this).closest("tr").remove();
                calculation();
            });


            $(document).on("click", "#submit", function() {


                var dates = $("#dates");
                var voucher_no = $("#voucher_no");
                var reference = $("#reference");
                var supplier_id = $("#supplier_id");
                var receiver_id = $("#receiver_id");
                var executive_id = $("#executive_id");
                var total = $("#total");

                var product = [];
                let file = $("input#inputFile")[0].files;
                var productCount = 0;
                $(".productTable tbody tr").each(function(index, value) {
                    file = [];
                    var currentRow = $(this);
                    var obj = {};
                    obj.id = currentRow.find(".product_id").val();
                    obj.quantity = currentRow.find(".quantity").val();
                    obj.purchase_price = currentRow.find(".purchase_price").val();
                    product.push(obj);
                    productCount++;
                });

                if (dates.val() == '') {
                    toastr.error('Purchase Date Not Be Empty');
                    dates.css('border', '1px solid red');
                    return;
                }
                dates.css('border', '1px solid #ced4da');


                if (supplier_id.val() == '') {
                    toastr.error('Shop Should Not Be Empty');
                    supplier_id.closest('.form-group').find('.select2-selection').css('border',
                        '1px solid red');
                    return;
                }
                supplier_id.closest('.form-group').find('.select2-selection').css('border',
                    '1px solid #ced4da');


                if (receiver_id.val() == '') {
                    toastr.error('Receiver Not Be Empty');
                    receiver_id.closest('.form-group').find('.select2-selection').css('border',
                        '1px solid red');
                    return;
                }
                receiver_id.closest('.form-group').find('.select2-selection').css('border',
                    '1px solid #ced4da');

                if (executive_id.val() == '') {
                    toastr.error('Executive Not Be Empty');
                    executive_id.closest('.form-group').find('.select2-selection').css('border',
                        '1px solid red');
                    return;
                }
                executive_id.closest('.form-group').find('.select2-selection').css('border',
                    '1px solid #ced4da');


                if (productCount == 0 && file.length == 0) {
                    toastr.error('Product Should Not Be Empty');
                    return;
                }

                $.blockUI();
                console.log(reference.val());
                const fd = new FormData();
                fd.append('dates', dates.val());
                fd.append('voucher_no', voucher_no.val());
                fd.append('reference', reference.val());
                fd.append('supplier_id', supplier_id.val());
                fd.append('receiver_id', receiver_id.val());
                fd.append('executive_id', executive_id.val());
                fd.append('amount', total.val());
                fd.append('paid', total.val());
                if (file.length > 0 && productCount == 0) {
                    fd.append('file', file[0]);
                }
                if (productCount > 0 && file.length == 0) {
                    fd.append('products', JSON.stringify(product));
                }
                fd.append('_token', _token);
                $.ajax({
                    type: "POST",
                    url: "{{ url('admin/purchase') }}",
                    processData: false,
                    contentType: false,
                    data: fd,
                    // data: {
                    //     'dates': dates.val(),
                    //     'voucher_no': voucher_no.val(),
                    //     'supplier_id': supplier_id.val(),
                    //     'receiver_id': receiver_id.val(),
                    //     'executive_id': executive_id.val(),
                    //     'amount': total.val(),
                    //     'paid': total.val(),
                    //     'products': product,
                    //     'file': file,
                    //     '_token': _token
                    // },
                    success: function(response) {
                        if (response["status"] === "success") {
                            toastr.success(response["message"]);
                            window.location.href = "{{ route('admin.purchase.index') }}";
                        } else {
                            toastr.error(response["message"])
                        }
                        $.unblockUI();

                    }
                });

            });


        });
    </script>
@endsection
