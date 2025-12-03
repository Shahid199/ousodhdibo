<table class="table productTable table-striped">
    <thead>
    <tr>
        <th>SL</th>
        <th>Product Code</th>
        <th>Product Name</th>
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
            <form method="POST" class="form-inline" action="{{route('admin.purchase_temp.qty',$purchase->id)}}">
            <td>                    
            <div class="form-group input-group">
                        <input type="number" step=".01" class="form-control form-control-sm" style="max-width:90px" min="1" name="new_price" value="{{ $product->purchase_price }}"/>
                    </div>
                    </td>
            
            <td>
                
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->product_id }}" />
                    <div class="form-group input-group">
                        <input type="number" class="form-control form-control-sm" style="max-width:90px" min="1" name="new_qty" value="{{ $product->quantity }}"/>
                        <div class="input-group-append">
                   
                            <button type="submit" class="btn btn-sm btn-outline-success">update</button>
                    
                        
                        </div>
                    </div>

            
            </td>
        </form>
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
        <td>Total </td>
        <td>{{ $total }}</td>
    </tr>

    </tbody>
</table>