@extends('layouts.admin')
@section('styles')
    <link rel="stylesheet" type="text/css" href="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <style>
        .fixed-width {
            max-width: 100px;
        }
    </style>
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="toplist-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="toplist-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="toplist-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="toplist-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">

            <div class="row">
                <div class="col-4">
                    <b>Top List</b>
                    <a class="ml-3 btn btn-danger" href="#" id="total_amount"></a>
                </div>
                
                <div class="col-md-8 d-flex justify-content-end">
                    <form id="generateToplistForm" class="form-inline">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm">
                            Generate Toplist
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <div class="card-body">
            <table class=" table table-bordered table-striped ajaxTable datatable datatable-TopList" data-ui-grid="toplist-index">
                <thead>
                    <tr>
                        <th></th>
                        <th>TopList ID</th>
                        <th>Delivery Man</th>
                        <th>Date</th>
                        <th>Total Order Amount</th>
                        <th>Total Collectable Amount</th>
                        <th>Status</th>
                        <th>Trx. ID</th>
                        <th></th>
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
            $('#generateToplistForm').on('submit', function(e) {
                e.preventDefault(); // prevent normal page reload
        
                $.ajax({
                    url: "{{ route('admin.toplist.generateToplist') }}",
                    method: "POST",
                    data: $(this).serialize(),
                    success: function(response) {
                        // show success toast
                        toastr.success(response.message);
                    },
                    error: function(xhr) {
                        // show error toast
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            toastr.error(xhr.responseJSON.message);
                        } else {
                            toastr.error('Something went wrong!');
                        }
                    }
                });
            });
            $('.datatable-TopList thead th').each(function() {
                var title = $(this).text();
                
                if (title == 'TopList ID') {
                    $(this).html(
                        ' <input type="text" class="form-control" id="TopList ID" placeholder="TopList ID" />'
                        );
                }
                
                if (title == 'Status') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="status" placeholder="Status" ></select>'
                        );
                }
                if (title == 'Delivery Man') {
                    $(this).html(
                        ' <select type="text" class="form-control delivery_man_id" placeholder="Delivery" ></select>'
                        );
                }
                if (title == 'Date') {
                    $(this).html(
                        ' <input type="text" class="form-control date " style="width: 120px" placeholder="Date" />'
                        );

                }
                if (title == 'Invoice ID') {
                    $(this).html(
                        ' <input type="text" class="form-control invoiceID" style="width: 120px" placeholder="Invoice ID" />'
                        );
                }
                if (title == 'Shop Name') {
                    $(this).html(
                    ' <input type="text" class="form-control shop" placeholder="Shop Name" />');
                }
            });

            $(".delivery_man_id").select2({
                placeholder: "Select a Delivery Man",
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

            // $('.date').daterangepicker({
            //     singleDatePicker: true,
            //     locale: {
            //         format: 'YYYY-MM-DD',
            //     }
            // });
            
            $('.date').daterangepicker({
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
                ajax: "{{ route('admin.toplist.index') }}",
                columns: [{
                        data: 'id',
                    },
                    {
                        data: 'id',
                    },
                    {
                        data: 'delivery'
                    },
                    {
                        data: 'date',
                        searchable: true,
                        orderable: false
                    },
                    {
                        data: 'total',
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'status',
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'status',
                        searchable: false,
                        orderable: false
                    },
                    {
                        data: 'transactions',
                        name: 'transactions.id'
                    },
                    {
                        data: 'actions'
                    }
                ],
                lengthMenu: [10, 25, 50, 75, 100, 200],
                pageLength: 300,
                drawCallback: function() {
                    calculateSum();
                },
                footerCallback: function(row, data, start, end, display) {
                    // var api = this.api();
                    // var numRows = api.rows().count();
                    //
                    // var intVal = function (i) {
                    //     return typeof i === "string" ? i.replace(/[\$,]/g, "") * 1 : typeof i === "number" ? i : 0;
                    // };
                    // pageTotal = api.column(6).data().reduce(function (a, b) {
                    //     return +intVal(a) + +intVal(b);
                    // }, 0);
                    // $('.total').empty().append(pageTotal.toFixed(2));
                    $('.date').on('cancel.daterangepicker', function(ev, picker) {
                        $('.date').val('');
                        table.columns().search('').columns('.date').search('').draw();
                    });
                }
            };

            let table = $('.datatable-TopList').DataTable(dtOverrideGlobals);
            $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
            
            function calculateSum() {
                let totalAmount = 0;
            
                table.rows({ page: 'current' }).every(function () {
                    let data = this.data();
                    // console.log(data);
                    // if (data.top_list_invoices && Array.isArray(data.top_list_invoices)) {
                    data.top_list_invoices.forEach(function (invoice) {
                        console.log(invoice.invoice.delivered_amount_after_round);
                        totalAmount += parseFloat(invoice.invoice.delivered_amount_after_round) || 0;
                    });
                    // }
                });
                // console.log(totalAmount);
            
                $('#total_amount').text(totalAmount.toFixed(2));
            }
            calculateSum();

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
                    }
                });
            });


            $(document).on("click", ".generateInvoice", function() {

                $.ajax({
                    type: "POST",
                    url: '{{ url('admin/invoice/generateInvoice') }}',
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
                        } else {
                            toastr.error(response.message)
                        }
                        table.ajax.reload();
                    }
                });
            });
        });
    </script>
@endsection
