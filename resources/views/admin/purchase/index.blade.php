@extends('layouts.admin')
@section('styles')
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <style>
        .sticky-div {
            background-color: #f0f0f0; /* Light grey background for visibility */
            padding: 10px;
            border: 1px solid #ccc;
            position: -webkit-sticky; /* Safari */
            position: sticky;
            top: 5px; /* Distance from the top of the viewport when it becomes sticky */
            z-index: 100; /* Ensure it stays on top of other content */
        }
    </style>
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="purchase-index"] thead th {
        background-color: #165c65 !important;
        border-bottom: 3px solid #3b9c69 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="purchase-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="purchase-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="purchase-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

@can('purchase_create')
<div class="row sticky-div">
    <div class="col-lg-12">
        
        <a class="btn btn-success" href="{{ route('admin.purchase.create') }}">
            {{ trans('global.add') }} {{ trans('cruds.purchase.title_singular') }}
        </a>
        <!--<a class="ml-3 btn btn-danger" href="{{ route('admin.purchase.revertShow') }}">-->
        <!--    {{ trans('global.revert') }} {{ trans('cruds.purchase.title_singular') }}-->
        <!--</a>-->
        <a class="ml-3 btn btn-danger" href="#" id="total_amount">
        </a>
        <form action="{{route('admin.stock.backup')}}" method="post" class="float-right">
            @csrf
            <input type="hidden" name="db_table" value="stock">
            <button class="btn btn-primary" type="submit">
                {{ trans('cruds.purchase.backup_stock') }}
            </button>
        </form>
       
    </div>
</div>
 @endcan


<div class="card">
    <div class="card-header">
        {{ trans('cruds.purchase.title_singular') }} {{ trans('global.list') }}
    </div>
    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Purchase" data-ui-grid="purchase-index">
            <thead>
                <tr>
                    <th>Purchase ID</th>
                    <th>{{ trans('cruds.purchase.fields.dates') }}</th>
                    <th>{{ trans('cruds.purchase.fields.voucher_no') }}</th>
                    <th>{{ trans('cruds.purchase.fields.supplier_id') }}</th>
                    <th>Reference</th>
                    <th>{{ trans('cruds.purchase.fields.purchase_executive') }}</th>
                    <th>Received by</th>
                    <!--<th>{{ trans('cruds.purchase.fields.amount') }}</th>-->
                    <th>{{ trans('cruds.purchase.fields.paid') }}</th>
                    <!--<th>Trx. ID</th>-->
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
<script src="{{asset('/js/app.js')}}"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
<script>



$(function() {
        let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
        @can('purchase_delete')
        let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
        let deleteButton = {
            text: deleteButtonTrans,
            url: "{{ route('admin.purchase.massDestroy') }}",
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

        $('.datatable-Purchase thead th').each(function () {
            var title = $(this).text();
            if(title == 'Purchase ID'){
                $(this).html(' <input type="text" class="form-control" name="id" id="id" placeholder="ID"/>');
            }
            if(title == 'Voucher No'){
                $(this).html(' <input type="text" class="form-control" name="voucher_no" id="voucher_no" placeholder="Voucher No"/>');
            }
            if(title == 'Reference'){
                $(this).html(' <input type="text" class="form-control" name="reference" id="reference" placeholder="Reference"/>');
            }
            
            if(title == 'Date'){
                // $(this).html(' <input type="text" class="form-control date" name="dates" placeholder="Date" />');
                // $('.date').daterangepicker({
                //     autoUpdateInput: true,
                //     singleDatePicker: true,
                //     locale: {
                //         format: 'YYYY-MM-DD',
                //     }
                // }).on('cancel.daterangepicker', function(ev, picker) {
                //     $('.date').val('');
                //     table.columns().search( '' ).columns( '.dates' ).search( '' ).draw();
                // });
                
                //new code for range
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
                //new code for range

            }
            
            
            if(title == 'Supplier'){
                $(this).html(' <select type="text" class="form-control" id="supplier_id" placeholder="Supplier" ></select>');
                // $(this).html(' <input type="text" class="form-control" name="supplier_id" id="supplier_id" placeholder="Supplier"/>');
            }
            if(title == 'Received by'){
                $(this).html(' <select type="text" class="form-control" id="receiver_id" ></select>');
            }
            if(title == 'Purchase Executive'){
                $(this).html(' <select type="text" class="form-control" id="executive_id"  ></select>');
            }

        });

    $("#supplier_id").select2({
        placeholder: "Supplier",
        allowClear: true,
        ajax: {
            url: '{{ url('ajax/supplier') }}',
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

    $("#receiver_id").select2({
        placeholder: "Purchase Executive",
        allowClear: true,
        ajax: {
            url: '{{ url('ajax/employee') }}',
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



    $("#executive_id").select2({
        placeholder: "Received by",
        allowClear: true,
        ajax: {
            url: '{{ url('ajax/employee') }}',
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



    // $('.date').daterangepicker({
    //     singleDatePicker: true,
    //     locale: {
    //         format: 'YYYY-MM-DD',
    //         cancelLabel: 'Clear'
    //     }
    // });

        let dtOverrideGlobals = {
            // buttons: [],
            processing: true,
            serverSide: true,
            retrieve: true,
            columnDefs: [{
                orderable: false,
                className: '',
                targets: 0
            }],
            select:[],
            aaSorting: [],
            scrollY: '480px',
            scrollCollapse: true,
            ajax: "{{ route('admin.purchase.index') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'dates', name: 'dates' },
                { data: 'voucher_no', name: 'voucher_no' },
                { data: 'supplier_id', name: 'supplier_id'},
                { data: 'reference', name: 'reference'},
                { data: 'receiver_id', name: 'receiver_id'},
                { data: 'executive_id', name: 'executive_id'},
                // { data: 'amount', name: 'amount', searchable:false},
                { data: 'paid', name: 'paid', searchable:false},
                // { data: 'transactions', name:'transactions.id'},
                {data: 'actions', name: '{{ trans('global.actions') }}', searchable: false}
            ],
            ordering:false,
            pageLength:500,
            drawCallback: function() {
                calculateSum();
            }
        };
        let table = $('.datatable-Purchase').DataTable(dtOverrideGlobals);
        $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
        function calculateSum() {
            let totalAmount = 0;
            table.rows({ page: 'current' }).every(function (rowIdx, tableLoop, rowLoop) {
                var data = this.data();
                totalAmount += parseFloat(data.final_val_total) || 0;
            });
            $('#total_amount').text(totalAmount.toFixed(2));
        }
    calculateSum();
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
                    console.log(this.value);
                    table.search(this.value).draw();
                }
            });
            calculateSum();
        });
     
    
        //         $("#supplier_id").on("change", function(e){
        //         table.columns(3).search(e.target.value).draw();
        // });

    // $('.date').on('cancel.daterangepicker', function(ev, picker) {
    //     $('.date').val('');
    //     table.columns().every(function () {
    //         var table = this;
    //         $('input', this.header()).on('change', function () {
    //             if (table.search() !== this.value) {
    //                 table.search(this.value).draw();
    //             }
    //         });
    //     });
    // });
    
    $('.daterange').on('cancel.daterangepicker', function(ev, picker) {
        $('.daterange').val('');
            table.columns().search('').columns('.daterange').search('').draw();
    });
    });

</script>

@endsection

