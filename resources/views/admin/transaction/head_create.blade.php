@extends('layouts.admin')

@section('content')
    <div class="card">
        <div class="card-header">
            <div class="row">

                <a href="{{ route('admin.transaction.head.show') }}" class="btn btn-link  morphicbutton">
                    <i class="fas fa-arrow-circle-left"></i> Back to {{ trans('cruds.transactions.trxhead') }}
                </a>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.transaction.head.store') }}" method="POST">
                @csrf
                <div class="container">
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="name">Name</label>
                                <input type="text" class="form-control" id="name" name="name"
                                    placeholder="Enter name" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-sm-12">
                            <div class="form-group">
                                <label for="short_description">Short description</label>
                                <textarea class="form-control" id="short_description" name="short_description" rows="3"
                                    placeholder="Enter short description"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="is_active">Is active</label>
                                <select class="form-control" id="is_active" name="is_active">
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-group">
                                <label for="transaction_type">Transaction type</label>
                                <select class="custom-select" id="transaction_type" name="transaction_type">
                                    <option value="1">{{__('cruds.transactions.1')}}</option>
                                    <option value="2">{{__('cruds.transactions.2')}}</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
            </form>
        </div>
    </div>
@endsection
