@extends('layouts.admin')
@section('styles')
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
@endsection
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="transaction-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="transaction-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="transaction-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="transaction-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">
            <div class="row">
                <div class="col-sm-2">
                    <a href="{{ route('admin.transaction.create') }}" rel="noopener noreferrer" class="btn btn-success"
                        role="button">
                        {{ trans('cruds.create') . ' ' . trans('cruds.transactions.title_singular') }}
                    </a>
                </div>
                <div class="col-sm-1">
                    <a href="{{route('admin.transaction.index')}}" class="btn btn-warning">Reload</a>
                </div>
                <div class="col-sm-9">
                    {{-- <form action="" method="get"> --}}
                        <div class="form-group">
                            <div class="row">
                                <div class="col-sm-2">
                                    <input name="trx_id" id="trx_id" class="custom-select" placeholder="Input Trx Id">
                                    </input>
                                </div>
                                <div class="col-sm-2">
                                    <input name="reference_to" id="reference_to" class="custom-select" placeholder="Input Reference Number">
                                    </input>
                                </div>
                                <div class="col-sm-2">
                                    <input type="text" class="form-control daterange" name="daterange" placeholder="Date" />
                                </div>
                                <div class="col-sm-2">
                                    <select name="transaction_head" id="trx_head" class="custom-select">
                                        <option value="">Transaction Head</option>
                                        @foreach ($trxheads as $trxhead)
                                            <option value="{{ $trxhead->id }}">{{ $trxhead->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-2">
                                    <select class="custom-select" id="transaction_type" name="transaction_type">
                                        <option value="">Transaction Type</option>
                                        <option value="1">{{ __('cruds.transactions.1') }}</option>
                                        <option value="2">{{ __('cruds.transactions.2') }}</option>
                                    </select>
                                </div>
                                <div class="col-sm-2">
                                    <input name="created_by" id="created_by" class="custom-select" placeholder="Input Created By">
                                    </input>
                                </div>
                            </div>
                        </div>
                    {{-- </form> --}}
                </div>
            </div>
        </div>
        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Transaction w-100" data-ui-grid="transaction-index">
                <thead>
                    <tr>
                        <th style="min-width:36px">#</th>
                        <th class="d-none">Trx of</th>
                        <th>Trx of</th>
                        <th class="no-sort">Reference</th>
                        <th class="no-sort">Trx Type</th>
                        <th class="no-sort">Total</th>
                        <th class="no-sort">Receivable amount</th>
                        <th class="no-sort">Due amount</th>
                        <th>Completion<br>Status</th>
                        <th class="no-sort">Date</th>
                        <th class="no-sort">Notes</th>
                        <th class="no-sort">Created By</th>
                        
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection
@section('scripts')
<script src="{{asset('/js/app.js')}}"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            // Initialize the date range picker
            $('.daterange').daterangepicker({
                timePicker: true,
                timePickerIncrement: 1,
                locale: {
                    format: 'YYYY-MM-DD h:mm',
                    cancelLabel: 'Clear'
                }
            });

            // Set up the change event listener
        });
                

        $(function() {
            // let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)

            let dtOverrideGlobals = {
                buttons: [],
                stateSave: true,
                processing: true,
                serverSide: true,
                retrieve: true,
                ordering: true,
                columnDefs: [{
                    orderable: false,
                    targets: "no-sort"
                }],
                ajax: "{{ route('admin.transaction.index') }}",
                columns: [{
                        data: 'id',
                        name: 'id',
                        searchable: true
                    },
                    {
                        data: 'transaction_head',
                        searchable: true,
                        visible: false,
                    },
                    {
                        data: 'reference_of',
                        searchable: false
                    },
                    {
                        data: 'referenced_to',
                        name: 'referenced_to',
                        searchable: true
                    },
                    {
                        data: 'transaction_type',
                        searchable: true
                    },
                    {
                        data: 'payable_amount',
                        searchable: false
                    },
                    {
                        data: 'received_amount',
                        searchable: false
                    },
                    {
                        data: 'due_amount',
                        searchable: false
                    },
                    {
                        data: 'is_complete',
                        searchable: false
                    },
                    {
                        data: 'created_at',
                        searchable: true

                    },
                    {
                        data: 'transaction_note',
                        searchable: false
                    },
                    {
                        data: 'name',
                        searchable: true
                    }
                    
                ],
                order: [
                    [0, 'desc']
                ],
                lengthMenu: [10, 25, 50, 75, 100, 200],
                pageLength: 25
            };
            let table = $('.datatable-Transaction').DataTable(dtOverrideGlobals);

            $("#trx_head").on("change", function(e){
                table.columns(1).search(e.target.value).draw();
            });
            $("#transaction_type").on("change", function(e){
                table.columns(4).search(e.target.value).draw();
            });
            $("#reference_to").on("keyup change", function(e){
                table.columns(3).search(e.target.value).draw();
            });
            $("#trx_id").on("keyup change", function(e){
                table.columns(0).search(e.target.value).draw();
            });
            $("#created_by").on("keyup change", function(e){
                table.columns(11).search(e.target.value).draw();
            });
            $('.daterange').on('change', function(e) {
                console.log('Selected Date Range: ' + $(this).val());
                table.columns(9).search(e.target.value).draw();
            });
            $('.daterange').on('cancel.daterangepicker', function(ev, picker) {
            $('.daterange').val('');
            table.columns().search('').columns('.daterange').search('').draw();
    });
        });
        
    </script>
@endsection
