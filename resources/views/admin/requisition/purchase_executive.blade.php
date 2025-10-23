@extends('layouts.admin')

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

    <h2 class="text-center">Requisition Purchase Executive</h2>

    <div class="card">
        <div class="card-body">
            <div class="col-12">
                <table class="table">
                    <thead>
                        <tr>
                            <th>SL</th>
                            <th>Purchase Executive Info</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $i = 1; @endphp
                        @foreach ($data as $item)
                            <tr>
                                <td>{{ $i++ }}</td>
                                <td>{{ $item->user_id }}<br>{{ $item->executive_name }}</td>
                                <td>
                                    <a href="{{ route('admin.rquisition.printexe', ['user_id' => $item->user_id, 'requisition_id' => $id]) }}" class="btn btn-primary btn-sm">Print</a>
                                    <a href="{{ route('admin.rquisition.print0exe', ['user_id' => $item->user_id, 'requisition_id' => $id]) }}" class="btn btn-secondary btn-sm">Print0</a>
                                    <a href="{{ route('admin.rquisition.printdown', ['user_id' => $item->user_id, 'requisition_id' => $id]) }}" class="btn btn-primary btn-sm">Excel Print</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
