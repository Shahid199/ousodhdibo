@extends('layouts.print')

@section('content')

    <h2 class="text-center">Invoice</h2>
    <address class="text-center">
        Cure Health <br>
        Address: 32/A/18/A Hasem Khan Road,<br>
        Rayer Bazar, Mohammadpur, Dhaka-1207. <br>
    </address>
    <table class="table text-center">
        <tr>
            <td>
                Mobile: 01860998499
            </td>
            <td>
                Email: curehealth.helpline@gmail.com
            </td>
            <td>Printed Date & time: {{ date('Y-m-d H:i:s') }}</td>
        </tr>
    </table>
    <div>
        <b>Invoice ID : {{ $id }}</b> <br>
        {{ $invocie->customer->customer->shop_name }}<br>
        {{ $invocie->customer->customer->shop_address }}<br>
        {{ $invocie->customer->phone }}<br>
    </div>
    <p><strong>Orders No : {{ $invocie->shop_orders }}</strong></p>



    <table class="table">
        @php
            $total = 0;
        @endphp
        @foreach($orders as $order)
            @if($order->status != "Accepted" || $order->fullShort() == 0 )
            <tr>
                <td colspan="6">
                    <strong>Order {{ $order->id }} </strong>
                </td>
            </tr>
            <tr>
                <th>Product Name</th>
                <th>MRP </th>
                <th>Dis</th>
                <th>Sale Price</th>
                <th>Quantity</th>
                <th>Netpay</th>
            </tr>
            @php
            $subtotal = 0;
            @endphp


            @foreach($order->products as $product)

                @if(($product->quantity - $product->short) != 0)

                <tr>
                    <td>
                        {{
                $product->product->product_forms->name.' '.$product->product->commercial_name.' ('.$product->product->box_size.' '.$product->product->unit_type.')',

            }}
                        <br>
                        {{ $product->product->manufacturing_company->name }}
                    </td>
                    <td>{{ $product->product->mrp }}</td>
                    <td>{{ $product->product->discount }}</td>
                    <td>{{ $product->product->sale_price }}</td>
                    <td>{{  $product->quantity - $product->short }}</td>
                    <td>{{ ($product->quantity - $product->short) *$product->product->sale_price }}</td>
                </tr>
                @php
                     $subtotal = ($subtotal + ($product->quantity*$product->product->sale_price));
                @endphp
                    @endif
            @endforeach

            @php
                $total = ($total + $subtotal);
            @endphp
            @endif
        @endforeach

        <tr>
            <td colspan="4"></td>
            <td>Total Netpay</td>
            <td>{{ $total }}</td>
        </tr>
    </table>



    <table class="table d-none">
        <tr>
            <td>
                <b>Remarks:</b>
            </td>
            <td></td>
        </tr>
        @foreach($orders as $order)

        <tr>
            <td>Order : {{ $order->id }}</td>
            <td>

                @if($order->status == "Rejected" ||  $order->status ==  "Canceled")
                    {{ $order->status }}
                @else
                    asdf
                    @foreach($order->products as $product)
                        @if($product->short)
                            {{ $product->product->commercial_name }} Short : {{ $product->short }}  {{ $product->product->unit_type }}
                        @endif
                            <br>
                        @if($product->return)
                            {{ $product->product->commercial_name }} Return : {{ $product->return }}  {{ $product->product->unit_type }}
                        @endif
                    @endforeach
                @endif



            </td>
        </tr>
        @endforeach
    </table>

@endsection
