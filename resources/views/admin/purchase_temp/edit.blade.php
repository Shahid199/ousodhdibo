@extends('layouts.admin')
@section('content')

<div class="card mb-2">
    <div class="card-header p-2">
        {{ trans('global.edit') }} {{ trans('cruds.purchase.title_singular') }}
    </div>

    <div class="card-body p-2">
        <form method="POST" action="{{ route("admin.purchase_temp.GetPurchaseTempProduct", [$purchase->id]) }}" enctype="multipart/form-data">
            @csrf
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
                        <label for="voucher_no">{{ trans('cruds.purchase.fields.voucher_no') }}</label>
                        <input class="form-control {{ $errors->has('voucher_no') ? 'is-invalid' : '' }}" type="text" name="voucher_no" id="voucher_no" value="{{ old('voucher_no', $purchase->voucher_no) }}">
                        @if($errors->has('voucher_no'))
                        <span class="text-danger">{{ $errors->first('voucher_no') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.voucher_no_helper') }}</span>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="reference">Reference</label>
                        <input class="form-control {{ $errors->has('reference') ? 'is-invalid' : '' }}" type="text" name="reference" id="reference" value="{{ old('reference', $purchase->reference ?: 'N/A') }}">
                        @if($errors->has('reference'))
                        <span class="text-danger">{{ $errors->first('reference') }}</span>
                        @endif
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
                        <label for="purchase_executive">{{ trans('cruds.purchase.fields.purchase_executive') }}</label>
                        <input class="form-control {{ $errors->has('executive_id') ? 'is-invalid' : '' }}" type="text" name=executive_id" id="purchase_executive" value="{{ old('executive_id', $purchase->executive->name) }}" disabled>
                        @if($errors->has('executive_id'))
                        <span class="text-danger">{{ $errors->first('executive_id') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.purchase_executive_helper') }}</span>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">

                    <div class="form-group">
                        <label for="amount">{{ trans('cruds.purchase.fields.amount') }}</label>
                        <input class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}" type="text" name="amount" id="amount" value="{{ old('amount', $purchase->amount) }}" disabled>
                        @if($errors->has('amount'))
                        <span class="text-danger">{{ $errors->first('amount') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.amount_helper') }}</span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label for="paid">Status</label>
                        @if($purchase->status == 1)
                        <input class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" type="text" name="status" id="status" value="Approved" required>
                        @else 
                        <input class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" type="text" name="status" id="status" value="Unapproved" required>
                        @endif
                    </div>
                </div>
            </div>

            <div class="form-group mb-0">
                <button class="btn btn-danger" id="save_btn" type="submit">
                    {{ trans('global.save') }}
                </button>
        </form>
        <br><br>
        <form method="POST" action="{{ route("admin.purchase_temp.approve", [$purchase->id]) }}" enctype="multipart/form-data">
             @csrf
            <button class="btn btn-success" id="status_change" type="submit">
                approved
            </button>
        </form>
            
    </div>
</div>
<div class="card">
    <div class="card-body p-2">
        @include('admin.purchase_temp.partials.purchased_products_edit',['purchase'=>$purchase])
    </div>
</div>


@endsection

@section('scripts')
@parent
<script src="{{asset('/js/app.js')}}"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script type="text/javascript" src="//cdn.jsdelivr.net/bootstrap.daterangepicker/2/daterangepicker.js"></script>
<script>
console.log(document.getElementById("status").value);
    if (document.getElementById("status").value === "Approved") {
      // Disable the button
      document.getElementById("status_change").disabled = true;
    }
    else 
    {
        document.getElementById("status_change").disabled = false;
        
    }
</script>
@endsection