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

    <h2 class="text-center">TopList</h2>
    <address class="text-center">
        <strong style="font-size: 20px">SAS Health Solutions</strong> <br>
    </address>
    @include('admin.toplist.partials.dm_details',['toplist' => $toplist])
    <div>

{{--           <b>Invoice ID : {{ $id }}</b> <br>--}}
        <strong>
{{--           {{ $invocie->customer->customer->shop_name }}<br>--}}
{{--           {{ $invocie->customer->customer->shop_address }}<br>--}}
{{--           {{ $invocie->customer->phone }}<br>--}}
{{--            Total Order : {{ count($orders) }}--}}
       </strong>
    </div>
    <br>
    @include('admin.toplist.partials.details',['toplistinvoice' => $toplistinvoice])
@endsection
