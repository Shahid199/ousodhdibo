@extends('layouts.admin')
@section('styles')
    <style>
        .content-page {
            padding: 0 15px 20px 15px;
            min-height: 90vh !important;
            margin-top: 60px;
        }
    </style>
@endsection
@section('content')
    <div class="card mb-0">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-3 col-md-12">{{ trans('cruds.reports.product_sales') }}</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.product_sales') }}" method="GET" class="form" id="filterForm">
                        <div class="form-group row">
                            Filters:
                            <div class="col-md-2">
                                <div class="col-md-2 justify-content-end align-items-center flex-row dropdown">
                                    <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Product List</button>
                                    <div id="myDropdown" class="dropdown-menu dropdown-content">
                                        <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                        @foreach ($products as $t_head)
                                            <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $t_head->pid }}" href="#">{{ $t_head->product_name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            
                            
                            <div class="col-md-2">
                                <input type="search" name="product_id" class="form-control" id="dataInput"
                                    value="{{ $query['product_id'] ?? null }}" placeholder="Product ID">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="start_date" class="date form-control"
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            </div>
                            <div class="col-md-2">
                                <input type="text" name="end_date" class="date form-control"
                                    value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                            </div>
                            <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                                <i class="fa fa-search"></i>
                            </button>
                            <button type="submit" class="py-1 btn btn-primary"
                                formaction="{{ route('admin.reports.product_sales_download') }}" formmethod="GET">
                                <i class="fas fa-download"></i>
                            </button>
                            <a href="{{ route('admin.reports.product_sales') }}" title="clear filter"
                                class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head">
                    <th>SL.</th>
                    <th>Date</th>
                    <th width="300px">Product Info</th>
                    <th>Sales quantity</th>
                    <th>U.S.P (৳)</th>
                    <th>Total sale price (৳)</th>
                    <th>U.P.P (৳)</th>
                    <th colspan="5">Purchase amount (৳)</th>
                    <th colspan="2">Profit (৳)</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $product)
                    @if($product->profit>0.00)
                        <tr>
                            <td>{{ $key + $page }}</td>
                            <td>{{ $product->sale_date }}</td>
                            <td>{{ $product->product_id }}<br>{{ $product->product_name }}<br>{{$product->generic}}<br>{{$product->company}}</td>
                            <td>{{ $product->total_sale_quantity }}</td>
                            <td>{{ number_format($product->unit_sale_price,2,'.','') }}</td>
                            <td>{{ number_format($product->sale_price,2,'.','') }}</td>
                            <td>{{ number_format($product->unit_purchase_price,2,'.','') }}</td>
                            <td colspan="5">{{ number_format($product->purchase_amount,2,'.','') }}</td>
                            <td colspan="2">{{ number_format($product->profit,2,'.','') }}</td>
                        </tr>
                    @endif
                    @empty
                        <td colspan="5" class="text-center py-3">NO DATA TO SHOW</td>
                    @endforelse
                    <tr class="last-row">
                        <th></th>
                        <th>Totals</th>
                        <th></th>
                        <th>Sales quantity: <br>{{ $totals['sales_quantity'] }}</th>
                        <th></th>
                        <th>Sales amount (৳): <br>{{ number_format($totals['sale_amount'],2,'.','') }}</th>
                        <th></th>
                        <th>Purchase amount (৳): <br>{{ number_format($totals['purchase_amount'],2,'.','') }}</th>
                        <th></th>
                        <th></th>
                        <th colspan="3">Profit (৳): <br>{{ number_format($totals['profit'],2,'.','') }}</th>
                        <th colspan="2"></th>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
@parent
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
