@extends('layouts.admin')
@section('styles')
    <style>
        table.dataTable {
            width: 100% !important;
        }
        
        .dataTables_scrollHeadInner,
        .dataTables_scrollHeadInner table {
            width: 100% !important;
        }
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
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="reports-prediction"] thead th {
        background-color: #24537a !important;
        border-bottom: 3px solid #43a887 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="reports-prediction"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="reports-prediction"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="reports-prediction"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card mb-0">
        <div class="card-header">
            <div class="row align-items-center">
                <h4 class="col-lg-3 col-md-12">product_profit_loss reports</h4>
                <div class="col-lg-9 col-md-12 flex-row mediaOnly">
                    <form action="{{ route('admin.reports.prediction') }}" method="GET" class="form" id="filterForm">
                                
                        <div class="row">
                            <div class="col-md-5">
                                <select class="form-control {{ $errors->has('product_id') ? 'is-invalid' : '' }}"
                                        name="product_id" id="product_id">
                                    @isset($selectedProduct)
                                        <option value="{{$query['product_id'] ?? null }}" selected>{{$selectedProduct->commercial_name}}</option>
                                    @endisset
                                </select>
                            </div>
                            <div class="col-md-5">
                                <input type="text" name="start_date" class="date form-control"
                                    value="{{ $query['start_date'] ?? null }}" placeholder="Date">
                
                            </div>
                            <div>
                                <button type="submit" class="btn btn-secondary">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>
                            &nbsp;&nbsp;
                            <div>
                                <a href="{{ route('admin.reports.prediction') }}" title="clear filter" class="btn btn-danger">
                                    <i class="fas fa-broom"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky" data-ui-grid="reports-prediction">
                <thead class="table-head text-capitalize">
                    <th>sl</th>
                    <th>Product<br>Info</th>
                    <th>Predicted Sale<br>Quantity</th>
                </thead>
                <tbody id="tableBody">
                    @forelse($data as $key => $product_profit)
                            <tr>
                                <td>{{$key + $page}}</td>
                                <td>{{$product_profit['product_id']}}<br>{{$product_profit['name']}}</td>
                                <td>{{$product_profit['predicted_quantity']}}</td>
                            </tr>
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
