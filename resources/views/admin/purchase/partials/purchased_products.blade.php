
<table class="table productTable @isset($tblClass) {{$tblClass}} @endisset table-blue">
    <thead>
    <tr>
        <th>SL</th>
        <th>Product Code</th>
        <th>Product Name</th>
        <th>Product Status</th>
        <th>Purchase Price</th>
        <th>Quantity</th>
        <th>Net Payable</th>
        <th></th>
    </tr>
    </thead>
    <tbody>
    @php
        $total = 0;
    @endphp
    @foreach($purchase->products as $key => $product)

        <tr>
            <td>{{ $key+1 }}</td>
            <td>{{ $product->product_id }}</td>
            <td>{{ $product->product->product_forms->name.' '.$product->product->commercial_name.' ('.$product->product->box_size.' '.$product->product->unit_type.')', }}</td>
            @if($product->product->status=="Active")
                <td style="color: green;">{{$product->product->status}}</td>
            @else
                <td style="color: red;">{{$product->product->status}}</td>
            @endif
            <td>{{ $product->purchase_price }}</td>
            <td>{{ $product->quantity }}</td>
            <td>{{ number_format((float)($product->quantity * $product->purchase_price), 2, '.', '')  }}</td>
            @php
                $total = $total + ($product->quantity * $product->purchase_price);
            @endphp
        </tr>
    @endforeach
    <tr>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td>Total </td>
        <td>{{ $total }}</td>
    </tr>
    </tbody>
</table>