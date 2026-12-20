@extends('layouts.admin')
@section('styles')
<style>
    /* Hide number input arrows */
    input::-webkit-outer-spin-button,
    input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type=number] {
        -moz-appearance: textfield; /* Firefox */
    }
</style>
@endsection
@section('content')


    <div class="card">
        <div class="card-header">
            {{ trans('global.show') }} {{ trans('cruds.order.title') }} @can('order_create')<button value="{{ $order->id }}" class="ml-2 btn btn-success btn-re-order btn-sm">Re-Order</button>@endcan
        </div>

        <div class="card-body">
            <div class="form-group">
                <table class="table table-bordered table-striped">
                    <tbody>
                    <tr>
                        <th>
                            {{ trans('cruds.order.fields.id') }}
                        </th>
                        <td>
                            {{ $order->id }} @if(!is_null($order->getRaworiginal("order_placed_at"))) <span class="text-xs rounded p-1 bg-warning">PRE-ORDER</span> @endif
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.order.fields.shop') }}
                        </th>
                        <td>
                            {{ $order->customer->customer->shop_name ?? '' }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.order.fields.amount') }}
                        </th>
                        <td>
                            {{ $order->amount }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            {{ trans('cruds.order.fields.status') }}
                        </th>
                        <td>
                            {{ $order->status }}
                        </td>
                    </tr>

                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            {{ trans('global.show') }} {{ trans('cruds.order.title') }}
            @can('order_edit')
                <!--<button class="btn btn-success btn-sm" data-toggle="modal" data-target="#exampleModalLong">-->
                <!--    Adjust Order-->
                <!--</button>-->
                <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#productEditModalLong">
                    Update Order Data
                </button>
            @endcan
        </div>

        <div class="card-body">
            <div class="col-12">
                <table class="table productTable table-blue">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product Code</th>
                        <th>Product Name</th>
                        <th>Mrp</th>
                        <th>Discount (%)</th>
                        <th>Sale Price</th>
                        <th>Quantity</th>
                        <th>Short</th>
                        <th>Return</th>
                        <th>Delivered</th>
                        <th>Net Payable</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($order->products as $key => $product)

                        <tr>
                            <td>{{ $key+1 }}</td>
                            @can('product_show')
                            <td><a target="_blank" href="{{route('admin.products.show',$product->product->id)}}">{{ $product->product->id }}</a> </td>
                            @else
                            <td>{{ $product->product->id }}</td>
                            @endcan
                            <td>{{ $product->product->product_forms->name.' '.$product->product->commercial_name.' ('.$product->product->box_size.' '.$product->product->unit_type.')', }}</td>
                            <td>{{ $product->mrp }}</td>
                            <td>{{ $product->discount }}</td>
                            <td>{{ $product->price }}</td>
                            <td>{{ $product->quantity }}</td>
                            <td>{{ $product->short }}</td>
                            <td>{{ $product->return }}</td>
                            <td>{{ ($product->quantity - $product->short) - $product->return }}</td>
                            <td>{{ number_format((float)($product->quantity * $product->price), 2, '.', '')  }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>



    <!-- Modal -->
<div class="modal fade" id="productEditModalLong" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form action="{{ url('admin/orders/adjust') }}" method="post">
            @csrf

            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Edit Order Products</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>

                <div class="modal-body">

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead class="thead-dark">
                                <tr>
                                    <th>SL</th>
                                    <th>Product Code</th>
                                    <th>Product Name</th>
                                    <th width="100">MRP</th>
                                    <th width="100">Discount (%)</th>
                                    <th width="120">Sale Price</th>
                                    <th width="100">Quantity</th>
                                    <th width="120">Delivered</th>
                                    <th width="140">Net Payable</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach($order->products as $key => $product)
                                <tr>

                                    <td>{{ $key+1 }}</td>

                                    <td>
                                        {{ $product->product->id }}
                                        <input type="hidden" name="product_id[]" value="{{ $product->product->id }}">
                                    </td>

                                    <td>
                                        {{ $product->product->product_forms->name }}
                                        {{ $product->product->commercial_name }}
                                        ({{ $product->product->box_size }} {{ $product->product->unit_type }})
                                    </td>

                                    <td>
                                        <input type="number" step="0.01"
                                               name="mrp[]"
                                               class="form-control mrp"
                                               value="{{ $product->mrp }}">
                                    </td>

                                    <td>
                                        <input type="number" step="0.01"
                                               name="discount[]"
                                               class="form-control discount"
                                               value="{{ $product->discount }}">
                                    </td>

                                    <td>
                                        <input type="number" step="0.01"
                                               name="price[]"
                                               class="form-control price"
                                               value="{{ $product->price }}">
                                    </td>

                                    <td>
                                        <input type="number"
                                               name="quantity[]"
                                               class="form-control quantity"
                                               value="{{ $product->quantity }}">
                                    </td>

                                    <td class="delivered">
                                        {{ $product->quantity }}
                                    </td>

                                    <td class="net_payable">
                                        {{ number_format($product->quantity * $product->price,2) }}
                                    </td>

                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                </div>

                <div class="modal-footer">
                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                    <input type="hidden" name="orders_count" value="{{ count($order->products) }}">

                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        Close
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Save Changes
                    </button>
                </div>

            </div>

        </form>
    </div>
</div>
@endsection


@section('scripts')
    @parent
    <script>


        $(function () {
            
            $('#productEditModalLong').on('hidden.bs.modal', function () {

                let form = this.querySelector('form');
                form.reset();
            
                // recalculate delivered and net payable
                $(form).find('tbody tr').each(function(){
            
                    let row = $(this);
            
                    let price = parseFloat(row.find('.price').val()) || 0;
                    let qty   = parseFloat(row.find('.quantity').val()) || 0;
            
                    let total = price * qty;
            
                    row.find('.net_payable').text(total.toFixed(2));
                    row.find('.delivered').text(qty);
            
                });
            
            });
            $(document).on('keyup change', '.mrp, .discount', function () {

                let row = $(this).closest('tr');
            
                let mrp = parseFloat(row.find('.mrp').val()) || 0;
                let discount = parseFloat(row.find('.discount').val()) || 0;
            
                let sale_price = Math.ceil(mrp - (mrp * discount / 100));
            
                row.find('.price').val(sale_price.toFixed(2));
            
                updateRowTotal(row);
            
            });
            
            
            $(document).on('keyup change', '.price', function () {
            
                let row = $(this).closest('tr');
            
                let mrp = parseFloat(row.find('.mrp').val()) || 0;
                let price = parseFloat(row.find('.price').val()) || 0;
            
                if (mrp > 0) {
                    let discount = ((mrp - price) / mrp) * 100;
                    row.find('.discount').val(discount.toFixed(2));
                }
            
                updateRowTotal(row);
            
            });
            
            
            $(document).on('keyup change', '.quantity', function () {
            
                let row = $(this).closest('tr');
                updateRowTotal(row);
            
            });
            
            
            function updateRowTotal(row) {
            
                let price = parseFloat(row.find('.price').val()) || 0;
                let qty = parseFloat(row.find('.quantity').val()) || 0;
            
                let total = price * qty;
            
                row.find('.net_payable').text(total.toFixed(2));
                row.find('.delivered').text(qty);
            
            }

            $(document).on("click", ".btn-re-order", function () {
                let id = $(this).val();
                alert('Are you sure you want to re-order ? ');
                $.ajax({
                    type: "post",
                    url: '{{ url('/admin/orders/re-order') }}/'+id,
                    data: {
                        '_token': _token
                    },
                    success: function (response) {
                        if (response["status"] === "success") {
                            toastr.success(response["message"]);
                        } else {
                            toastr.error(response["message"])
                        }
                    }
                });

            });

        });
    </script>
@endsection

