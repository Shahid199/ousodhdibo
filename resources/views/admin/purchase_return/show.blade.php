@extends('layouts.admin')
<style>
    .highlight-value {
        font-weight: bold;
        color: green;
    }
        .highlight-red {
        font-weight: bold;
        color: red;
    }
        .highlight-date {
            font-weight: bold;
            color: #6f42c1; /* Bootstrap primary blue */
            font-size: 14px;
    }
</style>
@section('content')

    <div class="card">
        <div class="card-header">
            <button class="btn btn-sm btn-success" onclick="window.location.href='{{ route('admin.purchase_return.index') }}'">
                Back Purchase Return
            </button>
        </div>

        <div class="card-body">
            <div class="form-group">
                <table class="table table-bordered table-striped">
                    <tbody>
                    <tr>
                        <th>Return ID</th>
                        <td>
                            {{ $purchase_return->id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Date
                        </th>
                        <td class="highlight-date">
                            {{ \Carbon\Carbon::parse($purchase_return->created_at)->format('d M Y h:i A') }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            purchase_id
                        </th>
                        <td>
                            {{ $purchase_return->purchase_id }}
                        </td>
                    </tr>
                    <tr>
                        <th>
                            Total Return Value
                        </th>
                        <td class="highlight-value">
                            {{ $purchase_return->total_return_value[0]->total_return_value }}
                        </td>
                    </tr>
                    @can('purchase_return_approve')
                        <tr>
                            <th>
                                Granted Person
                            </th>
                            @if($purchase_return->granted_person->name == "N/G")
                            <td>
                                <button class="btn btn-sm btn-danger confirm-action" data-id="{{ $purchase_return->id }}">
                                    Approved
                                </button>
                            </td>
                            @else
                                <td class="highlight-value">
                                    {{ $purchase_return->granted_person->name }}
                                </td>
                            @endif
                        </tr>
                    @endcan
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">
            Return Products Details
        </div>
        <div class="card-body">
             <div class="col-12">
                <table class="table productTable">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product Info</th>
                        <th>Sale Info</th>
                        <th>Purchase Qty</th>
                        <th>Return Qty</th>
                        <th>Current Stock</th>
                        @if($purchase_return->granted_person->name == "N/G")
                            <th>After Stock</th>
                        @endif
                        <th>Purchase Value</th>
                        <th>Return Value</th>
                        <th>Created At</th>
                        <th>Updated At</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($purchase_return->products as $key => $product)

                        <tr>
                            <td>{{ $key+1 }}</td>
                            <td class="font-weight-bold"><a href="{{route('admin.products.show',$product->product_id)}}" target="_blank" rel="nofollow">{{ $product->product_id }}<br>{{ $product->product->product_forms->name.' '.$product->product->commercial_name.' ('.$product->product->box_size.' '.$product->product->unit_type.')' }}<br>{{$product->product->status}}</a></td>
                            <td>MRP: {{$product->mrp}}<br>DISCOUNT: {{$product->discount}}<br>SALE PRICE: {{$product->sale_price}}</td>
                            <td>{{ $product->purchase_qty }}</td>
                            <td>{{ $product->return_qty }}</td>
                            <td class="highlight-red">{{ $product->product->real_stock->quantity }}</td>
                            @if($purchase_return->granted_person->name == "N/G")
                                <td class="highlight-red">{{ $product->product->real_stock->quantity - $product->return_qty }}</td>
                            @endif
                            <td class="highlight-value">{{ number_format((float)($product->purchase_qty * $product->purchase_value), 2, '.', '')  }}</td>
                            <td class="highlight-value">{{ $product->return_value }}</td>
                            <td class="highlight-date">{{ \Carbon\Carbon::parse($purchase_return->created_at)->format('d M Y h:i A') }}</td>
                            <td class="highlight-date">{{ \Carbon\Carbon::parse($purchase_return->updated_at)->format('d M Y h:i A') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
<meta name="csrf-token" content="{{ csrf_token() }}">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!--<script src="{{ asset('/js/app.js') }}"></script>-->
<script type="text/javascript" src="{{ asset('/assets/js/jquery.blockUI.js') }}"></script>

<!--<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>-->

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).on('click', '.confirm-action', function () {
        const id = $(this).data('id');
        let url = "{{ route('admin.purchase_return.approve', ':id') }}";
        url = url.replace(':id', id);
    
        Swal.fire({
            title: 'Are you sure?',
            text: "Do you want to Approved?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, Approved it!',
            cancelButtonText: 'No'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    method: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        id: id
                    },
                    success: function (response) {
                        console.log(response.message);
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            showConfirmButton: true
                        }).then(() => {
                                 location.reload();
                            });
                    },
                    error: function () {
                        Swal.fire(
                            'Error!',
                            'Something went wrong.',
                            'error'
                        );
                    }
                });
            }
        });
    });
</script>
@endsection
