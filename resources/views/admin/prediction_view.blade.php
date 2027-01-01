@extends('layouts.admin')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.datatables.net/scroller/2.2.0/css/scroller.dataTables.min.css">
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
    .brand-ui table[data-ui-grid="prediction-view"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="prediction-view"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="prediction-view"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="prediction-view"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif


<div class="card">
    <div class="card mb-0">
        <div class="card-header">
            <h4>Prediction Report</h4>
        </div>

        {{-- FILTER --}}
        <div class="row mb-3">

            <div class="col-md-2">
                <label>Products</label>
                <select class="form-control" name="product_id" id="product_id">
                    <option value="">All Products</option>
                    @foreach($products ?? [] as $product)
                        <option value="{{ $product->id }}">{{ $product->commercial_name }}</option>
                    @endforeach
                </select>
            </div>
            
            <div class="col-md-2">
                <label>Company</label>
                <select class="form-control" name="company_id" id="company_id">
                    <option value="">All Companies</option>
                    @foreach($companies ?? [] as $company)
                        <option value="{{ $company->id }}">{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            
            <div class="col-md-2">
                <label>Priority</label>
                <select class="form-control" name="priority" id="priority">
                    <option value="">Select Priority</option>
                    <option value="HIGH">HIGH</option>
                    <option value="MEDIUM">MEDIUM</option>
                    <option value="LOW">LOW</option>
                </select>
            </div>

            <div class="col-md-2">
                <label>Date From</label>
                <input type="date" id="date_from" class="form-control">
            </div>

            <div class="col-md-2">
                <label>Date To</label>
                <input type="date" id="date_to" class="form-control">
            </div>

            <div class="col-md-2">
                <label>Min Shortage</label>
                <input type="number" id="min_shortage" class="form-control">
            </div>

            <div class="col-md-2">
                <label>Shortage Only</label>
                <select id="shortage_only" class="form-control">
                    <option value="">All</option>
                    <option value="1">Yes</option>
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button id="filter" class="btn btn-primary w-100">Filter</button>
            </div>

        </div>

        {{-- TABLE --}}
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky purchase_report" style="width:100%" id="predictionTable" data-ui-grid="prediction-view">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product ID</th>
                        <th>Unit_Price</th>
                        <th>Product Name</th>
                        <th>Company</th>
                        <th>Date</th>
                        <th>Predicted Daily</th>
                        <th>3 Days Demand</th>
                        <th>Safety stock</th>
                        <th>Final forecast</th>
                        <th>Opening Stock</th>
                        <th>Shortage</th>
                        <th>Real Stock</th>
                        <th>Remaining Purchase</th>
                        <th>Risk Level</th>
                    </tr>
                </thead>
            </table>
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


$(document).ready(function() {
    // Initialize Select2 on the product select
    $('#company_id').select2({
        placeholder: "Select a company",
        allowClear: true,
        width: '100%' // makes it responsive
    });
});
$(function () {

    var table = $('#predictionTable').DataTable({
        // scrollY: '600px',
        // scrollCollapse: true,
        // scroller: true,
        // deferRender: true, 
        // stateSave: false,
        // processing: true,
        // serverSide: true,
        // ordering: false,
        // searching: true,
        // paging:true,
        // pageLength: 1000, // rows per page
        // select: false,
        
        scrollY: '500px',
        scrollCollapse: true,
        scroller: true,
        processing: true,
        serverSide: false,
        autoWidth: true,   // ✅ important
        responsive: true,   // ✅ helps layout
        scrollX: true, 
        retrieve: true,
        ordering: false,
        searching:true,
        select: false,
        paging:true,
        pageLength: 100,
        columnDefs: [
            { targets: 0, orderable: false, searchable: false },
            { targets: '_all', checkboxes: false } // ðŸ”¥ force remove checkboxes
        ],
        ajax: {
            url: "{{ route('admin.prediction_report') }}",
            data: function (d) {
                d.product_id = $('#product_id').val();
                d.date_from = $('#date_from').val();
                d.date_to = $('#date_to').val();
                d.shortage_only = $('#shortage_only').val();
                d.min_shortage = $('#min_shortage').val();
                d.priority = $('#priority').val();
                d.company_id = $('#company_id').val();
                
            }
        },
        // buttons: [
        // {
        //     extend: 'excelHtml5',
        //     exportOptions: {
        //         columns: ':visible',
        //         format: {
        //             body: function (data, row, column, node) {
        //                 if (column === 0) {
        //                     return row + 1;
        //                 }
        //                 return $(node).text() || data;
        //             }
        //         }
        //     }
        // }],
        exportOptions: {
            modifier: {
                page: 'all'
            }
        },
        columns: [
            // { 
            //     data: null,
            //     render: function (data, type, row, meta) {
            //         return meta.row + meta.settings._iDisplayStart + 1;
            //     },
            //     orderable: false,
            //     searchable: false
            // },
            {
                data: null,
                render: function (data, type, row, meta) {
                    return meta.row + 1;
                },
                orderable: false,
                searchable: false
            },
            { data: 'product_id' },
            { data: 'unit_price' },
            { data: 'product_name' },
            { data: 'company' },
            { data: 'forecast_date' },
            { data: 'predicted_daily' },
            { data: 'predicted_3_days' },
            { data: 'safety_stock'},
            { 
                data: null,
                render: function (data, type, row) {
                    let safety = parseFloat(row.safety_stock || 0);
                    let predict3 = parseFloat(row.predicted_3_days || 0);
                    return safety + predict3;
                }
            },
            { data: 'opening_stock' },
            { data: 'shortage' },
            { data: 'real_quantity' },
            {
                data: null,
                render: function (data, type, row) {

                    let realQty = parseFloat(row.real_quantity || 0);
                    let safety = parseFloat(row.safety_stock || 0);
                    let predict3 = parseFloat(row.predicted_3_days || 0);
                    let real_shortage = realQty - (safety + predict3);
                    if (real_shortage >= 0) {
                        return 0;
                    }
                    return Math.abs(realQty - (safety + predict3));
                }
            },
            {
                data: 'risk_level',
                render: function(data) {
                    if (data === 'HIGH') return '<span class="badge bg-danger text-white">HIGH</span>';
                    if (data === 'MEDIUM') return '<span class="badge bg-warning text-white">MEDIUM</span>';
                    return '<span class="badge bg-success text-white">LOW</span>';
                }
            }
        ],
        order: [[1, 'desc']]
    });

    $('#filter').click(function () {
        // table.draw();
        table.ajax.reload();
    });

});
</script>

@endsection