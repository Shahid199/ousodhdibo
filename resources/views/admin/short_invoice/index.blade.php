@extends('layouts.admin')
@section('styles')
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="short-invoice-index"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #66a841 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="short-invoice-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="short-invoice-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="short-invoice-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

<div style="margin-bottom: 10px;" class="row">
        <div class="col-lg-12">
            <a class="btn btn-success" href="{{ route('admin.short_invoice.create') }}">
                Add Short Invoice
            </a>
        </div>
</div>
<div class="card">
    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Purchase-return" data-ui-grid="short-invoice-index">
            <thead>
                <tr>
                    <th>Short ID</th>
                    <th>Date</th>
                    <th>invoice Id</th>
                    <th>Total Short Amount</th>
                    <th>Status</th>
                    <th>Created By</th>
                    <th>Approved By</th>
                    <th>Actions</th>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function() {
        $('.datatable-Purchase-return thead th').each(function () {
            var title = $(this).text();
            if(title == 'Short ID'){
                $(this).html(' <input type="text" class="form-control" name="id" id="id" placeholder="Short ID"/>');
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
            if(title == 'Invoice Id'){
                $(this).html(' <input type="text" class="form-control" name="invoice_id" id="invoice_id" placeholder="Invoice ID"/>');//executive_id = purchase_id
            }
            if(title == 'Status'){
                $(this).html(`
                        <select id="status" name="status" class="form-control">
                            <option value="">-- All Status --</option>
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                        </select>
                    `);
            }
            if(title == 'Created By'){
                $(this).html(` <select id="created_person" name="created_person" class="form-control"></select>`);
            }
            if(title == 'Approved By'){
                $(this).html(` <select id="granted_person" name="granted_person" class="form-control"></select>`);
            }

        });
        $('#created_person').select2({
            placeholder: "Select person",
            allowClear: true,
            ajax: {
                url: "{{ url('ajax/employee') }}",
                type: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                processResults: function (data) {
                    return {
                        results: data // must be an array of { id, text }
                    };
                }
            }
        });
        $('#granted_person').select2({
        placeholder: "Select person",
        allowClear: true,
        ajax: {
            url: "{{ url('ajax/employee') }}",
            type: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            processResults: function (data) {
                return {
                    results: data // must be an array of { id, text }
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
            ajax: "{{ route('admin.short_invoice.index') }}",
            columns: [
                { data: 'id', name: 'id' },
                { data: 'date', name: 'date' },
                { data: 'invoice_id', name: 'invoice_id'},
                { data: 'total_short_value', name: 'total_short_value', searchable:false},
                { 
                    data: 'status', 
                    name: 'status', 
                    searchable:true,
                    render: function (data, type, row) {
                        if (data === 'Pending') {
                            return '<span style="color: red; font-weight: bold;">' + data + '</span>';
                        }
                        else return '<span style="color: green; font-weight: bold;">' + data + '</span>';
                    }
                },
                { data: 'created_person', name: 'created_person', searchable:true},
                {
                    data: 'granted_person', 
                    name: 'granted_person', 
                    searchable:true,
                    render: function (data, type, row) {
                        if (data === 'N/G') {
                            return '<span style="color: red; font-weight: bold;">' + data + '</span>';
                        }
                        return data;
                    }
                },
                {data: 'actions', name: 'actions', orderable: false, searchable: false}
            ],
            ordering:false,
            pageLength: 500,
        };
        let table = $('.datatable-Purchase-return').DataTable(dtOverrideGlobals);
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
                        // console.log(this.value);
                        table.search(this.value).draw();
                    }
                });
            });
        $('.daterange').on('cancel.daterangepicker', function(ev, picker) {
            $('.daterange').val('');
                table.columns().search('').columns('.daterange').search('').draw();
        });
        $(document).on('click', '.short_del', function () {
        const id = $(this).data('id');
        console.log(id);
        let url = "{{ route('admin.short_invoice.delete', ':id') }}";
        url = url.replace(':id', id);
    
        Swal.fire({
            title: 'Are you sure?',
            text: "Do you want to Delete?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, Delete it!',
            cancelButtonText: 'No'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        id: id
                    },
                    success: function (response) {
                        console.log(response.message);
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            showConfirmButton: true
                        }).then(() => {
                                 location.reload();
                            });
                    },
                    error: function(xhr) {
                        let response = xhr.responseJSON;
                        let message = response?.message || 'Something went wrong.';
                        Swal.fire({
                            icon: 'error',           // shows error icon
                            title: 'Error!',
                            text: message,
                            showConfirmButton: true
                        });
                    }
                });
            }
        });
    });
    });

</script>

@endsection

