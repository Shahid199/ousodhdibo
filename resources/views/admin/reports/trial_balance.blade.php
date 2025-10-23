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
                <h4 class="col-lg-2 col-md-12">Trial Balance Report</h4>
                <div class="col-lg-10 col-md-12 d-inline-flex flex-row mediaOnly">
                    <form action="{{ route('admin.reports.trial_balance') }}" method="GET" class="form-inline"
                        id="filterForm">
                        <div class="col-md-2 justify-content-end align-items-center flex-row dropdown">
                            <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Transaction Head</button>
                            <div id="myDropdown" class="dropdown-menu dropdown-content">
                                <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                @foreach ($transaction_head as $t_head)
                                    <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $t_head->id }}" href="#">{{ $t_head->name }}</a>
                                @endforeach
                            </div>
                        </div>   
                        <input name="transaction_head_id" class="form-control" type="text" placeholder="Transaction Head ID" id="dataInput" value="{{$query['transaction_head_id']  ?? null}}" readonly>
                        <input type="text" name="start_date" class="date form-control mx-md-1 "
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                            <i class="fa fa-search"></i>
                        </button>
                        <button type="submit" class="py-1 btn btn-primary mr-md-4"
                            formaction="{{ route('admin.reports.trial_balance_download') }}" formmethod="GET">
                            <i class="fas fa-download"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>sl</th>
                    <th>date</th>
                    <th>transacetion head</th>
                    <th>Paid (৳)</th>
                    <th>Received (৳)</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $tb)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td>{{ $tb->date }}</td>
                            <td>{{ $tb->reference_of }}</td>
                            <td>
                                @if ($tb->transaction_type == 2)
                                    {{ $tb->received_amount }}
                                @else
                                    0
                                @endif
                            </td>
                            <td>
                                @if ($tb->transaction_type == 1)
                                    {{ $tb->received_amount }}
                                @else
                                    0
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"> No data available</td>
                        </tr>
                    @endforelse
                    <tr class="last-row">
                        <th></th>
                        <th></th>
                        <th>Totals</th>
                        <th>Total Paid (৳): {{ $totals['total_paid'] }}</th>
                        <th>Total Received (৳): {{ $totals['total_received'] }}</th>
                    </tr>
                </tbody>
            </table>
            @if ($has_query == false)
                <div class="d-flex justify-content-center mt-2 mediaOnly">
                    {{ $data->onEachSide(3)->links('vendor.pagination.bootstrap-4') }}
                </div>
            @endif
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
                $("#dataInput").val(data);
                $(".dropdown-content").removeClass("show");
                $("#myInput").val("");

            });
    </script>
@endsection
