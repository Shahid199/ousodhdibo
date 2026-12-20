@extends('layouts.print')

@section('content')
    <style>
        body{
            font-weight: bold;
        }
        table, th, td {
            border: 2px solid black;

        }
    </style>

    <h2 class="text-center">TopList Products</h2>
    <address class="text-center">
        <strong style="font-size: 20px">SAS Health Solutions</strong> <br>
        <strong style="font-size: 20px">{{ $id }}</strong><br>
        <strong style="font-size: 20px">{{ $delivery->name }}({{ $delivery->code }})</strong><br>
        <strong style="font-size: 20px">{{ $delivery->phone }}</strong>
    </address>
    
    <table class="table table-striped table-bordered">
        <thead>
            <tr>
                <th>SL</th>
                <th>Product ID</th>
                <th>Product Name</th>
                <th>Total Qty</th>
                <th>Stock Qty</th>
                <th>Stock - Total Qty</th>
                <th>Total Sale Amount (৳)</th>
            </tr>
        </thead>
    
        <tbody>
            @forelse($data as $key => $row)
            <tr>
                <td>{{ $key + 1 }}</td>
                <td>{{ $row->product_id }}</td>
                <td>{{ $row->product_name }}</td>
                <td>{{ $row->total_quantity }}</td>
                <td>{{ $row->real_stock_quantity }}</td>
                <td>{{ $row->real_stock_quantity - $row->total_quantity }}</td>
                <td>{{ number_format($row->total_sale_amount, 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center">No data found</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="text-end">Total</th>
                <th>{{ collect($data)->sum('total_quantity') }}</th>
                <th></th>
                <th></th>
                <th>{{ number_format(collect($data)->sum('total_sale_amount'),2) }}</th>
            </tr>
        </tfoot>
    </table>
    <br>
    @can('cogs_show')
        <span class="fw-bold" style="font-size: 32px;">
            COGS: {{ $cogs->cogs }}
        </span>
    @endcan
@endsection