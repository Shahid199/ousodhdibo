@extends('layouts.admin')
<!--<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">-->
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
    .brand-ui table[data-ui-grid="reports-daily-stock"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-daily-stock"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-daily-stock"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-daily-stock"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card mb-0">
        <div class="card-header">
            <div class="row align-items-center">
                <h4 class="col-lg-3 col-md-12">Daily Stock Report</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.daily_stock') }}" method="GET" class="form" id="filterForm">
                                
                        <div class="row">
                            <!--<div class="col-md-5">-->
                            <!--    <select class="form-control {{ $errors->has('product_id') ? 'is-invalid' : '' }}"-->
                            <!--            name="product_id" id="product_id">-->
                            <!--        @isset($selectedProduct)-->
                            <!--            <option value="{{$query['product_id'] ?? null }}" selected>{{$selectedProduct->commercial_name}}</option>-->
                            <!--        @endisset-->
                            <!--    </select>-->
                            <!--</div>-->
                            
                            <div class="col-md-5">
                                <select class="form-control {{ $errors->has('product_id') ? 'is-invalid' : '' }}"
                                        name="product_id" id="product_id">
                                    @if(!empty($query['product_id']) && isset($selectedProduct))
                                        <option value="{{ $query['product_id'] }}" selected>
                                            {{ $selectedProduct->commercial_name }}
                                        </option>
                                    @endif
                                </select>
                            </div>
                            <div class="col-md-5">
                                <input type="text" name="date" class="date mx-md-1 form-control"
                                value="{{ $query['date'] ?? null }}" placeholder="Date">
                            </div>
                            
                            <div>
                                <!--<button type="submit" class="btn btn-secondary">-->
                                <!--    <i class="fa fa-search"></i>-->
                                <!--</button>-->
                                <button type="button" id="filterBtn" class="btn btn-success">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>
                            &nbsp;&nbsp;
                            <div>
                                <a href="{{ route('admin.reports.daily_stock') }}" title="clear filter" class="btn btn-danger">
                                    <i class="fas fa-broom"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                    
                </div>
            </div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table id="dailyStockTable" class="table table-striped mb-0 table-sticky daily_stock_table" data-ui-grid="reports-daily-stock">
                <thead class="table-head text-capitalize">
                    <tr>
                        <th>sl</th>
                        <th>Date</th>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Company Name</th>
                        <th>Opening Stock</th>
                        <th>Purchase Quantity</th>
                        <th>Sales Quantity</th>
                        <th>Return Quantity</th>
                        <th>Purchase Return Quantity</th>
                        <th>Closing Stock</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <!-- 1. jQuery FIRST -->
    <script src="{{ asset('/js/app.js') }}"></script>
    
    <!-- 2. Plugins -->
    <!--<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>-->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
    <script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
    <script src="https://cdn.datatables.net/scroller/2.2.0/js/dataTables.scroller.min.js"></script>
    <!--<script src="https://cdn.datatables.net/fixedheader/3.4.0/js/dataTables.fixedHeader.min.js"></script>-->
    <!--<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>-->
    <!--<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>-->
    <!--<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>-->
    
    <script>
        $(function() {
            let serialMode = false;
            // let dtOverrideGlobals = {
            //     // buttons: dtButtons,
            //     // scrollY: '100px',
            //     // scrollCollapse: true,
            //     // scroller: true,
            //     processing: true,
            //     serverSide: true,
            //     retrieve: true,
            //     ordering: false,
            //     select: false,
            //     ajax: 
            //     {
            //         url:"{{ route('admin.reports.daily_stock') }}",
            //         data: function (d) {
            //             d.serial_mode = serialMode;
            //         }
            //     },
            //     columns: [
            //         {
            //             data: 'date',
            //             name: 'date',
            //             width: "20%"
            //         },
            //         {
            //             data: 'product_id',
            //             name: 'product_id',
            //             width: "20%"
            //         },
            //         {
            //             data: 'product_name',
            //             name: 'product_name',
            //             width: "20%"
            //         },
            //         {
            //             data: 'company_name',
            //             name: 'company_name',
            //             width: "20%"
            //         },
            //         {
            //             data: 'opening_stock',
            //             name: 'opening_stock',
            //             width: "20%",
            //         },
            //         {
            //             data: 'purchase_quantity',
            //             name: 'purchase_quantity',
            //             width: "20%"
            //         },
            //         {
            //             data: 'sales_quantity',
            //             name: 'sales_quantity',
            //             width: "20%"
            //         },
            //         {
            //             data: 'return_quantity',
            //             name: 'return_quantity',
            //             width: "20%"
            //         },
            //         {
            //             data: 'purchase_return_quantity',
            //             name: 'purchase_return_quantity',
            //             width: "20%"
            //         },
            //         {
            //             data: 'closing_stock',
            //             name: 'closing_stock',
            //             width: "20%"
            //         },
                    
            //     ],   // same as supplier table
            //     pageLength: 5000
            // };
            let dtOverrideGlobals = {
                scrollY: '500px',
                scrollCollapse: true,
                scroller: true,
                processing: true,
                serverSide: true,
                autoWidth: false,   // ✅ important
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
                    url: "{{ route('admin.reports.daily_stock') }}",
                    data: function (d) {
                        // d.serial_mode = serialMode;
                        d.date = $('input[name="date"]').val();
                        d.product_id = $('#product_id').val();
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
                        name: 'sl',
                        orderable: false,
                        searchable: false,
                        render: function (data, type, row, meta) {
                            return meta.row + 1 + meta.settings._iDisplayStart; // Auto SL
                        }
                    },
                    { data: 'date' },
                    { data: 'product_id' },
                    { data: 'product_name' },
                    { data: 'company_name' },
                    { data: 'opening_stock' },
                    { data: 'purchase_quantity' },
                    { data: 'sales_quantity' },
                    { data: 'return_quantity' },
                    { data: 'purchase_return_quantity' },
                    { data: 'closing_stock' }
                ],
                pageLength: 300
            };
            let table = $('.daily_stock_table').DataTable(dtOverrideGlobals);
            $('#filterForm').on('submit', function(e){
                e.preventDefault();
                table.ajax.reload();
            });
            $('#filterBtn').on('click', function(){
                table.ajax.reload();
            });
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
        })
    </script>
@endsection
