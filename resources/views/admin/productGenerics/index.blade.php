@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="productgenerics-index"] thead th {
        background-color: #145b60 !important;
        border-bottom: 3px solid #60a841 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="productgenerics-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="productgenerics-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="productgenerics-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-6">
                <h4 class="m-0">{{ trans('cruds.productGeneric.title_singular') }} {{ trans('global.list') }}</h4>
            </div>
            <div class="col-6">
                <a class="btn btn-success btn-sm float-right" href="{{ route('admin.product-generics.create') }}">
                    <i class="fa fa-plus"></i> {{ trans('global.add') }} {{ trans('cruds.productGeneric.title_singular') }}
                </a>
            </div>
        </div>

    </div>

    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-ProductGeneric" data-ui-grid="productgenerics-index">
            <thead>
                <tr>
                    <th width="10">

                    </th>
                    <th>
                        {{ trans('cruds.productGeneric.fields.id') }}
                    </th>
                    <th>
                        {{ trans('cruds.productGeneric.fields.name') }}
                    </th>
                    <th>
                        {{ trans('cruds.productGeneric.fields.description') }}
                    </th>
                    <th>
                        {{ trans('cruds.area.fields.status') }}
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
        @can('product_generic_delete')
        let deleteButtonTrans = '{{ trans(' global.datatables.delete ') }}';
        let deleteButton = {
            text: deleteButtonTrans,
            url: "{{ route('admin.product-generics.massDestroy') }}",
            className: 'btn-danger',
            action: function(e, dt, node, config) {
                var ids = $.map(dt.rows({ selected: true }).data(), function(entry) {
                    return entry.id
                });

                if (ids.length === 0) {
                    alert('{{ trans(' global.datatables.zero_selected ') }}')

                    return
                }

                if (confirm('{{ trans(' global.areYouSure ') }}')) {
                    $.ajax({
                            headers: {'x-csrf-token': _token},
                            method: 'POST',
                            url: config.url,
                            data: { ids: ids, _method: 'DELETE'}})
                        .done(function() { location.reload()})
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
            ordering:false,
            ajax: "{{ route('admin.product-generics.index') }}",
            columns: [
                {data: 'placeholder', name: 'placeholder' },
                {data: 'id', name: 'id'},
                {data: 'name', name: 'name' },
                {data: 'description', name: 'description'},
                { data: 'status', name: 'status' },
                {data: 'actions', name: '{{ trans(' global.actions ') }}',searchable:false}
            ],
            order: [
                [1, 'desc']
            ],
            pageLength: 100,
        };
        let table = $('.datatable-ProductGeneric').DataTable(dtOverrideGlobals);
        $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
            $($.fn.dataTable.tables(true)).DataTable()
                .columns.adjust();
        });


        $(document).on("click",".status-update",function() {
            const id  = $(this).val();
            const status = $(this).attr('data-status');
            $.ajax({
                type: "post",
                url: "{{ route('admin.product-generics.status') }}",
                headers: {'x-csrf-token': _token},
                data: {
                    'status': status,
                    'id': id,
                    "_token": "{{ csrf_token() }}",
                },
                success: function (response) {
                    toastr.success("Successfully Updated Product Generics Status !!");
                    table.ajax.reload();
                }
            });
        });

    });
</script>
@endsection
