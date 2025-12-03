@foreach ($products as $key => $item)
<tr>
    <td>{{$key+1}}</td>
    <td><input type="hidden" class="product_id form-control" value="{{$item[0]}}"> {{$item[1]}}</td>
    <td class="mrp"> e.params.data.unit_type + '</td>
    <td><input type="number" pattern="[0-9]" class="quantity form-control" style="width:80px;" value=""></td>
    <td><input type="number" class="purchase_price form-control" style="width:80px;" value=""></td>
    <td class="product_sub">0</td>
    <td><button class="btn btn-sm btn-danger delete-btn"><i class="fa fa-trash"></i></button></td>
</tr>
@endforeach