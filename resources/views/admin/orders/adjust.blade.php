<table class="table productTable table-blue">
    <thead>
    <tr>
        <th>SL</th>
        <th>Product Code</th>
        <th>Product Name</th>
        <th>Sale Price</th>
        <th>Quantity</th>
        <th>Short</th>
        <th>Return</th>
        <th>Net Payable</th>
        <th></th>
    </tr>
    </thead>
    <tbody>
    @foreach($order->products as $key => $product)

        <tr>
            <td>{{ $key+1 }}</td>
            <td>{{ $product->product->id }}</td>
            <td>{{ $product->product->product_forms->name.' '.$product->product->commercial_name.' '.$product->product->strength.' ('.$product->product->box_size.' '.$product->product->unit_type.')', }}</td>
            <td>{{ $product->price }}</td>
            <td>{{ $product->quantity }}</td>
            <td>{{ $product->short }}</td>
            <td>{{ $product->return }}</td>
            <td>{{ number_format((float)($product->quantity * $product->price), 2, '.', '')  }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
