@extends('layouts.admin')

@section('content')

<div class="container-fluid mt-4">

    <!-- FILTER -->
    <div class="card mb-4 no-print">

        <div class="card-body">

            <form method="GET" action="{{ route('admin.reports.customer_ledger') }}">

                <div class="row">

                    <div class="col-md-4">
                        <label>Customer</label>

                        <select name="customer_id" class="form-control select2" required>

                            <option value="">Select Customer</option>

                            @foreach($customers as $customerItem)
                                <option value="{{ $customerItem->user_id }}"
                                    {{ request('customer_id') == $customerItem->user_id ? 'selected' : '' }}>

                                    {{ $customerItem->shop_name }} ({{ $customerItem->phone }})

                                </option>
                            @endforeach

                        </select>
                    </div>

                    <div class="col-md-3">
                        <label>From Date</label>
                        <input type="date" name="from_date" class="form-control"
                               value="{{ request('from_date') }}" required>
                    </div>

                    <div class="col-md-3">
                        <label>To Date</label>
                        <input type="date" name="to_date" class="form-control"
                               value="{{ request('to_date') }}" required>
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button class="btn btn-primary w-100">Load</button>
                    </div>

                </div>

            </form>

        </div>
    </div>

    @if(isset($rows) && count($rows) > 0)

    <!-- PRINT BUTTON -->
    <div class="text-end mb-3 no-print">
        <button id="printBtn" class="btn btn-success">
            Print / Download PDF
        </button>
    </div>

    <!-- PRINT AREA -->
    <span id="customer_name" style="display:none">{{ $customer->name ?? '' }}</span>
    <span id="shop_name" style="display:none">{{ $customer->shop_name ?? '' }}</span>
    <span id="phone_number" style="display:none">{{ $customer->phone ?? '' }}</span>
    
    <span id="from_date" style="display:none">{{ request('from_date') }}</span>
    <span id="to_date" style="display:none">{{ request('to_date') }}</span>
    <div id="print-area">

        <div class="card-body p-0 m-height-max scrollbar">
            <table class="table table-striped mb-0 table-sticky" style="font-size:23px;">

            <thead>
                <tr>
                    <th>Date</th>
                    <th>Invoice</th>
                    <th>Order</th>
                    <th>Short</th>
                    <th>Return</th>
                    <th>Discount</th>
                    <th>Delivered</th>
                </tr>
            </thead>

            <tbody>

                <tr>
                    <td colspan="6"><strong>Opening Balance</strong></td>
                    <td>{{ number_format($opening_balance,2) }}</td>
                </tr>

                @foreach($rows as $row)

                <tr>
                    <td>{{ \Carbon\Carbon::parse($row->date)->format('d-m-Y') }}</td>
                    <td>{{ $row->invoice_no }}</td>
                    <td>{{ number_format($row->order,2) }}</td>
                    <td>{{ number_format($row->short,2) }}</td>
                    <td>{{ number_format($row->return,2) }}</td>
                    <td>{{ number_format($row->discount,2) }}</td>
                    <td>{{ number_format($row->delivered,2) }}</td>
                </tr>

                @endforeach

            </tbody>

            <tfoot>
                <tr class="table-secondary">
                    <th colspan="6">Closing Balance</th>
                    <th>{{ number_format($closing_balance,2) }}</th>
                </tr>
            </tfoot>

        </table>
        </div>

    </div>

    @endif

</div>

@endsection
@section('scripts')

<script>
$(document).ready(function () {

    $('#printBtn').on('click', function () {

        let printContent = $('#print-area').clone();

        let customerName = $('#customer_name').text() || '';
        let shopName = $('#shop_name').text() || '';
        let phone = $('#phone_number').text() || '';

        let fromDate = $('#from_date').text() || '';
        let toDate = $('#to_date').text() || '';

        let printWindow = window.open('', '', 'width=1000,height=700');

        printWindow.document.write(`
            <html>
            <head>
                <title>Customer Ledger</title>

                <style>

                    body {
                        font-family: Arial, sans-serif;
                        font-size: 13px;
                        margin: 20px;
                        color: #000;
                    }

                    /* HEADER */
                    .header {
                        text-align: center;
                        margin-bottom: 15px;
                    }

                    .logo {
                        height: 60px;
                        margin-bottom: 10px;
                    }

                    .company-info {
                        font-size: 13px;
                        color: #333;
                    }

                    .title {
                        font-size: 20px;
                        font-weight: bold;
                        margin-top: 8px;
                    }

                    /* CUSTOMER BOX */
                    .customer-info {
                        margin-top: 10px;
                        border: 1px solid #ddd;
                        padding: 10px;
                        background: #f8f9fa;
                        text-align: left;
                        font-size: 13px;
                    }

                    /* TABLE (PRINT ONLY) */
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin-top: 15px;
                        font-size: 12px;
                    }

                    table th {
                        background: #28a745;
                        color: #fff;
                        padding: 8px;
                        border: 1px solid #1e7e34;
                        text-align: center;
                        font-weight: bold;
                    }

                    table td {
                        border: 1px solid #ddd;
                        padding: 6px;
                    }

                    table tbody tr:nth-child(even) {
                        background: #f8f9fa;
                    }

                    /* ALIGNMENT FIX */
                    table td {
                        text-align: right;
                    }

                    table td:first-child,
                    table td:nth-child(2) {
                        text-align: left;
                    }

                    /* REMOVE BUTTONS IF ANY */
                    .no-print {
                        display: none !important;
                    }

                </style>

            </head>

            <body>

                <!-- COMPANY HEADER -->
                <div class="header">

                    <img src="/logo.png" class="logo" />

                    <div class="company-info">
                        <div><strong>SAS Health Solution</strong></div>
                        <div>Office Address: Dhaka, Bangladesh</div>
                        <div>Phone: 01XXXXXXXXX</div>
                    </div>

                    <div class="title">Customer Ledger Report</div>

                    <div>
                        From: ${fromDate} | To: ${toDate}
                    </div>

                </div>

                <!-- CUSTOMER INFO -->
                <div class="customer-info">

                    <strong>Customer Name:</strong> ${customerName}<br>
                    <strong>Shop Name:</strong> ${shopName}<br>
                    <strong>Phone:</strong> ${phone}

                </div>

                <!-- LEDGER TABLE -->
                ${printContent.html()}

            </body>
            </html>
        `);

        printWindow.document.close();
        printWindow.focus();

        setTimeout(() => {
            printWindow.print();
            printWindow.close();
        }, 400);

    });

});
</script>

@endsection

