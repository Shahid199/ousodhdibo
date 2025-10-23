@forelse ($data as $key => $toplist)
<tr>
    <td>{{ $page + $key }}</td>
    <td>{{ $toplist->created_at }}</td>
    <td class="font-weight-bold">{{ $toplist->id }}</td>
    {{-- <td>{{ $toplist->top_list_total_amount }}</td> --}}
    <td>{{ $toplist->top_list_delivered_amount }}</td>
    <td>{{ $toplist->top_list_return_amount }}</td>
    <td>{{ $toplist->top_list_sales_amount }}</td>
    <td>{{ $toplist->product_purchase_price }}</td>
    <td>{{ $toplist->profit }}</td>
    <td>{{$toplist->delivery->name." (".$toplist->delivery->code.")" ?? "NOT ASSIGNED"}}</td>
</tr>
@empty
<tr>
    <td colspan="8"> Nothing to show</td>
</tr>
@endforelse