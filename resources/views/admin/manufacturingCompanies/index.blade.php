@extends('layouts.admin')
@section('content')
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-6">
                <h4 class="m-0">{{ trans('cruds.manufacturingCompany.title_singular') }} {{ trans('global.list') }}</h4>
            </div>
            <div class="col-6">
                <a class="btn btn-success float-right btn-sm" href="{{ route('admin.manufacturing-companies.create') }}">
                    {{ trans('global.add') }} {{ trans('cruds.manufacturingCompany.title_singular') }}
                </a>
            </div>
        </div>
    </div>

    <div class="card-body">
        <table class=" w-100 table table-bordered table-striped table-hover ajaxTable datatable datatable-ManufacturingCompany">
            <thead>
                <tr>
                    <th>
                        SL
                    </th>
                    <th>
                        {{ trans('cruds.manufacturingCompany.fields.id') }}
                    </th>
                    <th>
                        {{ trans('cruds.manufacturingCompany.fields.name') }}
                    </th>
                    <th>
                        {{ trans('cruds.manufacturingCompany.fields.description') }}
                    </th>
                    <th>
                        {{ trans('cruds.manufacturingCompany.fields.status') }}
                    </th>
                    <th>
                        Purchase Executive
                    </th>
                    <th>
                        &nbsp;
                    </th>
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
        let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
        @can('manufacturing_company_delete')
        let deleteButtonTrans = '{{ trans('global.datatables.delete ') }}';
        let deleteButton = {
            text: deleteButtonTrans,
            url: "{{ route('admin.manufacturing-companies.massDestroy') }}",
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

                if (confirm('{{ trans('global.areYouSure ') }}')) {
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
        // dtButtons.push(deleteButton)
        @endcan

        let dtOverrideGlobals = {
            buttons: [],
            processing: true,
            serverSide: true,
            retrieve: true,
            aaSorting: [],
            ajax: "{{ route('admin.manufacturing-companies.index') }}",
            columns: [{
                    data: 'id',
                    name: 'id',
                    render: function (data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                },
                {
                    data: 'id',
                    name: 'id'
                },
                {
                    data: 'name',
                    name: 'name'
                },
                {
                    data: 'description',
                    name: 'description'
                },
                {
                    data: 'status',
                    name: 'status'
                },
                {
                    data: 'purchase_executive_id',
                    name: 'purchase_executive_id'
                },
                {
                    data: 'actions',
                    name: '{{ trans('global.actions ') }}',
                    searchable:false
                }
            ],
            orderCellsTop: true,
            order: [
                [1, 'desc']
            ],
            pageLength: 100,
        };
        let table = $('.datatable-ManufacturingCompany').DataTable(dtOverrideGlobals);
        $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
            $($.fn.dataTable.tables(true)).DataTable()
                .columns.adjust();
        });



        $(document).on("click",".status-update",function() {
            const id  = $(this).val();
            const status = $(this).attr('data-status');
            $.ajax({
                type: "post",
                url: "{{ route('admin.manufacturing-companies.status') }}",
                headers: {'x-csrf-token': _token},
                data: {
                    'status': status,
                    'id': id,
                    "_token": "{{ csrf_token() }}",
                },
                success: function (response) {
                    toastr.success("Successfully Updated Manufacturing Companies Status !!");
                    table.ajax.reload();
                }
            });
        });

    });
</script>
@endsection
