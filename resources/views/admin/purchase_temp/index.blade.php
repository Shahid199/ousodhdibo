@extends('layouts.admin')
@section('styles')
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="purchase-temp-index"] thead th {
        background-color: #1b586d !important;
        border-bottom: 3px solid #54a45d !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="purchase-temp-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="purchase-temp-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="purchase-temp-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

@can('delivery_man_create')
<div style="margin-bottom: 10px;" class="row">
        <div class="col-lg-12">
            <a class="btn btn-success" href="{{ route('admin.purchase_temp.create') }}">
                {{ trans('global.add') }} {{ trans('cruds.purchase.title_singular') }}
            </a>
        </div>
</div>

@endcan
<div class="card">
    <div class="card-header">
        {{ trans('cruds.purchase.title_singular') }} {{ trans('global.list') }}
    </div>
    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Purchase" data-ui-grid="purchase-temp-index">
            <thead>
                <tr>
                    <th>Purchase ID</th>
                    <th>{{ trans('cruds.purchase.fields.dates') }}</th>
                    <th>{{ trans('cruds.purchase.fields.voucher_no') }}</th>
                    <th>Reference</th>
                    <th>{{ trans('cruds.purchase.fields.supplier_id') }}</th>
                    <th>{{ trans('cruds.purchase.fields.purchase_executive') }}</th>
                    <th>{{ trans('cruds.purchase.fields.amount') }}</th>
                    <th>Status</th>
                    <th>Approved Time</th>
                    <th>Approved By</th>
                    <th>Purchased ID</th>
                    <th>&nbsp;</th>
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
    $("#executive_id").select2({
        placeholder: "executive",
        allowClear: true,
        ajax: {
            url: '{{ url('ajax/contact_person') }}',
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
            columnDefs: [{
                orderable: false,
                className: '',
                targets: 0
            }],
            select:[],
            aaSorting: [],
            ajax: "{{ route('admin.purchase_temp.GetPurchaseTemp') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'dates', name: 'dates' },
                { data: 'voucher_no', name: 'voucher_no' },
                { data: 'reference', name: 'reference' },
                { data: 'supplier_id', name: 'supplier_id'},
                { data: 'executive_id', name: 'executive_id'},
                { data: 'amount', name: 'amount', searchable:false},
                { data: 'status', name: 'status', searchable:false},
                { data: 'updated_at', name: 'updated_at', searchable:false},
                { data: 'approved_by', name: 'approved_by', searchable:false},
                { data: 'purchased_id', name: 'purchased_id', searchable:false},
                {data: 'actions', name: '{{ trans('global.actions') }}', searchable: false}
            ],
            ordering:false,
            pageLength: 500,
        };
        let table = $('.datatable-Purchase').DataTable(dtOverrideGlobals);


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

