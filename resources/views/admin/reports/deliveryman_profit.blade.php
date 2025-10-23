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
            bottom: 50px;
            background-color: white; /* Adjust as needed */
        }

    </style>
@endsection
@section('content')
    <div class="card mb-0">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-6">Delivery Man Profit Report</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.deliveryman_profit') }}" method="GET" class="form" id="filterForm">
                        <div class="form-group row">
                             <div class="col-md-2">
                                <input type="search" name="toplist_id" class="mx-md-1 form-control"
                                    value="{{ $query['toplist_id'] ?? null }}" placeholder="Toplist ID">
                            </div>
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
                                <!--<select name="delivery_man" class="custom-select">-->
                                <!--    <option value="">--Delivery Man--</option>-->
                                <!--    @foreach ($delivery_men as $delivery_man)-->
                                <!--        <option value="{{ $delivery_man->id }}" {{(isset($query['delivery_man']) && ((int)$query['delivery_man'] == (int)$delivery_man->id)) ? "selected":""}}>{{ $delivery_man->name }} ({{$delivery_man->code}})</option>-->
                                <!--    @endforeach-->
                                <!--</select>-->
                              
                            </div>
                             &nbsp;
                            <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                                <i class="fa fa-search"></i>
                            </button>
                            <button type="submit" class="py-1 btn btn-primary"
                                formaction="{{ route('admin.reports.deliveryman_profit_download') }}" formmethod="GET">
                                <i class="fas fa-download"></i>
                            </button>
                            <a href="{{ route('admin.reports.deliveryman_profit') }}" title="clear filter"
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
                    <th>Delivery Man<br> info</th>
                    <th>Toplist<br>ID</th>
                    <th>Date</th>
                    <th>Total Invoices</th>
                    <th>Full Short<br>Info</th>
                    <th>Full Return<br>Info</th>
                    <th>Total Order<br>Amount (৳)</th>
                    <th> Total Short<br>Amount(৳)</th>
                    <th>Total Return<br>amount (৳)</th>
                    <th>Total Discount<br>Amount (৳)</th>
                    <th>Toltal Delivered<br>Amount (৳)</th>
                    <th>Toltal Purchased<br>Amount (৳)</th>
                    <th>Toltal Profit (৳)</th>

                </thead>
                <tbody id="tableBody">
                        @forelse ($data as $key => $b)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td>{{$b->delivery_man_name}}<br>{{$b->delivery_man_code}}<br>{{$b->delivery_man_phone}}</td>
                            <td><a href="{{route('admin.toplist.show',$b->toplist_id)}}" target="_blank" rel="nofollow">{{$b->toplist_id}}</a></td>
                            <td>{{$b->toplist_date}}</td>
                            <td>{{$b->total_invoices}}</td>
                            <td>{{$b->full_short_invoices_no}}<br>{{$b->full_short_invoices_amount}}</td>
                            <td>{{$b->full_return_invoices_no}}<br>{{$b->full_return_invoices_amount}}</td>
                            <td>{{number_format($b->total_order,2,'.','')}}</td>
                            
                            <td>{{number_format($b->total_short,2,'.','')}}</td>
                            <td>{{number_format($b->total_return,2,'.','')}}</td>
                            <td>{{number_format($b->total_discount,2,'.','')}}</td>
                            <td>{{number_format($b->delivered_amount,2,'.','')}}</td>
                            <td>{{$b->total_purchase}}</td>
                            <td>{{number_format(($b->delivered_amount-$b->total_purchase),2,'.','')}}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8"> No data available</td>
                        </tr>
                    @endforelse
                    <tfoot>
                        <tr class="last-row">
                            <th></th>
                            <th></th>
                            <th></th>
                            <th>Totals:</th>
                            <th>{{$totals['total_invoices']}}</th>
                            <th>{{$totals['total_full_short']}}<br>{{ number_format($totals['full_short_amount'],2,'.','') }}</th>
                            <th>{{$totals['total_full_return']}}<br>{{ number_format($totals['full_return_amount'],2,'.','') }}</th>
                            <th>{{ number_format($totals['order_amount'],2,'.','') }}</th>
                            <th>{{ number_format($totals['short_amount'],2,'.','') }}</th>
                            <th>{{ number_format($totals['return_amount'],2,'.','') }}</th>
                            <th>{{ number_format($totals['discount_amount'],2,'.','') }}</th>
                            <th>{{ number_format($totals['delivered_amount'],2,'.','') }}</th>
                            <th>{{ number_format($totals['purchase_amount'],2,'.','') }}</th>
                            <th>{{ number_format(($totals['total_profit']),2,'.','') }}</th>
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
