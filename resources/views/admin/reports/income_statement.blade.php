@extends('layouts.admin')

@section('styles')
    <style>
        .content-page {
            padding: 0 15px 20px 15px;
            min-height: 90vh !important;
            margin-top: 60px;
        }

        .dropdown-menu {
            max-height: 300px;
            max-width: 350px;
            overflow-y: auto;
        }

        .dropbtn {
            background-color: green;
        }

        .dropbtn:hover {
            background-color: red;
        }

        .sticky-first {
            position: sticky;
            top: 0;
            background-color: white;
            z-index: 1000;
        }

        .section-title {
            font-weight: 600;
            background: #f5f5f5;
        }

        .total-row {
            font-weight: 700;
            background: #f8f9fa;
        }

        .profit-row {
            font-weight: 700;
            font-size: 16px;
        }
    </style>
@endsection


@section('content')

<div class="container-fluid">

    <div class="card">

        <div class="card-header">
            <h4 class="mb-0">Income Statement</h4>
        </div>

        <div class="card-body">

            {{-- Filter --}}

            <form method="GET"
                  action="{{ route('admin.reports.income_statement') }}">

                <div class="row">

                    <div class="col-md-2">

                        <label>From Date</label>

                        <input type="date"
                               class="form-control"
                               name="start_date"
                               value="{{ request('start_date', $startDate ?? '') }}">

                    </div>


                    <div class="col-md-2">

                        <label>To Date</label>

                        <input type="date"
                               class="form-control"
                               name="end_date"
                               value="{{ request('end_date', $endDate ?? '') }}">

                    </div>


                    <div class="col-md-2">

                        <label>&nbsp;</label>

                        <div>

                            <button type="submit"
                                    class="btn btn-primary">

                                Search

                            </button>

                        </div>
                        

                    </div>

                </div>

            </form>


            <hr>
<div class="mb-3">
                        <a href="{{ request()->fullUrlWithQuery(['view_type' => 'summary']) }}"
                           class="btn {{ $viewType === 'summary' ? 'btn-primary' : 'btn-outline-primary' }}">
                            Summary
                        </a>
                    
                        <a href="{{ request()->fullUrlWithQuery(['view_type' => 'detailed']) }}"
                           class="btn {{ $viewType === 'detailed' ? 'btn-primary' : 'btn-outline-primary' }}">
                            Detailed
                        </a>
                    </div>

             <button type="button"
                id="downloadPdf"
                class="btn btn-danger">
                <i class="fas fa-file-pdf"></i>
                Download PDF
            </button>
            {{-- Report --}}
            <div id="incomeStatement">
                
                <h3 class="text-center">SAS HEALTH SOLUTIONS</h3>
            
                <h4 class="text-center">Income Statement</h4>
            
                <p class="text-center">
                    {{ $request->start_date }} to {{ $request->end_date }}
                </p>
                        <div class="table-responsive">
            
                            <table class="table table-bordered table-striped">
            
                                <thead>
            
                                    <tr>
            
                                        <th width="100">Code</th>
            
                                        <th>Account Name</th>
            
                                        <th class="text-end" width="180">
                                            Amount (৳)
                                        </th>
            
                                    </tr>
            
                                </thead>
            
            
                                <tbody>
            
                                    {{-- REVENUE --}}
            
                                    <tr class="section-title">
            
                                        <td colspan="3">
                                            Revenue
                                        </td>
            
                                    </tr>
            
            
                                    @forelse(
                                        $accounts->where('type', 'revenue')
                                        as $row
                                    )
            
                                        <tr>
            
                                            <td>
                                                {{ $row->code }}
                                            </td>
            
                                            <td>
                                                {{ $row->name }}
                                            </td>
            
                                            <td class="text-end">
            
                                                {{ number_format(
                                                    $row->credit - $row->debit,
                                                    2
                                                ) }}
            
                                            </td>
            
                                        </tr>
            
                                    @empty
            
                                        <tr>
            
                                            <td colspan="3"
                                                class="text-center">
            
                                                No Revenue Found
            
                                            </td>
            
                                        </tr>
            
                                    @endforelse
            
            
                                    {{-- TOTAL REVENUE --}}
            
                                    <tr class="total-row">
            
                                        <td colspan="2"
                                            class="text-end">
            
                                            Total Revenue
            
                                        </td>
            
                                        <td class="text-end">
            
                                            {{ number_format($revenue, 2) }}
            
                                        </td>
            
                                    </tr>
            
            
                                    {{-- COGS --}}
            
                                    <tr class="section-title">
            
                                        <td colspan="3">
                                            Cost of Goods Sold (COGS)
                                        </td>
            
                                    </tr>
            
            
                                    @forelse(
                                        $accounts->where('voucher_account_id', $cogsAccountId ?? null)
                                        as $row
                                    )
            
                                        <tr>
            
                                            <td>
                                                {{ $row->code }}
                                            </td>
            
                                            <td>
                                                {{ $row->name }}
                                            </td>
            
                                            <td class="text-end">
            
                                                {{ number_format(
                                                    $row->debit - $row->credit,
                                                    2
                                                ) }}
            
                                            </td>
            
                                        </tr>
            
                                    @empty
            
                                        <tr>
            
                                            <td colspan="3"
                                                class="text-center">
            
                                                No COGS Found
            
                                            </td>
            
                                        </tr>
            
                                    @endforelse
            
            
                                    {{-- GROSS PROFIT --}}
            
                                    <tr class="profit-row">
            
                                        <td colspan="2"
                                            class="text-end">
            
                                            Gross Profit
            
                                        </td>
            
                                        <td class="text-end">
            
                                            {{ number_format($grossProfit, 2) }}
            
                                        </td>
            
                                    </tr>
            
            
                                    {{-- OPERATING EXPENSE --}}
            
                                    <tr class="section-title">
            
                                        <td colspan="3">
                                            Operating Expenses
                                        </td>
            
                                    </tr>
            
            
                                    @forelse(
                                        $expenses->where(
                                            'account_id',
                                            '!=',
                                            $cogsAccountId ?? null
                                        ) as $row
                                    )
            
                                        <tr>
            
                                            <td>
                                                {{ $row->code }}
                                            </td>
            
                                            <td>
                                                {{ $row->name }}
                                            </td>
            
                                            <td class="text-end">
            
                                                {{ number_format(
                                                    $row->debit - $row->credit,
                                                    2
                                                ) }}
            
                                            </td>
            
                                        </tr>
            
                                    @empty
            
                                        <tr>
            
                                            <td colspan="3"
                                                class="text-center">
            
                                                No Operating Expense Found
            
                                            </td>
            
                                        </tr>
            
                                    @endforelse
            
            
                                    {{-- TOTAL OPERATING EXPENSE --}}
            
                                    <tr class="total-row">
            
                                        <td colspan="2"
                                            class="text-end">
            
                                            Total Operating Expenses
            
                                        </td>
            
                                        <td class="text-end">
            
                                            {{ number_format(
                                                $operatingExpense,
                                                2
                                            ) }}
            
                                        </td>
            
                                    </tr>
            
            
                                    {{-- NET PROFIT --}}
            
                                    <tr class="profit-row">
            
                                        <td colspan="2"
                                            class="text-end">
            
                                            Net Profit / (Loss)
            
                                        </td>
            
                                        <td class="text-end">
            
                                            {{ number_format(
                                                $netProfit,
                                                2
                                            ) }}
            
                                        </td>
            
                                    </tr>
            
                                </tbody>
            
                            </table>
            
                        </div>
            </div>
            
           

        </div>

    </div>

</div>

@endsection
@section('scripts')
    @parent
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    
    <script>
        document.getElementById('downloadPdf').addEventListener('click', function () {
        
            const element = document.getElementById('incomeStatement');
        
            const options = {
                margin: 10,
        
                filename: 'income-statement-{{ date("Y-m-d") }}.pdf',
        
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
                }
            };
        
            html2pdf()
                .set(options)
                .from(element)
                .save();
        });
    </script>
@endsection