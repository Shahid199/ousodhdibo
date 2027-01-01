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
            max-height: 400px;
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
    .brand-ui table[data-ui-grid="reports-purchase-suggestion"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-purchase-suggestion"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-purchase-suggestion"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-purchase-suggestion"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif


<div class="card">
    <div class="card mb-0">
        <div class="card-header">
            <div class="row mb-3">
                <div class="col-md-2">
                    <h4>Purchase Suggestion Report</h4>
                </div>
                <div class="col-md-2">
                <label>Supplier</label>
                <select id="supplier_id" class="form-control select2">
                    <option value="">All</option>
                    @foreach($suppliers as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
                <div class="col-md-2">
                    <label>Product</label>
                    <select id="product_id" class="form-control select2">
                        <option value="">All</option>
                        @foreach($products as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label>Date From</label>
                    <input type="date" id="date_from" class="form-control">
                </div>
                <div class="col-md-1">
                <label>Date To</label>
                <input type="date" id="date_to" class="form-control">
            </div>
                <div class="col-md-1">
                    <label>Min Qty</label>
                    <input type="number" id="min_qty" class="form-control">
                </div>
                <div class="col-md-1">
                <label>Shortage Only</label>
                <select id="shortage_only" class="form-control">
                    <option value="">All</option>
                    <option value="1">Yes</option>
                </select>
            </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button id="filter" class="btn btn-primary w-100">
                        <span class="btn-text">Filter</span>
                        <span class="btn-loader d-none">
                            <i class="fa fa-spinner fa-spin"></i> Loading...
                        </span>
                    </button>
                </div>
            </div>
            <div class="card-body p-0 m-height-max scrollbar">
                <table class="table table-striped mb-0 table-sticky" id="suggestionTable" style="width:100%" data-ui-grid="reports-purchase-suggestion">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Date</th>
                        <th>Supplier ID</th>
                        <th>Supplier</th>
                        <th>Product</th>
                        <th>Product Name</th>
                        <th>Company</th>
                        <th>Forecast (3d)</th>
                        <th>Required Qty</th>
                        <th>Shortage</th>
                        <th>Opening Stock</th>
                        <th>Price</th>
                        <th>Total</th>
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
$(function () {

    $('.select2').select2();

    var table = $('#suggestionTable').DataTable({
        scrollY: '600px',
        scrollCollapse: true,
        scroller: false,
        deferRender: true, 
        stateSave: false,
        processing: true,
        serverSide: false,
        paging:false,
        ordering: false,
        searching: false,
        pageLength: 1000, // rows per page
        select: false,
        exportOptions: {
            modifier: {
                page: 'all'
            }
        },
        ajax: {
            url: "{{ route('admin.reports.purchase_suggestion_data') }}",
            data: function (d) {
                d.supplier_id = $('#supplier_id').val();
                d.product_id = $('#product_id').val();
                d.date_from = $('#date_from').val();
                d.date_to = $('#date_to').val();
                d.shortage_only = $('#shortage_only').val();
                d.min_qty = $('#min_qty').val();
            }
        },
        
        columns: [
            { 
                data: null,
                render: function (data, type, row, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                },
                orderable: false,
                searchable: false
            },
            { data: 'suggestion_date' },
            { data: 'supplier_id' },
            { data: 'supplier_name' },
            { data: 'product_id' },
            { data: 'product_name' },
            { data: 'company' },
            { data: 'forecast_3_days' },
            { data: 'required_qty' },
            { data: 'shortage' },
            { data: 'opening_stock' },
            { data: 'purchase_price' },
            { data: 'total_amount' }
            
        ],
        order: [[1, 'asc']]
    });
    $('#filter').click(function () {
        let btn = $(this).html('<i class="fa fa-spinner fa-spin"></i>');
        table.ajax.reload(() => {
            btn.html('Filter');
        });
    });

});
</script>

@endsection