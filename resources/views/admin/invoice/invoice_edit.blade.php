@extends('layouts.admin')

<style>
    #invoiceTable tbody td {
        padding: 14px;
        vertical-align: middle;
    }

    #invoiceTable tbody td input {
        width: 100%;
        height: 40px;
        padding: 6px 8px;
        font-size: 18px;
        box-sizing: border-box;
    }

    /* Make table scroll horizontally on small screens */
    .table-responsive {
        overflow-x: auto;
    }

    /* Optional: sticky header for long tables */
    .table-sticky thead th {
        position: sticky;
        top: 0;
        background-color: #fff;
        z-index: 10;
    }
    #totals_section {
    position: sticky;
    bottom: 0;
    background: #fff;
    font-size: 18px;
    padding: 10px;
    z-index: 5;
}
</style>

@section('content')
<div class="container" style="max-width:100%;">
    <h4>Invoice Update:{{$id}}</h4>

    
    <div class="card">
            <!-- Table scrolls horizontally if wide -->
            <div class="card-body p-0 table-responsive" style="max-height:600px;">
                <input type="hidden" id="invoice_id" value="{{ $id }}">
                <table class="table table-striped mb-0 table-sticky" id="invoiceTable">
                    <thead class="text-capitalize">
                        <tr>
                            <th>Row ID</th>
                            <th>Product Id</th>
                            <th width="500">Product Name</th>
                            <th>MRP</th>
                            <th>Order Qty</th>
                            <th>Qty</th>
                            <th>Short</th>
                            <th>Return</th>
                            <!--<th>Deliver</th>-->
                            <th>Discount (%)</th>
                            <th>Sale Price</th>
                            <th>Purchase Price</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice as $key => $item)
                        <tr data-id="{{ $item->id }}">
                            <td>{{ $item->id }}</td>
                            
                            <td><input type="number" step="0.01" class="form-control product_id"
                                name="items[{{ $key }}][product_id]" value="{{ $item->product_id }}" readonly></td>
                            <td><input type="text" class="form-control product_name"
                                name="items[{{ $key }}][product_name]" value="{{ $item->commercial_name }}" readonly></td>
                            <td><input type="number" step="0.01" class="form-control mrp"
                                name="items[{{ $key }}][mrp]" value="{{ $item->mrp }}"></td>
                            <td><input type="number" class="form-control order_qty"
                                name="items[{{ $key }}][order_quantity]" value="{{ $item->total_quantity }}" readonly></td>
                            <td><input type="number" class="form-control qty"
                                name="items[{{ $key }}][total_quantity]" value="{{ $item->total_quantity - $item->short_quantity }}" readonly></td>
                            <td><input type="number" class="form-control qty"
                                name="items[{{ $key }}][short_quantity]" value="{{ $item->short_quantity }}" readonly></td>
                            <td><input type="number" class="form-control qty"
                                name="items[{{ $key }}][return_quantity]" value="{{ $item->return_quantity }}" readonly></td>
                        
                            <td><input type="number" step="0.01" class="form-control discount"
                                name="items[{{ $key }}][discount]" value="{{ $item->discount }}"></td>
                            <td><input type="number" step="0.01" class="form-control sale_price"
                                name="items[{{ $key }}][sale_price]" value="{{ $item->sale_price }}"></td>
                            <td><input type="number" step="0.01" class="form-control purchase_price"
                                name="items[{{ $key }}][purchase_price]" value="{{ $item->purchase_price }}"></td>
                            <td><input type="text" class="form-control total" readonly></td>
                            <td>
                                <button type="button" class="btn btn-success btn-sm updateRow">
                                    Update
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Totals section below table -->
        <div class="mt-2" id="totals_section">
            <input type="hidden" name="total_mrp" id="input_total_mrp">
            <input type="hidden" name="total_discount" id="input_total_discount">
            <input type="hidden" name="total_sale_price" id="input_total_sale_price">
            <input type="hidden" name="total_order_price" id="input_total_order_price">
            <div class="text-right">
                <p>Total MRP: <span id="total_mrp">0.00</span></p>
                <p>Total Discount: <span id="total_discount">0.00</span></p>
                <p><strong>Net Payable: <span id="net_payable">0.00</span></strong></p>
                <p><strong>Total Ordered: <span id="total_ordered">0.00</span></strong></p>
            </div>
        </div>
</div>
@endsection

@section('scripts')
<script>
$(document).ready(function () {

    function round2(num) {
        return parseFloat(num).toFixed(2);
    }

    function recalcRow(row) {
        let mrp = parseFloat(row.find('.mrp').val()) || 0;
        let qty = parseFloat(row.find('.qty').val()) || 0;
        let discount = parseFloat(row.find('.discount').val()) || 0;
        let sale_price = parseFloat(row.find('.sale_price').val()) || 0;

        // If MRP or Discount changed → update Sale Price
        if (row.data('changed') === 'mrp' || row.data('changed') === 'discount') {
            sale_price = mrp - (mrp * discount / 100);
            row.find('.sale_price').val(round2(sale_price));
        }

        // If Sale Price changed → update Discount
        if (row.data('changed') === 'sale_price') {
            if (mrp > 0) {
                discount = ((mrp - sale_price) / mrp) * 100;
                row.find('.discount').val(round2(discount));
            }
        }

        let total = sale_price * qty;
        row.find('.total').val(round2(total));

        row.removeData('changed');
    }

    function recalcTotals() {
        let totalMRP = 0;
        let totalOrdered = 0;
        let totalDiscount = 0;
        let net = 0;
    
        $('#invoiceTable tbody tr').each(function () {
            let row = $(this);
    
            let mrp = parseFloat(row.find('.mrp').val()) || 0;
            let qty = parseFloat(row.find('.qty').val()) || 0;
            let deliver_qty = parseFloat(row.find('.order_qty').val()) || 0;
            let sale_price = parseFloat(row.find('.sale_price').val()) || 0;
            console.log(deliver_qty);
            let rowMRP = mrp * qty;
            let rowSale = sale_price * qty;
            let ordered = sale_price *  deliver_qty;
            
            totalMRP += rowMRP;
            net += rowSale;
            totalDiscount += (rowMRP - rowSale);
            totalOrdered += ordered;
        });
    
        totalMRP = parseFloat(totalMRP).toFixed(2);
        totalDiscount = parseFloat(totalDiscount).toFixed(2);
        net = parseFloat(net).toFixed(2);
        totalOrdered = parseFloat(totalOrdered).toFixed(2);
    
        // UI
        $('#total_mrp').text(totalMRP);
        $('#total_discount').text(totalDiscount);
        $('#net_payable').text(net);
        $('#total_ordered').text(totalOrdered);
    
        // ✅ Hidden inputs (for backend)
        $('#input_total_mrp').val(totalMRP);
        $('#input_total_discount').val(totalDiscount);
        $('#input_total_sale_price').val(net);
        $('#input_total_order_price').val(totalOrdered);
    }

    // Events
    $(document).on('input', '.mrp', function () {
        let row = $(this).closest('tr');
        row.data('changed', 'mrp');
        recalcRow(row);
        recalcTotals();
    });

    $(document).on('input', '.discount', function () {
        let row = $(this).closest('tr');
        row.data('changed', 'discount');
        recalcRow(row);
        recalcTotals();
    });

    $(document).on('input', '.sale_price', function () {
        let row = $(this).closest('tr');
        row.data('changed', 'sale_price');
        recalcRow(row);
        recalcTotals();
    });

    // Initial load
    $('#invoiceTable tbody tr').each(function () {
        recalcRow($(this));
    });

    recalcTotals();

});


$(document).on('click', '.updateRow', function () {

    let btn = $(this);
    let row = btn.closest('tr');

    btn.prop('disabled', true).text('Updating...');

    let payload = {
        _token: "{{ csrf_token() }}",

        // ✅ এখন request থেকে আসবে
        invoice_id: $('#invoice_id').val(),

        id: row.data('id'),

        product_id: row.find('.product_id').val(),
        mrp: parseFloat(row.find('.mrp').val()) || 0.00,
        qty: parseFloat(row.find('.qty').val()) || 0.00,
        discount: parseFloat(row.find('.discount').val()) || 0.00,
        sale_price: parseFloat(row.find('.sale_price').val()) || 0.00,
        purchase_price: parseFloat(row.find('.purchase_price').val()) || 0.00,
        total: parseFloat(row.find('.total').val()) || 0,

        total_mrp: parseFloat($('#input_total_mrp').val()) || 0.00,
        total_discount: parseFloat($('#input_total_discount').val()) || 0.00,
        net_payable: parseFloat($('#input_total_sale_price').val()) || 0.00,
        total_order: parseFloat($('#input_total_order_price').val()) || 0.00
    };
    console.log($('#input_total_sale_price').val());
    $.ajax({
        url: "{{ route('admin.invoice.row_update') }}",
        method: "POST",
        data: payload,

        success: function (res) {
            if (res.status) {
                // recalcRow(row);
                // recalcTotals();
                console.log(res);
                btn.text('Updated').addClass('btn-secondary');

                setTimeout(() => {
                    btn.prop('disabled', false)
                       .text('Update')
                       .removeClass('btn-secondary');
                }, 1000);
            }
        },

        error: function () {
            alert('Update failed');
            btn.prop('disabled', false).text('Update');
        }
    });

});
</script>
@endsection