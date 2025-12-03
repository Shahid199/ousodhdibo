@extends('layouts.print')

@section('content')
    <style>
        body {
            font-weight: bold;
        }
        table, th, td {
            border: 2px solid black !important;
        }
        .table td, .table th {
            padding: 2px;
        }
        .table thead th {
            vertical-align: middle;
            text-align: center;
            background: #80808052 !important;
        }
        .executive_info {
            font-size: 14px;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        @media print {
            body {
                font-weight: bold !important;
            }
            table, th, td {
                border: 2px solid black !important;
            }
            .table td, .table th {
                padding: 2px !important;
            }
        }
    </style>

    <h2 class="text-center">{{ $name }}&nbsp;{{ $date }}</h2>

    <div class="card">
        <div class="card-body">
            <div class="col-12">
                <table class="table">
                    <tr>
                        <th>SL</th>
                        <th>Product Id</th>
                        <th>Product Name</th>
                        <th class="manufacturing_company_th">Company Name</th>
                        <th>Ordered Quantity</th>
                        <th>Preordered Quantity</th>
                        <th>Stock Quantity</th>
                        <th>Requisition</th>
                        <th>Previous Purchase Price </th>
                        <th>Total Amount</th>
                        <th>Sale Price </th>
                        <th>New Purchase Price </th>
                    </tr>
                    <tbody>
                        @php $i = 1; @endphp
                        @foreach ($data as $item)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>{{ $item->product_id }}</td>
                                <td>{{ $item->product_forms }}&nbsp;{{ $item->product_name }}</td>
                                <td>{{ $item->company_name }}</td>
                                <td>{{ $item->order_stock }}</td>
                                <td>{{ $item->preorder_quantity }}</td>
                                <td>{{ $item->stock_quantity }}</td>
                                <td>{{ $item->requisition }}</td>
                                <td>{{ $item->purchase_price }}</td>
                                <td>{{ $item->requisition * $item->purchase_price }}</td>
                                <td>{{ $item->sale_price }}</td>
                                <td>{{ $item->new_purchase_price }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td>{{ $oq }}</td>
                            <td></td>
                            <td>{{ $totalRequisition }}</td>
                            <td></td>
                            <td>{{ $totalAmount  }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
