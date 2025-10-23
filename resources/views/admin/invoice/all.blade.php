@extends('layouts.print')

@section('content')
<style>
    body {
        font-family: 'notoserifbengali', sans-serif;
        font-size: 13px;
    }
    h2 {
        margin: 5px 0;
        font-size: 22px;
        text-align: center;
    }

    address {
        text-align: center;
        margin: 5px 0;
        font-size: 14px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }

    /*th, td {*/
    /*    border: 1.5px solid black;*/
    /*    padding: 3px 5px;*/
    /*    font-size: 18px;*/
    /*    font-weight: bold;*/
    /*    line-height: 1.3;*/
    /*}*/
   .invoice-info th, 
   .invoice-info td {
    border: 1.5px solid black;
    padding: 6px 8px;  
    font-size: 18px;
    font-weight: bold;
    line-height: 1; 
}

    .invoice-items th,
    .invoice-items td {
        border: 1.5px solid black;
        padding: 8px 10px;   /* more space */
        font-size: 18px;
        font-weight: bold;
        line-height: 3;    /* increase row height */
    }

    th {
        font-weight: bold;
    }

    .no-border {
        border: none !important;
    }

    .text-center {
        text-align: center;
    }

    .text-right {
        text-align: right;
    }

    .invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 5px 0;
        margin: 0;
        width: 100%;
    }

    .invoice-title {
        flex: 1;
        text-align: center;
        font-size: 22px;
        font-weight: bold;
        margin: 0;
        padding: 0;
    }

    .invoice-logo {
        height: 30px;
        margin: 0;
        padding: 0;
        object-fit: contain;
    }

    .invoice-info {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
        margin-bottom: 8px;
        font-size: 18px;
        font-weight: bold;
    }

    .invoice-info td {
        text-align: center;
        padding: 4px;
        font-size: 18px;
        font-weight: bold;
    }

    .invoice-page {
        page-break-after: always;
        padding: 12px;
        box-sizing: border-box;
    }

    .footer-note {
        font-family: 'notoserifbengali';
        font-size: 15px;
        font-weight: bold;
        color: red;
        text-align: center;
        line-height: 1.4;
        margin-top: 10px;
    }
    
    
    /*.footer-note {*/
        /*margin-top: auto;*/
    /*    font-family: 'notoserifbengali';*/
    /*    font-size: 13px;*/
    /*    font-weight: bold;*/
    /*    color: red;*/
    /*    text-align: center;*/
    /*    line-height: 1.4;*/
    /*}*/

    .order-id {
        font-weight: bold;
    }
</style>
@foreach ($invoices as $invoice)
    <div class="invoice-page">
        <div class="invoice-header">
            <span class="invoice-title">Invoice&nbsp;({{ $invoice->date }}&nbsp;{{$invoice->invoice_id}})</span>
            <img src="https://curehealth.care/public/Curehealth.png" alt="Cure Health Logo" class="invoice-logo">
        </div>
        
        <table class="invoice-info">
            <tr>
                <td>Mobile: 01860998499<br>Email: curehealth.helpline@gmail.com</td>
                <td>
                    <strong>
                        @if($invoice->zone != null)
                            Zone:{{$invoice->zone }}
                        @else Zone:N/A
                        @endif
                        <br/>
                        @if($invoice->area != null)
                            Area:{{$invoice->area }}<br>
                        @else Area:N/A<br>
                        @endif
                        Total Order : {{ count($invoice->orders) }}
                    </strong>
                </td>
                <td> {{ $invoice->shop_name }}<br>{{ $invoice->shop_address }}<br>{{ $invoice->shop_phone }}</td>
                <td class="text-right">
                    <u>Delivery Man</u><br/>
                    <strong>
                        {{$invoice->dname ?? "NOT ASSIGNED"}}<br/>
                        {{$invoice->dcode ?? "NOT ASSIGNED"}}<br/>{{$invoice->dphone ?? "NOT ASSIGNED"}}
                        
                    </strong>
            </td>
            </tr>
        </table>
    
        <table class="invoice-items">
            <thead>
                <tr>
                    <th>SL</th>
                    <th>Order ID</th>
                    <th>Product Name</th>
                    <th>QTY</th>
                    <th>Total MRP</th>
                    <th>Total Dis.</th>
                    <th>Net Pay</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $i = 1;
                    $totalQty = 0;
                    $totalMRP = 0;
                    $totalDiscount = 0;
                    $totalNetPay = 0;
                @endphp
                
                @foreach($invoice->orders as $order)
                    @if ($order->fullShort() != 0)
                        @php
                            $showOrderId = true;
                            $products = $order->products->map(function ($product) {
                                $product['commercial_name'] = $product->product->commercial_name;
                                return $product;
                            })->sortBy('commercial_name');
                        @endphp
                        @foreach ($products as $product)
                            @php
                                $total = 0;
                                $qty = $product->quantity - $product->short;
                                $mrpTotal = $qty * $product->product->mrp;
                                $discount = ($product->product->mrp - $product->sale_price) * $qty;
                                $netPay = $qty * $product->sale_price;
                
                                $totalQty += $qty;
                                $totalMRP += $mrpTotal;
                                $totalDiscount += $discount;
                                $totalNetPay += $netPay;
                            @endphp
                
                            @if ($qty > 0)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>
                                    @if($showOrderId)
                                        <strong>{{ $order->id }}</strong>
                                        @if(!is_null($order->getRaworiginal('order_placed_at')))
                                            <small>(PRE-ORDER)</small>
                                        @endif
                                        @php $showOrderId = false; @endphp
                                    @endif
                                </td>
                                <td>
                                    {{ $product->product->product_forms->name ?? '' }}
                                    {{ $product->product->commercial_name ?? '' }}
                                    ({{ $product->product->box_size ?? '' }} {{ $product->product->unit_type ?? '' }})
                                </td>
                                <td>{{ $qty }}</td>
                                <td>{{ number_format($mrpTotal, 2) }}</td>
                                <td>{{ number_format($discount, 2) }}</td>
                                <td>{{ number_format($netPay, 2) }}</td>
                            </tr>
                            @endif
                        @endforeach
                    @endif
                @endforeach
                @php
                    $discount_value = (($invoice->order_amount - $invoice->short_amount) / 100) * $invoice->discount;
                    $totalNetPay -= round($discount_value);
                @endphp
                <tr>
                    <td colspan="2"></td>
                    <td class="text-right"><strong>Totals:</strong></td>
                    <td><strong>{{ $totalQty }}</strong></td>
                    <td><strong>{{ number_format($totalMRP, 2) }}</strong></td>
                    <td><strong>{{ number_format($totalDiscount, 2) }}</strong></td>
                    <td><strong>{{ number_format($totalNetPay, 2) }}</strong></td>
                </tr>
                @if ($discount_value > 0)
                    <tr>
                        <td colspan="5"></td>
                        <td>A.Dis ({{ $invoice->discount }}%)</td>
                        <td>{{ number_format(round($discount_value), 2) }}</td>
                    </tr>
                @endif
                <tr>
                    <td colspan="5"></td>
                    <td>Round (+/-)</td>
                    <td>{{ number_format(round($totalNetPay) - $totalNetPay, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="5"></td>
                    <td><strong>Grand Total</strong></td>
                    @if(number_format(round($totalNetPay) - $totalNetPay, 2) <= 0.50 )
                        <td>{{ number_format($totalNetPay + (round($totalNetPay) - $totalNetPay),2) }}</td>
                    @else
                        <td>{{ number_format($totalNetPay - (round($totalNetPay) - $totalNetPay),2) }}</td>
                    @endif
                </tr>
            </tbody>
        </table>
    
        <div class="footer-note">
            " কমপক্ষে ৮০% মূল্যের পণ্য গ্রহণ করতে হবে, নতুবা সম্পুর্ন অর্ডরটি ফেরত দিতে হবে।"
        </div>
    </div>
@endforeach

@endsection