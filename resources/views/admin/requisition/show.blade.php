@extends('layouts.admin')
@section('content')
    <div class="card">
        <div class="card-body">
            <button id="save-database" value="{{$id}}" class="btn btn-primary">Save on Database</button>
            @foreach($test as $key=>$items)
            <div class="col-12">
                <h4>Company Name : {{ $key }}</h4>
                <table class="table productTable">
                    <thead>
                    <tr>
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
                    $items = collect($items)->sortBy('commercial_name');
                    $quantity= 0;
                    $stock= 0;
                    $req = 0;
                    $pvp = 0;
                    $sale = 0
                    @endphp
                    @foreach ($items as $item)
                        <tr>
                            <td>{{ $item->commercial_name }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->stock->quantity }}</td>
                            <td>{{ $item->stock->quantity > $item->quantity ? 0 : $item->quantity -$item->stock->quantity }}</td>
                            <td>{{ $item->stock->last_purchase_price ? $item->stock->last_purchase_price->purchase_price : 0 }}</td>
                            <td>{{ $item->product->sale_price }}</td>
                            <td></td>

                            @php
                                $quantity = $quantity + $item->quantity;
                                $stock = $stock + $item->stock->quantity;
                                $req = $req + ($item->stock->quantity > $item->quantity ? 0 : $item->quantity -$item->stock->quantity);
                                $pvp = $pvp + ($item->stock->last_purchase_price ? $item->stock->last_purchase_price->purchase_price : 0);
                                $sale = $sale + $item->product->sale_price;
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
                alert('Are you sure you want to save the data ? ');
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
