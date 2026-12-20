@extends('layouts.admin')

@section('styles')
<style>
    .content-page {
        padding: 0 15px 20px 15px;
        min-height: 90vh !important;
        margin-top: 60px;
    }

    .balance-sheet {
        background: #fff;
        padding: 30px;
    }

    .report-header {
        text-align: center;
        margin-bottom: 25px;
    }

    .report-header h2 {
        margin-bottom: 5px;
        font-weight: 700;
    }

    .report-header h4 {
        margin-bottom: 5px;
    }

    .report-header p {
        margin: 0;
        color: #666;
    }

    .section-title {
        font-weight: 700;
        font-size: 17px;
        margin-top: 20px;
        margin-bottom: 8px;
        border-bottom: 2px solid #333;
        padding-bottom: 5px;
    }

    .account-row {
        display: flex;
        justify-content: space-between;
        padding: 5px 10px;
    }

    .account-name {
        flex: 1;
    }

    .account-amount {
        width: 180px;
        text-align: right;
    }

    .subtotal {
        display: flex;
        justify-content: space-between;
        font-weight: 700;
        border-top: 1px solid #333;
        padding: 7px 10px;
        margin-top: 5px;
    }

    .grand-total {
        display: flex;
        justify-content: space-between;
        font-weight: 700;
        font-size: 16px;
        border-top: 2px solid #333;
        border-bottom: 2px solid #333;
        padding: 8px 10px;
        margin-top: 8px;
    }

    .profit-row {
        display: flex;
        justify-content: space-between;
        padding: 8px 10px;
        font-weight: 700;
    }

    @media print {
        .no-print {
            display: none !important;
        }

        .balance-sheet {
            padding: 0;
        }
    }
</style>
@endsection


@section('content')

<div class="container-fluid">

    {{-- ========================= --}}
    {{-- FILTER --}}
    {{-- ========================= --}}

    <div class="card no-print mb-3">

        <div class="card-body">

            <form method="GET"
                  action="{{ route('admin.reports.balance_sheet') }}">

                <div class="row align-items-end">

                    <div class="col-md-2">

                        <label>To Date</label>

                        <input type="date"
                               class="form-control"
                               name="end_date"
                               value="{{ request('end_date', $endDate ?? now()->format('Y-m-d')) }}">

                    </div>


                    <div class="col-md-4">

                        <label>&nbsp;</label>

                        <div>

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="fas fa-search"></i>
                                Search

                            </button>


                            <button type="button"
                                    id="downloadBalanceSheetPdf"
                                    class="btn btn-danger">

                                <i class="fas fa-file-pdf"></i>
                                Download PDF

                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </div>


    {{-- ========================= --}}
    {{-- BALANCE SHEET --}}
    {{-- ========================= --}}

    <div class="card">

        <div class="card-body">

            <div id="balanceSheet" class="balance-sheet">

                {{-- ========================= --}}
                {{-- HEADER --}}
                {{-- ========================= --}}

                <div class="report-header">

                    <h2>SAS HEALTH SOLUTIONS</h2>

                    <h4>BALANCE SHEET</h4>

                    <p>
                        As of
                        {{ \Carbon\Carbon::parse($endDate)->format('d F Y') }}
                    </p>

                </div>


                {{-- ========================= --}}
                {{-- ASSETS --}}
                {{-- ========================= --}}

                <div class="section-title">
                    ASSETS
                </div>


                @foreach($assets as $account)

                    @php
                        $amount = (float) ($account->balance ?? 0);
                    @endphp

                    <div class="account-row">

                        <div class="account-name">
                            {{ $account->name }}
                        </div>

                        <div class="account-amount">
                            {{ number_format($amount, 2) }}
                        </div>

                    </div>

                @endforeach


                <div class="subtotal">

                    <div>
                        Total Assets
                    </div>

                    <div>
                        {{ number_format($totalAssets, 2) }}
                    </div>

                </div>


                {{-- ========================= --}}
                {{-- LIABILITIES --}}
                {{-- ========================= --}}

                <div class="section-title">
                    LIABILITIES
                </div>


                @foreach($liabilities as $account)

                    @php
                        $amount = (float) ($account->balance ?? 0);
                    @endphp

                    <div class="account-row">

                        <div class="account-name">
                            {{ $account->name }}
                        </div>

                        <div class="account-amount">
                            {{ number_format($amount, 2) }}
                        </div>

                    </div>

                @endforeach


                <div class="subtotal">

                    <div>
                        Total Liabilities
                    </div>

                    <div>
                        {{ number_format($totalLiabilities, 2) }}
                    </div>

                </div>


                {{-- ========================= --}}
                {{-- EQUITY --}}
                {{-- ========================= --}}

                <div class="section-title">
                    EQUITY
                </div>


                @foreach($equity as $account)

                    @php
                        $amount = (float) ($account->balance ?? 0);
                    @endphp

                    <div class="account-row">

                        <div class="account-name">
                            {{ $account->name }}
                        </div>

                        <div class="account-amount">
                            {{ number_format($amount, 2) }}
                        </div>

                    </div>

                @endforeach


                {{-- CURRENT PROFIT --}}
                <div class="profit-row">

                    <div>
                        Current Period Profit / (Loss)
                    </div>

                    <div>
                        {{ number_format($currentProfit, 2) }}
                    </div>

                </div>


                {{-- TOTAL EQUITY --}}
                <div class="subtotal">

                    <div>
                        Total Equity
                    </div>

                    <div>
                        {{ number_format($totalEquity, 2) }}
                    </div>

                </div>


                {{-- ========================= --}}
                {{-- LIABILITIES + EQUITY --}}
                {{-- ========================= --}}

                <div class="grand-total">

                    <div>
                        Total Liabilities + Equity
                    </div>

                    <div>
                        {{ number_format(
                            $totalLiabilities + $totalEquity,
                            2
                        ) }}
                    </div>

                </div>


                {{-- ========================= --}}
                {{-- BALANCE CHECK --}}
                {{-- ========================= --}}

                @php

                    $difference =
                        (float) $totalAssets -
                        (
                            (float) $totalLiabilities +
                            (float) $totalEquity
                        );

                @endphp


                <div style="margin-top:20px; text-align:center;">

                    @if(abs($difference) < 0.01)

                        <strong style="color:green;">
                            Balance Sheet Balanced
                        </strong>

                    @else

                        <strong style="color:red;">
                            Difference:
                            {{ number_format($difference, 2) }}
                        </strong>

                    @endif

                </div>


                {{-- ========================= --}}
                {{-- FOOTER --}}
                {{-- ========================= --}}

                <div style="margin-top:40px; text-align:center;">

                    <small>
                        Generated on
                        {{ now()->format('d F Y h:i A') }}
                    </small>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection


@section('scripts')

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>

document
    .getElementById('downloadBalanceSheetPdf')
    .addEventListener('click', function () {

        const element =
            document.getElementById('balanceSheet');


        const options = {

            margin: 10,

            filename:
                'balance-sheet-{{ \Carbon\Carbon::parse($endDate)->format("Y-m-d") }}.pdf',

            image: {
                type: 'jpeg',
                quality: 0.98
            },

            html2canvas: {

                scale: 2,

                useCORS: true

            },

            jsPDF: {

                unit: 'mm',

                format: 'a4',

                orientation: 'portrait'

            },

            pagebreak: {

                mode: [
                    'avoid-all',
                    'css',
                    'legacy'
                ]

            }

        };


        html2pdf()
            .set(options)
            .from(element)
            .save();

    });

</script>

@endsection