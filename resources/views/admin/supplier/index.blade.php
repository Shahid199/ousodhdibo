@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="supplier-index"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="supplier-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="supplier-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="supplier-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-6 m-0">
                <h4 class="m-0">{{ trans('cruds.supplier.title_singular') }} {{ trans('global.list') }}</h4>
            </div>
            <div class="col-6">
                <a class="btn btn-success btn-sm float-right" href="{{ route('admin.supplier.create') }}">
                    {{ trans('global.add') }} {{ trans('cruds.supplier.title_singular') }}
                </a>
            </div>
        </div>
    </div>

    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Supplier" data-ui-grid="supplier-index">
            <thead>
                <tr>
                    <th width="10">

                    </th>
                    <th>
                        {{ trans('cruds.supplier.fields.id') }}
                    </th>
                    <th>{{ trans('cruds.supplier.fields.name') }}</th>
                    <th>{{ trans('cruds.supplier.fields.phone') }}</th>
                    <th>{{ trans('cruds.supplier.fields.contact_person') }}</th>
                    <th>
                        {{ trans('cruds.supplier.fields.contact_person_address') }}
                    </th>
                    <th>opening_balance</th>
                    <th>{{ trans('cruds.supplier.fields.status') }}</th>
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
        @can('supplier_delete')
        let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
        let deleteButton = {
            text: deleteButtonTrans,
            url: "{{ route('admin.supplier.massDestroy') }}",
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


        $('.datatable-Supplier thead th').each(function () {
            var title = $(this).text();
            if(title == 'Name'){
                $(this).html(' <input type="text" class="form-control" name="name" id="name" placeholder="Name"/>');
            }
            if(title == 'Phone'){
                $(this).html(' <input type="text" class="form-control" name="phone" placeholder="Phone"/>');
            }
            if(title == 'Contact Person'){
                $(this).html(' <input type="text" class="form-control" name="contact_person" value="" placeholder="Contact Person"/>');
            }
            if(title == 'Status'){
                $(this).html(' <select type="text" class="form-control" id="status" placeholder="Status"></select>');
            }
        });

        $("#status").select2({
            placeholder: "Status",
            allowClear: true,
            ajax: {
                url: '{{ url('ajax/supplier-status') }}',
                type: "POST",
                headers: {
                    'X-CSRF-TOKEN': _token
                },
                processResults: function (data) {
                    return {
                        results: data
                    };
                }
            }
        });



        let dtOverrideGlobals = {
            // buttons: [],
            processing: true,
            serverSide: true,
            retrieve: true,
            aaSorting: [],
            ordering:false,
            ajax: "{{ route('admin.supplier.index') }}",
            columns: [{ data: 'placeholder', name: 'placeholder' },
                { data: 'id', name: 'id'},
                { data: 'name', name: 'name' },
                { data: 'phone', name: 'phone' },
                { data: 'contact_person', name: 'contact_person' },
                { data: 'contact_person_address', name: 'contact_person_address' },
                { data: 'opening_balance', name: 'opening_balance'},
                { data: 'status', name: 'status'},
                {data: 'actions', name: '{{ trans('global.actions') }}'}
            ],
            orderCellsTop: true,
            order: [
                [1, 'desc']],
            pageLength: 100,
        };
        let table = $('.datatable-Supplier').DataTable(dtOverrideGlobals);

        $('.button-menu-mobile').on('click', function(e) {
            $($.fn.dataTable.tables(true)).DataTable()
                .columns.adjust();
        });


        table.columns().every(function () {
            var table = this;
            $('input', this.header()).on('keyup change', function () {
                if (table.search() !== this.value) {
                    table.search(this.value).draw();
                }
            });
            $('select', this.header()).on('change', function () {
                if (table.search() !== this.value) {
                    table.search(this.value).draw();
                }
            });
        });

    });
</script>


@endsection

