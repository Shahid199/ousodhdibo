@extends('layouts.admin')
@section('styles')
    <style>
        .content-page {
            padding: 0 15px 20px 15px;
            min-height: 90vh !important;
            margin-top: 60px;
        }
        .dropdown-menu {
            max-height: 300px;
            max-width:350px;
            overflow-y: auto;
        }
        .dropbtn{
            background-color:green;
        }
        .dropbtn:hover {background-color: red}
        .table tfoot{
            position: sticky;
            bottom: 50px;
        }
        .sticky-last {
          position: sticky;
          bottom: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
        .custom-dropdown {
            width: 300px; /* Set your desired width */
    }
    </style>
@endsection
@section('content')
    <div class="card mb-0">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-6">check_invoice reports</h4>
                <div class="col-lg-10 col-md-8 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.check_invoice') }}" method="GET" class="form" id="filterForm">
                                
                        <div class="row">
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-8-24">
                                <input type="date" name="start_date" class="form-control"
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            </spam>
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-10-24">
                                <input type="date" name="end_date" class="form-control"
                                    value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                            </spam>
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-12-24">
                                <button type="submit" class="mx-md-1  py-1 btn btn-secondary" id="subData">
                                    <i class="fa fa-search"></i>
                                </button>
                            </spam>
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-14-14">
                            <a href="{{ route('admin.reports.check_invoice') }}" title="clear filter"
                                class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                            </spam>
                       </div>
                    </form>
            </div>
    </div>
</div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head text-capitalize">
                    <th>sl</th>
                    <th>Date</th>
                    <th>invoice id</th>
                    <th>status</th>
                </thead>
                <tbody id="tableBody">
                        @forelse($data as $key => $product_profit)
                            <tr>
                                <td>{{ $key + 1 }}</td>
                                <td>{{$product_profit->date}}</td>
                                <td class="font-weight-bold"><a href="{{route('admin.invoice.show',$product_profit->id)}}" target="_blank" rel="nofollow">{{ $product_profit->id }}</a></td>
                                <td>{{$product_profit->status}}</td>
                            @empty
                                <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                        @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
    <script src="{{ asset('assets/libs/x-editable/bootstrap-editable.min.js') }}"></script>
        <script src="{{ asset('/js/app.js') }}"></script>

@endsection
