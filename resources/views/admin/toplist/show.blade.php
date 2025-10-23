@extends('layouts.admin')
@section('content')

    <div class="card">
        <div class="card-header">
            Invoice Details
        </div>

        <div class="card-body">
             <h4>Order IDs : {{ $invocie->shop_orders }}</h4>
            <h4>Product Details</h4>

            @foreach($orders as $order)
                <table class="table">
                    <tr >
                        <td colspan="6"><h4>Order : {{ $order->id }} </h4></td>
                    </tr>
                    <tr>
                        <th>Product Name</th>
                        <th>MRP </th>
                        <th>Dis</th>
                        <th>Sale Price</th>
                        <th>Quantity</th>
                        <th>Netpay</th>
                    </tr>
                    @foreach($order->products as $product)
                    <tr>
                        <td>{{ $product->product->commercial_name }}</td>
                        <td>{{ $product->product->mrp }}</td>
                        <td>{{ $product->product->discount }}</td>
                        <td>{{ $product->product->sale_price }}</td>
                        <td>{{ $product->quantity }}</td>
                        <td>{{ $product->quantity*$product->product->sale_price }}</td>
                    </tr>
                    @endforeach
                </table>
            @endforeach
        </div>
    </div>


@endsection

