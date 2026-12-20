@extends('layouts.admin')
@section('content')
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
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-stock-adjust">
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

