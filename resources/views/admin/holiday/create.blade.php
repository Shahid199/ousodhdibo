@extends('layouts.admin')
@section('content')
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-6">
                    <h4 class="m-0">Add Holiday</h4>
                </div>
                <div class="col-6">
                    <a class="btn btn-success btn-sm float-right" href="{{ route('admin.holiday.index') }}">
                        <i class="fa fa-plus"></i> Holiday
                    </a>
                </div>
            </div>
        </div>
        <form action="{{ route('admin.holiday.store') }}" method="POST">
            @csrf
    
            <div class="mb-3">
                <label>Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
    
            <div class="mb-3">
                <label>Date</label>
                <input type="date" name="date" class="form-control" required>
            </div>
    
            <button class="btn btn-success">Save</button>
            <a href="{{ route('admin.holiday.index') }}" class="btn btn-secondary">Back</a>
        </form>
    </div>
@endsection