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
        Offer Edit
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('admin.offer.update', $offer->id) }}">
            @csrf
            @method('PUT')

            {{-- User Dropdown --}}
            <div class="form-group">
                <label class="required" for="name">
                    name
                </label>

                <input 
                    name="name" 
                    id="name" 
                    class="form-control {{ $errors->has('name') ? 'is-invalid' : '' }}"
                    value="{{ old('offer_rate', $offer->name) }}"
                    required>
                @if($errors->has('name'))
                    <span class="text-danger">{{ $errors->first('name') }}</span>
                @endif
            </div>

            {{-- Offer Rate --}}
            <div class="form-group">
                <label class="required" for="amount">
                    Amount
                </label>

                <input type="number"
                       step="0.01"
                       name="amount"
                       id="amount"
                       class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}"
                       value="{{ old('offer_rate', $offer->amount) }}"
                       required>

                @if($errors->has('amount'))
                    <span class="text-danger">{{ $errors->first('amount') }}</span>
                @endif
            </div>
            <div class="form-group">
                <label class="required" for="discount">
                    Discount
                </label>

                <input type="number"
                       step="0.01"
                       max="2.00"
                       name="discount"
                       id="discount"
                       class="form-control {{ $errors->has('discount') ? 'is-invalid' : '' }}"
                       value="{{ old('offer_rate', $offer->discount) }}"
                       required>

                @if($errors->has('discount'))
                    <span class="text-danger">{{ $errors->first('discount') }}</span>
                @endif
            </div>

            <div class="form-group">
                <label class="required" for="status">
                    Status
                </label>
            
                <select name="status" id="status" class="form-control {{ $errors->has('status') ? 'is-invalid' : '' }}" required>
                    <option value="0" {{ old('status', $offer->status) == 0 ? 'selected' : '' }}>Inactive</option>
                    <option value="1" {{ old('status', $offer->status) == 1 ? 'selected' : '' }}>Active</option>
                </select>
            
                @if($errors->has('status'))
                    <span class="text-danger">{{ $errors->first('status') }}</span>
                @endif
            </div>
            
            <div class="form-group">
                <label class="required" for="starting_month">
                    Starting Month
                </label>
            
                <select name="starting_month" id="starting_month" class="form-control {{ $errors->has('starting_month') ? 'is-invalid' : '' }}" required>
                    <option value="0" {{ old('starting_month', $offer->starting_month) == 0 ? 'selected' : '' }}>N/A</option>
                    <option value="1" {{ old('starting_month', $offer->starting_month) == 1 ? 'selected' : '' }}>January</option>
                    <option value="2" {{ old('starting_month', $offer->starting_month) == 2 ? 'selected' : '' }}>February</option>
                    <option value="3" {{ old('starting_month', $offer->starting_month) == 3 ? 'selected' : '' }}>March</option>
                    <option value="4" {{ old('starting_month', $offer->starting_month) == 4 ? 'selected' : '' }}>April</option>
                    <option value="5" {{ old('starting_month', $offer->starting_month) == 5 ? 'selected' : '' }}>May</option>
                    <option value="6" {{ old('starting_month', $offer->starting_month) == 6 ? 'selected' : '' }}>June</option>
                    <option value="7" {{ old('starting_month', $offer->starting_month) == 7 ? 'selected' : '' }}>July</option>
                    <option value="8" {{ old('starting_month', $offer->starting_month) == 8 ? 'selected' : '' }}>August</option>
                    <option value="9" {{ old('starting_month', $offer->starting_month) == 9 ? 'selected' : '' }}>September</option>
                    <option value="10" {{ old('starting_month', $offer->starting_month) == 10 ? 'selected' : '' }}>October</option>
                    <option value="11" {{ old('starting_month', $offer->starting_month) == 11 ? 'selected' : '' }}>November</option>
                    <option value="12" {{ old('starting_month', $offer->starting_month) == 12 ? 'selected' : '' }}>December</option>
                </select>
            
                @if($errors->has('starting_month'))
                    <span class="text-danger">{{ $errors->first('starting_month') }}</span>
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