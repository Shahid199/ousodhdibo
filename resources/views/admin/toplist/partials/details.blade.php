<table class="table">
    @php
        $total = 0;
        $i = 1;
        $quantity = 0;
    @endphp

    <tr>
        <th>Sl</th>
        <th>Shop Name</th>
        <th>Mobile No.</th>
        <th>Shop Address</th>
        <th>Order Amount</th>
        <th>Short</th>
        <th>A.S Amount</th>
        <th>A.Disc</th>
        <th>Subtotal</th>
        <th>Return</th>
        <th>Total</th>
    </tr>
    @php
        $orderTotal = 0;
        $shortAmount = 0;
        $afterShortAmount = 0;
        $aditionalDiscount = 0;
        $subtotal = 0;
        $return = 0;
        $total = 0;
    @endphp
    @foreach($toplistinvoice as $orders)
        <tr>
            <td>{{ $loop->iteration	 }}</td>
            <td>{{ $orders->customer->customer->shop_name.' ('.$orders->invoice->id.')' }}</td>
            <td>{{ $orders->customer->phone }}</td>
            <td>{{ $orders->customer->customer->shop_address }}</td>
            <td>
                @php $orderTotal = $orderTotal + $orders->invoice->order_amount; @endphp

                {{ number_format($orders->invoice->order_amount,2,'.','') }}
            </td>
            <td>
                @php $shortAmount = $shortAmount + $orders->invoice->short_amount; @endphp
                {{ number_format($orders->invoice->short_amount,2,'.','') }}
            </td>
            <td>
                @php $afterShortAmount = $afterShortAmount + $orders->invoice->order_amount - $orders->invoice->short_amount; @endphp
                {{ number_format($orders->invoice->order_amount - $orders->invoice->short_amount,2,'.','') }}
            </td>
            @php
                $discount_value = round(( ($orders->invoice->order_amount - $orders->invoice->short_amount) / 100) * $orders->invoice->discount);
            @endphp
            <td>
                @php $aditionalDiscount = $aditionalDiscount + $discount_value; @endphp
                {{ number_format($discount_value,2,'.','') }}
            </td>
            <td>
                @php $subtotal = $subtotal + round(($orders->invoice->order_amount - $orders->invoice->short_amount) - $discount_value); @endphp
                {{ number_format(round(($orders->invoice->order_amount - $orders->invoice->short_amount) - $discount_value),2,'.','') }}
            </td>
            <td>
                @php $return = $return + $orders->invoice->return_amount; @endphp
                {{ number_format($orders->invoice->return_amount,2,'.','') }}
            </td>
            <td>

                @if($orders->invoice->status == "Full Short")
                    Full Short
                @elseif($orders->invoice->status == "Full Return")
                    Full Return
                @else
                    @php $total = $total + round((($orders->invoice->order_amount - $orders->invoice->short_amount) - $discount_value) - $orders->invoice->return_amount); @endphp
                    @if(round((($orders->invoice->order_amount - $orders->invoice->short_amount) - $discount_value) - $orders->invoice->return_amount) <0 )
                        {{ number_format(0,2,'.','') }}
                    @else
                        {{ number_format( round((($orders->invoice->order_amount - $orders->invoice->short_amount) - $discount_value) - $orders->invoice->return_amount) ,2, '.','') }}
                    @endif
                @endif
            </td>


            </td>
        </tr>
    @endforeach
    <tr>
        <td colspan="3"></td>
        <td>Total</td>
        <td>{{ number_format(round($orderTotal),2,'.','') }}</td>
        <td>{{ number_format($shortAmount ,2,'.','')}}</td>
        <td>{{ number_format($afterShortAmount,2,'.','') }}</td>
        <td>{{ number_format($aditionalDiscount,2,'.','') }}</td>
        <td>{{ number_format($subtotal,2,'.','') }}</td>
        <td>{{ number_format($return,2,'.','') }}</td>
        <td>
            @if($total <0 )
                {{ number_format(0,2,'.','') }}
            @else
                {{ number_format($total,2,'.','') }}
            @endif
        </td>
    </tr>
</table>