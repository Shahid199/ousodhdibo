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
    <div class="card mb-0">
        <div class="card-header">
            <div class="row align-items-center">
                <h4 class="col-lg-3 col-md-12">Order Sales Report</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.order_sales') }}" method="GET" class="form-inline" id="filterForm">
                        Filters:
                        <input type="search" name="order_id" class="mx-md-1  form-control"
                            value="{{ $query['order_id'] ?? null }}" placeholder="Order ID">
                        <input type="text" name="start_date" class="date form-control mx-md-1 "
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                            <i class="fa fa-search"></i>
                        </button>
                        <button type="submit" class="py-1 btn btn-primary"
                            formaction="{{ route('admin.reports.order_sales_download') }}" formmethod="GET">
                            <i class="fas fa-download"></i>
                        </button>
                        <a href="{{ route('admin.reports.order_sales') }}" title="clear filter"
                            class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head">
                    <th>SL.</th>
                    <th width="200px">Date</th>
                    <th>Order ID</th>
                    <th>Order amount (৳)</th>
                    <th>Sales amount (৳)</th>
                    <th>Purchase amount (৳)</th>
                    <th>Profit (৳)</th>
                </thead>
                <tbody id="tableBody">
                    @include('admin.reports.partials.order_sales', ['data' => $data])
                    <tr class="last-row">
                        <th colspan="3">Totals</th>
                        <th>Order amount (৳): {{ $totals['order_amount'] }}</th>
                        <th>Sales amount (৳): {{ $totals['sale_amount'] }}</th>
                        <th>Purchase amount (৳): {{ $totals['product_purchase_amount'] }}</th>
                        <th>Profit (৳): {{ $totals['profits'] }}</th>
                    </tr>
                </tbody>
            </table>
            @if ($has_query === false)
                <div class="d-flex justify-content-center mt-2 mediaOnly">
                    {{ $data->onEachSide(7)->links('vendor.pagination.bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        // $(window).scroll(function() {

        //     let table = document.getElementById("stickyTHead");
        //     if (window.pageYOffset >= 200) {
        //         table.classList.add("sticky")
        //     } else {
        //         table.classList.remove("sticky");
        //     }
        // });
    </script>
@endsection
