@extends('layouts.admin')
@section('content')

<div class="card mb-2">
    <div class="card-header p-2">
        {{ trans('global.edit') }} {{ trans('cruds.purchase.title_singular') }}
    </div>

    <div class="card-body p-2">
        <form method="POST" action="{{ route("admin.purchase.update", [$purchase->id]) }}" enctype="multipart/form-data">
            @method('PUT')
            @csrf
            <div class="form-group">
                <label class="required" for="name">{{ trans('cruds.purchase.fields.name') }}</label>
                <input class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}" type="text" name="name" id="name" value="{{ old('name', $purchase->name) }}" required>
                @if($errors->has('name'))
                <span class="text-danger">{{ $errors->first('name') }}</span>
                @endif
                <span class="help-block">{{ trans('cruds.purchase.fields.name_helper') }}</span>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="dates">{{ trans('cruds.purchase.fields.dates') }}</label>
                        <input class="form-control {{ $errors->has('dates') ? 'is-invalid' : '' }}" type="date" name="dates" id="dates" value="{{ old('dates', $purchase->dates) }}">
                        @if($errors->has('dates'))
                        <span class="text-danger">{{ $errors->first('dates') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.dates_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="trx_id">{{ trans('cruds.purchase.fields.trx_id') }}</label>
                        <input class="form-control {{ $errors->has('trx_id') ? 'is-invalid' : '' }}" type="text" name="trx_id" id="trx_id" value="{{ old('trx_id', $purchase->trx_id) }}">
                        @if($errors->has('trx_id'))
                        <span class="text-danger">{{ $errors->first('trx_id') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.trx_id_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="voucher_no">{{ trans('cruds.purchase.fields.voucher_no') }}</label>
                        <input class="form-control {{ $errors->has('voucher_no') ? 'is-invalid' : '' }}" type="text" name="voucher_no" id="voucher_no" value="{{ old('voucher_no', $purchase->voucher_no) }}">
                        @if($errors->has('voucher_no'))
                        <span class="text-danger">{{ $errors->first('voucher_no') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.voucher_no_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="required" for="supplier_id">{{ trans('cruds.purchase.fields.supplier_id') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('supplier_id') ? 'is-invalid' : '' }}" name="supplier_id" id="supplier_id" required>
                                @foreach($suppliers as $id => $entry)
                                <option value="{{ $id }}" {{ (old('supplier_id') ? old('supplier_id') : $purchase->supplier->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($errors->has('supplier_id'))
                        <span class="text-danger">{{ $errors->first('supplier_id') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.supplier_id_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                <div class="form-group">
                        <label class="required" for="user_id">{{ trans('cruds.purchase.fields.user_id') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('user_id') ? 'is-invalid' : '' }}" name="user_id" id="user_id" required>
                                @foreach($users as $id => $entry)
                                <option value="{{ $id }}" {{ (old('user_id') ? old('user_id') : $purchase->user->id ?? '') == $id ? 'selected' : '' }}>{{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if($errors->has('user_id'))
                        <span class="text-danger">{{ $errors->first('user_id') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.user_id_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="purchase_executive">{{ trans('cruds.purchase.fields.purchase_executive') }}</label>
                        <input class="form-control {{ $errors->has('purchase_executive') ? 'is-invalid' : '' }}" type="text" name="purchase_executive" id="purchase_executive" value="{{ old('purchase_executive', $purchase->purchase_executive) }}">
                        @if($errors->has('purchase_executive'))
                        <span class="text-danger">{{ $errors->first('purchase_executive') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.purchase_executive_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">

                    <div class="form-group">
                        <label for="amount">{{ trans('cruds.purchase.fields.amount') }}</label>
                        <input class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}" type="text" name="amount" id="amount" value="{{ old('amount', $purchase->amount) }}" required>
                        @if($errors->has('amount'))
                        <span class="text-danger">{{ $errors->first('amount') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.amount_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="paid">{{ trans('cruds.purchase.fields.paid') }}</label>
                        <input class="form-control {{ $errors->has('paid') ? 'is-invalid' : '' }}" type="text" name="paid" id="paid" value="{{ old('paid', $purchase->paid) }}" required>
                        @if($errors->has('paid'))
                        <span class="text-danger">{{ $errors->first('paid') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.paid_helper') }}</span>
                    </div>
                </div>
            </div>

            <div class="form-group mb-0">
                <button class="btn btn-danger" type="submit">
                    {{ trans('global.save') }}
                </button>
            </div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-body p-2">
        @include('admin.purchase.partials.purchased_products_edit',['purchase'=>$purchase])
    </div>
</div>


@endsection

@section('scripts')

@endsection