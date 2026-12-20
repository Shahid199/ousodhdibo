@extends('layouts.admin')
@section('styles')
    <style>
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
        <div class="card-header py-1 px-1">
            <div class="align-items-center">
                <h4 class="col-lg-9 col-md-12">Shop Sales Report</h4>
                <div class="col-lg-15 col-md-12 d-flex align-items-center">
                    <form action="{{ route('admin.reports.customer_sales') }}" method="GET" class="form-inline d-flex flex-wrap justify-content-center align-items-center gap-2" id="filterForm">
                        <div class="dropdown">
                          <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Shop List</button>
                            <div id="myDropdown" class="dropdown-menu dropdown-content">
                                <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                @foreach ($shops as $shop)
                                    <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $shop->user_id }}--{{ $shop->shop_name }}" href="#">{{ $shop->shop_name }}<br>{{$shop->shop_phone}}</a>
                                @endforeach
                            </div>
                        </div>&nbsp;&nbsp;&nbsp;
                        <input type="hidden" name="sort_column" id="sort_column" value="">
                        <div class="dropdown">
                            <button type="button" class="btn btn-danger btn-sm dropdown-toggle"
                                id="sortDropdown"
                                data-bs-toggle="dropdown"
                                aria-expanded="false">
                                {{ $sortColumn == 'delivered_amount_after_round' ? 'Sales Amount' : 'Invoice Count' }}
                            </button>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item sort-column"
                                       data-column="invoice_count"
                                       href="#">
                                       Invoice Count
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item sort-column"
                                       data-column="delivered_amount_after_round"
                                       href="#">
                                       Sales Amount
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <input name="shop_id" class="form-control form-control-sm mx-1" type="text" placeholder="Shop ID" id="dataInput" value="{{$query['shop_id']  ?? null}}" readonly>
                        <input type="text" name="start_date" class="date mx-md-1 form-control"
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date mx-md-1 form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="py-1 btn btn-secondary mx-md-1">
                            <i class="fa fa-search"></i>
                        </button>
                        <a href="{{route('admin.reports.customer_sales')}}" title="clear filter" class="btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky" style="font-size:23px;">
                <thead class="text-capitalize">
                    <th>sl</th>
                    <th>Shop Details</th>
                    <th>Invoice Count</th>
                    <th>Order Amount</th>
                    <th>Short Amount</th>
                    <th>Return Amount</th>
                    <th>discount Amount</th>
                    <th>Sales Amount</th>
                    <th>Purchase Amount</th>
                    <th>Commission</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $invoice)
                        <tr>                            
                            <td>{{ $page + $key }}</td>
                            <td>{{$invoice->shop_name}}<br>{{$invoice->shop_phones}}</td>
                            <td>{{ $invoice->invoice_count }}</td>
                            <td>{{number_format($invoice->order_amount,2,'.','')}}</td>
                            <td>{{number_format($invoice->short_amount,2,'.','')}}</td>
                            <td>{{number_format($invoice->return_amount,2,'.','')}}</td>
                            <td>{{number_format($invoice->addi_discount_amount,2,'.','')}}</td>
                            <td>{{number_format($invoice->delivered_amount_after_round,2,'.','')}}</td>
                            <td>{{number_format($invoice->total_purchase_price,2,'.','')}}</td>
                            <td>{{number_format(($invoice->delivered_amount_after_round - $invoice->total_purchase_price),2,'.','')}}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10"> No data available</td>
                        </tr>
                    @endforelse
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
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
            $('#sort_column').val('invoice_count');
            $(document).on('click', '.sort-column', function(e){
                e.preventDefault();
            
                let column = $(this).data('column');
                let text = $(this).text();
            
                $('#sort_column').val(column);        // value for form submit
                $('#sortDropdown').text(text); // show selected item in button
                console.log(column);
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
