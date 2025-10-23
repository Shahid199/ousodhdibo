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
        .table tfoot {
          position: sticky;
          bottom: 10px;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
        .sticky-first {
          position: sticky;
          top: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
        .sticky-last {
          position: sticky;
          bottom: 0px;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
    </style>
@endsection
@section('content')
    <div class="card">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-12">Discount Report</h4>
                <div class="col-lg-10 col-md-8 d-inline-flex flex-row mediaOnly">
                    <form action="{{ route('admin.reports.addtional_discount') }}" method="GET" class="form-inline"
                        id="filterForm">
                        <div class="col-md-12 justify-content-end align-items-center flex-row dropdown">
                            <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Shop List</button><br><br>
                            <div id="myDropdown" class="dropdown-menu dropdown-content">
                                <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                    @foreach ($shops as $shop)
                                        <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $shop->user_id }}--{{ $shop->shop_name }}" href="#">{{ $shop->shop_name }}<br>{{ $shop->cphone }}</a>
                                    @endforeach
                            </div>
                        </div>
                        <div class="col-md-1">
                            <input name="shop_id" class="form-control" type="text" placeholder="ID" id="dataInput" value="{{$shopDetails->user_id  ?? null}}" readonly>
                        </div>
                        <div class="col-md-2">
                            <input class="form-control" type="text" placeholder="Shop Name" id="dataName" readonly value="{{$shopDetails->shop_name ?? null}}">
                        </div>
                        <input type="search" name="invoice_id" class="mx-md-1  form-control"
                            value="{{ $query['invoice_id'] ?? null }}" placeholder="Invoice ID">
                    <input type="text" name="start_date" class="date form-control mx-md-1 "
                            value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                        <input type="text" name="end_date" class="date form-control"
                            value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                        <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                            <i class="fa fa-search"></i>
                        </button>
                        <button type="submit" class="py-1 btn btn-primary mr-md-4"
                            formaction="{{ route('admin.reports.addtional_discount_download') }}" formmethod="GET">
                            <i class="fas fa-download"></i>
                        </button>
                        <a href="{{ route('admin.reports.addtional_discount') }}" title="clear filter"
                            class="btn btn-danger"><i class="fas fa-broom"></i></a>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>SL.</th>
                    <th>Shop name</th>
                    <th>Date</th>
                    <th>Invoice Id</th>
                    <th>Invcoice Amount (৳)</th>
                    <th>Discount Percent (%)</th>
                    <th>Discount Amount (৳)</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $discount)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td>
                                <a href="{{ route('admin.customers.show', $discount->shop_id) }}" target="_blank"
                                    rel="noopener noreferrer">{{ $discount->shop_name }}</a>
                            </td>
                            <td>{{ $discount->date}}</td>
                            <td>{{ $discount->id }}</td>
                            <td>{{ $discount->total_amount }}</td>
                            <td>{{ $discount->discount }}</td>
                            <!--<td>{{ $discount->discount_amount }}</td>-->
                            <td>{{ round((($discount->order_amount-$discount->short_amount)*$discount->discount)/100) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" allign="center"> No data available</td>
                        </tr>
                    @endforelse
                    <tfoot>
                        <tr class="last-row">
                            <th></th>
                            <th></th>
                            <th>totals:</th>
                            <th></th>
                            <th>T.O.A: {{$totals['total_invoice_amount']}}</th>
                            <th></th>
                            <th>T.D.A: {{$totals['total_discount_amount']}}</th>
                        </tr>
                    </tfoot>
                </tbody>
            </table>
            @if ($has_query==false)
                <div class="d-flex justify-content-center mt-2 mediaOnly sticky-last">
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
                console.log($(this).attr('data-id'));
                var data=$(this).attr('data-id').split("--");
                $("#dataInput").val(data[0]);
                $("#dataName").val(data[1]);
                $(".dropdown-content").removeClass("show");
                $("#myInput").val("");

            });
            //new code
    </script>
@endsection
