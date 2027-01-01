@extends('layouts.admin')
@section('styles')
    <link rel="stylesheet" type="text/css" href="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.css" />
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="orders-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="orders-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="orders-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="orders-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-6 d-flex">
                    <h4 class="m-0">{{ trans('cruds.order.title_singular') }} {{ trans('global.list') }}</h4>
                    <div class="ml-4 bg-warning px-2 text-white">Pre-order</div>
                    <div class="bg-primary px-2 text-white">Regular Order</div>
                </div>
                <div class="col-6 d-flex justify-content-end align-items-center">
                    <h4 class="text-danger mr-2">Total <span class="total">0</span> Tk</h4>
                    @can('order_edit')
                        <div class="btn-group float-right mr-1">
                            <button class="btn btn-danger btn-sm dropdown-toggle" type="button" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-users-cog mr-1"></i> Change Status
                            </button>
                            <div class="dropdown-menu" x-placement="bottom-start">
                                <a class="dropdown-item btn-sm btn-change-status" data-id="10" data-status="Accepted"
                                    href="javascript:void(0)">Accepted</a>
                                <a class="dropdown-item btn-sm btn-change-status" data-id="10" data-status="Rejected"
                                    href="javascript:void(0)">Rejected</a>
                            </div>
                        </div>
                    @endcan
                    @can('order_create')
                        <a class="btn btn-success btn-sm float-right" href="{{ route('admin.orders.create') }}">
                            <i class="fa fa-plus"></i> {{ trans('global.add') }} new {{ trans('cruds.order.title_singular') }}
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <div class="card-body table-responsive">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Order w-100" data-ui-grid="orders-index">
                <thead>
                    <tr>
                        <th></th>
                        <th>Order ID</th>
                        <th>Shop Details</th>
                        <th>Zone</th>
                        <th>Order Date</th>
                        <th>Previous Order Date</th>
                        <th>Order Amount</th>
                        <th>Shop added By</th>
                        <th><select type="text" class="form-control status">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}">{{ $status }}</option>
                                @endforeach
                            </select></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection
@section('scripts')
    @parent
    <script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
    <script>
        $(function() {


            let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
            @can('!order_delete')
                let deleteButtonTrans = '{{ trans('global.datatables.delete ') }}';
                let deleteButton = {
                    text: deleteButtonTrans,
                    url: "{{ route('admin.orders.massDestroy') }}",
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
                dtButtons.push(deleteButton)
            @endcan


            $('.datatable-Order thead th').each(function() {
                var title = $(this).text();

                if (title == 'Order ID') {
                    $(this).html(
                        ' <input type="text" class="form-control order_id" name="order_id" placeholder="Order ID" />'
                    );
                }

                if (title == 'Order Date') {
                    $(this).html(
                        ' <input type="text" class="form-control daterange" name="daterange" placeholder="Date" />'
                    );

                    $('.daterange').daterangepicker({

                            timePicker: true,
                            timePickerIncrement: 1,
                            locale: {
                                format: 'YYYY-MM-DD h:mm',
                                cancelLabel: 'Clear'
                            }

                        },
                        function(start, end, label) {
                            table.columns().every(function() {
                                var table = this;
                                $('input', this.header()).on('change',
                                    function() {
                                        if (table.search() !== this.value) {
                                            table.search(this.value).draw();
                                        }
                                    });
                            });
                        });
                }

                if (title == 'Shop Details') {
                    $(this).html(
                        '<select type="text" class="form-control shop_id" ></select>');

                }
                if (title == 'Zone') {
                    $(this).html(
                        ' <select type="text" class="form-control zone_id" ></select>');
                    $(".zone_id").select2({
                        placeholder: "Select a Zone",
                        allowClear: true,
                        ajax: {
                            url: '{{ url('ajax/zone') }}',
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
                    }).trigger("change").on("select2:select", function(e) {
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
                }

            });

            $(".status").select2({
                placeholder: "Select a Status",
                allowClear: true,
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
                ordering: false,
                columnDefs: [{
                    orderable: false,
                    checkboxes: {
                        selectRow: true
                    },
                    targets: 0
                }],
                ajax: "{{ route('admin.orders.index') }}",
                columns: [{
                        data: 'placeholder',
                    },
                    {
                        data: 'id',
                    },
                    {
                        data: 'shop_details',
                        searchable: true
                    },
                    {
                        data: 'zone',
                    },
                    {
                        data: 'created_at',
                    },
                    {
                        data: 'last_order_date',
                        name: 'last_order_date'

                    },
                    {
                        data: 'amount',
                    },
                    {
                        data: 'shop_added_by',
                    },
                    {
                        data: 'status',
                        searchable: true
                    }
                ],
                order: [
                    [1, 'desc']
                ],
                lengthMenu: [10, 25, 50, 75, 100, 200,500,1000],
                pageLength: 1000,
                footerCallback: function(row, data, start, end, display) {

                    table.columns().checkboxes.deselectAll();
                    pageTotal = data.map(d => parseFloat(d.amount)).reduce((acc, curr) => acc + curr, 0);
                    $('.total').empty().append(pageTotal.toFixed(2));


                    $('.daterange').on('cancel.daterangepicker', function(ev, picker) {
                        $('.daterange').val('');
                        table.columns().search('').columns('.daterange').search('').draw();
                    });
                }
            };
            let table = $('.datatable-Order').DataTable(dtOverrideGlobals);

            $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });


            table.columns().every(function() {
                var table = this;
                $('input', this.header()).on('keyup change', function() {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });
                $('select', this.header()).on('change', function() {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });
            });


            $(document).on('keyup change', '.order_id', function(e) {
                table.columns().every(function() {
                    var table = this;
                    $('input', this.header()).on('keyup', function() {
                        if (table.search() !== this.value) {
                            table.search(this.value).draw();
                            table.columns().checkboxes.deselectAll();
                        }
                    });
                });
            });

            $(document).on('click', '.btn-status', function(e) {
                e.preventDefault();
                var status = $(this).attr('data-status');
                var id = $(this).attr('data-id');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.orders.status') }}",
                    data: {
                        'status': status,
                        'id': id,
                        '_token': _token
                    },
                    success: function(response) {
                        table.ajax.reload();
                        table.columns().checkboxes.deselectAll();
                    }
                });
            });
            $(document).on('click', '.btn-change-status', function(e) {
                e.preventDefault();
                var rows_selected = table.column(0).checkboxes.selected();
                var ids = [];
                $.each(rows_selected, function(index, rowId) {
                    ids[index] = rowId;
                });

                var status = $(this).attr('data-status');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.orders.mass_status_update') }}",
                    data: {
                        'order_ids': ids,
                        'status': status,
                        '_token': '{{ csrf_token() }}'
                    },
                    success: function(data, response) {
                        if (response === 'success') {
                            toastr.success(data.message);
                            table.columns().checkboxes.deselectAll();
                        } else {
                            toastr.error(data.message)
                        }
                        table.ajax.reload();
                    }
                });
            });

        });
    </script>
@endsection
