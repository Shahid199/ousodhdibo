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
                        <th>Product Name</th>
                        <th class="manufacturing_company_th">Company Name</th>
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
                    $i = 1;
                    @endphp
                    @foreach($test as $key=>$items)
                        @foreach ($items as $item)
                            @if($item->stock->quantity > $item->quantity || ($item->quantity - $item->stock->quantity) == 0 )
                                <tr>
                                    <td>{{ $i }}</td>
                                    <td>
                                        {{$item->product->product_forms->name.' '.$item->product->commercial_name.' ('.$item->product->box_size.' '.$item->product->unit_type.')'}}
                                     </td>
                                    <td class="manufacturing_company">
                                        {{ $item->product->manufacturing_company->name }}
                                    </td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ $item->stock->quantity }}</td>
                                    <td>{{ $item->stock->quantity > $item->quantity ? 0 : $item->quantity - $item->stock->quantity }}</td>
                                    <td>{{ $item->stock->last_purchase_price ? $item->stock->last_purchase_price->purchase_price : '0' }}</td>
                                    <td>{{ $item->product->sale_price }}</td>
                                    <td></td>
                                </tr>
                                @php
                                    $i++;
                                @endphp
                            @endif
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>


@endsection
