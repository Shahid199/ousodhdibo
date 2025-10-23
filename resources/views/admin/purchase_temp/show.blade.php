@extends('layouts.admin')
@section('content')

    <div class="card">
        <div class="card-header">
            {{ trans('global.show') }} {{ trans('cruds.order.title') }}
        </div>

        <div class="card-body">
            <div class="form-group">
                <table class="table table-bordered table-striped">
                    <tbody>
                    <tr>
                        <th>ID</th>
                        <td>
                            {{ $purchase->id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Date
                        </th>
                        <td>
                            {{ $purchase->dates }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Voucher No
                        </th>
                        <td>
                            {{ $purchase->voucher_no }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Reference
                        </th>
                        @if($purchase->reference)
                            <td>
                                {{ $purchase->reference }}
                            </td>
                        @else
                            <td>
                                N/A
                            </td>
                        @endif
                    </tr>
                    <tr>
                        <th>
                            Supplier
                        </th>
                        <td>
                            {{ $purchase->supplier->name }}
                        </td>
                    </tr>

                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card">
        {{-- <div class="card-header">
            {{ trans('global.show') }} {{ trans('cruds.order.title') }}
            <button class="btn btn-success btn-sm" data-toggle="modal" data-target="#exampleModalLong">
                Adjust Order
            </button>
        </div> --}}
        <div class="card-body">
            {{-- <div class="col-12"> --}}
                {{-- <table class="table productTable table-blue">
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
                        <td>Total </td>
                        <td>{{ $total }}</td>
                    </tr>
                    </tbody>
                </table> --}}
                @include('admin.purchase.partials.purchased_products',['purchase'=>$purchase])
            {{-- </div> --}}
        </div>
    </div>
@endsection

