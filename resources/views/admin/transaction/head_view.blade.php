@extends('layouts.admin')

@section('content')
    <div class="card">
        <div class="card-header">
            <div class="row">
                <a href="{{ route('admin.transaction.head.create') }}" rel="noopener noreferrer" class="btn btn-info"
                    role="button">
                    {{ trans('cruds.create') . ' ' . trans('cruds.transactions.trxhead') }}
                </a>
            </div>
        </div>
        <div class="card-body">
            <table class="table table-hover table-striped">
                <thead>
                    <tr class="text-capitalize">
                        <th>#</th>
                        <th>title</th>
                        <th>short description</th>
                        <th>transaction type</th>
                        <th>Active</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($data as $item)
                        <tr>
                            <td>{{ $item->id }}</td>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->short_description }}</td>
                            <td>{{ $item->transaction_type }}</td>
                            <td>
                                <form action="{{ route('admin.transaction.toggle_head_status.post', $item->id) }}"
                                    method="post">
                                    @csrf
                                    <label class="label">
                                        <div class="toggle">
                                            <input type="hidden" name="check" value="0">
                                            <input class="toggle-state" {{ $item->is_active == 1 ? 'checked' : '' }}
                                                type="checkbox" name="check" value="1"
                                                onChange="this.form.submit()" />
                                            <div class="indicator"></div>
                                        </div>
                                        <div class="label-text">{{ $item->is_active == 1 ? 'Yes' : 'No' }}</div>
                                    </label>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
