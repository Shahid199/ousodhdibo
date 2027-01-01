@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="holiday-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="holiday-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="holiday-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="holiday-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-6">
                    <h4 class="m-0">Holiday</h4>
                </div>
                <div class="col-6">
                    <a class="btn btn-success btn-sm float-right" href="{{ route('admin.holiday.create') }}">
                        <i class="fa fa-plus"></i> Create Holiday
                    </a>
                </div>
            </div>
        </div>
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
    
        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable" data-ui-grid="holiday-index">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Date</th>
                    <th width="200">Action</th>
                </tr>
            </thead>
    
            <tbody>
                @foreach($holidays as $holiday)
                    <tr>
                        <td>{{ $holiday->id }}</td>
                        <td>{{ $holiday->name }}</td>
                        <td>{{ $holiday->date->format('Y-m-d') }}</td>
                        <td>
                            <!--<a href="{{ route('admin.holiday.edit', $holiday->id) }}" class="btn btn-sm btn-warning">Edit</a>-->
    
                            <form action="{{ route('admin.holiday.destroy', $holiday->id) }}" method="POST" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger"
                                    onclick="return confirm('Delete this holiday?')">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </div>
@endsection