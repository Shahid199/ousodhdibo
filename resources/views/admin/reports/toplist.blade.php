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
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-3 col-md-12">Toplist</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.toplist') }}" method="GET" class="form" id="filterForm">
                        <div class="form-group row">
                            Filters:
                            <div class="col-md-2">
                                <input type="search" name="toplist_id" class="form-control"
                                    value="{{ $query['toplist_id'] ?? null }}" placeholder="Toplist ID">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="start_date" class="date form-control"
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="end_date" class="date form-control"
                                    value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                            </div>
                            <div class="col-md-2">
                                <select name="delivery_man" class="custom-select">
                                    <option value="">--Delivery Man--</option>
                                    @foreach ($delivery_men as $delivery_man)
                                        <option value="{{ $delivery_man->id }}" {{(isset($query['delivery_man']) && ((int)$query['delivery_man'] == (int)$delivery_man->id)) ? "selected":""}}>{{ $delivery_man->name }} ({{$delivery_man->code}})</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                                <i class="fa fa-search"></i>
                            </button>
                            <button type="submit" class="py-1 btn btn-primary"
                                formaction="{{ route('admin.reports.toplist_download') }}" formmethod="GET">
                                <i class="fas fa-download"></i>
                            </button>
                            <a href="{{ route('admin.reports.toplist') }}" title="clear filter"
                                class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head">
                    <th>SL.</th>
                    <th width="172px">Date</th>
                    <th>ID</th>
                    {{-- <th>Initial amount (৳)</th> --}}
                    <th>Delivered amount (৳)</th>
                    <th>Return amount (৳)</th>
                    <th>Sales amount (৳)</th>
                    <th>Purchase amount (৳)</th>
                    <th>Profit (৳)</th>
                    <th>Delivery Info</th>
                </thead>
                <tbody id="tableBody">
                    @include('admin.reports.partials.toplist', ['data' => $data])
                    <tr class="last-row">
                        <th colspan="3">Totals</th>
                        <th>Delivered amount (৳): {{ $totals['toplist_amount'] }}</th>
                        <th>Return amount (৳): {{ $totals['return_amount'] }}</th>
                        <th>Sales amount (৳): {{ $totals['sale_amount'] }}</th>
                        <th>Purchase amount (৳): {{ $totals['product_purchase_amount'] }}</th>
                        <th>Profit (৳): {{ $totals['profit'] }}</th>
                        <th></th>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
@endsection
