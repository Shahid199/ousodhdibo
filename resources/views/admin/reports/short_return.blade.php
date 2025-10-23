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
                <h4 class="col-lg-3 col-md-12">Order {{ __('cruds.reports.short_return') }} Report</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.short_return') }}" method="GET" class="form-inline" id="filterForm">
                        Filters:
                        <select name="short_return" class="custom-select" required>
                            <option value="">&mdash;short/return&mdash;</option>
                            <option value="Full Return" {{ isset($query['short_return']) && $query['short_return'] == "Full Return"? 'selected' : '' }}>Full Return</option>
                            <option value="Full Short" {{ isset($query['short_return']) && $query['short_return'] == "Full Short"? 'selected' : '' }}>Full Short</option>
                        </select>
                        <input type="text" name="start_date" class="date form-control mx-md-1 "
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                            <i class="fa fa-search"></i>
                        </button>
                        <button type="submit" class="py-1 btn btn-primary"
                            formaction="{{ route('admin.reports.short_return_download') }}" formmethod="GET">
                            <i class="fas fa-download"></i>
                        </button>
                        <a href="{{ route('admin.reports.short_return') }}" title="clear filter"
                            class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head text-capitalize">
                    <th>SL.</th>
                    <th>Invoice &mdash; Order</th>
                    <th width="200px">shop name</th>
                    <th>unit price (৳)</th>
                    <th width="25%">৳ short amount (count)</th>
                    <th width="25%">৳ return amount (count)</th>
                    <th width="160px">Date</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $short_return)
                        @php
                            $shop = $shops->where('id', $short_return->shop_id)->first();

                            $short_products = $products->whereIn('id', explode(",",$short_return->short_products))->values();
                            $short_products_len = $short_products->count();

                            $return_products = $products->whereIn('id', explode(",",$short_return->return_products))->values();
                            $return_products_len = $return_products->count();

                            $invoice = $invoices->where('order_id',$short_return->id)->first();
                        @endphp
                        <tr>
                            <td>{{ $key + $page }}</td>
                            <td>
                                <a class="font-weight-bold  font-monospace" href="{{route('admin.invoice.show',$invoice->invoice_id ?? 0)}}" target="_blank">{{$invoice->invoice_id ?? "invalid"}}</a>
                                &mdash;
                                <a class="font-weight-bold  font-monospace" href="{{route('admin.orders.show',$short_return->id)}}" target="_blank">{{$short_return->id}}</a>
                            </td>
                            <td>{{ $shop->shop_name ?? 'NOT FOUND' }}</td>
                            <td>{{ $short_return->sale_price }}</td>
                            <td>{{ $short_return->short_amount . '(' . $short_return->total_short . ')' }}<br />
                                @if(!is_null($short_products)) 
                                    @foreach($short_products as $key=>$p)
                                        <a href="{{route('admin.products.show',$p->id)}}" target="_blank">{{$p->commercial_name}}</a>
                                        @if($key < $short_products_len-1) &#10073; @endif
                                    @endforeach
                                @endif
                            </td>
                            <td>{{ $short_return->return_amount . '(' . $short_return->total_return . ')' }}<br />
                                @if(!is_null($return_products)) 
                                    @foreach($return_products as $key=>$p)
                                        <a href="{{route('admin.products.show',$p->id)}}" target="_blank">{{$p->commercial_name}}</a>
                                        @if($key < $return_products_len-1) &#10073; @endif
                                    @endforeach
                                @endif
                            </td>
                            <td>{{ $short_return->order_date }}</td>
                        </tr>
                    @empty
                        <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                    @endforelse
                    <tr class="last-row">
                        <th>{{$data->count()}}</th>
                        <th colspan="3">Totals</th>
                        <th>৳{{$totals['short_amount']}}</th>
                        <th>৳{{$totals['return_amount']}}</th>
                        <th colspan="1"></th>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
@endsection
