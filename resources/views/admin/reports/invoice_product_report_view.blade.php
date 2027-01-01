@extends('layouts.admin')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.datatables.net/scroller/2.2.0/css/scroller.dataTables.min.css">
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
    .brand-ui table[data-ui-grid="reports-invoice-product-report-view"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-invoice-product-report-view"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-invoice-product-report-view"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-invoice-product-report-view"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif


<div class="card">
    <div class="card mb-0">
        <div class="card-header">
            <div class="row mb-3">
                <div class="card-header col-md-2">
                    <h4>Invoice Product Report</h4>
                </div>
                <div class="col-md-2">
                    <label>Products</label>
                    <select class="form-control" name="product_id" id="product_id">
                        <option value="">All Products</option>
                        @foreach($products ?? [] as $product)
                            <option value="{{ $product->id }}">{{ $product->commercial_name }}</option>
                        @endforeach
                    </select>
                </div>
        
                <div class="col-md-1">
                    <label>Invoice ID</label>
                    <input type="text" id="invoice_id" class="form-control">
                </div>
                
                <div class="col-md-1">
                    <label>Purchase Price</label>
                    <select id="purchase_price" class="form-control">
                        <option value="1">Positive</option>
                        <option value="0.00">0.00</option>
                    </select>
                </div>
        
                <div class="col-md-2">
                    <label>From Date</label>
                    <input type="date" id="from_date" class="form-control">
                </div>
        
                <div class="col-md-2">
                    <label>To Date</label>
                    <input type="date" id="to_date" class="form-control">
                </div>
                
                <div class="col-md-1 d-flex align-items-end">
                    <button id="filterBtn" class="btn btn-primary w-100">
                        Filter
                    </button>
                </div>
            </div>
            <div class="card-body p-0 m-height-max scrollbar">
                <table id="reportTable" class="table table-striped mb-0 table-sticky invoice_report" style="width:100%" data-ui-grid="reports-invoice-product-report-view">
                    <thead class="table-head text-capitalize">
                        <tr>
                            <th>SL</th>
                            <th>Product</th>
                            <th>Product Id</th>
                            <th>Invoice</th>
                            <th>MRP</th>
                            <th>Discount</th>
                            <th>Discount Amount</th>
                            <th>Sale Price</th>
                            <th>Purchase Price</th>
                            <th>Ordered Quantity</th>
                            <th>Sales Quantity</th>
                            <th>Sales Amount</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>

@endsection


@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/scroller/2.2.0/js/dataTables.scroller.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2 on the product select
    $('#product_id').select2({
        placeholder: "Select a product",
        allowClear: true,
        width: '100%' // makes it responsive
    });
});
$(document).ready(function () {

    var dtOverrideGlobals = {
        scrollY: '600px',
        scrollCollapse: true,
        scroller: true,
        deferRender: true, 
        stateSave: false,
        processing: true,
        serverSide: true,
        ordering: false,
        searching: false,
        paging:true,
        pageLength: 1000, // rows per page
        select: false,
        ajax: {
            url: "{{ route('admin.reports.invoice_product_report') }}",
            data: function(d) {
                d.product_id = $('#product_id').val();
                d.invoice_id = $('#invoice_id').val();
                d.from_date = $('#from_date').val();
                d.purchase_price = $('#purchase_price').val();
                d.to_date = $('#to_date').val();
            }
        },
        // exportOptions: {
        //     modifier: {
        //         page: 'all'
        //     }
        // },
        columns:[
            { 
                data: null,
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                },
                orderable: false,
                searchable: false
            },
            { data: 'product_name' },
            { data: 'product_id' },
            { data: 'invoice_id' },
            { data: 'mrp' },
            { data: 'discount' },
            { data: 'discount_amount' },
            { data: 'sale_price' },
            { data: 'purchase_price' },
            { data: 'total_quantity' },
            { data: 'delivered_quantity' },
            { data: 'total_ordered' },
            { data: 'date' }
        ]
    };
    let table = $('.invoice_report').DataTable(dtOverrideGlobals);

    // FILTER BUTTON
    $('#filterBtn').click(function () {
        table.ajax.reload();
    });

});
</script>

@endsection