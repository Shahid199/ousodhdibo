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
            <h4 class="col-lg-2 col-md-12">Drop Shop List</h4>
            <div class="row align-items-center">
                 <div class="col-lg-10 col-md-8 d-inline-flex flex-row mediaOnly">
                    <form action="{{ route('admin.reports.drop_shop_list') }}" method="GET" class="form-inline"
                        id="filterForm">
                        
                            <div class="col-md-1 justify-content-end align-items-center flex-row dropdown">
                                <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Shop List</button>
                                <div id="myDropdown" class="dropdown-menu dropdown-content">
                                    <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                    @foreach ($shops as $shop)
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $shop->user_id }}" href="#">{{ $shop->shop_name }}<br>{{ $shop->user->phone }}</a>
                                    @endforeach
                                </div>
                            </div>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <input name="shop_id" class="form-control" type="text" placeholder="ID" id="dataInput" value="{{$query['shop_id']  ?? null}}">
                            <div class="col-md-1 justify-content-end align-items-center flex-row dropdown1">
                                <button class="btn btn-danger btn-sm dropdown-toggle dropbtn1">Zone List</button>
                                <div id="myDropdown1" class="dropdown-menu dropdown-content1">
                                    <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput1" value="">
                                    @foreach ($zones as $zone)
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man1" data-id="{{ $zone->id }}" href="#">{{ $zone->zone_name }}</a>
                                    @endforeach
                                </div>
                            </div>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                            <input name="zone_id" class="form-control" type="text" placeholder="ID" id="dataInput1" value="{{$query['zone_id']  ?? null}}" hidden>
                            <input name="interval" class="form-control" type="number" placeholder="Interval Days" id="interval" value="{{$query['interval']  ?? null}}">
                            <input type="text" name="start_date" class="date form-control"
                                value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            <input type="text" name="end_date" class="date form-control"
                                value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                                <button type="submit" class="mx-md-1  py-1 btn btn-secondary" id="subData">
                                    <i class="fa fa-search"></i>
                                </button>
                            @can('report_download')
                            <button type="submit" class="py-1 btn btn-primary mr-md-4"
                                formaction="{{ route('admin.reports.drop_shop_list_download') }}" formmethod="GET">
                                <i class="fas fa-download"></i>
                            </button>
                            @endcan
                            <a href="{{ route('admin.reports.drop_shop_list') }}" title="clear filter"
                                class="btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>SL.</th>
                    <th>Shop Details</th>
                    <th>Shop Address</th>
                    <th>Zone</th>
                    <th>Shop status</th>
                    <th>Last Order Date</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $b)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td style="word-wrap: break-word; white-space: normal; max-width: 200px;">{{$b->shop_name}}<br>{{$b->phone}}</td>
                            <td style="word-wrap: break-word; white-space: normal; max-width: 150px;">{{ $b->shop_address }}</td>
                            <td>{{$b->zone_name}}</td>
                            <td>{{$b->status}}</td>
                            <td>{{$b->order_date}}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"> No data available</td>
                        </tr>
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

    <script>
            //new code
            $(".dropbtn").click(function(event) {
                $(".dropdown-content").toggleClass("show");
                event.preventDefault();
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
            
            $(document).on('click', '.btn-assign-delivery-man', function(e) {
                e.preventDefault();
                console.log($(this).attr('data-id'));
                var data=$(this).attr('data-id');
                $("#dataInput").val(data);
                $(".dropdown-content").removeClass("show");
                $("#myInput").val("");

            });
            //new code
            $(".dropbtn1").click(function(event) {
                $(".dropdown-content1").toggleClass("show");
                event.preventDefault();
            });
            $(document).click(function(event) {
                if (!$(event.target).closest(".dropdown1").length) {
                    $(".dropdown-content1").removeClass("show");
                    $("#myInput1").val("");
                }
            });
            $("#myInput1").on("keyup", function() {
                var input, filter, div, txtValue;
                input = $(this);
                filter = input.val().toUpperCase();
                div = $("#myDropdown1");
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
            
            $(document).on('click', '.btn-assign-delivery-man1', function(e) {
                e.preventDefault();
                console.log($(this).attr('data-id'));
                var data=$(this).attr('data-id');
                $("#dataInput1").val(data);
                $(".dropdown-content1").removeClass("show");
                $("#myInput1").val("");

            });
    </script>
@endsection
