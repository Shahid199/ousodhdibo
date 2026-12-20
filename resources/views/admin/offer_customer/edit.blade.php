@extends('layouts.admin')

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.select2-container--default .select2-selection--single {
    height: 42px;
    padding: 6px 12px;
    border-radius: 6px;
    border: 1px solid #ced4da;
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 28px;
}
.select2-container--default .select2-results__option {
    padding: 8px 12px;
}
.select2-container--default .select2-results__option--highlighted {
    background-color: #007bff;
    color: white;
}
</style>
@endsection

@section('content')

<div class="card">
    <div class="card-header">
        {{ trans('global.edit') }} {{ trans('cruds.offer_customer.title_singular') }}
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('admin.offer_customer.update', $offerCustomer->id) }}">
            @csrf
            @method('PUT')

            {{-- User Dropdown --}}
            <div class="form-group">
                <label class="required" for="user_id">
                    {{ trans('cruds.offer_customer.fields.user_info') }}
                </label>

                <select name="user_id" id="user_id" class="form-control select2" required>
                    <option value="">Please Select</option>
                    @foreach($customer as $id => $label)
                        <option value="{{ $id }}"
                            {{ old('user_id', $offerCustomer->user_id) == $id ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>

                @if($errors->has('user_id'))
                    <span class="text-danger">{{ $errors->first('user_id') }}</span>
                @endif
            </div>

            {{-- Offer Rate --}}
            <div class="form-group">
                <label class="required" for="offer_rate">
                    {{ trans('cruds.offer_customer.fields.offer_rate') }}
                </label>

                <input type="number"
                       step="0.01"
                       max="2.00"
                       name="offer_rate"
                       id="offer_rate"
                       class="form-control {{ $errors->has('offer_rate') ? 'is-invalid' : '' }}"
                       value="{{ old('offer_rate', $offerCustomer->offer_rate) }}"
                       required>

                @if($errors->has('offer_rate'))
                    <span class="text-danger">{{ $errors->first('offer_rate') }}</span>
                @endif
            </div>

            {{-- Start Date --}}
            <div class="form-group">
                <label class="required" for="start_date">
                    {{ trans('cruds.offer_customer.fields.start_date') }}
                </label>

                <input type="date"
                       name="start_date"
                       id="start_date"
                       class="form-control {{ $errors->has('start_date') ? 'is-invalid' : '' }}"
                       value="{{ old('start_date', $offerCustomer->start_date) }}"
                       required>

                @if($errors->has('start_date'))
                    <span class="text-danger">{{ $errors->first('start_date') }}</span>
                @endif
            </div>

            {{-- End Date --}}
            <div class="form-group">
                <label class="required" for="end_date">
                    {{ trans('cruds.offer_customer.fields.end_date') }}
                </label>

                <input type="date"
                       name="end_date"
                       id="end_date"
                       class="form-control {{ $errors->has('end_date') ? 'is-invalid' : '' }}"
                       value="{{ old('end_date', $offerCustomer->end_date) }}"
                       required>

                @if($errors->has('end_date'))
                    <span class="text-danger">{{ $errors->first('end_date') }}</span>
                @endif
            </div>

            {{-- Submit --}}
            <div class="form-group">
                <button class="btn btn-danger" type="submit">
                    {{ trans('global.update') }}
                </button>
            </div>

        </form>
    </div>
</div>

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('.select2').select2({
        width: '100%',
        placeholder: "Select Customer",
        allowClear: true
    });
});
</script>
@endsection