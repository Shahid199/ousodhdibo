@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="offer-product-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="offer-product-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="offer-product-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="offer-product-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">

            <div class="row align-items-center">
                <div class="col-6">
                    <h4 class="m-0">{{ trans('cruds.offer_product.title_singular') }} {{ trans('global.list') }}</h4>
                </div>
                @can('offer_product_create')<div class="col-6">
                    <a class="btn btn-success btn-sm float-right" href="{{ route('admin.offer_product.create') }}">
                        <i class="fa fa-plus"></i> {{ trans('global.add') }} {{ trans('cruds.offer_product.title_singular') }}
                    </a>
                </div>
                @endcan
            </div>

        </div>

        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-offer-product" data-ui-grid="offer-product-index">
                <thead>
                    <tr>
                        <th width="5">

                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.id') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.product_info') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.offer_quantity') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.offer_rate') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.offer_discount') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.start_date') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.end_date') }}
                        </th>
                        <th>
                            {{ trans('cruds.offer_product.fields.status') }}
                        </th>
                        <th>Disable Status</th>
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
            $('.datatable-offer-product thead th').each(function(index) {
                var title = $(this).text();
                if (index == 1) {
                    $(this).html(
                        ' <input type="text" class="form-control id" name="id" style="width: 120px" value="" placeholder="ID"/>'
                        );
                }
                if (index == 2) {
                    $(this).html(
                        '<select type="text" class="form-control product_id" ></select>');

                }
            });
            $(".product_id").select2({
                    placeholder: "Select a Product",
                    allowClear: true,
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
                    },
                // ✅ IMPORTANT: allow HTML
                escapeMarkup: function(markup) {
                    return markup;
                },
            
                // ✅ Show HTML in dropdown
                templateResult: function(data) {
                    return data.text;
                },
            
                // ✅ Show selected item HTML
                templateSelection: function(data) {
                    return data.text || data.id;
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

                ajax: "{{ route('admin.offer_product.index') }}",
                columns: [{
                        data: 'placeholder',
                        name: 'placeholder'
                    },
                    {
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'product_info',
                        name: 'product_info'
                    },
                    {
                        data: 'offer_quantity',
                        name: 'offer_quantity'
                    },
                    {
                        data: 'offer_price',
                        name: 'offer_price'
                    },
                    {
                        data: 'offer_discount',
                        name: 'offer_discount'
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
                        data: 'status',
                        name: 'status'
                    },
                    {
                        data: 'disable_status',
                        name: 'disable_status'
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
            let table = $('.datatable-offer-product').DataTable(dtOverrideGlobals);
            $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
            
            // let table = $('.datatable-offer-product').DataTable(dtOverrideGlobals);
            
            $('.datatable-offer-product thead').on('keyup change', '.id', function () {
                table
                    .column(1)   // ID column
                    .search(this.value)
                    .draw();
            });
            
            $('.datatable-offer-product thead').on('change', '.product_id', function () {
                table
                    .column(2)
                    .search(this.value)
                    .draw();
            });

        });
    </script>
@endsection
