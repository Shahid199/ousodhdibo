@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="requisition-index"] thead th {
        background-color: #1a526c !important;
        border-bottom: 3px solid #42a36a !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="requisition-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="requisition-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="requisition-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <style>
        tbody {
            word-break: break-all;
        }
    </style>
    <div class="card">
        <div class="card-header">
            <div class="row">
                <div class="col-6">
                    <b>{{ trans('cruds.requisition.title_singular') }} {{ trans('global.list') }}</b>
                </div>
                @can('requisition_edit')
                    <div class="col-md-6 d-flex justify-content-end align-items-center flex-row">
                        <form action="{{ route('admin.requisition.generateRequisition') }}" method="post" class="form-inline">
                            @csrf
                            <button class="btn btn-success float-right btn-sm ml-2">Generate Requisition</button>
                        </form>
                    </div>
                @endcan
                {{-- @can('requisition_edit')
                    <div class="col-6 ">
                        <button class="btn btn-success float-right btn-sm generateRequisition"><i
                                class="fas fa-spinner fa-spin"></i> Generate Requisition</button>
                    </div>
                @endcan --}}
            </div>
        </div>

        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Requisition" data-ui-grid="requisition-index"></table>
        </div>
    </div>
@endsection
@section('scripts')
    @parent


    <script>
        $(function() {
            let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
            @can('requisition_delete')
                let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
                let deleteButton = {
                    text: deleteButtonTrans,
                    url: "{{ route('admin.requisition.massDestroy') }}",
                    className: 'btn-danger',
                    action: function(e, dt, node, config) {
                        var ids = $.map(dt.rows({
                            selected: true
                        }).data(), function(entry) {
                            return entry.id
                        });

                        if (ids.length === 0) {
                            alert('{{ trans('global.datatables.zero_selected ') }}')
                            return
                        }

                        if (confirm('{{ trans('global.areYouSure') }}')) {
                            $.ajax({
                                    headers: {
                                        'x-csrf-token': _token
                                    },
                                    method: 'POST',
                                    url: config.url,
                                    data: {
                                        ids: ids,
                                        _method: 'DELETE'
                                    }
                                })
                                .done(function() {
                                    location.reload()
                                })
                        }
                    }
                }
                dtButtons.push(deleteButton)
            @endcan

            let dtOverrideGlobals = {
                // buttons: [],
                columnDefs: [{
                    targets: 0
                }],
                select: [],
                processing: true,
                serverSide: true,
                retrieve: true,
                aaSorting: [],
                ajax: "{{ route('admin.requisition.index') }}",
                columns: [{
                        data: 'id',
                        title: 'ID',
                        width:'40px'
                    },
                    {
                        data: 'date',
                        title: 'Date',
                        width:'50px'
                    },
                    {
                        data: 'order_ids',
                        title: 'Orders ID',
                        width:'50px',
                        render: function(data) {
                            try {
                                let ids = JSON.parse(data);
                                if (Array.isArray(ids) && ids.length > 0) {
                                    let first = ids[0];
                                    let last = ids[ids.length - 1];
                                    return first + ' - ' + last;
                                }
                            } catch (e) {
                                return data;
                            }
                            return data;
                        }
                    },
                    {
                        data: 'action',
                        title: 'Action',
                        width: '30%'
                    },
                ],
                orderCellsTop: true,
                ordering: false,
                pageLength: 100,
            };
            let table = $('.datatable-Requisition').DataTable(dtOverrideGlobals);
            // $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
            //     $($.fn.dataTable.tables(true)).DataTable()
            //         .columns.adjust();
            // });
            
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });

            $(document).on("click", ".generateRequisition", function() {

                $.ajax({
                    type: "POST",
                    url: '{{ url('admin/requisition/generateRequisition') }}',
                    data: {
                        '_token': _token
                    },
                    success: function(response) {
                        if (response["status"] === "success") {
                            toastr.success(response["message"]);
                            window.location.reload();
                        } else {
                            toastr.error(response["message"])
                        }
                    }
                });

            });





        });
    </script>
@endsection
