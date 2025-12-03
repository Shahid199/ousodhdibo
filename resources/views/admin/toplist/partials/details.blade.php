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
        <th>Return</th>
        <th>Subtotal</th>
        <th>A.Disc</th>
        <th>After Disc.</th>
         <th>Net Pay</th>
    </tr>
    @php
        $order = 0.00;
        $short = 0.00;
        $return = 0.00;
        $adisc = 0.00;
        $before_round = 0.00;
        $after_round = 0.00;
        $subtotal = 0.00;
    @endphp
    @foreach($toplistinvoice as $ti)
        @php
            $order += $ti->invoice->order_amount;
            $short += $ti->invoice->short_amount;
            $return += $ti->invoice->return_amount;
            $adisc += $ti->invoice->addi_discount_amount;
            $before_round += $ti->invoice->delivered_amount_after_discount;
            $after_round += $ti->invoice->delivered_amount_after_round;
            $subtotal += $ti->invoice->order_amount - $ti->invoice->short_amount - $ti->invoice->return_amount;
            
        @endphp
        </tr>
            <td>{{ $i++ }}</td>
            <td>{{ $ti->customer->customer->shop_name.' ('.$ti->invoice->id.')' }}</td>
            <td>{{ $ti->customer->phone }}</td>
            <td>{{ $ti->customer->customer->shop_address }}</td>
            <td>{{ $ti->invoice->order_amount}}</td> 
            <td>{{ $ti->invoice->short_amount }}</td>
            <td>{{ $ti->invoice->return_amount }}</td>
            <td>{{ number_format($ti->invoice->order_amount - $ti->invoice->short_amount - $ti->invoice->return_amount,2) }}</td>
            <td>{{ $ti->invoice->addi_discount_amount }}</td>
            <td>{{ $ti->invoice->delivered_amount_after_discount }}</td>
            <td>{{ $ti->invoice->delivered_amount_after_round }}</td>
        </tr>
    @endforeach
    <tr>
        <td colspan="3"></td>
        <td>Total</td>
        <td>{{ number_format($order,2,'.','') }}</td>
        <td>{{ number_format($short ,2,'.','')}}</td>
        <td>{{ number_format($return,2,'.','') }}</td>
        <td>{{ number_format($subtotal,2,'.','') }}</td>
        <td>{{ number_format($adisc,2,'.','') }}</td>
        <td>{{ number_format($before_round,2,'.','') }}</td>
        <td>{{ number_format($after_round,2,'.','') }}</td>
        <!--<td>-->
        <!--    @if($total <0 )-->
        <!--        {{ number_format(0,2,'.','') }}-->
        <!--    @else-->
        <!--        {{ number_format($total,2,'.','') }}-->
        <!--    @endif-->
        <!--</td>-->
    </tr>
</table>