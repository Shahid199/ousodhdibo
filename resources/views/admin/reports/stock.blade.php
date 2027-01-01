@extends('layouts.admin')
@section('styles')
    <style>
        .content-page {
            padding: 0 15px 20px 15px;
            min-height: 90vh !important;
            margin-top: 60px;
        }
    </style>
@endsection

@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="reports-stock"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-stock"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-stock"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-stock"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card mb-0">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-6">{{ trans('cruds.reports.stock') }}</h4>

                <div class="col-lg-8 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.stock_regenerate') }}" method="POST" class="form">
                        @csrf
                        <button type="submit" class="py-1 btn btn-primary">
                            Re-Generate
                        </button>
                    </form>
                </div>
            </div>
        </div>


        <div class="card-body pb-4 mb-2">
            {{-- <table class="table table-striped mb-0">
                <thead class="table-head text-capitalize">
                    <th>#</th>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Current Stock</th>
                    <th>Order Amount</th>
                    <th>Pre-Order Amount</th>
                    <th>Starting Stock</th>
                    <th>Range</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $stock)
                        <tr>
                            <td>{{1+$key}}</td>
                            <td><a target="_blank"
                                    href="{{ route('admin.products.show', $stock->product_id) }}">{{ $stock->product_id }}</a>
                            </td>
                            <td>{{ $stock->product_name }}<br/>{{$stock->company}}</td>
                            <td>{{ $stock->current_stock }}</td>
                            <td>{{ $stock->order_amount }}</td>
                            <td>{{ $stock->pre_order_amount }}</td>
                            <td>{{$stock->current_stock+
                                $stock->order_amount+
                                $stock->pre_order_amount}}</td>
                            <td>{{ $stock->time_range }}</td>
                        </tr>
                    @empty
                        <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                    @endforelse
                </tbody>
            </table> --}}
            <table class="table table-bordered table-striped table-hover ajaxTable datatable datatable-stock-report" data-ui-grid="reports-stock">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Current Stock</th>
                        <th>Order Amount</th>
                        <th>Pre-Order Amount</th>
                        <th>Starting Stock</th>
                        <th>Range</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {

            $('.datatable-stock-report thead th').each(function() {
                var title = $(this).text();
                if (title == 'ID') {
                    $(this).html(
                        ' <input type="text" class="form-control product_id" name="product_id" placeholder="Product ID" />'
                    );
                }
                if (title == 'Name') {
                    $(this).html(
                        ' <input type="text" class="form-control product_name" name="name" placeholder="Product Commercial Name" />'
                    );
                }
                if (title == 'Current Stock') {
                    $(this).html(
                        '<select type="text" class="form-control quantity" id="quantity" name="quantity" ><option>All</option><option value="1">Positive</option><option value="0">Zero</option><option value="-1">Negative</option></select>'
                    );
                    $(".quantity").select2();
                }
            });

            var table = $('.datatable-stock-report').DataTable({
                // buttons: [],
                columnDefs: [{
                    targets: 0
                }],
                select: [],
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.reports.stock') }}",
                    data: function(d) {
                        d.product_generics_id = $('#product_generics_id').val();
                        d.manufacturing_company_id = $('#manufacturing_company_id').val();
                    }
                },
                columns: [{
                        data: 'product_id'
                    },
                    {
                        data: 'product_name'
                    },
                    {
                        data: 'current_stock'
                    },
                    {
                        data: 'order_amount',
                        searchable: false
                    },
                    {
                        data: 'pre_order_amount',
                        searchable: false
                    },
                    {
                        data: 'starting_stock',
                        searchable: false
                    },
                    {
                        data: 'time_range',
                        searchable: false
                    }
                ],
                ordering: false,
                pageLength: 100,
            });

            $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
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
                $('select', this.header()).on('keyup change', function() {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });
            });

            $(document).on('click', 'span.select2-selection__choice__remove', function() {
                table.ajax.reload();
            })
        });
    </script>
@endsection
