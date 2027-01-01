@extends('layouts.admin')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
@section('styles')
    <style>
        .bg-danger-light {
            background-color: #f8d7da;
        }
        .dt-button {
            background-color: #0d6efd; /* Bootstrap primary color */
            color: #fff;
            border: none;
            padding: 5px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 5px;
        }
        
        .dt-button:hover {
            background-color: #0b5ed7; /* Slightly darker on hover */
            color: #fff;
        }
        .negative-stock {
            background-color: #f8d7da !important; /* light red background */
            color: #721c24; /* dark red text */
        }
        table td, table th {
            font-size: 16px; /* Adjust size as needed */
        }
    
        /* Optional: increase padding to make it more readable */
        table td, table th {
            padding: 10px 8px;
        }
        .card-body {
            max-height: 500px;
            overflow-y: auto;
        }
        .content-page {
            padding: 0 15px 20px 15px;
            min-height: 90vh !important;
            margin-top: 60px;
        }
        .dropdown-menu {
            max-height: 300px;
            max-width:350px;
            overflow-y: auto;
        }
        .dropbtn{
            background-color:green;
        }
        /*.dataTables_filter {*/
        /*    position: sticky;*/
        /*    top: 20;*/
        /*    background: #fff;*/
        /*    z-index: 1050;*/
        /*    padding: 10px;*/
        /*}*/
        
        /*#dailyStockTable thead th {*/
        /*    position: sticky;*/
        /*    top: 0;*/
        /*    background: #fff;*/
        /*    z-index: 10;*/
        /*}*/
        .dropbtn:hover {background-color: red}
        .sticky-first {
          position: sticky;
          top: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
    </style>
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="reports-purchase-product-report"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-purchase-product-report"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-purchase-product-report"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-purchase-product-report"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif


<div class="card">
    <div class="card-header">
        <h4>Purchase Product Report</h4>
    </div>

    <div class="card-body">

        {{-- FILTER SECTION --}}
        <div class="row mb-3">

            <!--<div class="col-md-3">-->
            <!--    <label>Product</label>-->
            <!--    <select id="product_id" class="form-control">-->
            <!--        <option value="">All</option>-->
            <!--        @foreach($products ?? [] as $product)-->
            <!--            <option value="{{ $product->id }}">-->
            <!--                {{ $product->commercial_name }}-->
            <!--            </option>-->
            <!--        @endforeach-->
            <!--    </select>-->
            <!--</div>-->
            <div class="col-md-3">
                <select class="form-control {{ $errors->has('product_id') ? 'is-invalid' : '' }}"
                        name="product_id" id="product_id">
                    @if(!empty($query['product_id']))
                        @foreach($products ?? [] as $product)
                            <option value="{{ $product->id }}">
                                {{ $product->commercial_name }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>

            <div class="col-md-3">
                <label>Purchase ID</label>
                <input type="text" id="purchase_id" class="form-control">
            </div>

            <div class="col-md-3">
                <label>From Date</label>
                <input type="date" id="from_date" class="form-control">
            </div>

            <div class="col-md-3">
                <label>To Date</label>
                <input type="date" id="to_date" class="form-control">
            </div>

        </div>

        <button id="filterBtn" class="btn btn-primary mb-3">
            Filter
        </button>

        {{-- TABLE --}}
        <table id="reportTable" class="table table-striped mb-0 table-sticky" data-ui-grid="reports-purchase-product-report">
            <thead>
                <tr>
                    <th>SL</th>
                    <!--<th>ID</th>-->
                    <th>Product</th>
                    <th>Purchase</th>
                    <th>Qty</th>
                    <th>Free</th>
                    <th>Total Qty</th>
                    <th>TP</th>
                    <th>Total TP</th>
                    <th>VAT</th>
                    <th>R Disc</th>
                    <th>S Disc</th>
                    <th>MPO Disc</th>
                    <th>TK Disc</th>
                    <th>Final</th>
                    <th>Purchase Price</th>
                    <th>Date</th>
                </tr>
            </thead>
        </table>

    </div>
</div>

@endsection


@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script>
    let canExport = {{ auth()->user()->can('data_export') ? 'true' : 'false' }};
</script>
<script>

$(document).ready(function () {

    var table = $('#reportTable').DataTable({
        scrollY: '700px',
        scrollCollapse: true,
        scroller: true,
        processing: true,
        serverSide: true,
        ordering: false,
        searching:false,
        dom: canExport ? 'lBfrtip' : 'lfrtip',
        ajax: {
            url: "{{ route('admin.reports.purchase_product_report') }}",
            data: function (d) {
                d.product_id = $('#product_id').val();
                d.purchase_id = $('#purchase_id').val();
                d.from_date = $('#from_date').val();
                d.to_date = $('#to_date').val();
            }
        },
        exportOptions: {
            modifier: {
                page: 'all'
            }
        },
        columns: [
            {
                data: null,
                orderable: false,
                searchable: false,
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                }
            },
            { data: 'product_name' },
            { data: 'purchase_id' }, // <-- you used pu.id
            { data: 'quantity' },
            { data: 'free_quantity' },
            { data: 'total_quantity' },
            { data: 'tp' },
            { data: 'total_tp' },
            { data: 'vat_amount' },
            { data: 'rdisc_amount' },
            { data: 'sdisc_amount' },
            { data: 'mpodisc_amount' },
            { data: 'tk_dis_amount' },
            { data: 'final_amount' },
            { data: 'purchase_price' },
            { data: 'created_at' }
        ]
    });

    // FILTER BUTTON
    $('#filterBtn').click(function () {
        table.ajax.reload();
    });

});
</script>

@endsection