@extends('layouts.admin')

@section('content')

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-3">

        <div>

            <h4>
                Edit Collection
            </h4>

            <small class="text-muted">
                Update entry and recalculate subsequent balances
            </small>

        </div>

        <a
            href="{{ route(
                'admin.delivery-man-collections.index',
                [
                    'delivery_man_id' =>
                        $collection->delivery_man_id
                ]
            ) }}"
            class="btn btn-secondary">

            Back

        </a>

    </div>


    @if($errors->any())

        <div class="alert alert-danger">

            <ul class="mb-0">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    <div class="card shadow-sm">

        <div class="card-header">

            @if($collection->entry_type === 'opening')

                <strong>
                    Edit Opening Balance
                </strong>

            @else

                <strong>
                    Edit Collection
                </strong>

            @endif

        </div>


        <div class="card-body">

            @if($collection->entry_type === 'opening')

                {{-- ================================================= --}}
                {{-- Opening Balance Edit --}}
                {{-- ================================================= --}}

                <form
                    method="POST"
                    action="{{ route(
                        'admin.delivery-man-collections.update',
                        $collection->id
                    ) }}">

                    @csrf
                    @method('PUT')


                    <div class="row g-3">

                        <div class="col-md-4">

                            <label class="form-label">
                                Delivery Man
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="{{ $collection->deliveryMan->name }}"
                                readonly>

                        </div>


                        <div class="col-md-4">

                            <label class="form-label">
                                Opening Due
                            </label>

                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="opening_due"
                                class="form-control"
                                value="{{ $collection->remaining_due }}"
                                required>

                        </div>


                        <div class="col-md-4">

                            <label class="form-label">
                                Date
                            </label>

                            <input
                                type="date"
                                name="collection_date"
                                class="form-control"
                                value="{{ $collection->collection_date->format('Y-m-d') }}"
                                required>

                        </div>


                        <div class="col-md-8">

                            <label class="form-label">
                                Note
                            </label>

                            <textarea
                                name="note"
                                class="form-control"
                                rows="3">{{ $collection->note }}</textarea>

                        </div>


                        <div class="col-md-4 d-flex align-items-end">

                            <button
                                type="submit"
                                class="btn btn-warning w-100">

                                Update Opening Balance

                            </button>

                        </div>

                    </div>

                </form>

            @else

                {{-- ================================================= --}}
                {{-- Normal Collection Edit --}}
                {{-- ================================================= --}}

                <form
                    method="POST"
                    action="{{ route(
                        'admin.delivery-man-collections.update',
                        $collection->id
                    ) }}"
                    id="editCollectionForm">

                    @csrf
                    @method('PUT')


                    <div class="row g-3">

                        {{-- Delivery Man --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Delivery Man
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="{{ $collection->deliveryMan->name }}"
                                readonly>

                        </div>


                        {{-- Previous Due --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Previous Due
                            </label>

                            <input
                                type="number"
                                id="previous_due"
                                class="form-control bg-light fw-bold"
                                value="{{ $collection->previous_due }}"
                                readonly>

                        </div>


                        {{-- Date --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Collection Date
                            </label>

                            <input
                                type="date"
                                name="collection_date"
                                class="form-control"
                                value="{{ $collection->collection_date->format('Y-m-d') }}"
                                required>

                        </div>

                    </div>


                    <hr>


                    <div class="row g-3">

                        {{-- Toplist --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Toplist ID
                            </label>

                            <input
                                type="text"
                                name="toplist_id"
                                id="toplist_id"
                                class="form-control"
                                value="{{ $collection->toplist_id }}"
                                required>

                            <small
                                id="toplist_message"
                                class="text-danger">
                            </small>

                        </div>


                        {{-- Toplist Amount --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Current Toplist Amount
                            </label>

                            <input
                                type="number"
                                id="toplist_amount"
                                class="form-control bg-light fw-bold"
                                value="{{ $collection->toplist_amount }}"
                                readonly>

                        </div>


                        {{-- Total Due --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Total Due
                            </label>

                            <input
                                type="number"
                                id="total_due"
                                class="form-control bg-warning-subtle fw-bold"
                                value="0.00"
                                readonly>

                        </div>

                    </div>


                    <div class="row g-3 mt-1">

                        {{-- Cash --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Cash Payment
                            </label>

                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="cash_amount"
                                id="cash_amount"
                                class="form-control"
                                value="{{ $collection->cash_amount }}">

                        </div>


                        {{-- Bank --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Bank Payment
                            </label>

                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                name="bank_amount"
                                id="bank_amount"
                                class="form-control"
                                value="{{ $collection->bank_amount }}">

                        </div>


                        {{-- Total Paid --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Total Paid
                            </label>

                            <input
                                type="number"
                                id="total_paid"
                                class="form-control bg-success-subtle fw-bold"
                                value="{{ $collection->total_paid }}"
                                readonly>

                        </div>

                    </div>


                    <div class="row g-3 mt-1">

                        {{-- Remaining --}}

                        <div class="col-md-4">

                            <label class="form-label">
                                Remaining Due
                            </label>

                            <input
                                type="number"
                                id="remaining_due"
                                class="form-control bg-danger-subtle fw-bold"
                                value="{{ $collection->remaining_due }}"
                                readonly>

                        </div>


                        {{-- Note --}}

                        <div class="col-md-5">

                            <label class="form-label">
                                Note
                            </label>

                            <input
                                type="text"
                                name="note"
                                class="form-control"
                                value="{{ $collection->note }}">

                        </div>


                        <div class="col-md-3 d-flex align-items-end">

                            <button
                                type="submit"
                                id="updateButton"
                                class="btn btn-primary w-100">

                                Update Collection

                            </button>

                        </div>

                    </div>

                </form>

            @endif

        </div>

    </div>

</div>

@endsection


@if($collection->entry_type === 'collection')

@section('scripts')
    @parent

<script>

$(document).ready(function () {

    function calculate()
    {
        let previousDue =
            parseFloat(
                $('#previous_due').val()
            ) || 0;

        let amount =
            parseFloat(
                $('#toplist_amount').val()
            ) || 0;

        let cash =
            parseFloat(
                $('#cash_amount').val()
            ) || 0;

        let bank =
            parseFloat(
                $('#bank_amount').val()
            ) || 0;

        let totalDue =
            previousDue + amount;

        let totalPaid =
            cash + bank;

        let remaining =
            totalDue - totalPaid;


        $('#total_due')
            .val(totalDue.toFixed(2));

        $('#total_paid')
            .val(totalPaid.toFixed(2));

        $('#remaining_due')
            .val(remaining.toFixed(2));


        $('#updateButton')
            .prop(
                'disabled',
                remaining < 0
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Toplist change
    |--------------------------------------------------------------------------
    */

    $('#toplist_id').on(
        'change',
        function ()
        {

            let toplistId =
                $(this).val();


            $.ajax({

                url:
                    "{{ route(
                        'admin.delivery-man-collections.toplist'
                    ) }}",

                type: 'GET',

                data: {

                    toplist_id:
                        toplistId,

                    delivery_man_id:
                        "{{ $collection->delivery_man_id }}"

                },

                success: function (response)
                {

                    $('#toplist_message')
                        .text('');

                    $('#toplist_amount')
                        .val(
                            parseFloat(
                                response.amount
                            ).toFixed(2)
                        );

                    calculate();
                },

                error: function (xhr)
                {

                    let message =
                        'Toplist not found.';

                    if (
                        xhr.responseJSON &&
                        xhr.responseJSON.message
                    ) {

                        message =
                            xhr.responseJSON.message;
                    }

                    $('#toplist_message')
                        .text(message);

                    $('#toplist_amount')
                        .val('0.00');

                    calculate();
                }

            });

        }
    );


    $('#cash_amount, #bank_amount')
        .on(
            'input',
            calculate
        );


    calculate();

});

</script>

@endsection

@endif