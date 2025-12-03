@extends('layouts.print')

@section('content')
    <style>
        body{
            font-weight:bold;
        }
        table, th, td {
            border: 2px solid black !important;
        }
        .table td, .table th {
            padding: 1px;
        }

        .table thead th {
            vertical-align: middle;
            text-align: center;
            background:#80808052 !important;
        }
        .manufacturing_company{
            font-size: 14px;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        @media print {
            body{
                font-weight:bold !important;
            }
            table, th, td {
                border: 2px solid black !important;
            }
            .table td, .table th {
                padding: 1px !important;
            }
        }
    </style>

    <h2 class="text-center"> {{ date('Y-m-d') }}</h2>
    <div class="card">
        <div class="card-body">
            <div class="col-12">
                <table class="table productTable">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th class="manufacturing_company_th">Company Name</th>
                        <th>Ordered Quantity</th>
                        <th>Preorder Quantity</th>
                        <th>Stock Quantity</th>
                        <th>Requisition</th>
                        <th>Previous Purchase Price</th>
                        <th>Total Amount</th>
                        <th>Selling Price </th>
                        <th>New Purchase Price </th>
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $i = 1;
                        $quan = 0;
                        $price = 0.00;
                        $totalValue = 0.00;
                    @endphp
                    @foreach($test as $key=>$items)
                        @foreach ($items as $item)
                            @php
                                $quan = $quan + $item->requisition;
                                $price = $price + (float)($item->purchase_price ? $item->purchase_price : 0);
                                $totalValue = $totalValue + $item->requisition
                                                * (float)($item->purchase_price ? $item->purchase_price : 0);
                            @endphp
                                <tr>
                                    <td>{{ $i }}</td>
                                    <td>{{ $item->product_id}}</td>
                                    <td>{{ $item->commercial_name}}</td>
                                    <td class="manufacturing_company">
                                        {{ $item->manufacturing_company }}
                                    </td>
                                    <td>{{ $item->order_stock }}</td>
                                    <td>{{ $item->preorder_quantity }}</td>
                                    <td>{{ $item->stock }}</td>
                                    <td>
                                        {{ $item->requisition }}
                                    </td>
                                    <td>{{ $item->purchase_price ? $item->purchase_price : 0 }}</td>
                                    <td>
                                        {{ 
                                            number_format
                                            (
                                                $item->requisition * ($item->purchase_price ? $item->purchase_price : 0)
                                            ,2
                                            )
                                        }}
                                    </td>
                                    <td>{{ $item->sale_price }}</td>
                                    <td></td>
                                </tr>
                                @php
                                    $i++;
                                @endphp
                        @endforeach
                    @endforeach
                        <tr>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td>
                               {{$quan}}
                            </td>
                            <td>
                               {{$price}}
                            </td>
                            <td>
                               {{$totalValue}}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>


@endsection
