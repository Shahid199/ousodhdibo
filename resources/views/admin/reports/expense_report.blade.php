@extends('layouts.admin')

@section('styles')
<style>
    .content-page {
        padding: 0 15px 20px 15px;
        min-height: 90vh !important;
        margin-top: 60px;
    }

    .expense-report {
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
        font-weight: 600;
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
        padding: 6px 10px;
        border-bottom: 1px solid #eee;
    }

    .account-name {
        flex: 1;
    }

    .account-amount {
        width: 180px;
        text-align: right;
    }

    .grand-total {
        display: flex;
        justify-content: space-between;
        font-weight: 700;
        font-size: 16px;
        border-top: 2px solid #333;
        border-bottom: 2px solid #333;
        padding: 9px 10px;
        margin-top: 10px;
    }

    .no-data {
        text-align: center;
        padding: 20px;
        color: #777;
    }

    .report-footer {
        margin-top: 40px;
        text-align: center;
        color: #777;
    }

    @media print {
        .no-print {
            display: none !important;
        }

        .expense-report {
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
                  action="{{ route('admin.reports.expense_report') }}">

                <div class="row align-items-end">

                    {{-- From Date --}}
                    <div class="col-md-2">

                        <label>From Date</label>

                        <input type="date"
                               class="form-control"
                               name="start_date"
                               value="{{ request('start_date', $startDate ?? '') }}">

                    </div>


                    {{-- To Date --}}
                    <div class="col-md-2">

                        <label>To Date</label>

                        <input type="date"
                               class="form-control"
                               name="end_date"
                               value="{{ request('end_date', $endDate ?? '') }}">

                    </div>


                    {{-- Buttons --}}
                    <div class="col-md-4">

                        <label>&nbsp;</label>

                        <div>

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="fas fa-search"></i>
                                Search

                            </button>


                            <button type="button"
                                    id="downloadExpensePdf"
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
    {{-- EXPENSE REPORT --}}
    {{-- ========================= --}}

    <div class="card">

        <div class="card-body">

            <div id="expenseReport"
                 class="expense-report">


                {{-- ========================= --}}
                {{-- HEADER --}}
                {{-- ========================= --}}

                <div class="report-header">

                    <h2>SAS HEALTH SOLUTIONS</h2>

                    <h4>EXPENSE REPORT</h4>

                    <p>

                        From
                        {{ \Carbon\Carbon::parse($startDate)->format('d F Y') }}

                        to

                        {{ \Carbon\Carbon::parse($endDate)->format('d F Y') }}

                    </p>

                </div>


                {{-- ========================= --}}
                {{-- EXPENSES --}}
                {{-- ========================= --}}
                
                <div class="section-title">

                   COGS

                </div>
                
                <div class="account-row">

                        <div class="account-name">

                            Total COGS

                        </div>
                        
                        <div class="account-amount">

                            {{ $cogs }}

                        </div>
                </div>

                <div class="section-title">

                    OPERATING EXPENSES

                </div>


                @forelse($expenses as $expense)

                    @php
                        $amount = (float) (
                            $expense->amount
                            ?? $expense->balance
                            ?? 0
                        );
                    @endphp


                    <div class="account-row">

                        <div class="account-name">

                            {{ $expense->name }}

                        </div>


                        <div class="account-amount">

                            {{ number_format($amount, 2) }}

                        </div>

                    </div>


                @empty

                    <div class="no-data">

                        No Expense Record Found

                    </div>

                @endforelse


                {{-- ========================= --}}
                {{-- TOTAL --}}
                {{-- ========================= --}}

                <div class="grand-total">

                    <div>
                        Total Operating Expense
                    </div>

                    <div>

                        {{ number_format($totalExpense, 2) }}

                    </div>

                </div>
                
                <div class="grand-total">

                    <div>
                        Total Expense
                    </div>

                    <div>

                        {{ number_format($totalExpense + $cogs, 2) }}

                    </div>

                </div>


                {{-- ========================= --}}
                {{-- FOOTER --}}
                {{-- ========================= --}}

                <div class="report-footer">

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
    .getElementById('downloadExpensePdf')
    .addEventListener('click', function () {

        const element =
            document.getElementById('expenseReport');


        const options = {

            margin: 10,

            filename:
                'expense-report-{{ \Carbon\Carbon::parse($startDate)->format("Y-m-d") }}-to-{{ \Carbon\Carbon::parse($endDate)->format("Y-m-d") }}.pdf',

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