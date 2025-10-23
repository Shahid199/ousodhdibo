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
        .table tfoot{
            position: sticky;
            bottom: 50px;
        }
        .sticky-last {
          position: sticky;
          bottom: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
        .custom-dropdown {
            width: 300px; /* Set your desired width */
    }
    </style>
@endsection
@section('content')
    <div class="card mb-0">
        <div class="card-header py-1 px-2">
            <div class="row align-items-center">
                <h4 class="col-lg-2 col-md-6">products_return reports</h4>
                <div class="col-lg-10 col-md-8 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.products_return') }}" method="GET" class="form" id="filterForm">
                                
                        <div class="row">
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-10-24">
                                    <select class="form-select w-100 {{ $errors->has('product_id') ? 'is-invalid' : '' }}"
                                            name="product_id" id="product_id" value="{{ $query['product_id'] ?? null }}">
                                            <option value="{{$query['product_id'] ?? null }}">{{$query['product_id'] ?? null }}</option>
                                    </select>
                            </spam>
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-8-24">
                                <input type="datetime-local" name="start_date" class="form-control"
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Start Date">
                            </spam>
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-10-24">
                                <input type="datetime-local" name="end_date" class="form-control"
                                    value="{{ $query['end_date'] ?? null }}" placeholder="End Date">
                            </spam>
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-12-24">
                                <button type="submit" class="mx-md-1  py-1 btn btn-secondary" id="subData">
                                    <i class="fa fa-search"></i>
                                </button>
                            </spam>
                            <spam class="col-12-24">
                                <button type="submit" class="py-1 btn btn-primary"
                                    formaction="{{ route('admin.reports.products_return_download') }}" formmethod="GET">
                                    <i class="fas fa-download"></i>
                                </button>
                            </spam>
                            &nbsp;&nbsp;&nbsp;
                            <spam class="col-14-14">
                            <a href="{{ route('admin.reports.products_return') }}" title="clear filter"
                                class="mx-md-1  btn btn-danger"><i class="fas fa-broom"></i></a>
                            </spam>
                       </div>
                    </form>
            </div>
    </div>
</div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head text-capitalize">
                    <th>sl</th>
                    <th>Date</th>
                    <th>Order ID</th>
                    <th>Product Info</th>
                    <th>Return Quantity</th>
                    <th>Total Amount</th>
                </thead>
                <tbody id="tableBody">
                        @forelse($data as $key => $product_profit)
                            <tr>
                                <td>{{ $key + $page }}</td>
                                <td>{{$product_profit->date}}</td>
                                <td class="font-weight-bold"><a href="{{route('admin.orders.show',$product_profit->order_id)}}" target="_blank" rel="nofollow">{{ $product_profit->order_id }}</a></td>
                                <td>{{$product_profit->product_id}}<br>{{ $product_profit->product_name }}</td>
                                <td>{{$product_profit->total_return}}</td>
                                <td>{{$product_profit->total_amount}}</td>
                            </tr>
                            @empty
                                <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                        @endforelse
                    <tfoot>
                        <tr class="last-row">
                            <th></th>
                            <th></th>
                            <th></th>
                            <th>Totals: </th>
                            <th>{{$totals['total_return']}}</th>
                            <th>{{$totals['total_amount']}}</th>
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
        <script src="{{ asset('/js/app.js') }}"></script>

    <script>
            $(function() {

            let _token = "{{ csrf_token() }}";
            $("#product_id").select2({
                placeholder: "Select a Product",
                allowClear: true,
                escapeMarkup: function(markup) {
                    return markup;
                },
                templateResult: function(data) {
                    return data.text;
                },
                ajax: {
                    url: "{{ url('ajax/search_products') }}",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': _token
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                }
            });
        })
    </script>
@endsection
