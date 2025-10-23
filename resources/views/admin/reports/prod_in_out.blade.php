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
            <div class="row align-items-right">
                <h4 class="col-lg-2 col-md-12">Product In/Out Report</h4>
                <div class="col-lg-10 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.prod_in_out') }}" method="GET" class="form-inline"
                        id="filterForm">
                        <div class="col-md-2 justify-content-end align-items-center flex-row dropdown">
                            <button class="btn btn-danger btn-sm dropdown-toggle dropbtn">Product List</button>
                            <div id="myDropdown" class="dropdown-menu dropdown-content">
                                <input class="dropdown-item btn-sm sticky-first" type="text" placeholder="Search.." id="myInput" value="">
                                @foreach ($products as $t_head)
                                    <a class="dropdown-item btn-sm btn-change-status dropdown-item btn-sm btn-assign-delivery-man" data-id="{{ $t_head->pid }}" href="#">{{ $t_head->product_name }}</a>
                                @endforeach
                            </div>
                        </div> 
                            <input name="product_id" class="form-control" type="text" placeholder="product_id" id="dataInput" value="{{$query['product_id']  ?? 0}}" required>
                            <input type="datetime-local" class="form-control" name="start_date" value="{{ $query['start_date'] ?? null }}">
                            <input type="datetime-local" class="form-control" name="end_date" value="{{ $query['end_date'] ?? null }}">
                            <button type="submit" class="mx-md-1  py-1 btn btn-secondary">
                                <i class="fa fa-search"></i>
                            </button>
                            <button type="submit" class="py-1 btn btn-primary mr-md-4"
                                formaction="{{ route('admin.reports.prod_in_out') }}" formmethod="GET">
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
                    <th>Product Info</th>
                    <th>Current Stock Quantity</th>
                    <th>Quantity</th>
                    <th>Reference No</th>
                    <th>Notes</th>
                </thead>
                <tbody>
                    @forelse ($data as $key => $tb)
                        <tr>
                            <td>{{ $page + $key }}</td>
                            <td>{{ $tb->datee }}</td>
                            <td>{{ $tb->product_name }}</td>
                            <td>{{$tb->current_stocks}}</td>
                            <td>{{ $tb->quant }}</td>
                            <td>{{ $tb->reference }}</td>
                            <td>{{ $tb->note }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5"> No data available</td>
                        </tr>
                    @endforelse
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