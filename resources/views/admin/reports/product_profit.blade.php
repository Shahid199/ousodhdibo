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
        <div class="card-header">
            <div class="row align-items-center">
                <h4 class="col-lg-3 col-md-12">product_profit_loss reports</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.product_profit') }}" method="GET" class="form" id="filterForm">
                                
                        <div class="row">
                            <div class="col-md-5">
                                <select class="form-control {{ $errors->has('product_id') ? 'is-invalid' : '' }}"
                                        name="product_id" id="product_id">
                                    @isset($selectedProduct)
                                        <option value="{{$query['product_id'] ?? null }}" selected>{{$selectedProduct->commercial_name}}</option>
                                    @endisset
                                </select>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-secondary">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>
                            &nbsp;&nbsp;
                            @can('report_download')
                            <div>
                                <button type="submit" class="py-1 btn btn-primary"
                                    formaction="{{ route('admin.reports.product_profit_download') }}" formmethod="GET">
                                    <i class="fas fa-download"></i>
                                </button>
                            </div>
                            @endcan
                            &nbsp;&nbsp;
                            <div>
                                <a href="{{ route('admin.reports.product_profit') }}" title="clear filter" class="btn btn-danger">
                                    <i class="fas fa-broom"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="table-head text-capitalize">
                    <th>sl</th>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Stauts</th>
                    <th>Sale Price</th>
                    <th>Unit Price</th>
                    <th>Purchase Price</th>
                    <th>Last Purchase ID</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $product_profit)
                        @if($product_profit->sale_price>$product_profit->purchase_price)
                            <tr>
                                <td>{{$key + $page}}</td>
                                <td>{{$product_profit->product_id}}</td>
                                <td>{{$product_profit->product_info}}</td>
                                <td>{{$product_profit->status}}</td>
                                <td>{{$product_profit->sale_price}}</td>
                                <td>{{$product_profit->unite_price}}</td>
                                <td>{{$product_profit->purchase_price}}</td>
                                <td class="font-weight-bold"><a href="{{route('admin.purchase.edit',$product_profit->purchase_id)}}" target="_blank" rel="nofollow">{{ $product_profit->purchase_id }}</a></td>

                            </tr>
                        @else
                            <tr style="background-color: #FFA07A; color: black;">
                                <td>{{$key + $page}}</td>
                                <td>{{$product_profit->product_id}}</td>
                                <td>{{$product_profit->product_info}}</td>
                                <td>{{$product_profit->status}}</td>
                                <td>{{$product_profit->sale_price}}</td>
                                <td>{{$product_profit->unite_price}}</td>
                                <td>{{$product_profit->purchase_price}}</td>
                                <td class="font-weight-bold"><a href="{{route('admin.purchase.edit',$product_profit->purchase_id)}}" target="_blank" rel="nofollow">{{ $product_profit->purchase_id }}</a></td>

                            </tr>
                        @endif
                        <tr></tr>
                        @empty
                            <td colspan="11" class="text-center py-3">NO DATA TO SHOW</td>
                    @endforelse
                </tbody>
            </table>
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
