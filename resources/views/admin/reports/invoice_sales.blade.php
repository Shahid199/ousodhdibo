@extends('layouts.admin')
@section('styles')
    <style>
        .table.table-striped {
            font-size: 20px; /* change this value as needed */
        }
    
        /* Optional: adjust header separately */
        .table.table-striped th {
            font-size: 21px;
            font-weight: 600;
        }
        .sticky-last {
          position: sticky;
          bottom: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
        .table tfoot{
            position: sticky;
            bottom: 50px;
            background-color: white; /* Adjust as needed */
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
                <h4 class="col-lg-9 col-md-12">Invoice Sales Report</h4>
                <div class="col-lg-15 col-md-12 d-flex align-items-center">
                    <form action="{{ route('admin.reports.invoice_sales') }}" method="GET" class="form-inline" id="filterForm">
                        <div class="dropdown">
                          <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Shop List</button>
                            <div id="myDropdown" class="dropdown-menu dropdown-content">
                                <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                @foreach ($shops as $shop)
                                    <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $shop->user_id }}--{{ $shop->shop_name }}" href="#">{{ $shop->shop_name }}<br>{{$shop->shop_phone}}</a>
                                @endforeach
                            </div>
                        </div>&nbsp;&nbsp;&nbsp;
                        <div class="dropdown">
                          <button class="btn btn-danger btn-sm dropdown-toggle dropbtn1">Delivery Man</button>
                                <div id="myDropdown1" class="dropdown-menu dropdown-content1">
                                    <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput1" value="">
                                    @foreach ($delivery_men as $man)
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man1" data-id="{{ $man->id }}" href="#">{{ $man->name }}<br>{{$man->code}}<br>{{$man->phone}}</a>
                                    @endforeach
                                </div>
                        </div>
                        <input name="shop_id" class="form-control form-control-sm mx-1" type="text" placeholder="Shop ID" id="dataInput" value="{{$query['shop_id']  ?? null}}" readonly>
                        <input name="del_id" class="form-control form-control-sm mx-1" type="text" placeholder="Del ID" id="dataInput1" value="{{$query['del_id']  ?? null}}" readonly>
                        <input type="search" name="invoice_id" class="mx-md-1 form-control"
                            value="{{ $query['invoice_id'] ?? null }}" placeholder="Invoice ID">
                        <input type="text" name="start_date" class="date mx-md-1 form-control"
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date mx-md-1 form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="py-1 btn btn-secondary mx-md-1">
                            <i class="fa fa-search"></i>
                        </button>
                        @can('report_download')
                        <button type="submit" class="py-1 btn btn-primary mx-md-1" formaction="{{route('admin.reports.invoice_sales_download')}}" formmethod="GET">
                            <i class="fas fa-download"></i>
                        </button>
                        @endcan
                        <!--<button type="submit" class="py-1 btn btn-primary mx-md-1" formaction="{{route('admin.reports.invoice_sales_download_sum')}}" formmethod="GET">-->
                        <!--    <i class="fas fa-download text-success"></i>-->
                        <!--</button>-->
                        <a href="{{route('admin.reports.invoice_sales')}}" title="clear filter" class="btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>sl</th>
                    <th>date</th>
                    <th>Shop Details</th>
                    <th>DM Info</th>
                    <th>invoice id</th>
                    <th>Order Amount</th>
                    <th>short amount</th>
                    <th>discount(%)</th>
                    <th>subtotal</th>
                    <th>return amount</th>
                    <th>sales amount</th>
                    <th>product purchase amount</th>
                    <th>profit</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $invoice)
                        <tr>                            
                            <td>{{ $page + $key }}</td>
                            <td>{{ $invoice->date }}</td>
                            <td>{{$invoice->shop_name}}<br>{{$invoice->shop_phone}}</td>
                            <td>{{$invoice->dname}}<br>{{$invoice->dcode}}<br>{{$invoice->dphone}}</td>
                            <td class="font-weight-bold"><a href="{{route('admin.invoice.show',$invoice->id)}}" target="_blank" rel="nofollow">{{ $invoice->id }}</a></td>
                            <td>{{number_format($invoice->order_amount,2,'.','')}}</td>
                            <td>{{number_format($invoice->short_amount,2,'.','')}}</td>
                            <td>{{number_format($invoice->addi_discount,2,'.','')}}({{number_format($invoice->addi_discount_amount,2,'.','')}}৳)</td>
                            <td>{{number_format($invoice->subtotal,2,'.','')}}</td>
                            <td>{{number_format($invoice->return_amount,2,'.','')}}</td>
                            <td>{{number_format($invoice->delivered_amount_after_round,2,'.','')}}</td>
                            <td>{{number_format($invoice->total_purchase,2,'.','')}}</td>
                            @if($invoice->delivered_amount_after_round!=0)
                                <td>{{ number_format($invoice->profit,2,'.','') }}</td>
                            @else 
                                <td>0.00</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10"> No data available</td>
                        </tr>
                    @endforelse
                    <tfoot>
                    <tr class="last-row">
                        <th colspan="3" class="text-center">Totals</th>
                        <th></th>
                        <th></th>
                        <th>Totals:<br>{{ number_format(round($totals['order_amount']),2,'.','') }}</th>
                        <th>Shorts:<br>{{ number_format($totals['short_amount'],2,'.','') }}</th>
                        <th>Discount:<br>{{ number_format($totals['discount'],2,'.','') }}</th>
                        <th>Subtotal:<br>{{ number_format($totals['subtotal'],2,'.','') }}</th>
                        <th>Returns:<br>{{ number_format($totals['return_amount'],2,'.','') }}</th>
                        <th>Sales:<br>{{ number_format($totals['sale_amount'],2,'.','') }}</th>
                        <th>Purchases:<br>{{ number_format($totals['product_purchase_amount'],2,'.','') }}</th>
                        <th>Profits:<br>{{ number_format($totals['profit'],2,'.','')}}</th>
                    </tr>
                    </tfoot>
                </tbody>
            </table>
             @if ($has_query == false)
                <div class="d-flex justify-content-center mt-2 mediaOnly sticky-last">
                    {{ $data->onEachSide(3)->links('vendor.pagination.bootstrap-4') }}
                </div>
            @else
                <div class="d-flex justify-content-center mt-3 mediaOnly sticky-last">
                    <h3>No Pagination</h3>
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
                console.log($(this).attr('data-id'));
                var data=$(this).attr('data-id').split("--");
                $("#dataInput").val(data[0]);
                $("#dataName").val(data[1]);
                $(".dropdown-content").removeClass("show");
                $("#myInput").val("");

            });
            
            $(".dropbtn1").click(function(event) {
                $(".dropdown-content1").toggleClass("show");
                event.preventDefault();
            });
            $(document).click(function(event) {
                if (!$(event.target).closest(".dropdown").length) {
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
                var data=$(this).attr('data-id').split("--");
                $("#dataInput1").val(data[0]);
                $(".dropdown-content1").removeClass("show");
                $("#myInput1").val("");

            });
            //new code
    </script>
@endsection
