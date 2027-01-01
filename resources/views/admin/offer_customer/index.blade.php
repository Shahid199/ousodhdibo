@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="offer-customer-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="offer-customer-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="offer-customer-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="offer-customer-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">

            <div class="row align-items-center">
                <div class="col-6">
                    <h4 class="m-0">{{ trans('cruds.offer_customer.title_singular') }} {{ trans('global.list') }}</h4>
                </div>
                @can('offer_customer_create')<div class="col-6">
                    <a class="btn btn-success btn-sm float-right" href="{{ route('admin.offer_customer.create') }}">
                        <i class="fa fa-plus"></i> {{ trans('global.add') }} {{ trans('cruds.offer_customer.title_singular') }}
                    </a>
                </div>
                @endcan
            </div>

        </div>

        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-offer-customer" data-ui-grid="offer-customer-index">
                <thead>
                    <tr>
                        <th width="10">

                        </th>
                        <th>
                            {{ trans('cruds.offer_customer.fields.id') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_customer.fields.user_info') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_customer.fields.offer_rate') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_customer.fields.start_date') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_customer.fields.end_date') }}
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
            $('.datatable-offer-customer thead th').each(function(index) {
                var title = $(this).text();
                if (index == 1) {
                    $(this).html(
                        ' <input type="text" class="form-control id" name="id" style="width: 80px" value="" placeholder="Shop ID"/>'
                        );
                }
                if (index == 2) {
                    $(this).html(
                        '<select type="text" class="form-control shop_id" ></select>');

                }
            });
            $(".shop_id").select2({
                    placeholder: "Select a Shop",
                    allowClear: true,
                    ajax: {
                        url: "{{ url('ajax/shop') }}",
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
            })
            .trigger("change")
            .on("select2:select", function(e) {
                table.columns().every(function() {
                    var table = this;
                    $('select', this.header()).on('change',
                        function() {
                            if (table.search() !== this.value) {
                                table.search(this.value).draw();
                            }
                        });
                });
            });
            let dtOverrideGlobals = {
                // buttons: [],
                processing: true,
                serverSide: true,
                retrieve: true,
                aaSorting: [],
                ordering: false,

                ajax: "{{ route('admin.offer_customer.index') }}",
                columns: [{
                        data: 'placeholder',
                        name: 'placeholder'
                    },
                    {
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'customer_info',
                        name: 'customer_info'
                    },
                    {
                        data: 'offer_rate',
                        name: 'offer_rate'
                    },
                    {
                        data: 'start_date',
                        name: 'start_date'
                    },
                    {
                        data: 'end_date',
                        name: 'end_date'
                    },
                    {
                        data: 'actions',
                        name: '{{ trans('global.actions') }}'
                    }
                ],
                orderCellsTop: true,
                order: [
                    [1, 'desc']
                ],
                pageLength: 100,
            };
            let table = $('.datatable-offer-customer').DataTable(dtOverrideGlobals);
            $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
            
            // let table = $('.datatable-offer-customer').DataTable(dtOverrideGlobals);
            
            $('.datatable-offer-customer thead').on('keyup change', '.id', function () {
                table
                    .column(1)   // ID column
                    .search(this.value)
                    .draw();
            });
            
            $('.datatable-offer-customer thead').on('change', '.shop_id', function () {
                table
                    .column(2)
                    .search(this.value)
                    .draw();
            });

        });
    </script>
@endsection
