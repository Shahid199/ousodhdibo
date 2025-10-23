@extends('layouts.admin')
@section('styles')
    <style>
        .content-page {
            padding: 0 15px 20px 15px;
            min-height: 90vh !important;
            margin-top: 60px;
        }
        .dropdown-menu {
            max-height: 500px;
            max-width:1000px;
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
        .sticky-last {
          position: sticky;
          bottom: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
        .table tfoot{
            position: sticky;
            bottom: 0px;
            background-color: white; /* Adjust as needed */
        }
         .table th, .table td {
            text-align: center;  /* Center align text */
            vertical-align: middle;
            font-size: 18px; 
        }

        .table thead {
            background-color: #343a40;  /* Dark background for header */
            color: #fff;
            font-weight: bold;
        }

        .table-striped tbody tr:nth-child(odd) {
            background-color: #f8f9fa;  /* Light grey background for odd rows */
        }

        .table-hover tbody tr:hover {
            background-color: #e2e6ea;  /* Highlight row on hover */
        }

        .table-bordered {
            border: 2px solid #dee2e6;  /* Thick border for table */
        }

        .table-bordered th, .table-bordered td {
            border: 2px solid #dee2e6;  /* Border around table cells */
        }

    </style>
@endsection
@section('content')
    <div class="card mb-0">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-6">Delivery Man Profit Report</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.deliveryman_profit_summary') }}" method="GET" class="form" id="filterForm">
                        <div class="form-group row">
                            <div class="col-md-2">
                                <input type="text" name="start_date" class="date form-control"
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="end_date" class="date form-control"
                                    value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                            </div>
                             <div class="col-md-2">
                                <input type="search" name="delivery_man_id" class="mx-md-1 form-control del_id"
                                    value="{{ $query['delivery_man_id'] ?? null }}" placeholder="delivery ID" readonly>
                            </div>
                            <div class="col-md-2">
                                 <div class="col-md-12 justify-content-end align-items-center flex-row dropdown">
                                      <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Delivery Man</button>
                                            <div id="myDropdown" class="col-md-5 justify-content-end align-items-center flex-row dropdown-menu dropdown-content">
                                                <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                                @foreach ($delivery_men as $man)
                                                    <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $man->id }}" href="#">{{ $man->name }}<br>{{$man->code}}<br>{{$man->phone}}</a>
                                                @endforeach
                                            </div>
                                    </div>
                              
                            </div>
                             &nbsp;
                            <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                                <i class="fa fa-search"></i>
                            </button>
                            <button type="submit" class="py-1 btn btn-primary"
                                formaction="{{ route('admin.reports.deliveryman_profit_summary_download') }}" formmethod="GET">
                                <i class="fas fa-download"></i>
                            </button>
                            <a href="{{ route('admin.reports.deliveryman_profit_summary') }}" title="clear filter"
                                class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
           <table class="table table-hover table-bordered border-3 table-sticky">
                <thead class="table-dark">
                    <th>SL.</th>
                    <th>Delivery Man<br> info</th>
                    <th>Total Invoices</th>
                    <th>Full Short<br>Info</th>
                    <th>Full Return<br>Info</th>
                    <th>Total Order<br>Amount (৳)</th>
                    <th> Total Short<br>Amount(৳)</th>
                    <th>Total Return<br>amount (৳)</th>
                    <th>Total Discount<br>Amount (৳)</th>
                    <th>Toltal Delivered<br>Amount (৳)</th>
                    <th>Toltal Purchased<br>Amount (৳)</th>
                    <th>Toltal Profit before discount(৳)</th>
                    <th>Toltal Profit after discount(৳)</th>
                </thead>
                <tbody id="tableBody">
                        @forelse ($data as $index => $d)
                                <tr>
                                    <td scope="row">{{$index+1}}</td>
                                    <h3><td class="fw-bold fs-10">{{$d['delivery_man_name']?? 'N/A'}}<br>{{$d['delivery_man_code']?? 'N/A'}}<br>{{$d['delivery_man_phone']?? 'N/A'}}</td></h3>
                                    <td class="fw-bold">{{$d['total_invoices']?? 'N/A'}}</td>
                                    <td class="fw-bold">{{$d['full_short_invoices_no']?? 'N/A'}}<br>{{number_format($d['full_short_invoices_amount']?? 0,2,'.','')}}</td>
                                    <td class="fw-bold">{{$d['full_return_invoices_no']?? 'N/A'}}<br>{{number_format($d['full_return_invoices_amount']?? 0,2,'.',',')}}</td>
                                    <td class="fw-bold">{{number_format($d['total_order'] ?? 0,2,'.',',')}}</td>
                                    
                                    <td class="fw-bold">{{number_format($d['total_short'] ?? 0,2,'.',',')}}</td>
                                    <td class="fw-bold">{{number_format($d['total_return'] ?? 0,2,'.',',')}}</td>
                                    <td class="fw-bold">{{number_format($d['total_discount'] ?? 0,2,'.',',')}}</td>
                                    <td class="fw-bold">{{number_format($d['delivered_amount'] ?? 0,2,'.',',')}}</td>
                                    <td class="fw-bold">{{$d['total_purchase'] ?? 'N/A'}}</td>
                                    <td class="fw-bold">{{number_format((($d['delivered_amount'] - $d['total_purchase']) + number_format($d['total_discount'] ?? 0,2,'.','')),2,'.',',')}}</td>
                                    <td class="fw-bold">{{number_format(($d['delivered_amount'] - $d['total_purchase']),2,'.',',')}}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="14" class="text-center">No data available.</td>
                                </tr>
                        @endforelse
                         <tfoot>
                            <tr>
                                <th></th>
                                <th>Totals:</th>
                                <th>{{$totals['total_invoices']}}</th>
                                <th>{{$totals['full_short_invoices_no']}}<br>{{ number_format($totals['full_short_invoices_amount'],2,'.','') }}</th>
                                <th>{{$totals['full_return_invoices_no']}}<br>{{ number_format($totals['full_return_invoices_amount'],2,'.','') }}</th>
                                <th>{{ number_format($totals['total_order'],2,'.','') }}</th>
                                <th>{{ number_format($totals['total_short'],2,'.','') }}</th>
                                <th>{{ number_format($totals['total_return'],2,'.','') }}</th>
                                <th>{{ number_format($totals['total_discount'],2,'.','') }}</th>
                                <th>{{ number_format($totals['delivered_amount'],2,'.','') }}</th>
                                <th>{{ number_format($totals['total_purchase'],2,'.','') }}</th>
                                <th>{{ number_format(($totals['total_profit'] + $totals['total_discount'] ),2,'.','') }}</th>
                                <th>{{ number_format(($totals['total_profit']),2,'.','') }}</th>
                            </tr>
                        </tfoot>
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
