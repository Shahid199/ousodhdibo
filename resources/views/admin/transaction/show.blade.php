@extends('layouts.admin')

@section('content')
    <div class="card">
        <div class="card-body">
            <h5>Created By:</h5>
            @include('admin.users.partials.details', ['user' => $transaction->creator])
            <h5>Data:</h5>
            <table class="table table-sm table-bordered table-responsive-sm">
                <thead>
                    <tr>
                        <th>Trx of</th>
                        <th>Reference</th>
                        <th>Trx type</th>
                        <th>Total</th>
                        <th>Received</th>
                        <th>Due</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>{{ $transaction->reference_of }}</td>
                        @if ($transaction->transaction_head == 1 || $transaction->transaction_head == 5 || $transaction->transaction_head == 2)
                            <td><a target="_blank" href="{{ $transaction->ref_link }}">{{ $transaction->referenced_to }}</a>
                            </td>
                        @elseif($transaction->transaction_head == 4 || $transaction->transaction_head == 3 || $transaction->transaction_head == 7|| $transaction->transaction_head == 6)
                            @if($transaction->user_type == 2)
                                <td><a href="{{ $transaction->ref_link }}">{{ $transaction->data->id }}<br>{{ $transaction->data->name }}<br>{{ $transaction->data->code }}<br>{{ $transaction->data->phone }}</a></td>
                            @else
                                <td><a href="{{ $transaction->ref_link }}">{{ $transaction->users[0]->id }}<br>{{ $transaction->data->name }}<br>{{ $transaction->users[0]->phone }}</a></td>
                            @endif
                         @else 
                            <td>{{ $transaction->reference_of }}</td>
                        @endif
                        <td>{{ __('cruds.transactions.' . $transaction->transaction_type) }}</td>
                        <td>{{ $transaction->payable_amount }}</td>
                        <td>{{ $transaction->received_amount }}</td>
                        <td>{{ $transaction->due_amount }}</td>
                        <td>{{ $transaction->is_complete == 1 ? 'complete' : 'open' }}</td>
                        <td>{{ $transaction->created_at }}</td>
                        @if($transaction->transaction_note == null)
                            <td>N/A</td>
                        @else
                        <td>{{$transaction->transaction_note}}</td>
                        @endif
                    </tr>
                </tbody>
            </table>
            @if ($transaction->transaction_head == 1 || $transaction->transaction_head == 5)
                <h5>Items:</h5>
                @include('admin.purchase.partials.purchased_products', [
                    'purchase' => $transaction->data,
                    'tblClass' => 'table-sm table-red',
                ])
            @elseif($transaction->transaction_head == 2)
                <h5>Details:</h5>
                @include('admin.toplist.partials.dm_details', ['toplist' => $transaction->data])
                @include('admin.toplist.partials.details', [
                    'toplistinvoice' => $transaction->toplistinvoice,
                ])
            @endif
        </div>
    </div>
@endsection
