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
                <h4 class="col-lg-3 col-md-12">Invoice Full {{ __('cruds.reports.short_return') }} Report</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.full_short_return') }}" method="GET" class="form-inline" id="filterForm">
                        Filters:
                        <select name="short_return" class="custom-select" required>
                            <option value="">&mdash;Full short/ Full return&mdash;</option>
                            <option value="Full Return" {{ isset($query['short_return']) && $query['short_return'] == "Full Return"? 'selected' : '' }}>Return</option>
                            <option value="Full Short" {{ isset($query['short_return']) && $query['short_return'] == "Full Short"? 'selected' : '' }}>Short</option>
                        </select>
                        <input type="text" name="start_date" class="date form-control mx-md-1 "
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                            <i class="fa fa-search"></i>
                        </button>
                        <button type="submit" class="py-1 btn btn-primary"
                            formaction="{{ route('admin.reports.full_short_return_download') }}" formmethod="GET">
                            <i class="fas fa-download"></i>
                        </button>
                        <a href="{{ route('admin.reports.full_short_return') }}" title="clear filter"
                            class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head text-capitalize">
                    <th>SL.</th>
                    <th width="160px">Date</th>
                    <th>shop Info</th>
                    <th>Invoice ID</th>
                    <th>Invoice Amount</th>
                    <th>Short</th>
                    <th>Return</th>
                    <th width="200px">status</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $full_short_return)
                    @if(number_format($full_short_return->order_amount,2) > 0)
                        <tr>
                            <td>{{ $key + $page }}</td>
                            <td>{{$full_short_return->date}}</td>
                            <td>{{$full_short_return->shop_id}}<br>{{$full_short_return->shop_name}}<br>{{$full_short_return->cphone}}</td>
                            <td><a href="{{route('admin.invoice.show',$full_short_return->id)}}" target="_blank" rel="nofollow">{{$full_short_return->id}}</a></td>
                            <td>{{number_format($full_short_return->order_amount,2)}}</td>
                            <td>{{number_format($full_short_return->short_amount,2)}}</td>
                            <td>{{number_format($full_short_return->return_amount,2)}}</td>
                            <td>{{$full_short_return->status}}</td>
                        </tr>
                    @endif
                        @empty
                        <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                    @endforelse
                </tbody>
                <tr class="last-row">
                    <th>{{$data->count()}}</th>
                    @if(isset($query['short_return']))
                        @if($query['short_return'] == "Full Short")
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th colspan="5">{{$totals['amount']}}</th>
                        @else
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th colspan="6">{{$totals['amount']}}</th>
                        @endif
                    @endif
                </tr>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
@endsection
