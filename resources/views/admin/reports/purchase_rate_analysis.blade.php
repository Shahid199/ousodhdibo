@extends('layouts.admin')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.datatables.net/scroller/2.3.1/css/scroller.dataTables.min.css">

@section('styles')
  <style>
    table.dataTable {
        width: 100% !important;
    }
    
    .dataTables_scrollHeadInner,
    .dataTables_scrollHeadInner table {
        width: 100% !important;
    }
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
    .brand-ui table[data-ui-grid="reports-purchase-rate-analysis"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-purchase-rate-analysis"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-purchase-rate-analysis"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-purchase-rate-analysis"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

<div class="card mb-0">
    <div class="card-header">
        <div class="row align-items-center">
            <h4 class="col-lg-3 col-md-12">Purchase Rate Analysis</h4>
            <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                <div class="row mb-3">
    
                <div class="col-md-2">
                    <label>From Date</label>
                    <input type="date" id="from_date" class="form-control">
                </div>
    
                <div class="col-md-2">
                    <label>To Date</label>
                    <input type="date" id="to_date" class="form-control">
                </div>
    
                <div class="col-md-2">
                    <label>Product</label>
                    <select class="form-control" id="product_id"></select>
                </div>
    
                <div class="col-md-2">
                    <label>Company</label>
                    <select class="form-control" id="company_id"></select>
                </div>
    
                <div class="col-md-2">
                    <label>Supplier</label>
                    <select class="form-control" id="supplier_id"></select>
                </div>
    
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" id="filterBtn">
                        Filter
                    </button>
                </div>
    
            </div>
            </div>
            <div class="card-body p-0 m-height-max scrollbar">
                <table class="table table-striped mb-0 table-sticky" style="width:100%" id="summaryTable" data-ui-grid="reports-purchase-rate-analysis">
                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Date</th>
                            <th>Voucher</th>
                            <th>Supplier</th>
                            <th>Product</th>
                            <th>Company</th>
                            <th>MRP</th>
                            <th>Sale Price</th>
                            <th>Qty</th>
                            <th>Free Qty</th>
                            <th>Total Qty</th>
                            <th>Purchase Price</th>
                            <th>Previous Price</th>
                            <th>Price Difference</th>
                            <th>Different Percent</th>
                            <th>Total Amount</th>
                        </tr>
    
                    </thead>
    
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/scroller/2.3.1/js/dataTables.scroller.min.js"></script>

<script>

let canExport = {{ auth()->user()->can('data_export') ? 'true' : 'false' }};

$(document).ready(function () {

    /*
    ==========================================
    DEFAULT DATE
    ==========================================
    */

    $('#from_date').val('{{ date("Y-m-01") }}');
    $('#to_date').val('{{ date("Y-m-d") }}');

    /*
    ==========================================
    SELECT2
    ==========================================
    */

    let _token = "{{ csrf_token() }}";
    $("#product_id").select2({
        placeholder: "Select a Product",
        allowClear: false,
        escapeMarkup: function(markup) {
            return markup;
        },
        templateResult: function(data) {
            return data.text;
        },
        ajax: {
            url: "{{ url('ajax/search_products') }}",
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
    });

    $('#company_id').select2({
        placeholder: 'Select Company',
        allowClear: true,
        ajax: {
            url: '{{ url("ajax/manufacturingCompany") }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            processResults: function (data) {
                return {
                    results: data
                };
            }
        }
    });

    $('#supplier_id').select2({
        placeholder: 'Select Supplier',
        allowClear: true,
        ajax: {
            url: '{{ url("ajax/supplier") }}',
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            processResults: function (data) {
                return {
                    results: data
                };
            }
        }
    });

    /*
    ==========================================
    DATATABLE
    ==========================================
    */
    
    if ($.fn.DataTable.isDataTable('#summaryTable')) {
        $('#summaryTable').DataTable().clear().destroy();
    }

    let summaryTable = $('#summaryTable').DataTable({

        processing: true,
        serverSide: true,
    
        searching: true,
        ordering: false,
    
        scrollY: '500px',
        scrollX: true,
    
        scroller: true,
        deferRender: true,
    
        paging:true,
        // pagingType: "simple",
    
        responsive: false,
        scrollCollapse: false,
    
        pageLength: 1000,
    
        autoWidth: false,
        retrieve: true,
        dom: canExport ? 'lBfrtip' : 'lfrtip',
        ajax: {

            url: "{{ route('admin.reports.purchase_rate_analysis') }}",
            type: "GET",
            dataSrc: "data",

            data: function (d) {

                d.from_date = $('#from_date').val();
                d.to_date = $('#to_date').val();

                d.product_id = $('#product_id').val();
                d.company_id = $('#company_id').val();
                d.supplier_id = $('#supplier_id').val();
            }
        },

        columns: [
            {
                data: null,
                name: 'sl',
                orderable: false,
                searchable: false,
                render: function (data, type, row, meta) {
                    return meta.row + 1 + meta.settings._iDisplayStart; // Auto SL
                }
            },

            { data: 'dates' },
            { data: 'voucher_no' },
            { data: 'name' },
            { data: 'product_name' },
            { data: 'company_name' },
            { data: 'mrp' },
            { data: 'sale_price' },
            { data: 'quantity' },
            { data: 'free_quantity' },
            { data: 'total_quantity' },
            { data: 'purchase_price' },
            { data: 'previous_price' },
            { data: 'price_difference' },
            { data: 'difference_percent' },
            { data: 'final_amount' }
        ]

    });

    /*
    ==========================================
    FILTER
    ==========================================
    */

    $('#filterBtn').on('click', function () {

        summaryTable.ajax.reload();

    });

    /*
    ==========================================
    TABLE FIX
    ==========================================
    */

    function adjustTable() {
        summaryTable.columns.adjust();
        if (summaryTable.scroller) {
            summaryTable.scroller.measure();
        }
    }
    
    // after init
    summaryTable.on('init.dt draw.dt xhr.dt', function () {
        setTimeout(adjustTable, 50);
    });
    
    $(window).on('load resize', function () {
        setTimeout(adjustTable, 100);
    });

});

</script>

@endsection