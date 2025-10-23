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
        .dropbtn1{
            background-color:green;
        }
        .dropbtn1:hover {background-color: red}
        
        .dropbtn2{
            background-color:green;
        }
        .dropbtn2:hover {background-color: red}
    </style>
@endsection
@section('content')
    <div class="card">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <div>
                    <h4 class="col-md-12">Employee Trans. History</h4>
                </div>
                <div class="col-md-21 d-inline-flex flex-row mediaOnly">
                    <form action="{{ route('admin.reports.user_transac_history') }}" method="GET" class="form-inline"
                        id="filterForm">
   
                        <div class="col-md-21 justify-content-end align-items-center flex-row dropdown1">
                                <button class="btn btn-danger btn-sm dropdown-toggle dropbtn1">Select Type</button>
                                <div id="myDropdown1" class="dropdown-menu dropdown-content1">
                                    <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput1" value="">
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man1" data-id="3" href="#">Salary</a>
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man1" data-id="4" href="#">Loan</a>
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man1" data-id="6" href="#">Repay Loan</a>
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man1" data-id="7" href="#">Bonus</a>
                                </div> 
                        </div>
                         &nbsp;&nbsp;&nbsp;
                        <div class="col-md-21 justify-content-end align-items-center flex-row dropdown2">
                                <button class="btn btn-danger btn-sm dropdown-toggle dropbtn2">Select User</button>
                                <div id="myDropdown2" class="dropdown-menu dropdown-content2">
                                    <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput2" value="">
                                        @foreach ($dm as $d)
                                            <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man2" data-id="{{$d->code}}" href="#">{{$d->id}}<br>{{$d->name}}<br>{{$d->code}}<br>{{$d->phone}}</a>
                                            
                                        @endforeach
                                        @foreach ($users as $user)
                                            <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man2" data-id="{{$user->id}}" href="#">{{$user->id}}<br>{{$user->name}}<br>{{$user->phone}}</a>
                                        @endforeach
                                </div> 
                            </div>
                             &nbsp;&nbsp;&nbsp;
                            <input type="text" name="start_date" class="date form-control mx-md-1 "
                                value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            <input type="text" name="end_date" class="date form-control"
                                value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                            <input name="dm" class="form-control" type="text" id="dm" placeholder="DM code" value="{{$query['dm']  ?? null}}">
                            <input name="selected_type" class="form-control" type="text" placeholder="Selected Type" id="dataInput1" value="{{$query['selected_type']  ?? null}}">
                            <input name="selected_user" class="form-control" type="text" placeholder="Selected User" id="dataInput2" value="{{$query['selected_user']  ?? null}}"required>
                            <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                                <i class="fa fa-search"></i>
                            </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>User Info</th>
                    <th>Current Salary</th>
                    <th>Current Loan</th>
                </thead>
                <tr>
                    @if(count($user_data) != 0)
                        @if($user_data[0]->role == 3)
                            <td>{{$user_data[0]->id}}<br>{{$user_data[0]->name}}<br>{{$user_data[0]->phone}}</td>
                        @else
                            <td>{{$user_data[0]->id}}<br>{{$user_data[0]->name}}<br><br>{{$user_data[0]->code}}<br>{{$user_data[0]->phone}}</td>
                        @endif
                        <td>{{$employee[0]}}</td>
                        <td>{{$employee[1]}}</td>
                    @endif
                </tr>    
            </table>
        </div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>sl</th>
                    <th>Date</th>
                    <th>Transaction Head</th>
                    <th>Trx. type</th>
                    <th>Payble Amount</th>
                    <th>Receivable Amount</th>
                    <th>Amount</th>
                    <th>Status</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $tb)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td>{{ $tb->created_at }}</td>
                            <td>{{ $tb->name }}</td>
                            @if($tb->transaction_type == 1)
                                <td>Receivable</td>
                                <td>0.00</td>
                                <td>{{ $tb->payable_amount }}</td>
                            @else
                                <td>Payable</td>
                                <td>{{ $tb->payable_amount }}</td>
                                <td>0.00</td>
                            @endif
                            <td>{{ $tb->received_amount }}</td>
                            @if($tb->is_complete == 1)
                                <td>true</td>
                            @else
                                <td>false</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"> No data available</td>
                        </tr>
                    @endforelse  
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
                //console.log($(this).attr('data-id'));
                var data=$(this).attr('data-id');
                // if(data == 0){
                    
                // }else{
                    
                // }
                $("#dataInput").val(data);
                $(".dropdown-content").removeClass("show");
                $("#myInput").val("");

            });
            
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
                //console.log($(this).attr('data-id'));
                var data=$(this).attr('data-id');
                $("#dataInput1").val(data);
                $(".dropdown-content").removeClass("show");
                $("#myInput1").val("");

            });
            
            $(".dropbtn2").click(function(event) {
                $(".dropdown-content2").toggleClass("show");
                event.preventDefault();
            });
            $(document).click(function(event) {
                if (!$(event.target).closest(".dropdown2").length) {
                    $(".dropdown-content2").removeClass("show");
                    $("#myInput2").val("");
                }
            });
            $("#myInput2").on("keyup", function() {
                var input, filter, div, txtValue;
                input = $(this);
                filter = input.val().toUpperCase();
                div = $("#myDropdown2");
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
            $(document).on('click', '.btn-assign-delivery-man2', function(e) {
                e.preventDefault();
                //console.log($(this).attr('data-id'));
                var data=$(this).attr('data-id');
                console.log(data);
                $("#dataInput2").val(data);
                $("#dm").val(data);
                $(".dropdown-content").removeClass("show");
                $("#myInput2").val("");

            });
    </script>
@endsection
