@extends('layouts.admin')
@section('content')

<div class="container-fluid">

    {{-- ========================================================= --}}
    {{-- Header --}}
    {{-- ========================================================= --}}

    <div class="d-flex justify-content-between align-items-center mb-3">

        <div>
            <h4 class="mb-1">
                Delivery Man Collection
            </h4>

            <small class="text-muted">
                Delivery Man Cash & Bank Settlement
            </small>
        </div>

        <button
            type="button"
            class="btn btn-warning"
            data-toggle="modal"
            data-target="#openingBalanceModal">

            <i class="fa fa-wallet"></i>
            Opening Due

        </button>

    </div>


    {{-- ========================================================= --}}
    {{-- Success --}}
    {{-- ========================================================= --}}

    @if(session('success'))

        <div class="alert alert-success">
            {{ session('success') }}
        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- Error --}}
    {{-- ========================================================= --}}

    @if($errors->any())

        <div class="alert alert-danger">

            <ul class="mb-0">

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- Collection Form --}}
    {{-- ========================================================= --}}

    <div class="card shadow-sm mb-4">

        <div class="card-header">

            <strong>
                New Collection
            </strong>

        </div>

        <div class="card-body">

            <form
                method="POST"
                action="{{ route('admin.delivery-man-collections.store') }}"
                id="collectionForm">

                @csrf

                <div class="row g-3">

                    {{-- Delivery Man --}}

                    <div class="col-md-3">

                        <label class="form-label">
                            Delivery Man
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            name="delivery_man_id"
                            id="delivery_man_id"
                            class="form-select"
                            required>

                            <option value="">
                                Select Delivery Man
                            </option>

                            @foreach($deliveryMen as $deliveryMan)

                                <option
                                    value="{{ $deliveryMan->id }}">

                                    {{ $deliveryMan->name }}

                                </option>

                            @endforeach

                        </select>

                    </div>


                    {{-- Previous Due --}}

                    <div class="col-md-2">

                        <label class="form-label">
                            Previous Due
                        </label>

                        <input
                            type="text"
                            id="previous_due"
                            class="form-control bg-light fw-bold"
                            value="0.00"
                            readonly>

                    </div>


                    {{-- Toplist ID --}}

                    <div class="col-md-2">

                        <label class="form-label">
                            Toplist ID
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="toplist_id"
                            id="toplist_id"
                            class="form-control"
                            placeholder="Toplist ID"
                            required>

                        <small
                            id="toplist_message"
                            class="text-danger">
                        </small>

                    </div>


                    {{-- Toplist Amount --}}

                    <div class="col-md-2">

                        <label class="form-label">
                            Toplist Amount
                        </label>

                        <input
                            type="number"
                            id="toplist_amount"
                            class="form-control bg-light fw-bold"
                            value="0.00"
                            readonly>

                    </div>


                    {{-- Collection Date --}}

                    <div class="col-md-3">

                        <label class="form-label">
                            Collection Date
                        </label>

                        <input
                            type="date"
                            name="collection_date"
                            class="form-control"
                            value="{{ date('Y-m-d') }}"
                            required>

                    </div>

                </div>


                <hr>


                <div class="row g-3">

                    {{-- Total Due --}}

                    <div class="col-md-3">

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


                    {{-- Cash --}}

                    <div class="col-md-3">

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
                            value="0">

                    </div>


                    {{-- Bank --}}

                    <div class="col-md-3">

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
                            value="0">

                    </div>


                    {{-- Total Paid --}}

                    <div class="col-md-3">

                        <label class="form-label">
                            Total Paid
                        </label>

                        <input
                            type="number"
                            id="total_paid"
                            class="form-control bg-success-subtle fw-bold"
                            value="0.00"
                            readonly>

                    </div>

                </div>


                <div class="row g-3 mt-1">

                    {{-- Remaining --}}

                    <div class="col-md-3">

                        <label class="form-label">
                            Remaining Due
                        </label>

                        <input
                            type="number"
                            id="remaining_due"
                            class="form-control bg-danger-subtle fw-bold"
                            value="0.00"
                            readonly>

                    </div>


                    {{-- Note --}}

                    <div class="col-md-6">

                        <label class="form-label">
                            Note
                        </label>

                        <input
                            type="text"
                            name="note"
                            class="form-control"
                            placeholder="Optional note">

                    </div>


                    <div class="col-md-3 d-flex align-items-end">

                        <button
                            type="submit"
                            id="saveButton"
                            class="btn btn-primary w-100">

                            <i class="fa fa-save"></i>
                            Save Collection

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- Filter --}}
    {{-- ========================================================= --}}

    <div class="card shadow-sm mb-3">

        <div class="card-body">

            <form
                method="GET"
                action="{{ route('admin.delivery-man-collections.index') }}">

                <div class="row g-3">

                    <div class="col-md-3">

                        <label class="form-label">
                            Delivery Man
                        </label>

                        <select
                            name="delivery_man_id"
                            id="delivery_man_id1"
                            class="form-select"
                            required>

                            <option value="">
                                Select Delivery Man
                            </option>

                            @foreach($deliveryMen as $deliveryMan)

                                <option
                                    value="{{ $deliveryMan->id }}">

                                    {{ $deliveryMan->name }}

                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            From Date
                        </label>

                        <input
                            type="date"
                            name="from_date"
                            class="form-control"
                            value="{{ request('from_date') }}">

                    </div>


                    <div class="col-md-3">

                        <label class="form-label">
                            To Date
                        </label>

                        <input
                            type="date"
                            name="to_date"
                            class="form-control"
                            value="{{ request('to_date') }}">

                    </div>


                    <div class="col-md-3 d-flex align-items-end">

                        <button
                            type="submit"
                            class="btn btn-dark me-2">

                            Search

                        </button>

                        <a
                            href="{{ route('admin.delivery-man-collections.index') }}"
                            class="btn btn-secondary">

                            Reset

                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>


    {{-- ========================================================= --}}
    {{-- Current Due --}}
    {{-- ========================================================= --}}

    @if($selectedDeliveryMan)

        <div class="alert alert-info">

            <strong>
                {{ $selectedDeliveryMan->name }}
            </strong>

            <span class="ms-3">
                Current Due:
                <strong>
                    ৳ {{ number_format($currentDue, 2) }}
                </strong>
            </span>

        </div>

    @endif


    {{-- ========================================================= --}}
    {{-- History --}}
    {{-- ========================================================= --}}

    <div class="card shadow-sm">

        <div class="card-header">

            <strong>
                Collection History
            </strong>

        </div>

        <div class="card-body p-0">

            <div class="table-responsive">

                <table class="table table-bordered table-hover mb-0">

                    <thead class="table-light">

                        <tr>

                            <th>#</th>

                            <th>Date</th>

                            <th>Delivery Man</th>

                            <th>Type</th>

                            <th>Toplist</th>

                            <th class="text-end">
                                Previous Due
                            </th>

                            <th class="text-end">
                                Toplist Amount
                            </th>

                            <th class="text-end">
                                Cash
                            </th>

                            <th class="text-end">
                                Bank
                            </th>

                            <th class="text-end">
                                Paid
                            </th>

                            <th class="text-end">
                                Remaining
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse($collections as $collection)

                            <tr>

                                <td>
                                    {{ $collections->firstItem() + $loop->index }}
                                </td>

                                <td>
                                    {{ $collection->collection_date->format('d M Y') }}
                                </td>

                                <td>
                                    {{ $collection->deliveryMan->name ?? '-' }}
                                </td>

                                <td>

                                   @if($collection->entry_type === 'opening')

                                    <span class="badge bg-warning text-dark fw-bold px-3 py-2 border border-warning">
                                        <i class="fas fa-door-open me-1"></i>
                                        OPENING
                                    </span>
                                
                                @elseif($collection->entry_type === 'collection')
                                
                                    <span class="badge bg-success fw-bold px-3 py-2 border border-success">
                                        <i class="fas fa-money-bill-wave me-1"></i>
                                        COLLECTION
                                    </span>
                                
                                @else
                                
                                    <span class="badge bg-secondary fw-bold px-3 py-2 border border-secondary">
                                        <i class="fas fa-sliders-h me-1"></i>
                                        ADJUSTMENT
                                    </span>
                                
                                @endif

                                </td>

                                <td>
                                    {{ $collection->toplist_id ?? '-' }}
                                </td>

                                <td class="text-end">

                                    {{ number_format(
                                        $collection->previous_due,
                                        2
                                    ) }}

                                </td>

                                <td class="text-end">

                                    {{ number_format(
                                        $collection->toplist_amount,
                                        2
                                    ) }}

                                </td>

                                <td class="text-end">

                                    {{ number_format(
                                        $collection->cash_amount,
                                        2
                                    ) }}

                                </td>

                                <td class="text-end">

                                    {{ number_format(
                                        $collection->bank_amount,
                                        2
                                    ) }}

                                </td>

                                <td class="text-end fw-bold">

                                    {{ number_format(
                                        $collection->total_paid,
                                        2
                                    ) }}

                                </td>

                                <td class="text-end fw-bold">

                                    {{ number_format(
                                        $collection->remaining_due,
                                        2
                                    ) }}

                                </td>

                                <td>

                                    <div class="d-flex gap-1">

                                        <a
                                            href="{{ route(
                                                'admin.delivery-man-collections.edit',
                                                $collection->id
                                            ) }}"
                                            class="btn btn-sm btn-outline-primary">

                                            Edit

                                        </a>
                                        
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger download-collection-pdf"
                                        
                                            data-id="{{ $collection->id }}"
                                            data-delivery-man="{{ $collection->deliveryMan->name }}"
                                            data-date="{{ $collection->collection_date->format('d-m-Y') }}"
                                            data-toplist="{{ $collection->toplist_id ?? '-' }}"
                                            data-previous-due="{{ number_format($collection->previous_due, 2, '.', '') }}"
                                            data-toplist-amount="{{ number_format($collection->toplist_amount, 2, '.', '') }}"
                                            data-total-paid="{{ number_format($collection->total_paid, 2, '.', '') }}"
                                            data-cash="{{ number_format($collection->cash_amount, 2, '.', '') }}"
                                            data-bank="{{ number_format($collection->bank_amount, 2, '.', '') }}"
                                            data-remaining="{{ number_format($collection->remaining_due, 2, '.', '') }}"
                                            data-note="{{ $collection->note ?? '' }}">
                                        
                                            <i class="fas fa-file-pdf"></i>
                                            PDF
                                        
                                    </button>


                                        <form
                                            method="POST"
                                            action="{{ route(
                                                'admin.delivery-man-collections.destroy',
                                                $collection->id
                                            ) }}"
                                            onsubmit="return confirm(
                                                'Are you sure you want to delete this entry? All following due balances will be recalculated.'
                                            )">

                                            @csrf
                                            @method('DELETE')

                                            <button
                                                class="btn btn-sm btn-outline-danger">

                                                Delete

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="12"
                                    class="text-center py-4">

                                    No collection records found.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>


        @if($collections->hasPages())

            <div class="card-footer">

                {{ $collections->links() }}

            </div>

        @endif

    </div>

</div>


{{-- ============================================================= --}}
{{-- Opening Balance Modal --}}
{{-- ============================================================= --}}

<div
    class="modal fade"
    id="openingBalanceModal"
    tabindex="-1">

    <div class="modal-dialog">

        <form
            method="POST"
            action="{{ route(
                'admin.delivery-man-collections.opening'
            ) }}">

            @csrf

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Opening Due
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal">
                    </button>

                </div>


                <div class="modal-body">

                    <div class="mb-3">

                        <label class="form-label">
                            Delivery Man
                        </label>

                        <select
                            name="delivery_man_id"
                            class="form-select"
                            required>

                            <option value="">
                                Select Delivery Man
                            </option>

                            @foreach($deliveryMen as $deliveryMan)

                                <option
                                    value="{{ $deliveryMan->id }}">

                                    {{ $deliveryMan->name }}

                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Current Due
                        </label>

                        <input
                            type="number"
                            step="0.01"
                            min="0"
                            name="opening_due"
                            class="form-control"
                            required>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Date
                        </label>

                        <input
                            type="date"
                            name="collection_date"
                            class="form-control"
                            value="{{ date('Y-m-d') }}"
                            required>

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Note
                        </label>

                        <textarea
                            name="note"
                            class="form-control"
                            rows="3">Opening balance before collection system</textarea>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">

                        Close

                    </button>

                    <button
                        type="submit"
                        class="btn btn-warning">

                        Save Opening Balance

                    </button>

                </div>

            </div>

        </form>

    </div>

</div>

@endsection


@section('scripts')
    @parent
    
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

<script>

$(document).on(
    'click',
    '.download-collection-pdf',
    function () {

        const button = $(this);

        const {
            jsPDF
        } = window.jspdf;


        const doc = new jsPDF({
            orientation: 'portrait',
            unit: 'mm',
            format: 'a5'
        });


        /*
        |--------------------------------------------------------------------------
        | Data
        |--------------------------------------------------------------------------
        */

        const id =
            button.data('id');

        const deliveryMan =
            button.data('delivery-man');

        const date =
            button.data('date');

        const toplist =
            button.data('toplist');

        const previousDue =
            parseFloat(
                button.data('previous-due')
            ) || 0;

        const toplistAmount =
            parseFloat(
                button.data('toplist-amount')
            ) || 0;

        const cash =
            parseFloat(
                button.data('cash')
            ) || 0;

        const bank =
            parseFloat(
                button.data('bank')
            ) || 0;

        const totalPaid =
            parseFloat(
                button.data('total-paid')
            ) || 0;

        const remaining =
            parseFloat(
                button.data('remaining')
            ) || 0;

        const note =
            button.data('note') || '';


        const totalDue =
            previousDue +
            toplistAmount;


        /*
        |--------------------------------------------------------------------------
        | Header
        |--------------------------------------------------------------------------
        */

        const pageWidth =
            doc.internal.pageSize.getWidth();


        doc.setFontSize(18);

        doc.setFont(undefined, 'bold');

        doc.text(
            'DELIVERY COLLECTION',
            pageWidth / 2,
            18,
            {
                align: 'center'
            }
        );


        doc.setFontSize(10);

        doc.setFont(undefined, 'normal');

        doc.text(
            `Collection ID: ${id}`,
            15,
            27
        );

        doc.text(
            `Date: ${date}`,
            pageWidth - 15,
            27,
            {
                align: 'right'
            }
        );


        /*
        |--------------------------------------------------------------------------
        | Delivery Man Information
        |--------------------------------------------------------------------------
        */

        doc.autoTable({

            startY: 34,

            theme: 'grid',

            styles: {
                fontSize: 9,
                cellPadding: 3
            },

            columnStyles: {
                0: {
                    fontStyle: 'bold',
                    cellWidth: 45
                },
                1: {
                    cellWidth: 'auto'
                }
            },

            body: [

                [
                    'Delivery Man',
                    deliveryMan
                ],

                [
                    'Toplist ID',
                    toplist
                ],

                [
                    'Collection Date',
                    date
                ]

            ]

        });


        /*
        |--------------------------------------------------------------------------
        | Financial Information
        |--------------------------------------------------------------------------
        */

        doc.autoTable({

            startY:
                doc.lastAutoTable.finalY + 8,

            theme: 'grid',

            styles: {
                fontSize: 9,
                cellPadding: 3
            },

            head: [
                [
                    'Description',
                    'Amount'
                ]
            ],

            body: [

                [
                    'Previous Due',
                    previousDue.toFixed(2)
                ],

                [
                    'Toplist Amount',
                    toplistAmount.toFixed(2)
                ],

                [
                    'Total Due',
                    totalDue.toFixed(2)
                ],

                [
                    'Cash Payment',
                    cash.toFixed(2)
                ],

                [
                    'Bank Payment',
                    bank.toFixed(2)
                ],

                [
                    'Total Paid',
                    totalPaid.toFixed(2)
                ],

                [
                    'Remaining Due',
                    remaining.toFixed(2)
                ]

            ],

            headStyles: {
                fontStyle: 'bold'
            },

            columnStyles: {

                0: {
                    cellWidth: 100
                },

                1: {
                    halign: 'right'
                }

            },

            didParseCell: function (data) {

                if (
                    data.row.index === 2 ||
                    data.row.index === 5 ||
                    data.row.index === 6
                ) {

                    data.cell.styles.fontStyle =
                        'bold';

                }

            }

        });


        /*
        |--------------------------------------------------------------------------
        | Note
        |--------------------------------------------------------------------------
        */

        if (note) {

            const noteY =
                doc.lastAutoTable.finalY + 10;

            doc.setFont(undefined, 'bold');

            doc.setFontSize(10);

            doc.text(
                'Note:',
                15,
                noteY
            );

            doc.setFont(undefined, 'normal');

            doc.setFontSize(9);

            doc.text(
                note,
                15,
                noteY + 6,
                {
                    maxWidth:
                        pageWidth - 30
                }
            );

        }


        /*
        |--------------------------------------------------------------------------
        | Signature
        |--------------------------------------------------------------------------
        */

        const signatureY =
            doc.internal.pageSize.getHeight() - 20;


        doc.setFontSize(9);

        doc.line(
            15,
            signatureY,
            65,
            signatureY
        );

        doc.text(
            'Delivery Man',
            15,
            signatureY + 5
        );


        doc.line(
            pageWidth - 65,
            signatureY,
            pageWidth - 15,
            signatureY
        );

        doc.text(
            'Authorized By',
            pageWidth - 65,
            signatureY + 5
        );


        /*
        |--------------------------------------------------------------------------
        | Download
        |--------------------------------------------------------------------------
        */

        doc.save(
            `collection-${id}.pdf`
        );

    }
);

$(document).ready(function () {
    
        $('#delivery_man_id').select2({
        placeholder: 'Select Delivery Man',
        allowClear: true,
        width: '100%'
    });

        $('#delivery_man_id1').select2({
        placeholder: 'Select Delivery Man',
        allowClear: true,
        width: '100%'
    });

    let currentToplistAmount = 0;


    /*
    |--------------------------------------------------------------------------
    | Calculate
    |--------------------------------------------------------------------------
    */

    function calculateCollection()
    {
        let previousDue =
            parseFloat(
                $('#previous_due').val()
            ) || 0;

        let toplistAmount =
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
            previousDue + toplistAmount;

        let totalPaid =
            cash + bank;

        let remainingDue =
            totalDue - totalPaid;


        $('#total_due').val(
            totalDue.toFixed(2)
        );

        $('#total_paid').val(
            totalPaid.toFixed(2)
        );

        $('#remaining_due').val(
            remainingDue.toFixed(2)
        );


        /*
        |--------------------------------------------------------------------------
        | Payment validation
        |--------------------------------------------------------------------------
        */

        if (remainingDue < 0) {

            $('#remaining_due')
                .addClass('is-invalid');

            $('#saveButton')
                .prop('disabled', true);

        } else {

            $('#remaining_due')
                .removeClass('is-invalid');

            $('#saveButton')
                .prop('disabled', false);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Delivery Man Change
    |--------------------------------------------------------------------------
    */

    $('#delivery_man_id').on(
        'change',
        function ()
        {

            let deliveryManId =
                $(this).val();

            $('#toplist_amount')
                .val('0.00');

            $('#toplist_id')
                .val('');

            $('#toplist_message')
                .text('');

            if (!deliveryManId) {

                $('#previous_due')
                    .val('0.00');

                calculateCollection();

                return;
            }


            $.ajax({

                url:
                    "{{ url(
                        'admin/delivery-man-collections/ajax/due'
                    ) }}/" + deliveryManId,

                type: 'GET',

                success: function (response)
                {

                    $('#previous_due')
                        .val(
                            parseFloat(
                                response.current_due
                            ).toFixed(2)
                        );

                    calculateCollection();
                },

                error: function ()
                {

                    $('#previous_due')
                        .val('0.00');

                    alert(
                        'Unable to get current due.'
                    );
                }

            });

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Toplist
    |--------------------------------------------------------------------------
    */

    $('#toplist_id').on(
        'change',
        function ()
        {

            let toplistId =
                $(this).val();

            let deliveryManId =
                $('#delivery_man_id').val();


            $('#toplist_message')
                .text('');

            $('#toplist_amount')
                .val('0.00');


            if (!deliveryManId) {

                alert(
                    'Please select Delivery Man first.'
                );

                $(this).val('');

                return;
            }


            if (!toplistId) {

                calculateCollection();

                return;
            }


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
                        deliveryManId

                },

                success: function (response)
                {

                    if (
                        response.already_collected
                    ) {

                        $('#toplist_message')
                            .text(
                                'This Toplist is already collected.'
                            );

                        $('#saveButton')
                            .prop(
                                'disabled',
                                true
                            );

                        return;
                    }


                    $('#toplist_message')
                        .text('');

                    $('#saveButton')
                        .prop(
                            'disabled',
                            false
                        );


                    currentToplistAmount =
                        parseFloat(
                            response.amount
                        ) || 0;


                    $('#toplist_amount')
                        .val(
                            currentToplistAmount
                                .toFixed(2)
                        );


                    calculateCollection();
                },

                error: function (xhr)
                {

                    $('#toplist_amount')
                        .val('0.00');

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

                    calculateCollection();
                }

            });

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Cash / Bank
    |--------------------------------------------------------------------------
    */

    $('#cash_amount, #bank_amount')
        .on(
            'input',
            function ()
            {
                calculateCollection();
            }
        );


    /*
    |--------------------------------------------------------------------------
    | Initial
    |--------------------------------------------------------------------------
    */

    calculateCollection();

});

</script>

@endsection