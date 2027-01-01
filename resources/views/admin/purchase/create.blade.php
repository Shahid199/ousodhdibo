@extends('layouts.admin')
@section('content')
    <style>
        /* Chrome, Safari, Edge, Opera */
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
.price-warning-row {
    background-color: #ffe6e6 !important;
    color: #d00000 !important;
    font-weight: 600;
}
.select2-results__option--highlighted.price-warning-row {
    background-color: #ffcccc !important;
    color: #d00000 !important;
}
.switch {
  position: relative;
  display: inline-block;
  width: 46px;
  height: 24px;
}
.switch input {display:none;}
.slider {
  position: absolute;
  cursor: pointer;
  top: 0; left: 0;
  right: 0; bottom: 0;
  background-color: #ccc;
  transition: .4s;
  border-radius: 34px;
}
.slider:before {
  position: absolute;
  content: "";
  height: 18px; width: 18px;
  left: 3px; bottom: 3px;
  background-color: white;
  transition: .4s;
  border-radius: 50%;
}
input:checked + .slider {
  background-color: #28a745;
}
input:checked + .slider:before {
  transform: translateX(22px);
}



        .productTable th,
        .productTable td {
            text-align: center;
            vertical-align: middle;
        }
        .productTable .purchase-toggle-cell {
            white-space: nowrap;
        }
        .productTable .purchase-toggle-cell .form-control {
            display: inline-block;
            width: 80px;
            text-align: center;
            vertical-align: middle;
        }
        .productTable .purchase-toggle-cell .switch {
            margin: 0 0 0 8px;
            vertical-align: middle;
        }

        /* Firefox */
        input[type=number] {
            -moz-appearance: textfield;
        }
    </style>
    <div class="row">
    <div class="col-lg-8 col-md-10 mx-auto">
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="m-0">Purchase Info</h4>
            </div>

            <div class="card-body">
                <div class="form-row">
                    <!-- Dates -->
                    <div class="form-group col-md-6">
                        <label for="dates">{{ trans('cruds.purchase.fields.dates') }}</label>
                        <input class="form-control date {{ $errors->has('dates') ? 'is-invalid' : '' }}" 
                               type="text" name="text" id="dates" 
                               value="{{ old('dates', date('Y-m-d')) }}" required>
                        @if ($errors->has('dates'))
                            <span class="text-danger">{{ $errors->first('dates') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.dates_helper') }}</span>
                    </div>

                    <!-- Voucher No -->
                    <div class="form-group col-md-6">
                        <label for="voucher_no">Voucher No</label>
                        <input class="form-control {{ $errors->has('voucher_no') ? 'is-invalid' : '' }}" 
                               type="text" name="voucher_no" id="voucher_no" 
                               value="{{ old('voucher_no', '') }}" required>
                        @if ($errors->has('voucher_no'))
                            <span class="text-danger">{{ $errors->first('voucher_no') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.trx_id_helper') }}</span>
                    </div>
                </div>

                <div class="form-row">
                <!-- Reference -->
                    <!--<div class="form-group col-md-6">-->
                    <!--    <label for="reference">Reference</label>-->
                    <!--    <input class="form-control {{ $errors->has('reference') ? 'is-invalid' : '' }}" -->
                    <!--           type="text" name="reference" id="reference" -->
                    <!--           value="{{ old('reference', '') }}">-->
                    <!--    @if ($errors->has('reference'))-->
                    <!--        <span class="text-danger">{{ $errors->first('reference') }}</span>-->
                    <!--    @endif-->
                    <!--</div>-->
                    
                    <div class="form-group col-md-6">
                        <label class="required" for="reference">Reference</label>
                        <select class="form-control select2 {{ $errors->has('reference') ? 'is-invalid' : '' }}"
                                name="reference" id="reference" required>
                            @foreach ($references as $id => $entry)
                                <option value="{{ $id }}" {{ old('reference') == $id ? 'selected' : '' }}>
                                    {{ $entry }}
                                </option>
                            @endforeach
                        </select>
                        @if ($errors->has('reference'))
                            <span class="text-danger">{{ $errors->first('reference') }}</span>
                        @endif
                    </div>

                    <!-- Supplier -->
                    <div class="form-group col-md-6">
                        <label class="required" for="supplier_id">{{ trans('cruds.purchase.fields.supplier_id') }}</label>
                        <select class="form-control select2 {{ $errors->has('supplier_id') ? 'is-invalid' : '' }}"
                                name="supplier_id" id="supplier_id" required>
                            @foreach ($suppliers as $id => $entry)
                                <option value="{{ $id }}" {{ old('supplier_id') == $id ? 'selected' : '' }}>
                                    {{ $entry }}
                                </option>
                            @endforeach
                        </select>
                        @if ($errors->has('supplier_id'))
                            <span class="text-danger">{{ $errors->first('supplier_id') }}</span>
                        @endif
                    </div>
                </div>

                <div class="form-row">
                    <!-- Received By -->
                    <div class="form-group col-md-6">
                        <label class="required" for="receiver_id">Received By</label>
                        <select class="form-control select2 {{ $errors->has('receiver_id') ? 'is-invalid' : '' }}"
                                name="receiver_id" id="receiver_id" required>
                            @foreach ($receivedBy as $id => $entry)
                                <option value="{{ $id }}" {{ "" == $id ? 'selected' : '' }}>
                                    {{ $entry }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Purchase Executive -->
                    <div class="form-group col-md-6">
                        <label class="required" for="executive_id">{{ trans('cruds.purchase.fields.purchase_executive') }}</label>
                        <select class="form-control select2 {{ $errors->has('user_id') ? 'is-invalid' : '' }}"
                                name="executive_id" id="executive_id" required>
                            @foreach ($users as $id => $entry)
                                <option value="{{ $id }}" {{ 1 == $id ? 'selected' : '' }}>
                                    {{ $entry }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

    <div class="row">
    <div class="col-lg-8 col-md-10 mx-auto">
        <div class="card mb-3">
            <div class="card-header">
                <h4 class="m-0">Fixed Information</h4>
            </div>

            <div class="card-body">
                <table class="table table-borderless align-middle">
                    <tbody>
                        <tr>
                            <td class="w-25"><label for="vatof">VatOn/Off</label></td>
                            <td class="w-50">
                                <input class="form-control" 
                                       type="number" min="0" step="0.01" name="vof" class="vof" id="vof" 
                                       value="17.40" required readonly>
                            </td>
                            <td class="text-center">
                                <label class="switch">
                                    <input type="checkbox" id="toggleVatof" checked>
                                    <span class="slider round"></span>
                                </label>
                            </td>
                        </tr>

                        <!-- Regular Discount -->
                        <tr>
                            <td class="w-25"><label for="rdisc">Regular Discount</label></td>
                            <td class="w-50">
                                <input class="form-control" 
                                       type="number" min="0" step="0.01" name="rdisc" class="rdisc" id="rdisc" 
                                       value="0.00" required readonly>
                            </td>
                            <td class="text-center">
                                <label class="switch">
                                    <input type="checkbox" id="toggleRdisc">
                                    <span class="slider round"></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <td class="w-25"><label for="sdisc">Special Discount</label></td>
                            <td class="w-50">
                                <input class="form-control" 
                                       type="number" min="0" step="0.01" name="sdisc" class="sdisc" id="sdisc" 
                                       value="0.00" required readonly>
                            </td>
                            <td class="text-center">
                                <label class="switch">
                                    <input type="checkbox" id="toggleSdisc">
                                    <span class="slider round"></span>
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <td class="w-25"><label for="sdisc">Pree Month Discount</label></td>
                            <td class="w-50">
                                <input class="form-control" 
                                       type="number" min="0" step="0.01" name="mposdisc" class="mpodisc" id="mpodisc" 
                                       value="0.00" required readonly>
                            </td>
                            <td class="text-center">
                                <label class="switch">
                                    <input type="checkbox" id="toggleMpodisc">
                                    <span class="slider round"></span>
                                </label>
                            </td>
                        </tr>

                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-header">
                    <h4 class="m-0">Purchase Products</h4>
                </div>
                <div class="input-group mb-1">
                    <div class="custom-file">
                        <input type="file" class="custom-file-input" id="inputFile">
                        <label class="custom-file-label" for="inputFile">Choose file</label>
                    </div>
                </div>

                <div class="card-body">

                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <!--<div class="input-group mb-1">-->
                                <!--    <div class="custom-file">-->
                                <!--        <input type="file" class="custom-file-input" id="inputFile">-->
                                <!--        <label class="custom-file-label" for="inputFile">Choose file</label>-->
                                <!--    </div>-->
                                <!--</div>-->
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
                            <div class="table-responsive">
                            <table class="table productTable table-blue">
                                <thead>
                                    <tr>
                                        <th>SL</th>
                                        <th>Product</th>
                                        <!--<th>Unite Type</th>-->
                                        <th>T.P.</th>
                                        <th>Quantity</th>
                                        <th>F.Quantity</th>
                                        <th>vat%</th>
                                        <!--<th>F.Disc%</th>-->
                                        <th>Total T.P.</th>
                                        <th>VAT Amount</th>
                                        <th>R.Disc%</th>
                                        <th>R.Disc. Amount.</th>
                                        <th>Net Value</th>
                                        <th>S.disc. Per</th>
                                        <th>S.disc. Value</th>
                                        <th>Pree disc. Value</th>
                                        <th>TK dis</th>
                                        <th>Final Val</th>
                                        <th>UPP</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>

                                </tbody>
                                <tfoot>
                                     <tr>
                                        <!--<th>Total</th>-->
                                        <td></td>
                                        <td></td>
                                        <td><input type="number" class="form-control border-0" id="tptotal" value="0.00"
                                                readonly></td>
                                        <td><input type="number" class="form-control border-0" id="quantitytotal" value="0"
                                                readonly></td>
                                        <td><input type="number" class="form-control border-0" id="freequantitytotal" value="0"
                                                readonly></td>
                                         <td></td>
                                         <td><input type="number" class="form-control border-0" id="totaltptotal" value="0.00"
                                                readonly></td>
                                        <td><input type="number" class="form-control border-0" id="vattotal" value="0.00"
                                                readonly></td>
                                        <td></td>
                                        <td><input type="number" class="form-control border-0" id="rdisctotal" value="0.00"
                                                readonly></td>
                                        <td><input type="number" class="form-control border-0" id="nettotal" value="0.00"
                                                readonly></td>
                                        <td></td>
                                        <td><input type="number" class="form-control border-0" id="sdisctotal" value="0.00"
                                                readonly></td>
                                        <td><input type="number" class="form-control border-0" id="mpodisctotal" value="0.00"
                                                readonly></td>
                                        <td></td>
                                        <td><input type="number" class="form-control border-0" id="finalvaltotal" value="0.00"
                                                readonly></td>
                                    </tr>
                                </tfoot>
                            </table>
                            </div>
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
    @include('admin.purchase.partials.product_picker_display')
    <script src="{{ asset('/js/app.js') }}"></script>
    <script type="text/javascript" src="{{ asset('/assets/js/jquery.blockUI.js') }}"></script>
    <script>
        $(function() {
            
            $("#product_id").select2({
                placeholder: "Select a Product",
                allowClear: true,
                templateSelection: function (data) {
                    return data.id ? purchaseProductName(data) : data.text;
                },
                escapeMarkup: function(markup) {
                    return markup;
                },
                // templateResult: function(data) {
                //     return data.text;
                // },
                templateResult: function (data) {
                    if (!data.id) return data.text;
                
                    let color = (data.unit_price >= data.sale_price) ? 'black' : 'inherit';
                
                    return purchaseProductLabel(data).css({
                        width: '100%',
                        padding: '6px 8px',
                        background: data.unit_price >= data.sale_price ? 'red' : 'transparent',
                        color: color
                    });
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
                let rdiscPer = parseFloat($('#rdisc').val()) || 0.00;
                let sdiscPer = parseFloat($('#sdisc').val()) || 0.00;
                // let rdiscValue = $("#rdisc").val() || "0.00";
                // console.log(rdiscPer);
                $(".productTable tbody").prepend(
                    "<tr>" +
                    '<td>' + (len + 1) + '</td>' +
                    '<td><input type="hidden" class="product_id form-control" value="' + e.params.data
                    .id + '">' + purchaseProductLabel(e.params.data).prop('outerHTML') + '</td>' +
                    // '<td class="mrp">' + e.params.data.unit_type + '</td>' 
                    '<td><input type="number" min="0" step="0.01" class="tp form-control" style="width:80px;" value="0.00"></td>' +
                    '<td><input type="number" pattern="[0-9]" class="quantity form-control" style="width:80px;" value="0"></td>' +
                    '<td><input type="number" pattern="[0-9]" class="free-quantity form-control" style="width:80px;" value="0"></td>' +
                    // '<td class="purchase-toggle-cell"><input type="number" step="0.01" class="vatPer form-control" id="vatPer" style="width:80px;" value="17.40" readonly><label class="switch mb-0"><input type="checkbox" class="vatToggle" id="vatToogle" unchecked><span class="slider round"></span></label></td>'+
                    '<td class="purchase-toggle-cell"><input type="number" step="0.01" class="vatPer form-control" style="width:80px;" value="' + ($('#toggleVatof').is(':checked') ? '17.40' : '0.00') + '" readonly><label class="switch mb-0"><input type="checkbox" class="vatToggle"><span class="slider round"></span></label></td>'+
                    '<td class="total_tp">0.00</td>' +
                    '<td class="vat">0.00</td>' +
                    // '<td class="rdiscpercent">'+ rdiscPer.toFixed(2) +'</td>' +
                    '<td class="purchase-toggle-cell"><input type="number" step="0.01" class="rdiscPer form-control" style="width:80px;" value="'+rdiscPer+'" readonly><label class="switch mb-0"><input type="checkbox" class="rdiscToggle" unchecked><span class="slider round"></span></label></td>'+
                    '<td class="rdiscamount">0.00</td>' +
                    '<td class="net-value">0.00</td>' +
                    '<td class="purchase-toggle-cell"><input type="number" step="0.01" class="sdiscPer form-control" style="width:80px;" value="'+sdiscPer+'" readonly><label class="switch mb-0"><input type="checkbox" class="sdiscToggle" unchecked><span class="slider round"></span></label></td>'+
                    '<td class="sdiscval">0.00</td>' +
                    '<td class="mpodiscval">0.00</td>' +
                    '<td><input type="number" step="0.01" min="0" class="tkDis form-control" style="width:80px;" value="0.00"></td>' +
                    '<td class="finalval">0.00</td>' +
                    '<td class="product_sub">0.00</td>' +
                    '<td><button class="btn btn-sm btn-danger delete-btn"><i class="fa fa-trash"></i></button></td>\n' +
                    "</tr>"
                );
                // calculation();
                $('.productTable tbody tr:first').find('.tp').focus();
            });
            $(document).on('focus', '.tp', function () {
                $(this).select();
            });
            $(document).on('keydown', '.vatPer, .net-value, .rdiscPer, .tkDis', function (e) {
                if (e.key === "Enter") {
                    e.preventDefault(); // Stop default form submit or jumping
            
                    // 🔥 Re-open Select2 dropdown
                    $('#product_id').select2('open');
            
                    // Optional: Clear previous selected value
                    $('#product_select').val(null).trigger('change');
                }
            });
            $(document).on('input', '.quantity, .tp, .vatPer, .free-quantity', function () {
                let row = $(this).closest('tr');
                recalcRow(row);
            });
            $("input#inputFile").on('change', function(e) {
                var fileName = e.target.files[0].name;
                $('.custom-file-label').html(fileName);
                $("select#product_id").prop("disabled", "disabled");
            });
            $(document).on("click", ".delete-btn", function() {
                $(this).closest("tr").remove();
                $("#product_id").val("");
                recalcAllRows();
                calculation();
            });
            $(document).on("click", "#submit", function() {
            var dates = $("#dates");
            var voucher_no = $("#voucher_no");
            var reference = $("#reference");
            var supplier_id = $("#supplier_id");
            var receiver_id = $("#receiver_id");
            var executive_id = $("#executive_id");
            var sdisc = parseFloat($("#sdisc").val()) || 0.00;
            var mpodisc = parseFloat($("#mpodisc").val()) || 0.00;;
            // var total = $("#total");
            let tptotal        = parseFloat($("#tptotal").val()) || 0.00;
            let quantitytotal  = parseFloat($("#quantitytotal").val()) || 0;
            let freeqtytotal   = parseFloat($("#freequantitytotal").val()) || 0;
            let totaltptotal   = parseFloat($("#totaltptotal").val()) || 0.00;
            let vattotal       = parseFloat($("#vattotal").val()) || 0.00;
            let rdisctotal     = parseFloat($("#rdisctotal").val()) || 0.00;
            let nettotal       = parseFloat($("#nettotal").val()) || 0.00;
            let sdisctotal     = parseFloat($("#sdisctotal").val()) || 0.00;
            let mpodisctotal   = parseFloat($("#mpodisctotal").val()) || 0.00;
            let finalvaltotal  = parseFloat($("#finalvaltotal").val()) || 0.00;
    
            var product = [];
            let file = $("input#inputFile")[0].files;
            var productCount = 0;
            $(".productTable tbody tr").each(function(index, value) {
                file = [];
                var currentRow = $(this);
                var obj = {};
                obj.product_id    = currentRow.find(".product_id").val();
                obj.tp            = currentRow.find(".tp").val();
                obj.quantity      = currentRow.find(".quantity").val();
                obj.free_quantity = currentRow.find(".free-quantity").val(); // fixed
                obj.vat_per       = parseFloat(currentRow.find(".vatPer").val()) || 0.00;
                obj.total_tp      = parseFloat(currentRow.find(".total_tp").text()) || 0.00;      // text cell
                obj.vat_amount    = parseFloat(currentRow.find(".vat").text()) || 0.00;           // text cell
                obj.rdisc_per     = parseFloat(currentRow.find(".rdiscPer").val()) || 0.00;
                obj.sdisc_per     = parseFloat(currentRow.find(".sdiscPer").val()) || 0.00;// fixed
                obj.rdisc_amount  = parseFloat(currentRow.find(".rdiscamount").text()) || 0.00;   // is input? use val() if input
                obj.net_value     = parseFloat(currentRow.find(".net-value").text()) || 0.00;     // fixed
                obj.sdisc_value   = parseFloat(currentRow.find(".sdiscval").text()) || 0.00;
                obj.mpodisc_value   = parseFloat(currentRow.find(".mpodiscval").text()) || 0.00;
                obj.final_value   = parseFloat(currentRow.find(".finalval").text()) || 0.00;
                obj.tk_dis_amount = parseFloat(currentRow.find(".tkDis").val()) || 0.00;
                obj.unit_price    = parseFloat(currentRow.find(".product_sub").text()) || 0.00;   // text cell
                product.push(obj);
                productCount++;
            });
            console.log(product);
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
            // console.log(reference.val());
            const fd = new FormData();
            fd.append('dates', dates.val());
            fd.append('voucher_no', voucher_no.val());
            fd.append('reference', reference.val());
            fd.append('supplier_id', supplier_id.val());
            fd.append('receiver_id', receiver_id.val());
            fd.append('executive_id', executive_id.val());
            // fd.append('amount', total.val());
            // fd.append('paid', total.val());
            fd.append("tptotal", tptotal);
            fd.append("quantitytotal", quantitytotal);
            fd.append("freeqtytotal", freeqtytotal);
            fd.append("totaltptotal", totaltptotal);
            fd.append("vattotal", vattotal);
            fd.append("rdisctotal", rdisctotal);
            fd.append("nettotal", nettotal);
            fd.append("sdisc", sdisc);
            fd.append("mpodisc", mpodisc);
            fd.append("sdisctotal", sdisctotal);
            fd.append("mpodisctotal", mpodisctotal);
            fd.append("finalvaltotal", finalvaltotal);
            if (file.length > 0 && productCount == 0) {
                fd.append('file', file[0]);
            }
            if (productCount > 0 && file.length == 0) {
                fd.append('products', JSON.stringify(product));
            }
            fd.append('_token', _token);
            console.log(fd);
            $.ajax({
                type: "POST",
                url: "{{ url('admin/purchase') }}",
                processData: false,
                contentType: false,
                data: fd,
                success: function(response) {
                    if (response["status"] === "success") {
                        toastr.success(response);
                        console.log(response);
                        window.location.href = "{{ route('admin.purchase.index') }}";
                    } else {
                        console.log(response);
                        toastr.error(response["message"])
                    }
                    $.unblockUI();
                }
            });
        });
            // document.addEventListener('change', function(e) {
            //     if(e.target && e.target.classList.contains('vatToggle')) {
            //         let toggle = e.target;
            //         let input = toggle.closest('td').querySelector('.vatPer');
            
            //         // Save current value if turning OFF
            //         if(!input.dataset.savedValue) input.dataset.savedValue = input.value;
            
            //         if(toggle.checked) {
            //             // ON: make writable and restore previous value
            //             input.readOnly = false;
            //             input.value = input.dataset.savedValue || '';
            //             input.focus();
            //         } else {
            //             // OFF: make readonly and set fixed 17.40
            //             input.dataset.savedValue = input.value; // remember typed value
            //             input.readOnly = true;
            //             input.value = "17.40";
            //         }
            //         recalcRow(toggle.closest('tr'));
            //     }
            // });
            
            document.addEventListener('change', function(e) {
            
                if(e.target && e.target.classList.contains('vatToggle')) {
            
                    let toggle = e.target;
                    let row = toggle.closest('tr');
                    let input = row.querySelector('.vatPer');
            
                    // Global VAT toggle
                    let vatOfToggle = document.getElementById('toggleVatof');
            
                    /*
                    |--------------------------------------------------------------------------
                    | Global VAT OFF
                    |--------------------------------------------------------------------------
                    */
            
                    if (vatOfToggle && !vatOfToggle.checked) {
            
                        input.readOnly = true;
                        input.value = "0.00";
            
                        recalcRow(row);
            
                        return;
                    }
            
            
                    /*
                    |--------------------------------------------------------------------------
                    | Global VAT ON
                    |--------------------------------------------------------------------------
                    */
            
                    // Save current value
                    if (!input.dataset.savedValue) {
                        input.dataset.savedValue = input.value;
                    }
            
            
                    if(toggle.checked) {
            
                        // Row VAT ON
                        input.readOnly = false;
            
                        input.value = input.dataset.savedValue || "17.40";
            
                        input.focus();
            
                    } else {
            
                        // Row VAT OFF
                        input.dataset.savedValue = input.value;
            
                        input.readOnly = true;
            
                        input.value = "17.40";
                    }
            
            
                    recalcRow(row);
                }
            });
            
            
            
// Handle row toggle changes
document.addEventListener('change', function(e) {
    if (e.target && e.target.classList.contains('rdiscToggle')) {
        let toggle = e.target;
        let input = toggle.closest('td').querySelector('.rdiscPer');

        if (toggle.checked) {
            // ON: editable by user, restore last typed value if any
            input.readOnly = false;
            input.value = input.dataset.savedValue || input.value; // restore previous user value
            input.focus();
        } else {
            // OFF: readonly, save current typed value before overwriting
            input.dataset.savedValue = input.value; // store user input
            input.readOnly = true;
            input.value = document.querySelector('#rdisc').value; // set to #rdisc
        }

        recalcRow(toggle.closest('tr'));
    }
});

// Handle #rdisc changes
document.querySelector('#rdisc').addEventListener('input', function(e) {
    let newVal = e.target.value;

    document.querySelectorAll('.rdiscToggle').forEach(function(toggle) {
        if (!toggle.checked) { // update only when toggle is OFF
            let input = toggle.closest('td').querySelector('.rdiscPer');
            input.value = newVal;
            recalcRow(toggle.closest('tr'));
        }
    });
});


// Handle row toggle changes
document.addEventListener('change', function(e) {
    if (e.target && e.target.classList.contains('sdiscToggle')) {
        let toggle = e.target;
        let input = toggle.closest('td').querySelector('.sdiscPer');

        if (toggle.checked) {
            // ON: editable by user, restore last typed value if any
            input.readOnly = false;
            input.value = input.dataset.savedValue || input.value; // restore previous user value
            input.focus();
        } else {
            // OFF: readonly, save current typed value before overwriting
            input.dataset.savedValue = input.value; // store user input
            input.readOnly = true;
            input.value = document.querySelector('#sdisc').value; // set to #rdisc
        }

        recalcRow(toggle.closest('tr'));
    }
});

// Handle #rdisc changes
document.querySelector('#sdisc').addEventListener('input', function(e) {
    let newVal = e.target.value;

    document.querySelectorAll('.sdiscToggle').forEach(function(toggle) {
        if (!toggle.checked) { // update only when toggle is OFF
            let input = toggle.closest('td').querySelector('.sdiscPer');
            input.value = newVal;
            recalcRow(toggle.closest('tr'));
        }
    });
});



            $("#sdisc, #mpodisc").on("input change", function () {
                recalcAllRows();
            });
            // $("#rdisc").on("input change", function () {
            //     let val = $(this).val() || 0;
            
            //     // Update all rdiscPer inputs in rows
            //     $(".rdiscPer").val(val);
            
            //     // Recalculate all rows
            //     recalcAllRows();
            // });
            $(document).on("input change", ".rdiscPer", function () {
                console.log($(this).val());
                recalcAllRows();
            });
            $(document).on("input change", ".sdiscPer", function () {
                console.log($(this).val());
                recalcAllRows();
            });
            $(document).on("input change", ".tkDis", function () {
                console.log($(this).val());
                recalcAllRows();
            });
        });
        setInterval(function () {
            $.get('/refresh-token', function (data) {
                $('meta[name="csrf-token"]').attr('content', data.token);
            });
        }, 300000); // 5 min
        function calculation() {
            let netvalue = 0.00;
            let tpvalue = 0.00;
            let quantityvalue = 0;
            let freequantityvalue = 0;
            let totaltpvalue = 0.00;
            let totalvat = 0.00;
            let rdiscvalue = 0.00;
            let sdiscvalue = 0.00;
            let mpodiscvalue = 0.00;
            let finalvalue = 0.00;
        
            $(".productTable tbody tr").each(function() {
                let netValue = parseFloat($(this).find(".net-value").text()) || 0;
                let finalValue = parseFloat($(this).find(".finalval").text()) || 0;
                let rdiscValue = parseFloat($(this).find(".rdiscamount").text()) || 0;
                let sdiscValue = parseFloat($(this).find(".sdiscval").text()) || 0;
                let mpodiscValue = parseFloat($(this).find(".mpodiscval").text()) || 0;
                let totalVat = parseFloat($(this).find(".vat").text()) || 0;
                let totalTpValue = parseFloat($(this).find(".total_tp").text()) || 0;// text cell, OK
                let tpValue = parseFloat($(this).find(".tp").val()) || 0;                  // input, use .val()
                let quantityValue = parseFloat($(this).find(".quantity").val()) || 0;      // input, use .val()
                let freeQuantityValue = parseFloat($(this).find(".free-quantity").val()) || 0; // input, use .val()
                
                netvalue += netValue;
                tpvalue += tpValue;
                quantityvalue += quantityValue;
                freequantityvalue += freeQuantityValue;
                totaltpvalue += totalTpValue;
                totalvat += totalVat;
                rdiscvalue += rdiscValue;
                sdiscvalue += sdiscValue;
                mpodiscvalue += mpodiscValue;
                finalvalue += finalValue;
            });
            
            $('#nettotal').val(netvalue.toFixed(2));
            $('#tptotal').val(tpvalue.toFixed(2));
            $('#quantitytotal').val(quantityvalue);
            $('#freequantitytotal').val(freequantityvalue);
            $('#totaltptotal').val(totaltpvalue.toFixed(2));
            $('#vattotal').val(totalvat.toFixed(2));
            $('#rdisctotal').val(rdiscvalue.toFixed(2));
            $('#sdisctotal').val(sdiscvalue.toFixed(2));
            $('#mpodisctotal').val(mpodiscvalue.toFixed(2));
            $('#finalvaltotal').val(finalvalue.toFixed(2));
            
        }
        function recalcRow(rowElem) {
            let row = $(rowElem);
            let quantity = parseFloat(row.find('.quantity').val()) || 0;
            let free_quantity = parseFloat(row.find('.free-quantity').val()) || 0;
            let tp = parseFloat(row.find('.tp').val()) || 0;
            let rdiscper = parseFloat(row.find('.rdiscPer').val()) || 0.00;
            let sdiscper = parseFloat(row.find('.sdiscPer').val()) || 0.00;
            let tkdis = parseFloat(row.find('.tkDis').val()) || 0.00;
            // let sdiscper = parseFloat($("#sdisc").val()) || 0.00;
            let mpodiscper = parseFloat($("#mpodisc").val()) || 0.00;
            // console.log(rdiscper);
            let ridscamount = (((parseFloat(rdiscper) * tp)/100) * quantity).toFixed(2);
            // Get VAT percentage from input
            let vatPer = parseFloat(row.find('.vatPer').val()) || 0.00;
            vatPer = vatPer / 100; // convert to decimal
            let total = (quantity * tp).toFixed(2); // string
            let vat = (Math.round((quantity * tp) * vatPer * 100) / 100).toFixed(2); // string
        
            // Convert back to number for addition
            let net_value = (parseFloat(total) + parseFloat(vat) - parseFloat(ridscamount)).toFixed(2);
            let sdiscval = ((parseFloat(net_value)*sdiscper)/100).toFixed(2);
            let net_minus_sdiscval = (parseFloat(net_value) - parseFloat(sdiscval)).toFixed(2);
            let mpodiscval = ((parseFloat(net_minus_sdiscval)*mpodiscper)/100).toFixed(2);
            let final_val = (parseFloat(net_value) - parseFloat(sdiscval) - parseFloat(mpodiscval) - parseFloat(tkdis)).toFixed(2);
            // let unit_price = quantity ? ((parseFloat(total) + parseFloat(vat) - parseFloat(ridscamount))/(quantity + free_quantity)).toFixed(2) : '0.00';
            // let unit_price = quantity ? (parseFloat(final_val) / (quantity + free_quantity)).toFixed(2):'0.00';
            let unit_price = quantity 
                ? Math.floor(parseFloat(final_val) / (quantity + free_quantity) * 100) / 100 
                : 0.00;
            
            unit_price = unit_price.toFixed(2); 
            row.find('.total_tp').text(total);
            row.find('.vat').text(vat);
            row.find('.rdiscamount').text(ridscamount);
            row.find('.sdiscval').text(sdiscval);
            row.find('.mpodiscval').text(mpodiscval);
            row.find('.net-value').text(net_value);
            row.find('.finalval').text(final_val);
            row.find('.product_sub').text(unit_price);
        
            calculation(); // your existing global calculation
        }
        function recalcAllRows() {
            $(".productTable tbody tr").each(function () {
                recalcRow(this);
            });
        }
        const toggleVatof = document.getElementById('toggleVatof');
        const input = document.getElementById('vof');
        
        function toggleVofInput() {
        
            if (toggleVatof.checked) {
        
                input.removeAttribute('readonly');
        
            } else {
        
                input.setAttribute('readonly', true);
        
            }
        }
        
        // Initially apply checked state
        toggleVofInput();
        
        // When checkbox changes
        toggleVatof.addEventListener('change', function () {
        
            toggleVofInput();
        
            if (this.checked) {
                input.value = "17.40";
                input.focus();
            }
        });
        
        document.getElementById('toggleRdisc').addEventListener('change', function () {
            let input = document.getElementById('rdisc');
            if (this.checked) {
                input.removeAttribute('readonly');
                input.value = ""; // Clear to let user enter
                input.focus();
            } else {
                input.setAttribute('readonly', true);
                // input.value = "0.00"; // Reset to default
            }
        });
        document.getElementById('toggleSdisc').addEventListener('change', function () {
            let input = document.getElementById('sdisc');
            if (this.checked) {
                input.removeAttribute('readonly');
                input.value = ""; // Clear to let user enter
                input.focus();
            } else {
                input.setAttribute('readonly', true);
                // input.value = "0.00"; // Reset to default
            }
        });
        document.getElementById('toggleMpodisc').addEventListener('change', function () {
            let input = document.getElementById('mpodisc');
            if (this.checked) {
                input.removeAttribute('readonly');
                input.value = ""; // Clear to let user enter
                input.focus();
            } else {
                input.setAttribute('readonly', true);
                // input.value = "0.00"; // Reset to default
            }
        });
    </script>
@endsection
