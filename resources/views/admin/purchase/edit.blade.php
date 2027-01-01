@extends('layouts.admin')

@section('content')
<style>
/* ===== Table Responsive ===== */
.product-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.productTable {
    white-space: nowrap;
}

.productTable th,
.productTable td {
    vertical-align: middle;
    white-space: nowrap;
}

.productTable input {
    min-width: 80px;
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

/* ===== Switch ===== */
.switch {
    position: relative;
    display: inline-block;
    width: 46px;
    height: 24px;
}
.switch input { display:none; }
.slider {
    position: absolute;
    cursor: pointer;
    inset: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 34px;
}
.slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: #fff;
    transition: .4s;
    border-radius: 50%;
}
input:checked + .slider {
    background-color: #28a745;
}
input:checked + .slider:before {
    transform: translateX(22px);
}
</style>

<div class="row">
<div class="col-12">
<div class="card">
<div class="card-header">
    <h4>Edit Purchase</h4>
</div>

<div class="card-body">

{{-- ================= PURCHASE INFO ================= --}}
<div class="row mb-3">
    <div class="col-md-3">
        <label>Date</label>
        <input type="date" class="form-control" id="dates"
               value="{{ $purchase->dates }}">
    </div>

    <div class="col-md-3">
        <label>Voucher No</label>
        <input type="text" class="form-control" id="voucher_no"
               value="{{ $purchase->voucher_no }}">
    </div>
    
    <div class="col-md-3">
        <label>References</label>
        <input type="text" class="form-control" id="references"
               value="{{ $purchase->reference }}">
    </div>
    <div class="col-md-3">
        <label>Pre Month Discount</label>
        <input type="number" class="mpodisc_per form-control" id="mpodisc_per"
               value="{{ $purchase->mpodisc_per }}">
    </div>

    <div class="col-md-3">
        <label>Supplier</label>
        <select class="form-control select2" id="supplier_id">
            @foreach($suppliers as $id => $name)
                <option value="{{ $id }}"
                    {{ $purchase->supplier_id == $id ? 'selected' : '' }}>
                    {{ $name }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-md-3">
        <label>Purchase Executive</label>
        <select class="form-control select2" id="executive_id">
            @foreach($users as $id => $name)
                <option value="{{ $id }}"
                    {{ $purchase->executive_id == $id ? 'selected' : '' }}>
                    {{ $name }}
                </option>
            @endforeach
        </select>
    </div>
        <div class="col-md-3">
        <label>Received By</label>
        <select class="form-control select2" id="receiver_id">
            @foreach($users as $id => $name)
                <option value="{{ $id }}"
                    {{ $purchase->receiver_id == $id ? 'selected' : '' }}>
                    {{ $name }}
                </option>
            @endforeach
        </select>
    </div>
</div>

{{-- ================= PRODUCT SELECT ================= --}}
<!--<div class="form-group">-->
<!--    <label>Add Product</label>-->
<!--    <select class="form-control" id="product_id"></select>-->
<!--</div>-->

{{-- ================= PRODUCT TABLE ================= --}}
<div class="product-table-wrapper">
    <table class="table table-bordered productTable table-sm">
        <thead>
            <tr>
                <th>SL</th>
                <!--<th>Product</th>-->
                <th>Product ID</th>
                <th>TP</th>
                <th>Qty</th>
                <th>Free</th>
                <th>Total Qty</th>
                <th>Total TP</th>
                <th>VAT%</th>
                <th>VAT</th>
                <th>R%</th>
                <th>R Amt</th>
                <th>Net</th>
                <th>S%</th>
                <th>S Amt</th>
                <th>Pre Month</th>
                <th>TK</th>
                <th>Final</th>
                <th>UPP</th>
                <th></th>
            </tr>
        </thead>
    
        <tbody>
        @foreach($purchase->products as $i => $row)
        <tr>
            <td>{{ $i+1 }}</td>
            

            <td>
                <input type="number" class="product_id form-control" value="{{ $row->product_id }}">
            </td>
            
            <td><input type="number" class="tp form-control" value="{{ $row->tp }}"></td>
            <td><input type="number" class="quantity form-control" value="{{ $row->quantity }}"></td>
            <td><input type="number" class="free-quantity form-control" value="{{ $row->free_quantity }}"></td>
            <td><input type="number" class="total-quantity form-control" value="{{ $row->total_quantity }}" readonly></td>
            <td class="total_tp">{{ $row->total_tp }}</td>
            <td class="purchase-toggle-cell">
                <input type="number" class="vatPer form-control" value="{{ $row->vat_per }}">
                <!--<label class="switch mb-0">-->
                <!--    <input type="checkbox" class="vatToggle">-->
                <!--    <span class="slider"></span>-->
                <!--</label>-->
            </td>
            
            
            <td class="vat">{{ $row->vat_amount }}</td>
            
            <td class="purchase-toggle-cell">
                <input type="number" class="rdiscPer form-control" value="{{ $row->rdisc_per }}">
            <!--    <label class="switch mb-0">-->
            <!--        <input type="checkbox" class="rdiscToggle">-->
            <!--        <span class="slider"></span>-->
            <!--    </label>-->
            <!--</td>-->
            
            <td class="rdiscamount">{{ $row->rdisc_amount }}</td>
            <td class="net-value">{{ $row->net_value }}</td>
            
            <td class="purchase-toggle-cell">
                <input type="number" class="sdiscPer form-control" value="{{ $row->sdisc_per }}">
            <!--    <label class="switch mb-0">-->
            <!--        <input type="checkbox" class="sdiscToggle">-->
            <!--        <span class="slider"></span>-->
            <!--    </label>-->
            </td>
            
            <td class="sdiscval">{{ $row->sdisc_amount }}</td>
            <td class="mpodiscval">{{ $row->mpodisc_amount }}</td>
            <td><input type="number" class="tkDis form-control" value="{{ $row->tk_dis_amount }}"></td>
            <td class="finalval">{{ $row->final_value }}</td>
            
            <td class="product_sub">{{ $row->purchase_price }}</td>
            
            <td>
                <button class="btn btn-danger btn-sm delete-btn">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr class="bg-light font-weight-bold">
                <th colspan="2" class="text-right">Total</th>
            
                <th id="sum_tp">0.00</th>
                <th id="sum_qty">0</th>
                <th id="sum_free">0</th>
                <th id="sum_totalqty">0</th>
                
            
                <th id="sum_total_tp">0.00</th>
                <th></th>
                <th id="sum_vat">0.00</th>
            
                <th></th>
                <th id="sum_rdisc">0.00</th>
            
                <th id="sum_net">0.00</th>
            
                <th></th>
                <th id="sum_sdisc">0.00</th>
            
                <th id="sum_mpo">0.00</th>
            
                <th></th>
                <th id="sum_final">0.00</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="mt-3">
    <button class="btn btn-success btn-block" id="submit">
        Update Purchase
    </button>
</div>

</div>
</div>
</div>
</div>
@endsection
@section('scripts')
    @include('admin.purchase.partials.product_picker_display')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.blockUI/2.70/jquery.blockUI.min.js"></script>
<script>
function BlockUI(message = 'Processing, please wait...') {
    $.blockUI({
        message: `<div style="font-size:14px;font-weight:600;">${message}</div>`,
        css: {
            border: 'none',
            padding: '15px',
            backgroundColor: '#000',
            color: '#fff',
            borderRadius: '6px'
        },
        overlayCSS: {
            backgroundColor: '#000',
            opacity: 0.4,
            cursor: 'wait'
        }
    });
}

function UnblockUI() {
    $.unblockUI();
}
$(document).ready(function () {

    /* ================= SELECT2 PRODUCT ================= */
    $('#product_id').select2({
        placeholder: 'Select product',
        allowClear: true,
        escapeMarkup: markup => markup,
        templateSelection: data => data.id ? purchaseProductName(data) : data.text,
        templateResult: data => data.id ? purchaseProductLabel(data) : data.text,
        ajax: {
            url: "{{ url('ajax/products') }}",
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': _token },
            processResults: data => ({ results: data })
        }
    });

    /* ================= ADD PRODUCT ROW ================= */
    $('#product_id').on('select2:select', function (e) {

        let len = $('.productTable tbody tr').length + 1;

        $('.productTable tbody').prepend(`
        <tr>
            <td>${len}</td>
            <td>
                <input type="hidden" class="product_id" value="${e.params.data.id}">
                ${purchaseProductLabel(e.params.data).prop('outerHTML')}
            </td>
            <td><input type="number" class="tp form-control" value="0"></td>
            <td><input type="number" class="quantity form-control" value="0"></td>
            <td><input type="number" class="free-quantity form-control" value="0"></td>

            <td class="purchase-toggle-cell">
                <input type="number" class="vatPer form-control" value="17.40" readonly>
                <label class="switch mb-0">
                    <input type="checkbox" class="vatToggle">
                    <span class="slider"></span>
                </label>
            </td>
            
            <td class="total_tp">0.00</td>
            <td class="vat">0.00</td>

            <td class="purchase-toggle-cell">
                <input type="number" class="rdiscPer form-control" value="0" readonly>
                <label class="switch mb-0">
                    <input type="checkbox" class="rdiscToggle">
                    <span class="slider"></span>
                </label>
            </td>

            <td class="rdiscamount">0.00</td>
            <td class="net-value">0.00</td>

            <td class="purchase-toggle-cell">
                <input type="number" class="sdiscPer form-control" value="0" readonly>
                <label class="switch mb-0">
                    <input type="checkbox" class="sdiscToggle">
                    <span class="slider"></span>
                </label>
            </td>

            <td class="sdiscval">0.00</td>
            <td class="mpodiscval">0.00</td>
            <td><input type="number" class="tkDis form-control" value="0"></td>
            <td class="finalval">0.00</td>
            <td class="product_sub">0.00</td>

            <td>
                <button class="btn btn-danger btn-sm delete-btn">
                    <i class="fa fa-trash"></i>
                </button>
            </td>
        </tr>
        `);
    });

    /* ================= INPUT RECALC ================= */
    $(document).on(
        'input',
        '.tp,.quantity,.free-quantity,.vatPer,.rdiscPer,.sdiscPer,.tkDis',
        function () {
            recalcRow($(this).closest('tr'));
        }
    );

    /* ================= DELETE ROW ================= */
    $(document).on('click', '.delete-btn', function () {
        $(this).closest('tr').remove();
        recalcAll();
    });

    /* ================= SWITCH TOGGLE LOGIC ================= */
    $(document).on('change', '.vatToggle', function () {
        let row = $(this).closest('tr');
        let input = row.find('.vatPer');
        input.prop('readonly', !this.checked);
        recalcRow(row);
    });

    $(document).on('change', '.rdiscToggle', function () {
        let row = $(this).closest('tr');
        let input = row.find('.rdiscPer');
        input.prop('readonly', !this.checked);
        recalcRow(row);
    });

    $(document).on('change', '.sdiscToggle', function () {
        let row = $(this).closest('tr');
        let input = row.find('.sdiscPer');
        input.prop('readonly', !this.checked);
        recalcRow(row);
    });
    /* ================= MPO DISCOUNT CHANGE ================= */
    $('#mpodisc_per').on('input', function () {
        let mpoPer = parseFloat($(this).val()) || 0;
    
        $('.productTable tbody tr').each(function () {
            let net = parseFloat($(this).find('.net-value').text()) || 0;
            let mpoVal = (net * mpoPer) / 100;
            $(this).find('.mpodiscval').text(mpoVal.toFixed(2));
        });
    
        // Recalculate final values based on new MPO discount
        $('.productTable tbody tr').each(function () {
            let row = $(this);
            recalcRow(row);
        });
    });


    /* ================= CALCULATION ================= */
    function recalcRow(row) {

        let qty   = +row.find('.quantity').val() || 0;
        let free  = +row.find('.free-quantity').val() || 0;
        let mpo   = parseFloat(row.find('.mpodiscval').text()) || 0;
        let totalQty = qty + free;
    
        let tp    = +row.find('.tp').val() || 0;
    
        let vatP  = (+row.find('.vatPer').val() || 0) / 100;
        let rPer  = +row.find('.rdiscPer').val() || 0;
        let sPer  = +row.find('.sdiscPer').val() || 0;
        let tk    = +row.find('.tkDis').val() || 0;
        
    
        /* ===== BASED ON TOTAL QTY ===== */
        let total = qty * tp;
        let vat   = total * vatP;
        let rAmt  = (total * rPer) / 100;
        let net   = total + vat - rAmt;
        let sAmt  = (net * sPer) / 100;
        // let final = net - sAmt - tk;
        let final = net - sAmt - tk - mpo;
        let upp   = totalQty ? final / totalQty : 0;
    
        row.find('.total-quantity').val(totalQty);
        row.find('.total_tp').text(total.toFixed(2));
        row.find('.vat').text(vat.toFixed(2));
        row.find('.rdiscamount').text(rAmt.toFixed(2));
        row.find('.net-value').text(net.toFixed(2));
        row.find('.sdiscval').text(sAmt.toFixed(2));
        row.find('.finalval').text(final.toFixed(2));
        row.find('.product_sub').text(upp.toFixed(2));
    
        recalcColumnTotals();
    }

    
    
    function recalcColumnTotals() {

        let totals = {
            tp: 0,
            qty: 0,
            free: 0,
            totalqty: 0,
            total_tp: 0,
            vat: 0,
            rdisc: 0,
            net: 0,
            sdisc: 0,
            mpo: 0,
            tk: 0,
            final: 0,
            upp: 0
        };
    
        $('.productTable tbody tr').each(function () {
    
            let qty  = +$(this).find('.quantity').val() || 0;
            let free = +$(this).find('.free-quantity').val() || 0;
            let totalQty = qty + free;
    
            totals.tp        += +$(this).find('.tp').val() || 0;
            totals.qty       += qty;
            totals.free      += free;
            totals.totalqty  += totalQty;
    
            totals.total_tp  += parseFloat($(this).find('.total_tp').text()) || 0;
            totals.vat       += parseFloat($(this).find('.vat').text()) || 0;
            totals.rdisc     += parseFloat($(this).find('.rdiscamount').text()) || 0;
            totals.net       += parseFloat($(this).find('.net-value').text()) || 0;
            totals.sdisc     += parseFloat($(this).find('.sdiscval').text()) || 0;
            totals.mpo       += parseFloat($(this).find('.mpodiscval').text()) || 0;
            totals.tk        += +$(this).find('.tkDis').val() || 0;
            totals.final     += parseFloat($(this).find('.finalval').text()) || 0;
        });
    
        $('#sum_tp').text(totals.tp.toFixed(2));
        $('#sum_qty').text(totals.qty);
        $('#sum_free').text(totals.free);
        $('#sum_totalqty').text(totals.totalqty);
        $('#sum_total_tp').text(totals.total_tp.toFixed(2));
        $('#sum_vat').text(totals.vat.toFixed(2));
        $('#sum_rdisc').text(totals.rdisc.toFixed(2));
        $('#sum_net').text(totals.net.toFixed(2));
        $('#sum_sdisc').text(totals.sdisc.toFixed(2));
        $('#sum_mpo').text(totals.mpo.toFixed(2));
        $('#sum_tk').text(totals.tk.toFixed(2));
        $('#sum_final').text(totals.final.toFixed(2));
    
        /* weighted average UPP */
        let avgUpp = totals.totalqty ? totals.final / totals.totalqty : 0;
        $('#sum_upp').text(avgUpp.toFixed(2));
    }



    function recalcAll() {
        $('.productTable tbody tr').each(function () {
            recalcRow($(this));
        });
    }

    recalcAll();

    /* ================= SUBMIT ================= */
    function getAmountFromText(selector) {
        return (parseFloat($(selector).text()) || 0.00).toFixed(2);
    }
    function getAmountFromVal(selector) {
        return (parseFloat($(selector).val()) || 0.00).toFixed(2);
    }
    $('#submit').click(function () {
        recalcAll();
        let products = [];

        $('.productTable tbody tr').each(function () {
        
        // console.log(index, $(this).find('.product_id').val());
            // console.log(i, $(this).find('.product_id').val());
            products.push({
                product_id: parseInt($(this).find('.product_id').val()),
                // product_id: pid,
                tp: $(this).find('.tp').val() || 0.00,
                total_tp: $(this).find('.total_tp').text() || 0.00,
                quantity: $(this).find('.quantity').val() || 0,
                free_quantity: $(this).find('.free-quantity').val() || 0,
                total_quantity:$(this).find('.total-quantity').val() || 0,
                vat_per: parseFloat($(this).find('.vatPer').val()).toFixed(2) || 0.00,
                vat_amount:parseFloat($(this).find('.vat').text()).toFixed(2) || 0.00,
                rdisc_per: parseFloat($(this).find('.rdiscPer').val()).toFixed(2) ?? 0.00,
                rdisc_amount: parseFloat($(this).find('.rdiscamount').text()).toFixed(2) || 0.00,
                sdisc_per: parseFloat($(this).find('.sdiscPer').val()).toFixed(2) || 0.00,
                sdisc_amount: parseFloat($(this).find('.sdiscval').text()).toFixed(2) || 0.00,
                mpodisc_amount:parseFloat($(this).find('.mpodiscval').text()).toFixed(2) || 0.00,
                tk_dis_amount: parseFloat($(this).find('.tkDis').val()).toFixed(2) || 0.00,
                purchase_price: parseFloat($(this).find('.product_sub').text()).toFixed(2) || 0.00,
                net_value:parseFloat($(this).find('.net-value').text()).toFixed(2) || 0.00,
                final_amount:parseFloat($(this).find('.finalval').text()).toFixed(2) || 0.00,
                
                    // product_id: $(this).find('.product_id').val(),
                    // tp: tp.toFixed(2),
                    // total_tp: total.toFixed(2),
                    // quantity: qty,
                    // free_quantity: free,
                    // total_quantity: totalQty,
                    // vat_per: parseFloat($(this).find('.vatPer').val()).toFixed(2),
                    // vat_amount: vat.toFixed(2),
                    // rdisc_per: parseFloat($(this).find('.rdiscPer').val()).toFixed(2),
                    // rdisc_amount: rdisc.toFixed(2),
                    // sdisc_per: parseFloat($(this).find('.sdiscPer').val()).toFixed(2),
                    // sdisc_amount: sdisc.toFixed(2),
                    // mpodisc_amount: mpo.toFixed(2),
                    // tk_dis_amount: tk.toFixed(2),
                    // purchase_price: upp.toFixed(2), // ✅ SAFE & ALWAYS PRESENT
                    // net_value: net.toFixed(2),
                    // final_amount: final.toFixed(2),
            });
        });
        console.log(products);
        
        //  console.log((parseFloat($('#mpodisc_per').val()) || 0.00).toFixed(2));
        $.ajax({ 
            // url:route('admin.purchase.update', $purchase->id) }}",
            url: "{{ route('admin.purchase.update', ['purchase' => $purchase->id]) }}",
            type:'PUT',
            data:{
                _token: _token,
                _method: 'PUT',
                dates: $('#dates').val(),
                voucher_no: $('#voucher_no').val(),
                reference: $('#reference').val(),
                supplier_id: $('#supplier_id').val(),
                executive_id: $('#executive_id').val(),
                receiver_id: $('#receiver_id').val(),
                quantity_total: parseFloat($('#sum_qty').text()) || 0,
                free_quantity_total: parseFloat($('#sum_free').text()) || 0,
                tp_total: getAmountFromText('#sum_tp'),
                total_tp_total: getAmountFromText('#sum_total_tp'),
                vat_total: getAmountFromText('#sum_vat'),
                rdisc_total: getAmountFromText('#sum_rdisc'),
                net_total: getAmountFromText('#sum_net'),
                sdisc_total: getAmountFromText('#sum_sdisc'),
                mpodisc_total: getAmountFromText('#sum_mpo'),
                mpodisc_per: parseFloat((parseFloat($('#mpodisc_per').val()) || 0.00).toFixed(2)),
                final_val_total: getAmountFromText('#sum_final'),
                products: JSON.stringify(products),
                traditional: true, 
            }, beforeSend: function () {
                BlockUI('Saving purchase, updating stock...');
            }, success: function () {
                    window.location.href = "{{ route('admin.purchase.index') }}";
                    // toastr.success('Purchase updated successfully');
            },  error: function () {
                    UnblockUI();
                    alert('Something went wrong. Please try again.');
            }
        });
    });
});

</script>
@endsection

