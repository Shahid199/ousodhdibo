@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="notificationtype-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="notificationtype-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="notificationtype-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="notificationtype-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

@can('delivery_man_create')
<div style="margin-bottom: 10px;" class="row">
    <div class="col-lg-12">
        <a class="btn btn-success" href="{{ route('admin.notificationtype.create') }}">
            {{ trans('global.add') }} {{ trans('cruds.notificationtype.title_singular') }}
        </a>
    </div>
</div>

@endcan
<div class="card">
    <div class="card-header">
        {{ trans('cruds.notificationtype.title_singular') }} {{ trans('global.list') }}
    </div>

    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-NotificationType" data-ui-grid="notificationtype-index">
            <thead>
                <tr>
                    <th width="10">

                    </th>
                    <th>
                        {{ trans('cruds.notificationtype.fields.id') }}
                    </th>
                    <th>
                        {{ trans('cruds.notificationtype.fields.name') }}
                    </th>
                    <th>
                        {{ trans('cruds.notificationtype.fields.content') }}
                    </th>
                    <th>
                        {{ trans('cruds.notificationtype.fields.status') }}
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
        @can('notificationtype_delete')
        let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
        let deleteButton = {
            text: deleteButtonTrans,
            url: "{{ route('admin.notificationtype.massDestroy') }}",
            className: 'btn-danger',
            action: function(e, dt, node, config) {
                var ids = $.map(dt.rows({ selected: true }).data(), function(entry) {
                    return entry.id
                });

                if (ids.length === 0) {
                    alert('{{ trans('global.datatables.zero_selected ') }}')
                    return
                }

                if (confirm('{{ trans('global.areYouSure') }}')) {
                    $.ajax({ headers: {'x-csrf-token': _token },
                            method: 'POST',
                            url: config.url,
                            data: { ids: ids, _method: 'DELETE' }})
                        .done(function() {location.reload() })
                }
            }
        }
        dtButtons.push(deleteButton)
        @endcan

        let dtOverrideGlobals = {
            buttons: dtButtons,
            processing: true,
            serverSide: true,
            retrieve: true,
            aaSorting: [],
            ajax: "{{ route('admin.notificationtype.index') }}",
            columns: [{ data: 'placeholder', name: 'placeholder' },
                { data: 'id', name: 'id'},
                { data: 'name', name: 'name' },
                { data: 'content', name: 'content'},
                { data: 'status', name: 'status'},
                {data: 'actions', name: '{{ trans('global.actions') }}'}
            ],
            orderCellsTop: true,
            order: [
                [1, 'desc']],
            pageLength: 100,
        };
        let table = $('.datatable-NotificationType').DataTable(dtOverrideGlobals);
        $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
            $($.fn.dataTable.tables(true)).DataTable()
                .columns.adjust();
        });

    });
</script>
@endsection

