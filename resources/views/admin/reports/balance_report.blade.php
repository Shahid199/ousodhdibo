@extends('layouts.admin')
@section('styles')
    <style>

    </style>
@endsection
@section('content')
    <div class="card">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-12">Balance {{__('cruds.reports.report')}}</h4>
                <div class="col-lg-10 col-md-12 d-inline-flex flex-row mediaOnly">
                    <form action="{{ route('admin.reports.balance') }}" method="GET" class="form-inline"
                        id="filterForm">
                   <input type="text" name="start_date" class="date form-control mx-md-1 "
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                            <i class="fas fa-search"></i>
                        </button>
                        <button type="submit" class="py-1 btn btn-primary mr-md-4"
                            formaction="{{ route('admin.reports.balance_download') }}" formmethod="GET">
                            <i class="fas fa-download"></i>
                        </button>
                        <a href="{{ route('admin.reports.balance') }}" title="clear filter"
                            class="btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>SL.</th>
                    <th>Date</th>
                    <th>Opening balance</th>
                    <th>Closing balance</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $b)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td>{{$b->opening_date}}</td>
                            <td>{{$b->opening_balance}}</td>
                            <td>{{$b->closing_balance}}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"> No data available</td>
                        </tr>
                    @endforelse
                    <tr class="last-row">
                        <th colspan="6">
                            showing {{$data->currentPage()*100 > $data->total() ? $data->total() : $data->currentPage()*100}} of {{ $data->total() }}
                        </th>
                    </tr>
                </tbody>
            </table>
            @if ($data->count() > 0)
                <div class="d-flex justify-content-center mt-2 mediaOnly">
                    {{ $data->onEachSide(3)->links('vendor.pagination.bootstrap-4') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('scripts')
@endsection
