@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="stockadjust-index"] thead th {
        background-color: #205378 !important;
        border-bottom: 3px solid #4b9d64 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="stockadjust-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="stockadjust-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="stockadjust-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">
            <div class="row">
                <div class="col-6">
                    <b>Stock Adjust</b>
                </div>
                <div class="col-6 ">
                    <a class="btn btn-success float-right btn-sm generateRequisition" href="{{ route('admin.stock-adjust.create') }}">Add Stock Adjustment</a>
                </div>
            </div>
        </div>

        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-stock-adjust" data-ui-grid="stockadjust-index">
                <thead>
                    <tr>
                        <td>Adjust Date</td>
                        <td>Product ID</td>
                        <td>Product Name</td>
                        <td>Adjust Type</td>
                        <td>Quantity</td>
                    </tr>
                </thead>
            </table>
        </div>
    </div>


@endsection
@section('scripts')
    @parent
    <script>
        $(function() {
            let dtOverrideGlobals = {
                // buttons: [],
                columnDefs: [{
                    targets: 0
                }],
                select:[],
                processing: true,
                serverSide: true,
                retrieve: true,
                aaSorting: [],
                ajax: "{{ route('admin.stock-adjust.index') }}",
                columns: [

                    { data: 'date',searchable:false },
                    { data: 'product_id',searchable:false },
                    { data: 'product_name',searchable:true},
                    { data: 'adjust_type',searchable:false},
                    { data: 'quantity',searchable:false},
                ],
                orderCellsTop: true,
                ordering: false,
                pageLength: 100,
            };
            let table = $('.datatable-stock-adjust').DataTable(dtOverrideGlobals);
            // $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
            //     $($.fn.dataTable.tables(true)).DataTable()
            //         .columns.adjust();
            // });
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });

        });
    </script>


@endsection

