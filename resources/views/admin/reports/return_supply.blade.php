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
    </style>
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="reports-return-supply"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-return-supply"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-return-supply"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-return-supply"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

<div class="card">
    <div class="card mb-0">
        <div class="card-header">
            <h4>Product Return Report</h4>
        </div>
        <div class="row mb-3">
                <div class="col-md-2">
                    <label>From Date</label>
                    <input type="date" id="from_date" class="form-control">
                </div>
                <div class="col-md-2">
                    <label>To Date</label>
                    <input type="date" id="to_date" class="form-control">
                </div>
                <div class="col-md-3">
                    <label>Product</label>
                   <select id="product_id" class="form-control select2">
                        <option value="">All Products</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>Company</label>
                    <select id="company_id" class="form-control select2">
                        <option value="">All Company</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" id="filterBtn">Filter</button>
                </div>
            </div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table  class="table table-striped mb-0 table-sticky" style="width:100%" id="summaryTable" data-ui-grid="reports-return-supply">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Date</th>
                        <th>Product ID</th>
                        <th>Product</th>
                        <th>Return</th>
                        <th>Action</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>


<!-- ================= DETAILS MODAL ================= -->
<div class="modal fade" id="detailsModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

            <div class="modal-header">
                <h5 class="modal-title">Invoice Wise Details</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>

            <div class="modal-body">
                <div class="card-body p-0 m-height-max scrollbar">
                    <table class="table table-striped mb-0 table-sticky" style="width:100%" id="detailsTable" data-ui-grid="reports-return-supply">
                        <thead>
                            <tr>
                                <th>SL</th>
                                <th>Date</th>
                                <th>Invoice Return ID</th>
                                <th>Product_id</th>
                                <th>Product</th>
                                <th>Return</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>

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

    /**
     * =====================
     * LOAD PRODUCTS
     * =====================
     */
     
    let _token = "{{ csrf_token() }}";
    
    $.ajax({
        url: '/ajax/search_products',
        type: 'POST',
        headers: {
            'X-CSRF-TOKEN': _token
        },
        success: function (res) {
            res.forEach(p => {
                $('#product_id').append(
                    `<option value="${p.id}">${p.text}</option>`
                );
            });
        }
    });
    $.ajax({
        url: '/ajax/manufacturingCompany',
        type: 'POST',
        headers: {
            'X-CSRF-TOKEN': _token
        },
        success: function (res) {
            res.forEach(p => {
                $('#company_id').append(
                    `<option value="${p.id}">${p.text}</option>`
                );
            });
        }
    });


    let summaryTable = $('#summaryTable').DataTable({
        processing: true,
        serverSide: true,
        ordering:false,
        scrollY: '500px',
        scrollCollapse: true,
        scroller: true,
        paging:true,
        pageLength: 100,
        searching:false,
        dom: canExport ? 'lBfrtip' : 'lfrtip',
        ajax: {
            url: "{{ route('admin.reports.return_supply') }}",
            cache: true,
            dataSrc: 'data', 
            data: function (d) {
                d.type = 'summary';
                d.from_date = $('#from_date').val();
                d.company_id = $('#company_id').val();
                d.to_date = $('#to_date').val();
                d.product_id = $('#product_id').val();
            }
        },
        columns: [
            {
                data: null,
                render: function (data, type, row, meta) {
                    let start = meta.settings._iDisplayStart || 0;
                    return start + meta.row + 1;
                }
            },
            { data: 'report_date' },
            { data: 'product_id' },
            { data: 'product_name' },
            { data: 'total_return_qty' },
            {
                data: null,
                render: function (row) {
                    return `
                        <button class="btn btn-sm btn-primary view-details"
                            data-product="${row.product_id}"
                            data-date="${row.report_date}">
                            Details
                        </button>
                    `;
                }
            }
        ]
    });


    /**
     * =====================
     * FILTER BUTTON
     * =====================
     */
    $('#filterBtn').on('click', function () {
        summaryTable.ajax.reload();
    });


    /**
     * =====================
     * DETAILS TABLE
     * =====================
     */
    let detailsTable = $('#detailsTable').DataTable({
        processing: true,
        searching: false,
        ordering:false,
        select:false,
        dom: canExport ? 'lBfrtip' : 'lfrtip',
        data: [],
        columns: [
            {
                data: null,
                render: function (data, type, row, meta) {
                    let start = meta.settings._iDisplayStart || 0;
                    return start + meta.row + 1;
                }
            },
            { data: 'created_at' },
            { data: 'invoice_no' },
            { data: 'product_id'},
            { data: 'product_name'},
            { data: 'return_quantity' }
        ]
    });


    /**
     * =====================
     * DETAILS CLICK EVENT
     * =====================
     */
    $(document).on('click', '.view-details', function () {

        let product_id = $(this).data('product');
        let date = $(this).data('date');

        $.ajax({
            url: "{{ route('admin.reports.return_supply') }}",
            cache: true,
            dataSrc: 'data', 
            type: 'GET',
            data: {
                type: 'details',
                product_id: product_id,
                date: date
            },
            success: function (res) {

                detailsTable.clear();
                detailsTable.rows.add(res.data);
                detailsTable.draw();

                $('#detailsModal').modal('show');
            }
        });

    });
    $('#detailsModal').on('shown.bs.modal', function () {
        detailsTable.columns.adjust().draw();
    });

});
</script>
@endsection
