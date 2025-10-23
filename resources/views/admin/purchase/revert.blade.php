@extends('layouts.admin')
@section('content')
    <style>
        /* Chrome, Safari, Edge, Opera */
        input::-webkit-outer-spin-button,
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Firefox */
        input[type=number] {
            -moz-appearance: textfield;
        }
        #purchasedProductsList{
            max-height: 400px;
            overflow-y: auto;
            overscroll-behavior-y: auto;
        }
    </style>
    <div class="row">

        <div class="col-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="m-0">Purchase Info</h4>
                </div>

                <div class="card-body">

                    <div class="form-group">
                        <label for="trx_id">{{ trans('cruds.purchase.fields.dates') }}</label>
                        <input class="form-control date {{ $errors->has('dates') ? 'is-invalid' : '' }}" type="text"
                            name="text" id="dates" value="{{ old('dates', date('Y-m-d')) }}" required>
                        @if ($errors->has('dates'))
                            <span class="text-danger">{{ $errors->first('dates') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.dates_helper') }}</span>
                    </div>
                    <div class="form-group">
                        <label for="trx_id">Voucher No</label>
                        <input class="form-control {{ $errors->has('trx_id') ? 'is-invalid' : '' }}" type="text"
                            name="voucher_no" id="voucher_no" value="{{ old('voucher_no', '') }}" required>
                        @if ($errors->has('voucher_no'))
                            <span class="text-danger">{{ $errors->first('voucher_no') }}</span>
                        @endif
                        <span class="help-block">{{ trans('cruds.purchase.fields.trx_id_helper') }}</span>
                    </div>
                    <div class="form-group">
                        <label class="required" for="supplier_id">{{ trans('cruds.purchase.fields.supplier_id') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('supplier_id') ? 'is-invalid' : '' }}"
                                name="supplier_id" id="supplier_id" required>
                                @foreach ($suppliers as $id => $entry)
                                    <option value="{{ $id }}" {{ old('supplier_id') == $id ? 'selected' : '' }}>
                                        {{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if ($errors->has('supplier_id'))
                            <span class="text-danger">{{ $errors->first('supplier_id') }}</span>
                        @endif
                    </div>

                    <div class="form-group">
                        <label class="required" for="supplier_id">{{ trans('cruds.purchase.fields.user_id') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('receiver_id') ? 'is-invalid' : '' }}"
                                name="receiver_id" id="receiver_id" required>
                                @foreach ($users as $id => $entry)
                                    <option value="{{ $id }}" {{ 1 == $id ? 'selected' : '' }}>
                                        {{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="required"
                            for="supplier_id">{{ trans('cruds.purchase.fields.purchase_executive') }}</label>

                        <div class="input-group bootstrap-touchspin bootstrap-touchspin-injected flex-nowrap">
                            <select class="form-control select2 {{ $errors->has('user_id') ? 'is-invalid' : '' }}"
                                name="executive_id" id="executive_id" required>
                                @foreach ($users as $id => $entry)
                                    <option value="{{ $id }}" {{ 1 == $id ? 'selected' : '' }}>
                                        {{ $entry }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                </div>
            </div>
        </div>
        <div class="col-8">
            <div class="card">
                <div class="card-header d-flex flex-row">
                    <h4 class="flex-fill w-50 m-0">Find a Purchase</h4>
                    <div class="flex-fill input-group m-0">
                        <input type="text" name="purchase_id" id="purchase_id" class="form-control form-control-sm">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="find_purchase_btn" disabled><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <div class="col-12" id="purchasedProductsList">
                        
                    </div>
                </div>
                <div class="card-footer">
                    <div id="revertPurchaseForm"></div>
                </div>
            </div>
        </div>
    </div>
@endsection


@section('scripts')
    <script src="{{ asset('/js/app.js') }}"></script>
    <script type="text/javascript" src="{{ asset('/assets/js/jquery.blockUI.js') }}"></script>
    <script>
        $(function() {
            let purchaseId=undefined;
            $("#purchase_id").on('keyup',function(e){
                purchaseId = e.currentTarget.value;
                if(purchaseId.length > 2){
                    $("#find_purchase_btn").attr("disabled",false);
                }else{
                    $("#find_purchase_btn").attr("disabled","disabled");
                }
            });

            $("#find_purchase_btn").on("click",function(e){
                e.preventDefault();
                axios.post("{{route('admin.purchase.find')}}",{_token,purchaseId})
                .then(res =>{
                    $("#purchasedProductsList").html(res.data.purchase);
                    $("#revertPurchaseForm").html(res.data.form);
                }).catch(err=>{
                    window.alert(err?.response?.data || "Something went wrong");
                })
            });

        });
    </script>
@endsection
