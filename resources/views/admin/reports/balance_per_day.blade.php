@extends('layouts.admin')
@section('styles')
    <style>

    </style>
@endsection
@section('content')
    <div class="card">
        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky">
                <thead class="text-capitalize">
                    <th>Date</th>
                    <th>Opening balance</th>
                    <th>Closing balance</th>
                </thead>
                <tbody>
                    
                        <tr>
                            @if($data->count() > 0)
                                <td>{{$data[0]->opening_date}}</td>
                                <td>{{$data[0]->opening_balance}}</td>
                                <td>{{$data[0]->closing_balance}}</td>
                            @else <td colspan="4">No Data Found</td>
                            @endif
                        </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection

@section('scripts')
@endsection
