@extends('layouts.app')

@section('content')
<div class="container">

    <h3>Edit Holiday</h3>

    <form action="{{ route('admin.holiday.update', $holiday->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-3">
            <label>Name</label>
            <input type="text" name="name" value="{{ $holiday->name }}" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>Date</label>
            <input type="date" name="date" value="{{ $holiday->date }}" class="form-control" required>
        </div>

        <button class="btn btn-primary">Update</button>
        <a href="{{ route('admin.holiday.index') }}" class="btn btn-secondary">Back</a>
    </form>

</div>
@endsection