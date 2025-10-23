@extends('layouts.admin')
<style>


.select2-results__option {
    font-size: 18px; /* Increase text size */
    padding: 10px; /* Add spacing for better readability */
}

/* Style for the selected value */
.select2-selection__rendered {
    font-size: 20px; /* Increase text size of selected value */
    font-weight: bold; /* Make it bold */
    padding-top: 5px; /* Align text to the top */
}

/* Adjust height of the select box */
.select2-selection--single {
    height: 50px; /* Increase height */
    display: flex;
    align-items: flex-start; /* Align text to the top */
}
</style>
@section('content')

<div class="card">
    <div class="card-header">
        
    </div>

    <div class="card-body">
        <div class="d-flex justify-content-center align-items-center" style="height: 50vh;">
        <form class="border border-primary rounded p-4 shadow-lg" method="POST" action="{{ route('admin.customers.product_show_save') }}" enctype="multipart/form-data">
            @csrf
        
            <div class="card shadow-sm">
                <div class="card-header bg-white text-white">
                    <h3 class="mb-0">Product Visibility to Customer</h3>
                </div>
        
                <div class="card-body">
                    <div class="form-group">
                        <select class="form-control select2 w-50 mx-auto fs-10 p-10" name="status" id="status">
                            <option value="0" {{ old('status', $status) == 0 ? 'selected' : '' }}>❌ Do Not Show Product To Customer<option>
                            <option value="1" {{ old('status', $status) == 1 ? 'selected' : '' }}>✅ Product Show To Customer</option>
                        </select>
                    </div>
        
                    <div class="form-group mt-4">
                        <button class="btn btn-success btn-lg mt-3 fs-5 px-4 py-2" type="submit">
                            Save Changes
                        </button>
                    </div>
                </div>
            </div>
        </form>
        </div>
    </div>
</div>



@endsection

