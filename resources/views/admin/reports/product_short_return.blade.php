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
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <h4 class="col-lg-3 col-md-12">Product Full {{ __('cruds.reports.short_return') }} Report</h4>
                <div class="col-lg-9 col-md-12 mediaOnly">
                    <div class="container-fluid">
                        <form action="{{ route('admin.reports.product_short_return') }}" method="GET"
                            class="form-inline"
                            id="filterForm">
                            <div class="row w-100">
                                <div class="col-md-3">
                                    <select name="shop_id" id="shop_id" class="custom-select select2">
                                        <option value="">--SELECT ANY SHOP--</option>
                                        @foreach ($allShops as $shop)
                                            <option value="{{ $shop->user_id }}" @if(isset($query['shop_id']) && $shop->user_id == $query['shop_id']) selected @endif>{{ $shop->shop_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="d-flex flex-row col-md-9">
                                    <input type="number" placeholder="product id" class="form-control ml-md-1"
                                        name="product_id"
                                        min="1" value="{{ $query['product_id'] ?? null }}">
                                    <input type="text" name="start_date" class="date form-control mx-md-1 "
                                        value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                                    <input type="text" name="end_date" class="date form-control"
                                        value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                                    <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                                        <i class="fa fa-search"></i>
                                    </button>
                                    <button type="submit" class="py-1 btn btn-primary"
                                        formaction="{{ route('admin.reports.product_short_return_download') }}"
                                        formmethod="GET">
                                        <i class="fas fa-download"></i>
                                    </button>
                                    <a href="{{ route('admin.reports.product_short_return') }}" title="clear filter"
                                        class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head text-capitalize">
                    <th width="60px">SL.</th>
                    <th width="20%">shop ID&mdash;name</th>
                    <th width="25%">product ID&mdash;name</th>
                    {{-- <th>order_amount (৳)</th> --}}
                    <th>prod. details</th>
                    <th>short amount (৳)</th>
                    <th>short qty</th>
                    <th>return amount (৳)</th>
                    <th>return qty</th>
                    <th>Date</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $short_return)
                        @php
                            $shop = $shops->where('user_id', $short_return->shop_id)->first();

                            $product = $products->where('id', $short_return->product_id)->first();
                        @endphp
                        <tr>
                            <td>{{ $key + $page }}</td>

                            <td>{{ $shop->id ?? 'NOT FOUND' }}&mdash;{{ $shop->shop_name ?? 'NOT FOUND' }}</td>
                            <td>{{ $product->id ?? 'NOT FOUND' }}&mdash;{{ $product->commercial_name ?? 'NOT FOUND' }}
                            </td>
                            <td>{{ number_format($short_return->sale_price, 2) }} &times; {{ $short_return->quantity }} =
                                {{ number_format($short_return->sale_price * $short_return->quantity, 2) }}</td>
                            <td>{{ number_format($short_return->short_amount, 2) }}</td>
                            <td>{{ $short_return->short_quantity }}</td>
                            <td>{{ number_format($short_return->return_amount, 2) }}</td>
                            <td>{{ $short_return->return_quantity }}</td>
                            <td>{{ $short_return->order_date }}</td>
                        </tr>
                    @empty
                        <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                    @endforelse
                    <tr class="last-row">
                        <th colspan="4" class="text-center">Totals</th>
                        <th>Short (৳): {{ $totals['short'] }}</th>
                        <th>Short Qty: {{ $totals['short_qty'] }}</th>
                        <th>Return (৳): {{ $totals['return'] }}</th>
                        <th>Return Qty: {{ $totals['return_qty'] }}</th>
                        <th colspan="1"></th>
                    </tr>
                </tbody>
            </table>
            @if ($has_query === false)
                <div class="d-flex justify-content-center mt-2 mediaOnly">
                    {{ $data->onEachSide(3)->links('vendor.pagination.bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(function() {
            // $("#shop_id").select2({
            //     placeholder: "Select a Shop",
            //     allowClear: true,
            //     width: 'resolve',
            // });
        });
    </script>
@endsection
