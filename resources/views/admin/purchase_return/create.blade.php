@extends('layouts.admin')
@section('content')
    <style>
        .table-fixed-header thead th {
            position: sticky;
            top: 0;
            background-color: #eee; /* Or use your header color */
            color: #2c3e50;              /* Dark elegant text color */
            font-size: 16px;             /* Increased font size */
            font-weight: 600; 
            z-index: 10;
            padding: 12px; 
        }
        .table-fixed-header tbody td {
            font-size: 15px;              /* Increase font size */
            color: black;               /* Deep slate gray for elegance */
            padding: 10px 12px;           /* Add spacing for readability */
            border-bottom: 1px solid #ccc;
            vertical-align: middle;
        }
        .table-scroll {
            overflow-x: auto;
            overflow-y: auto;
            max-height: 600px;
        }
        .row-red {
            background-color: #f44336 !important;
            color: white !important;
        }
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
            /* Fix container height and vertical alignment */
        .select2-container--default .select2-selection--single {
            height: 38px; /* Matches Bootstrap's input height */
            display: flex;
            align-items: center;
            padding: 0 12px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            background-color: #fff;
        }
    
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 1.5;
            padding-left: 0;
            padding-right: 0;
            color: #212529;
            font-size: 14px;
        }
    
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100%;
            right: 8px;
        }
    </style>
    <div class="row">
        <div class="card-header">
            <button class="btn btn-sm btn-success" onclick="window.location.href='{{ route('admin.purchase_return.index') }}'">
                Back Purchase Return
            </button>
        </div>
        <div class="col-5 mx-auto">
                <div class="card">
                    <div class="card-header">
                        <h4 class="m-0">Purchase ID</h4>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                                <select class="select2 {{ $errors->has('purchase_id') ? 'is-invalid' : '' }}"
                                    name="purchase_id" id="purchase_id" required></select>
                            </div>
                            @if ($errors->has('purchase_id'))
                                <span class="text-danger">{{ $errors->first('purchase_id') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
        </div>
    </div>
    <div class="row">
        <!-- Column 1: Purchase Info -->
    
        <!-- Column 2: Purchase Products -->
        <div class="col-5">
            <div class="card">
                <div class="card-header">
                    <h4 class="m-0">Purchased Products</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-scroll">
                        <table class="table table-sm productTable table-fixed-header" id="purchase_info">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th><input type="text" class="form-control form-control-sm column-search" placeholder="Product Info" data-column="1"></th>
                                    <th>P.Q.</th>
                                    <th>Alr. Ret.</th>
                                    <th>Avail. Ret.</th>
                                    <th>P.A.</th>
                                    <th>T.P.A.</th>
                                    <th>MRP & dis</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    
        <!-- Column 3: (New content, e.g., Summary or Additional Info) -->
        <div class="col-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-start">
                <h4 class="m-0">Return Section</h4>
                <p style="text-align: right; font-size: 1rem; color: #006400;" class="m-0">
                    <strong>Total Return Value: <span id="total-return-value">0.00</span></strong>
                </p>
            </div>
                <div class="card-body">
                    <div class="table-responsive table-scroll">
                        <table class="table table-sm productTable table-fixed-header" id="additional-info">
                            <thead>
                                <tr>
                                    <th>SL</th>
                                    <th><input type="text" class="form-control form-control-sm column-search2" placeholder="Product Info" data-column="1"></th>
                                    <th>P.Q.</th>
                                    <th>Alr. Ret.</th>
                                    <th>Avail. Ret.</th>
                                    <th>P.A.</th>
                                    <th>T.P.A.</th>
                                    <th>MRP & dis</th>
                                    <th>R.Q.</th>
                                    <th>T.R.Q.</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                        <div class="text-center">
                            <button type="button" id="submit-return" class="btn btn-success mt-3">
                                Submit
                            </button>
                        </div>
                        <!--<button type="button" id="submit-return" class="btn btn-primary mt-3">Submit</button>-->
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@section('scripts')
<meta name="csrf-token" content="{{ csrf_token() }}">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!--<script src="{{ asset('/js/app.js') }}"></script>-->
<script type="text/javascript" src="{{ asset('/assets/js/jquery.blockUI.js') }}"></script>

<!--<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>-->

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

    function updateTotalReturnValue() {
        let total = 0;
    
        $('#additional-info tbody .return-amount').each(function () {
            total += parseFloat($(this).text()) || 0;
        });
    
        $('#total-return-value').text(total.toFixed(2));
    }
    $(document).on('input', '.return-qty', function () {
        let row = $(this).closest('tr');
        let $input = $(this);
        let qty = parseFloat($(this).val()) || 0;
        let price = parseFloat(row.find('.purchase-price').text()) || 0;
        let pq = parseFloat(row.find('.purchase-qty').text()) || 0;
        let rq = parseFloat(row.find('.already-ret').text()) || 0;
        if(qty<=(pq-rq)){
            let total = qty * price;
            row.find('.return-amount').text(total.toFixed(2));
        }else{
            row.find('.return-amount').text("0.00");
            $input.val(0);
            alert('Return quantity cannot exceed purchase quantity.');
        }
        updateTotalReturnValue(); 
    });
    $(document).ready(function () {
        $('.column-search').on('keyup', function () {
            const columnIndex = $(this).data('column');
            const searchText = $(this).val().toLowerCase();
    
            $('#purchase_info tbody tr').each(function () {
                const columnValue = $(this).find('td').eq(columnIndex).text().toLowerCase();
                if (columnValue.indexOf(searchText) === -1) {
                    $(this).hide();
                } else {
                    $(this).show();
                }
            });
        });
    });
    $(document).ready(function () {
        $('.column-search2').on('keyup', function () {
            const columnIndex = $(this).data('column');
            const searchText = $(this).val().toLowerCase();
    
            $('#additional-info tbody tr').each(function () {
                const columnValue = $(this).find('td').eq(columnIndex).text().toLowerCase();
                if (columnValue.indexOf(searchText) === -1) {
                    $(this).hide();
                } else {
                    $(this).show();
                }
            });
        });
    });
    
    let additionalIndex = 1;
    $(document).on('click', '.add-btn', function () {
        let button = $(this);
        let row = button.closest('tr');
        let productId = row.data('id');
        // Clone row for additional section
        let clone = row.clone();
        clone.find('td:last').before(`
            <td>
                <input type="number" min="0" class="form-control form-control-sm return-qty" value="0">
            </td>
            <td class="return-amount">0.00</td>
        `);
        clone.find('td:last').html(`
            <button class="btn btn-sm btn-danger remove-btn" data-id="${productId}">-</button>
        `);
        clone.find('td:first').text(additionalIndex++); // Update SL

        // Append to Additional Info
        $('#additional-info tbody').append(clone);

        // Disable plus button
        row.find('td').removeClass('table-fixed-header');
        row.addClass('row-red');
        button
            .removeClass('btn-success')
            .addClass('btn-secondary text-danger')
            .prop('disabled', true);
    });
    $(document).on('click', '.remove-btn', function () {
        let button = $(this);
        let productId = button.data('id');
    
        // Remove from Additional Info table
        button.closest('tr').remove();
    
        // Re-enable the corresponding plus button in Purchase Products table
        $('#purchase_info tr[data-id="' + productId + '"]')
            .removeClass('row-red')
            .find('.add-btn')
            .removeClass('btn-secondary text-danger') // remove disabled styles
            .addClass('btn-success')                   // add green button class
            .prop('disabled', false);                  // enable button
    
        // Recalculate SL in Additional Info table
        $('#additional-info tbody tr').each(function (index) {
            $(this).find('td:first').text(index + 1);
        });
    
        additionalIndex = $('#additional-info tbody tr').length + 1;
    });
    $('#submit-return').on('click', function () {
        let $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Submitting...');
        
        let formData = new FormData();
        hasError = false;
        
        $('#additional-info tbody tr').each(function (index) {
            let productId = $(this).find('.product_id').text();
            // productId = explode(productId,"\n");
            // productId = productId[0];
            productId = productId.match(/^\d+/)?.[0] || "";
            let qty = $(this).find('.return-qty').val();
            let amount = $(this).find('.return-amount').text();
            let purchasePrice = $(this).find('.purchase-price').text();
            let purchaseQty = $(this).find('.purchase-qty').text();
            let purchaseId = $('#purchase_id').val();
            let returnQty = $(this).find('.return-qty').val();
            if(returnQty == 0){
                alert("Error: " + productId +" return quantity field should not be 0");
                hasError = true;
                return false; 
            }
            let mds = $(this).find('.mds').text();
            let matches = mds.match(/\d+\.\d+/g);
            let mrp = matches[0];
            let discount = matches[1];
            let salePrice = matches[2];
            if (productId) {
                formData.append(`returns[${index}][product_id]`, productId);
                formData.append(`returns[${index}][qty]`, qty);
                formData.append(`returns[${index}][return_amount]`, amount);
                formData.append(`returns[${index}][purchase_price]`, purchasePrice);
                formData.append(`returns[${index}][purchase_qty]`, purchaseQty);
                formData.append(`returns[${index}][purchase_id]`, purchaseId);
                formData.append(`returns[${index}][return_qty]`, returnQty);
                formData.append(`returns[${index}][mrp]`, mrp);
                formData.append(`returns[${index}][discount]`, discount);
                formData.append(`returns[${index}][sale_price]`, salePrice);
            }
        });
        // for (let pair of formData.entries()) {
        //     console.log(pair[0] + ': ' + pair[1]);
        // }
        if (hasError) {
            $btn.prop('disabled', false).html('Submit');
            return;
        }
        // AJAX call OUTSIDE the loop, send ALL data at once
        $.ajax({
            url: "{{ route('admin.purchase_return.create') }}", // your Laravel route
            method: "POST",
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            success: function (res) {
                console.log(res);
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: 'Return submitted successfully.',
                    showConfirmButton: true
                }).then(() => {
                    // location.reload();
                     window.location.href = "{{ route('admin.purchase_return.index') }}";
                });
            },
            error: function (xhr) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: xhr.responseJSON?.message || 'Something went wrong while submitting the return.',
                    confirmButtonText: 'OK'
                });
                $btn.prop('disabled', false).html('Submit');
            }
        });
    });
    
    $(function () {
        $('#purchase_id').select2({
            placeholder: "Select a Purchase",
            allowClear: true,
            ajax: {
                url: "{{ url('ajax/purchase_id') }}",
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                processResults: function (data) {
                    return {
                        results: data // must be an array of { id, text }
                    };
                }
            }
        });
        $('#purchase_id').on('change', function () {
            $('#purchase_info tbody').html('');
            $('#additional-info tbody').html('');
            let purchaseId = this.value;
            if (purchaseId) {
                let _token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    
                $.ajax({
                    url: "{{ url('ajax/purchase_products') }}",
                    method: "POST",
                    data: { 
                        purchase_id: purchaseId
                    },
                    headers: {
                        'X-CSRF-TOKEN': _token
                    },
                    success: function (data) {
                        let rows = '';
                        let i = 1;
                        data.forEach(function (product) {
                            rows += `<tr data-id="${product.product_id}">
                                <td>${i}</td>
                                <td class="product_id">${product.product_id}<br>${product.product_name}<br>${product.product_company}<br>${product.product_form}</td>
                                <td class="purchase-qty">${product.purchase_qty}</td>
                                <td class="already-ret">${product.return_qty}</td>
                                <td>${product.purchase_qty-product.return_qty}</td>
                                <td class="purchase-price">${product.purchase_amount}</td>
                                <td>${product.total_purchase_amount}</td>
                                <td class="mds">MRP-${product.product_mrp}<br>Dis-${product.product_discount}<br>S.P.-${product.product_sale_price}</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-success add-btn" data-id="${product.product_id}">
                                        <i class="fa fa-plus"></i>
                                    </button>
                                </td>
                            </tr>`;
                            i++;
                        });
                        $('#purchase_info tbody').html(rows);
                    },
                    error: function (xhr) {
                        console.error("Error:", xhr.responseText);
                    }
                });
            } else {
                $('#productTable tbody').html('');
            }
        });
    });
</script>
@endsection
