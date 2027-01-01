@extends('layouts.admin')
@section('styles')
    <link rel="stylesheet" type="text/css" href="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.css" />
    <style>
        .fixed-width {
            max-width: 100px;
        }

        form.form-inline.editableform {
            display: block;
        }

        form.form-inline.editableform .control-group.form-group {
            display: block;
        }

        form.form-inline.editableform .control-group.form-group>div {
            display: flex;
        }

        .dropdown-menu {
            max-height: 250px;
            max-width:500px;
            overflow-y: auto;
        }
        .dropbtn{
            background-color:green;
        }
        .dropbtn:hover {background-color: red}
    </style>
    <link href="{{ asset('assets/libs/x-editable/bootstrap-editable.css') }}" rel="stylesheet" type="text/css" />
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="invoice-index"] thead th {
        background-color: #164c68 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="invoice-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="invoice-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="invoice-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">

            <div class="row">
                <div class="col-md-1">
                    <b> Invoice List</b>
                </div>
                <div class="col-md-6 d-flex justify-content-start align-items-center">
                    <h4 class="text-danger mr-2">Total <span class="total">0</span> Tk</h4>
                    @can('invoice_edit')
                        <div class="btn-group float-right mr-1">
                            <button class="btn btn-danger btn-sm dropdown-toggle" type="button" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-users-cog mr-1"></i> Change Status
                            </button>
                            <div class="dropdown-menu" x-placement="bottom-start">
                                <a class="dropdown-item btn-sm btn-change-status" data-id="10" data-status="Pending"
                                    href="#">Pending</a>
                                <a class="dropdown-item btn-sm btn-change-status" data-id="10" data-status="Completed"
                                    href="#">Completed</a>
                                <a class="dropdown-item btn-sm btn-change-status" data-id="10" data-status="On The Way"
                                    href="#">On The Way</a>
                                <!--<a class="dropdown-item btn-sm btn-change-status" data-id="10" data-status="Full Short"-->
                                <!--    href="#">Full Short</a>-->
                                <!--<a class="dropdown-item btn-sm btn-change-status" data-id="10" data-status="Full Return"-->
                                <!--    href="#">Full Return</a>-->
                            </div>
                        </div>
                        {{-- <div class="btn-group float-right mr-1">
                            <button class="btn btn-warning btn-sm dropdown-toggle" type="button" data-toggle="dropdown"
                                aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-users-cog mr-1"></i> Re-Change Status
                            </button>
                            <div class="dropdown-menu" x-placement="bottom-start">
                                <a class="dropdown-item btn-sm btn-re-change-status" data-id="10" data-status="Pending"
                                    href="#">Pending</a>
                                <a class="dropdown-item btn-sm btn-re-change-status" data-id="10" data-status="Completed"
                                    href="#">Completed</a>
                                <a class="dropdown-item btn-sm btn-re-change-status" data-id="10" data-status="On The Way"
                                    href="#">On The Way</a>
                                <a class="dropdown-item btn-sm btn-re-change-status" data-id="10" data-status="On The Way"
                                    href="#">On The Way</a>
                                <!--<a class="dropdown-item btn-sm btn-re-change-status" data-id="10" data-status="Full Short"-->
                                <!--    href="#">Full Short</a>-->
                                <!--<a class="dropdown-item btn-sm btn-re-change-status" data-id="10" data-status="Full Return"-->
                                <!--    href="#">Full Return</a>-->
                            </div>
                        </div> --}}
                            
                        <!-- <div class="btn-group float-right mr-1">-->

                        <!--    <button class="btn btn-info btn-sm dropdown-toggle" type="button" data-toggle="dropdown"-->
                        <!--        aria-haspopup="true" aria-expanded="false">-->
                        <!--        <i class="fas fa-users-cog mr-1"></i> Assign DM-->
                        <!--    </button>-->
                            
                            
                        <!--    <div class="dropdown-menu scrollbar" x-placement="bottom-start">-->
                        <!--        @foreach ($delivery_man as $man)-->
                        <!--            <a class="dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $man->id }}"-->
                        <!--                href="#">{{ $man->name }}-->
                        <!--            </a>-->
                        <!--        @endforeach-->
                        <!--    </div>-->
                        <!--</div>-->
                        
                    <div class="col-md-5 justify-content-end align-items-center flex-row dropdown">
                      <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Delivery Man</button>
                        <div id="myDropdown" class="col-md-5 justify-content-end align-items-center flex-row dropdown-menu dropdown-content">
                            <input class="dropdown-item btn-sm" type="text" placeholder="Search.." id="myInput" value="">
                            @foreach ($delivery_man as $man)
                                <a class="dropdown-item btn-sm dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $man->id }}" href="#">{{ $man->name }}--{{$man->code}}--{{$man->phone}}</a>
                            @endforeach
                        </div>
                        <a href="{{ route('admin.invoice.all') }}" class="btn btn-primary">Print All</a>
                        <a href="{{ route('admin.invoice.print_merge') }}" id="mergePrintBtn" class="btn btn-primary text-white">Merge Print</a>
                    </div>
                @endcan
                </div>
            </div>
        </div>
        <div class="card-body">
            <table class=" table table-bordered table-striped ajaxTable datatable datatable-Invoice" data-ui-grid="invoice-index">
                <thead>
                    <tr>
                        <th></th>
                        <th>Invoice ID</th>
                        <th>Generated Date</th>
                        <!--<th style="width: 120px">OrderID’s</th>-->
                        <th>Shop Name</th>
                        <th>Zone</th>
                        <th>Area</th>
                        <th>Delivery Man</th>
                        {{--                    <th>TQ</th> --}}
                        <th>Discount Type</th>
                        <th>Disc.(%)</th>
                        <th>T.A</th>
                        <th>Status</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection
@section('scripts')
    @parent
    <script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
    <script src="{{ asset('assets/libs/x-editable/bootstrap-editable.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            $.fn.editable.defaults.mode = 'inline';
            $.fn.editableform.buttons =
                '<button type="submit" class="btn btn-primary editable-submit btn-xs waves-effect waves-light"><i class="mdi mdi-check"></i></button><button type="button" class="btn btn-danger editable-cancel btn-xs waves-effect"><i class="mdi mdi-close"></i></button>';
        });

        $(function() {

            let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
            @can('notification_delete')
                let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
                let deleteButton = {
                    text: deleteButtonTrans,
                    url: "{{ route('admin.notification.massDestroy') }}",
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

            $('.datatable-Invoice thead th').each(function() {
                var title = $(this).text();
                if (title == 'Status') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="status" placeholder="Status" ></select>'
                    );
                }
                if (title == 'Delivery Man') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="delivery_man_id" placeholder="Delivery" ></select>'
                    );
                }

                if (title == 'Zone') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="zone_id" placeholder="Zone" ></select>'
                    );
                }
                
                if (title == 'Area') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="area_id" placeholder="Area" ></select>'
                    );
                }

                if (title == 'Generated Date') {
                    $(this).html(
                        ' <input type="text" class="form-control " style="width: 80px"  id="daterange" name="daterange"  placeholder="Date" />'
                    );
                }

                if (title == 'Invoice ID') {
                    $(this).html(
                        ' <input type="text" class="form-control invoiceID" style="width: 80px" placeholder="Inv.ID" />'
                    );
                }
                if (title == 'Discount Type') {
                    $(this).html(`
                        <select class="form-control dtype select2" style="width: 140px">
                            <option value="">All</option>
                            <option value="0">Prev Data</option>
                            <option value="1">Regular</option>
                            <option value="2">Pre-Month</option>
                            <option value="3">Special</option>
                        </select>
                    `);
                
                    // init select2 after DOM update
                    $('.dtype.select2').select2({
                        width: 'resolve',
                        placeholder: 'Disc. Type',
                        allowClear: true
                    });
                }
                if (title == 'Disc.(%)') {
                    $(this).html(
                        ' <input type="text" class="form-control disc" style="width: 80px" placeholder="discount" />'
                    );
                }
                
                if (title == 'T.A') {
                    $(this).html(
                        ' <input type="text" class="form-control total_amount" style="width: 80px" placeholder="Total" />'
                    );
                }

                if (title == 'Shop Name') {
                    $(this).html(
                        ' <input type="text" class="form-control shop" placeholder="Shop Name" />');
                }

            });

            $("#status").select2({
                placeholder: "Status",
                allowClear: true,
                ajax: {
                    url: "{{ url('ajax/invoice-status') }}",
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
            });

            $("#zone_id").select2({
                placeholder: "Zone",
                allowClear: true,
                ajax: {
                    url: "{{ url('ajax/zone') }}",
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
            });
            
            $("#area_id").select2({
                placeholder: "Area",
                allowClear: true,
                ajax: {
                    url: "{{ url('ajax/area') }}",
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
            });

            $("#delivery_man_id").select2({
                placeholder: "Delivery",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/delivery') }}',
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
                }, {
                    orderable: false,
                    searchable: false,
                    targets: -1
                }],
                scrollY: '480px',
                scrollCollapse: true,
                ajax: "{{ route('admin.invoice.index') }}",
                columns: [{
                        data: 'id'
                    },
                    {
                        data: 'invoice'
                    },
                    {
                        data: 'date'
                    },
                    // {
                    //     data: 'orders',
                    //     className: 'fixed-width'
                    // },
                    {
                        data: 'shop_details'
                    },
                    {
                        data: 'zone'
                    },
                    {
                        data: 'area'
                    },
                    {
                        data: 'delivery',
                        width: "20%"
                    },
                    {
                        data: 'discount_type'
                    },
                    {
                        data: 'addi_discount'
                    },
                    {
                        data: 'total_amount'
                    },
                    {
                        data: 'status',
                        searchable: true
                    }
                ],
                lengthMenu: [10, 25, 50, 75, 100, 200],
                pageLength: 300,
                footerCallback: function(row, data, start, end, display) {
                    var api = this.api();
                    var numRows = api.rows().count();

                    var intVal = function(i) {
                        return typeof i === "string" ? i.replace(/[\$,]/g, "") * 1 : typeof i ===
                            "number" ? i : 0;
                    };
                    pageTotal = api.column(9).data().reduce(function(a, b) {
                        return +intVal(a) + +intVal(b);
                    }, 0);
                    $('.total').empty().append(pageTotal.toFixed(2));

                },
                fnDrawCallback: function() {

                    $('.discount').editable({
                        inputclass: "form-control-sm",
                        onblur: 'ignore',
                        url: "{{ url('/admin/invoice/update_discount') }}",
                        ajaxOptions: {
                            type: 'post',
                            dataType: 'json',
                            headers: {
                                'X-CSRF-TOKEN': "{{ csrf_token() }}"
                            }
                        },
                        success: function(response, newValue) {
                            console.log(response);
                        }
                    });

                }
                // fnRowCallback: function (nRow, aData, iDisplayIndex, iDisplayIndexFull) {
                //     $('td:eq(9)', nRow).html('<a class="xediable-example" href="#">A</a>').editable({});
                //     return nRow;
                //
                // }
            };

            let table = $('.datatable-Invoice').DataTable(dtOverrideGlobals);
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });

            $('#daterange').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    format: 'YYYY-MM-DD',
                    cancelLabel: 'Clear'
                }
            }).on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format(
                    'YYYY-MM-DD'));
                table.columns(2).search(this.value).draw();
            }).on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                table.columns(2).search(this.value).draw();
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



            $('#mergePrintBtn').on('click', function(e) {
                e.preventDefault();
            
                var rows_selected = table.column(0).checkboxes.selected();
                var ids = [];
            
                $.each(rows_selected, function(index, rowId) {
                    ids.push(rowId);
                });
            
                if (ids.length === 0) {
                    alert('Please select at least one invoice.');
                    return;
                }
            
                // Build query string
                var baseUrl = $(this).attr('href');
                var query = $.param({ invoice_ids: ids });
            
                // Redirect with GET
                window.location.href = baseUrl + '?' + query;
            });



            $(document).on('click', '.btn-status', function(e) {
                e.preventDefault();
                var status = $(this).attr('data-status');
                var id = $(this).attr('data-id');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.invoice.status') }}",
                    data: {
                        'status': status,
                        'id': id,
                        '_token': _token
                    },
                    success: function(response) {
                        table.ajax.reload();
                    },
                    error: function(err) {
                        let error = err?.responseJSON?.message || "Something went wrong";
                        toastr.error(error);
                    }
                });
            });


            // $(document).on("click", ".generateInvoice", function() {

            //     $.ajax({
            //         type: "POST",
            //         url: "{{ url('admin/invoice/generateInvoice') }}",
            //         data: {
            //             '_token': _token
            //         },
            //         success: function(response) {
            //             if (response["status"] === "success") {
            //                 toastr.success(response["message"]);
            //                 window.location.reload();
            //             } else {
            //                 toastr.error(response["message"])
            //             }
            //         }
            //     });

            // });

            $(document).on('click', '.remove-delivery-man', function(e) {
                e.preventDefault();
                var delivery_man_id = $(this).attr('data-delivery_man_id');
                var id = $(this).attr('data-id');

                if (confirm('{{ trans('global.areYouSure') }}')) {
                    $.ajax({
                        type: "post",
                        url: "{{ route('admin.invoice.remove_user') }}",
                        data: {
                            'id': id,
                            'delivery_man_id': delivery_man_id,
                            '_token': '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            if (response.status === 200) {
                                toastr.success(response.message);
                            } else {
                                toastr.error(response.message)
                            }
                            table.ajax.reload();
                        }
                    });
                }
            });
            //new code
            $(".dropbtn").click(function() {
                $(".dropdown-content").toggleClass("show");
            });
            $(document).click(function(event) {
                if (!$(event.target).closest(".dropdown").length) {
                    $(".dropdown-content").removeClass("show");
                    $("#myInput").val("");
                }
            });
            $("#myInput").on("keyup", function() {
                var input, filter, div, txtValue;
                input = $(this);
                filter = input.val().toUpperCase();
                div = $("#myDropdown");
                div.find("a").each(function() {
                  txtValue = $(this).text();
                  if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    $(this).show();
                  } else {
                    $(this).hide();
                  }
                }
                );
            });
            //new code
            $(document).on('click', '.btn-assign-delivery-man', function(e) {
                e.preventDefault();
                var rows_selected = table.column(0).checkboxes.selected();
             console.log(rows_selected);
                var ids = [];
                $.each(rows_selected, function(index, rowId) {
                    console.log(rowId);
                    ids[index] = rowId;
                });
                var delivery_man_id = $(this).attr('data-id');
                //console.log($(this).attr('value'));
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.invoice.assign_user') }}",
                    data: {
                        'invoice_ids': ids,
                        'delivery_man_id': delivery_man_id,
                        '_token': '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status === 200) {
                            toastr.success(response.message);
                            table.columns().checkboxes.deselectAll();
                        } else {
                            toastr.error(response.message)
                        }
                        table.ajax.reload();
                    }
                });
                //new code
                $(".dropdown-content").removeClass("show");
                $("#myInput").val("");
                //new code
            });

            $(document).on('click', '.btn-change-status', function(e) {
                e.preventDefault();
                var $btn = $(this); // Cache button reference
                $btn.prop('disabled', true); // Disable button
                var rows_selected = table.column(0).checkboxes.selected();
                // console.log(rows_selected);
                var ids = [];
                $.each(rows_selected, function(index, rowId) {
                    console.log(rowId);
                    ids[index] = rowId;
                });

                var status = $(this).attr('data-status');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.invoice.mass_change_status') }}",
                    data: {
                        'invoice_ids': ids,
                        'status': status,
                        '_token': '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status === 200) {
                            toastr.success(response.message);
                            table.columns().checkboxes.deselectAll();
                        } else {
                            toastr.error(response.message)
                        }
                        // table.ajax.reload();
                        table.ajax.reload(null, false);
                        table.columns().checkboxes.deselect(true);
                    },
                    complete: function() {
                        $btn.prop('disabled', false); // Re-enable button
                    }
                });
                // error: function() {
                //     toastr.error('Something went wrong!');
                // },
                // complete: function() {
                //     $btn.prop('disabled', false); // Re-enable button
                // }
            });
            $(document).on('click', '.btn-re-change-status', function(e) {
                e.preventDefault();
                var rows_selected = table.column(0).checkboxes.selected();
                var ids = [];
                $.each(rows_selected, function(index, rowId) {
                    console.log(rowId);
                    ids[index] = rowId;
                });

                var status = $(this).attr('data-status');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.invoice.re_change_status') }}",
                    data: {
                        'invoice_ids': ids,
                        'status': status,
                        '_token': '{{ csrf_token() }}'
                    },
                    success: function(response) {
                        if (response.status === 200) {
                            toastr.success(response.message);
                            table.columns().checkboxes.deselectAll();
                        } else {
                            toastr.error(response.message)
                        }

                        table.ajax.reload(null, false);
                        table.columns().checkboxes.deselect(true);
                    }
                });
            });
        });
    </script>
@endsection
