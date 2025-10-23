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
    <div class="card mb-0">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-6">{{ trans('cruds.reports.shop') }}</h4>
                <div class="col-lg-2 col-md-6">
                    @if ($shopDetails)
                        <a style="text-align: left;color:red;" role="button" href="{{ route('admin.customers.show', $shopDetails->id) }}" target="_blank"
                            rel="noopener noreferrer" class="btn btn-info"><b>{{$shopDetails->id ?? null}}<br>{{$shopDetails->shop_name ?? null}}</b></a>
                    @endif
                </div>
                <div class="col-lg-8 col-md-6 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.shop') }}" method="GET" class="form" id="filterForm">
                        <div class="form-group row">
                            <label class="label">Filters:</label>
                            <div class="col-md-2">
                                <!--<select name="shop_id" class="custom-select" required>-->
                                <!--    <option value="">--SHOP--</option>-->
                                <!--    @foreach ($shops as $shop)-->
                                <!--        <option value="{{ $shop->user_id }}"-->
                                <!--            {{ isset($query['shop_id']) && (int) $query['shop_id'] == (int) $shop->user_id ? 'selected' : '' }}>-->
                                <!--            {{ $shop->shop_name }}</option>-->
                                <!--    @endforeach-->
                                <!--</select>-->
                                <div class="col-md-2 justify-content-end align-items-center flex-row dropdown">
                                  <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Shop List</button>
                                    <div id="myDropdown" class="dropdown-menu dropdown-content">
                                        <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                        @foreach ($shops as $shop)
                                            <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $shop->user_id }}--{{ $shop->shop_name }}" href="#">{{ $shop->shop_name }}</a>
                                        @endforeach
                                    </div>
                                </div>   
                                
                            </div>
                            <div class="col-md-1">
                                <input name="shop_id" class="form-control" type="text" placeholder="ID" id="dataInput" value="{{$shopDetails->user_id  ?? null}}" readonly>
                            </div>
                            <div class="col-md-2">
                                <input class="form-control" type="text" placeholder="Shop Name" id="dataName" readonly value="{{$shopDetails->shop_name ?? null}}">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="start_date" class="date form-control"
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="end_date" class="date form-control"
                                    value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                            </div>
                            <button type="submit" class="mx-md-1  py-1 btn btn-secondary" id="subData">
                                <i class="fa fa-search"></i>
                            </button>
                            <button type="submit" class="py-1 btn btn-primary"
                                formaction="{{ route('admin.reports.shop_download') }}" formmethod="GET">
                                <i class="fas fa-download"></i>
                            </button>
                            <a href="{{ route('admin.reports.shop') }}" title="clear filter"
                                class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                        </div>
                    </form>
                </div>
            </div>
        </div>


        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head text-capitalize">
                    <th>sl</th>
                    <th>order amount</th>
                    <th>short amount</th>
                    <th>return amount</th>
                    <th>discount amount</th>
                    <th>Discount percent</th>
                    <th>sales amount</th>
                    <th>total purchase product</th>
                    <th>profit</th>
                    <th>date</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $shop)
                        <tr>
                            <td>{{ $key + $page }}</td>
                            <td>{{ $shop->amount }}</td>
                            <td>{{ $shop->short_amount }}</td>
                            <td>{{ $shop->return_amount }}</td>
                            <td>{{ $shop->discount_amount }}</td>
                            <td>{{ $shop->avg_discount }}</td>
                            <td>{{ $shop->total_sale_price }}</td>
                            <td>{{ $shop->product_purchase_amount }}</td>
                            <td>{{ $shop->profit }}({{$shop->profit_percentage}}%)</td>
                            <td>{{ $shop->order_date }}</td>
                        </tr>
                    @empty
                        <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                    @endforelse
                    <tr class="last-row">

                        <th>Totals</th>

                        <th>৳{{ number_format($totals['amount'], 2) }}</th>
                        <th>৳{{ number_format($totals['short_amount'], 2) }}</th>
                        <th>৳{{ number_format($totals['return_amount'], 2) }}</th>
                        <th>৳{{ number_format($totals['discount'], 2) }}</th>
                        <th></th>
                        <th>৳{{ number_format($totals['total_sale_price'], 2) }}</th>
                        <th>৳{{ number_format($totals['product_purchase_amount'], 2) }}</th>
                        <th>৳{{ number_format($totals['profit'], 2) }}</th>
                        <th></th>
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
