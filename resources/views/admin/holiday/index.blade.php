@extends('layouts.admin')
@section('content')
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
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable">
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