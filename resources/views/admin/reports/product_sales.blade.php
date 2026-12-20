@extends('layouts.admin')
@section('styles')
    <style>

        .last-row {
            position: sticky;
            bottom: 0;
            background: #f8f9fa;
            z-index: 1;
        }
        .big-table th,
            .big-table td {
                font-size: 18px;   /* change to 20px if you want bigger */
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
                            @can('report_download')
                            <button type="submit" class="py-1 btn btn-primary"
                                formaction="{{ route('admin.reports.product_sales_download') }}" formmethod="GET">
                                <i class="fas fa-download"></i>
                            </button>
                            @endcan
                            <a href="{{ route('admin.reports.product_sales') }}" title="clear filter"
                                class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky w-100 big-table">
                <thead class="table-head">
                    <tr>
                        <th>SL.</th>
                        <th colspan="2">Product Info</th>
                        <th>Total Quantity</th>
                        <th>Purchase Quantity</th>
                        <!--<th>Invoice Count</th>-->
                        <th>Total Sale Amount</th>
                        <th>Total Purchase Amount</th>
                        <th>Commission</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $product)
                        <tr>
                            <td>{{ $key + $page }}</td>
                            <td colspan="2">{{ $product->product_id }}<br>{{ $product->product_name }}<br>{{ optional($product)->generic ?? 'N/A' }}<br>{{$product->company}}</td>
                            <td>{{ $product->total_sale_quantity }}</td>
                            <td>{{ $product->purchase_count ?? 0 }}</td>
                            <!--<td>{{ $product->invoice_count ?? 0 }}</td>-->
                            <td>{{ number_format($product->total_sale_amount,2,'.','') }}</td>
                            <td>{{ number_format($product->total_purchase_amount,2,'.','') }}</td>
                            <td>{{ number_format($product->profit,2,'.','') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-3">NO DATA TO SHOW</td>
                        </tr>
                    @endforelse
                    <tr class="last-row">
                        <th></th>
                        <th>Totals</th>
                        <th></th>
                        <th>{{ $totals['sales_quantity'] }}</th>
                        <!--<th></th>-->
                        <th></th>
                        <th>{{ number_format($totals['sale_amount'],2,'.','') }}</th>
                        <th>{{ number_format($totals['purchase_amount'],2,'.','') }}</th>
                        <th>{{ number_format($totals['profit'],2,'.','') }}</th>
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
