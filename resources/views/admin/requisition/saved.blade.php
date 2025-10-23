@extends('layouts.admin')
@section('content')
    <div class="card">
        <div class="card-body">
            @foreach($saveReq as $key=>$items)
            <div class="col-12">
                <h4>Company Name : {{ $key }}</h4>
                <table class="table productTable">
                    <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Ordered Quantity</th>
                        <th>Stock Quantity</th>
                        <th>Requisition</th>
                        <th>Previous Purchase Price </th>
                        <th>Sealing Price </th>
                        <th>New Purchase Price </th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                    $quantity= 0;
                    $stock= 0;
                    $req = 0;
                    $pvp = 0;
                    $sale = 0
                    @endphp
                    @foreach ($items as $item)
                        <tr>
                            @if($item->product_id == NULL)
                                <td>N/A</td>
                            @else
                                <td>{{ $item->product_id }}</td>
                            @endif
                            @if($item->product_forms == NULL)
                                <td>{{ $item->product_name }}</td>
                            @else
                                <td>{{ $item->product_forms ." ". $item->product_name }}</td>
                            @endif
                            <td>{{ $item->order_stock }}</td>
                            <td>{{ $item->stock_quantity }}</td>
                            <td>{{ $item->requisition }}</td>
                            <td>{{ $item->purchase_price }}</td>
                            <td>{{ $item->sale_price }}</td>
                            <td></td>

                            @php
                                $quantity = $quantity + $item->order_stock;
                                $stock = $stock + $item->stock_quantity;
                                $req = $req + ($item->requisition);
                                $pvp = $pvp + ($item->purchase_price);
                                $sale = $sale + $item->sale_price;
                            @endphp
                        </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td>{{ $quantity }}</td>
                        <td>{{ $stock }}</td>
                        <td>{{ $req }}</td>
                        <td>{{ $pvp }}</td>
                        <td> {{ $sale }}</td>
                        <td></td>
                    </tr>

                    </tbody>
                </table>
            </div>
            @endforeach
        </div>
    </div>



@endsection

@section('scripts')
    @parent


    <script>
        $(function() {

            $(document).on("click", "#save-database", function () {
                let id = $(this).val();
                alert(id);
                $.ajax({
                    type: "POST",
                    url: '{{ url('/admin/requisition/save-database') }}/'+id,
                    data: {
                        '_token': _token
                    },
                    success: function (response) {
                        if (response["status"] === "success") {
                            toastr.success(response["message"]);
                        } else {
                            toastr.error(response["message"])
                        }
                    }
                });

            });

        });
    </script>
@endsection
