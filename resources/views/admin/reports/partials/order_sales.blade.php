@forelse ($data as $key => $order)
<tr>
    <td>{{ $page + $key }}</td>
    <td>{{ $order->created_at }}</td>
    <td class="font-weight-bold">{{ $order->id }}</td>
    <td>{{ $order->amount }}</td>
    <td>{{ $order->sale_amount }}</td>
    <td>{{ $order->product_purchase_amount }}</td>
    <td>{{ $order->profits }}</td>
</tr>
@empty
<tr>
    <td colspan="7"> No data available</td>
</tr>
@endforelse