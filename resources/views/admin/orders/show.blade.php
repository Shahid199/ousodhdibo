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
            @can('order_edit')<button class="btn btn-success btn-sm" data-toggle="modal" data-target="#exampleModalLong">
                Adjust Order
            </button>@endcan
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
    <div class="modal fade" id="exampleModalLong" tabindex="-1" role="dialog" aria-labelledby="exampleModalLongTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form action="{{ url('admin/orders/adjust') }}" method="post">
                @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">Add Short List</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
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
                            @php
                                $sl=0;
                            @endphp
                        @foreach($order->products as $key => $product)
                            @php
                                $sl=$key;
                            @endphp
                            <tr>
                                <td>{{ $key+1 }}</td>
                                <td>
                                    {{ $product->product->id }}
                                    <input type="hidden" name="product_id[]" value="{{ $product->product->id }}">
                                </td>
                                <td>{{ $product->product->product_forms->name.' '.$product->product->commercial_name.' ('.$product->product->box_size.' '.$product->product->unit_type.')', }}</td>
                                <td>{{ $product->mrp }}</td>
                                <td>{{ $product->discount }}</td>
                                <td>{{ $product->price }}</td>
                                <td>{{ $product->quantity }}</td>
                                <td>
                                    @if($order->status == "Accepted")
                                        <input class="form-control" type="number" type="number" name="short[]" value="{{ $product->short ? $product->short : ''  }}"/>
                                    @else
                                        {{ $product->short }}
                                        <input class="form-control" type="hidden" name="short[]" value="{{ $product->short ? $product->short : ''  }}"/>
                                    @endif
                                </td>
                                <td>
                                    @if($order->status == "On The Way" && $product->short != $product->quantity )
                                        <input class="form-control" type="number" type="number" name="return[]"  value="{{ $product->return ? $product->return : '' }}" />
                                    @else
                                        {{ $product->return }}
                                        <input class="form-control" name="return[]"  type="hidden" value="{{ $product->return ? $product->return : '' }}"/>
                                    @endif
                                </td>
                                <td>{{ ($product->quantity - $product->short) - $product->return }}</td>
                                <td>{{ number_format((float)($product->quantity * $product->price), 2, '.', '')  }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                    <input type="hidden" name="orders_count" value="{{ $sl+1 }}">
                    <button type="submit" class="btn btn-primary">Save changes</button>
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

