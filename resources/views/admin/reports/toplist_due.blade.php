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
        .sticky-first {
          position: sticky;
          top: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
    </style>
@endsection
@section('content')
    <div class="card">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-12">Toplist_due {{__('cruds.reports.report')}}</h4>
                <div class="col-lg- col-md-12 d-inline-flex flex-row mediaOnly">
                    <form action="{{ route('admin.reports.toplist_due') }}" method="GET" class="form-inline"
                        id="filterForm">
                        <div class="col-md-12 justify-content-end align-items-center flex-row dropdown">
                              <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Delivery Man</button>
                                <div id="myDropdown" class="col-md-5 justify-content-end align-items-center flex-row dropdown-menu dropdown-content">
                                    <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                    @foreach ($delivery_man as $man)
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $man->id }}" href="#">{{ $man->name }}--{{$man->code}}<br>{{$man->phone}}</a>
                                    @endforeach
                                </div>
                                <input type="search" name="delivery_id" class="mx-md-1  form-control del_id"
                                    value="{{ $query['delivery_id'] ?? null }}" placeholder="delivery ID" readonly>
                                <input type="search" name="toplist_id" class="mx-md-1  form-control"
                                    value="{{ $query['toplist_id'] ?? null }}" placeholder="Toplist ID">
                                <input type="text" name="start_date" class="date form-control mx-md-1 "
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                                <input type="text" name="end_date" class="date form-control"
                                    value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                                <button type="submit" class="mx-md-1  py-1 btn btn-secondary" id="subData">
                                    <i class="fa fa-search"></i>
                                </button>
                                <button type="submit" class="py-1 btn btn-primary mr-md-4"
                                    formaction="{{ route('admin.reports.toplist_due_download') }}" formmethod="GET">
                                    <i class="fas fa-download"></i>
                                </button>
                                <a href="{{ route('admin.reports.toplist_due') }}" title="clear filter"
                                    class="btn btn-danger"><i class="fas fa-broom"></i></a>
                         </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>SL.</th>
                    <th>Toplist ID</th>
                    <th>Date</th>
                    <th>Delivery Man Info</th>
                    <th>TopList Amount</th>
                    <th>Received Amount</th>
                    <th>Due Amount</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $b)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td>{{$b->id}}</td>
                            <td>{{$b->date}}</td>
                            <td>{{$b->name}}<br>{{$b->code}}<br>{{$b->phone}}</td>
                            <td>{{$b->payable_amount}}</td>
                            <td>{{$b->received_amount}}</td>
                            <td>{{$b->due_amount}}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"> No data available</td>
                        </tr>
                    @endforelse
                    <tr class="last-row">
                        <th></th>
                        <th></th>
                        <th>Totals</th>
                        <th></th>
                        <th>Total Payable (৳): {{ $totals['total_payable'] }}</th>
                        <th>Total Received (৳): {{ $totals['total_received'] }}</th>
                        <th>Total Due (৳): {{ $totals['total_due'] }}</th>
                    </tr>
                </tbody>
            </table>
                     
                   
        </div>
    </div>
@endsection
@section('scripts')
    @parent
    <script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
    <script src="{{ asset('assets/libs/x-editable/bootstrap-editable.min.js') }}"></script>

    <script>
           //new code
            $(".dropbtn").click(function(e) {
                e.preventDefault();
                console.log("nothing");
                $(".dropdown-content").toggleClass("show");
            });
            $(document).click(function(event) {
                if (!$(event.target).closest(".dropdown").length) {
                    $(".dropdown-content").removeClass("show");
                    $("#myInput").val("");
                }
            });
            $("#myInput").on("keyup", function() {
                var input, filter, div, txtValue;
                input = $(this);
                filter = input.val().toUpperCase();
                div = $("#myDropdown");
                div.find("a").each(function() {
                  txtValue = $(this).text();
                  if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    $(this).show();
                  } else {
                    $(this).hide();
                  }
                }
                );
            });
            //new code
            $(document).on('click', '.btn-assign-delivery-man', function(e) {
                e.preventDefault();
                console.log($(this).attr('data-id'));
                $(".del_id").val($(this).attr('data-id'));
                $(".dropdown-content").removeClass("show");
                $("#myInput").val("");
                
            });
    </script>
@endsection
