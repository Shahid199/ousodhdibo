@extends('layouts.admin')

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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
        .dropbtn:hover {background-color: red}
        .sticky-first {
          position: sticky;
          top: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }

        
        #summaryTable td,
        #summaryTable th {
            white-space: normal !important;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
    </style>
@endsection

@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="reports-order-activity"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-order-activity"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-order-activity"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-order-activity"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

<div class="card">
    <div class="card mb-0">
        <div class="card-header">
            <h4>Order Activity Report</h4>
        </div>
    
        <!-- ================= FILTER ================= -->
        <div class="row mb-3">
            <div class="col-md-2">
                <label>From Date</label>
                <input type="date" id="from_date" class="form-control">
            </div>
    
            <div class="col-md-2">
                <label>To Date</label>
                <input type="date" id="to_date" class="form-control">
            </div>
    
            <!--<div class="col-md-2">-->
            <!--    <label>Shop ID</label>-->
            <!--    <input type="text" id="shop_id" class="form-control">-->
            <!--</div>-->
            
            <div class="col-md-2">
                <label>Shop</label>
                <select class="form-control {{ $errors->has('shop_id') ? 'is-invalid' : '' }}" name="shop_id" id="shop_id" required></select>
            </div>
    
            <!--<div class="col-md-2">-->
            <!--    <label>Zone</label>-->
            <!--    <input type="text" id="zone_id" class="form-control">-->
            <!--</div>-->
            <div class="col-md-2">
                <label>Zone</label>
                <select class="form-control {{ $errors->has('zone_id') ? 'is-invalid' : '' }}" name="zone_id" id="zone_id" required></select>
            </div>
    
            <!--<div class="col-md-2">-->
            <!--    <label>Area</label>-->
            <!--    <input type="text" id="area_id" class="form-control">-->
            <!--</div>-->
            
            <div class="col-md-2">
                <label>Area</label>
                <select class="form-control {{ $errors->has('area_id') ? 'is-invalid' : '' }}" name="area_id" id="area_id" required></select>
            </div>
    
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" id="filterBtn">Filter</button>
            </div>
        </div>
    
        <!-- ================= TABLE ================= -->
        <div class="card-body p-0 m-height-max scrollbar">
            <table  class="table table-striped mb-0 table-sticky" style="width:100%" id="summaryTable" data-ui-grid="reports-order-activity">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Shop</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Creation Time</th>
                        <th>Zone name</th>
                        <th>Area Name</th>
                        <th>Created Person</th>
                        <th>Created Person Phone</th>
                        <th>First Order</th>
                        <th>Last Order</th>
                        <th>Invoice Amount</th>
                        <th>Total Invoices</th>
                        <th>Order Amount</th>
                        <th>Total Orders</th>
                        <th>Avg Invoice</th>
                        <th>Avg Order</th>
                        <th>Order Freq.</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.datatables.net/scroller/2.2.0/js/dataTables.scroller.min.js"></script>
<script>
    let canExport = {{ auth()->user()->can('data_export') ? 'true' : 'false' }};
</script>
<script>
$(document).ready(function () {
    
    $("#zone_id").select2({
        placeholder: "Select a Zone",
        allowClear: true,
        ajax: {
            url: '{{ url('ajax/zone') }}',
            type: "POST",
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            processResults: function (data) {
                return {
                    results: data
                };
            }
        }
    });
    $("#area_id").select2({
        placeholder: "Select a Area",
        allowClear: true,
        ajax: {
            url: '{{ url('ajax/area') }}',
            type: "POST",
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            processResults: function (data) {
                return {
                    results: data
                };
            }
        }
    });
    $("#shop_id").select2({
        placeholder: "Select a Shop",
        allowClear: true,
        ajax: {
            url: '{{ url('ajax/shop') }}',
            type: "POST",
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            processResults: function (data) {
                return {
                    results: data
                };
            }
        }
    });

    let summaryTable = $('#summaryTable').DataTable({
        processing: true,
        serverSide: false,
        ordering:true,
        scrollY: '500px',
        scrollCollapse: true,
        scroller: false,
        paging:false,
        searching:false,
        dom: canExport ? 'lBfrtip' : 'lfrtip',
        ajax: {
            url: "{{ route('admin.reports.order_activity') }}",
            type: "GET",
            dataSrc: "data",
            data: function (d) {
                d.from_date = $('#from_date').val();
                d.to_date = $('#to_date').val();
                d.shop_id = $('#shop_id').val();
                d.zone_id = $('#zone_id').val();
                d.area_id = $('#area_id').val();
            }
        },
        columns: [
            {
                data: null,
                render: function (data, type, row, meta) {
                    return meta.row + 1;
                }
            },
            { data: 'shop_name' },
            { data: 'customer_name' },
            { data: 'customer_phone' },
            { data: 'creation_time' },
            { data: 'zone_name' },
            { data: 'area_name' },
            { data: 'created_person' },
            { data: 'created_person_phone' },
            { data: 'first_order_date' },
            { data: 'last_order_date' },
            { data: 'total_invoice_amount' },
            { data: 'total_invoice_count' },
            { data: 'total_order_amount' },
            { data: 'total_orders' },
            { data: 'avg_amount_invoice' },
            { data: 'avg_amount_order' },
            { data: 'max_orders_in_one_day' }
        ]
    });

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
    // ================= FILTER =================
    $('#filterBtn').on('click', function () {
        summaryTable.ajax.reload();
    });

});



</script>

@endsection