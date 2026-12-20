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
            max-width:350px;
            overflow-y: auto;
        }
        .dropbtn{
            background-color:green;
        }
        .dropbtn:hover {background-color: red}
        .sticky-first {
          position: sticky;
          top: 0;
          background-color: white; /* Ensure the sticky item remains visible */
          z-index: 1000; /* Ensure the sticky item appears above other content */
        }
    </style>
@endsection

@section('content')

<div class="container-fluid">

    <div class="card">
        <div class="card-header">
            <h4 class="mb-0">Trial Balance Report</h4>
        </div>

        <div class="card-body">

            <form method="GET" action="{{ route('admin.reports.trial_balance') }}">

                <div class="row">

                    <div class="col-md-2">
                        <label>From Date</label>
                        <input type="date"
                               class="form-control"
                               name="from_date"
                               value="{{ request('from_date') }}">
                    </div>

                    <div class="col-md-2">
                        <label>To Date</label>
                        <input type="date"
                               class="form-control"
                               name="to_date"
                               value="{{ request('to_date') }}">
                    </div>

                    <!--<div class="col-md-2">-->
                    <!--    <label>Voucher Type</label>-->

                    <!--    <select class="form-control" name="voucher_type">-->
                    <!--        <option value="">All</option>-->

                    <!--        <option value="JV" @selected(request('voucher_type')=='JV')>JV</option>-->
                    <!--        <option value="CPV" @selected(request('voucher_type')=='CPV')>CPV</option>-->
                    <!--        <option value="CRV" @selected(request('voucher_type')=='CRV')>CRV</option>-->
                    <!--        <option value="BPV" @selected(request('voucher_type')=='BPV')>BPV</option>-->
                    <!--        <option value="BRV" @selected(request('voucher_type')=='BRV')>BRV</option>-->

                    <!--    </select>-->

                    <!--</div>-->

                    <!--<div class="col-md-2">-->

                    <!--    <label>Status</label>-->

                    <!--    <select class="form-control" name="status">-->

                    <!--        <option value="">All</option>-->

                    <!--        <option value="completed" @selected(request('status')=='completed')>-->
                    <!--            Completed-->
                    <!--        </option>-->

                    <!--        <option value="draft" @selected(request('status')=='draft')>-->
                    <!--            Draft-->
                    <!--        </option>-->

                    <!--        <option value="incomplete" @selected(request('status')=='incomplete')>-->
                    <!--            Incomplete-->
                    <!--        </option>-->

                    <!--    </select>-->

                    <!--</div>-->

                    <div class="col-md-2">

                        <label>Account Type</label>

                        <select class="form-control" name="type">

                            <option value="">All</option>

                            <option value="asset" @selected(request('type')=='asset')>Asset</option>

                            <option value="liability" @selected(request('type')=='liability')>Liability</option>

                            <option value="equity" @selected(request('type')=='equity')>Equity</option>

                            <option value="revenue" @selected(request('type')=='revenue')>Revenue</option>

                            <option value="expense" @selected(request('type')=='expense')>Expense</option>

                        </select>

                    </div>

                    <div class="col-md-2">

                        <label>&nbsp;</label>

                        <div>

                            <button class="btn btn-primary">
                                Search
                            </button>
                            
                            <button type="button"
                                    id="downloadTrialBalancePdf"
                                    class="btn btn-danger">

                                <i class="fas fa-file-pdf"></i>
                                Download PDF

                            </button>

                            <!--<button-->
                            <!--    type="submit"-->
                            <!--    class="btn btn-success"-->
                            <!--    name="export"-->
                            <!--    value="1">-->

                            <!--    Excel-->

                            <!--</button>-->

                        </div>

                    </div>

                </div>

            </form>

            <hr>
        <div id="trialBalance" class="trial-balance">
            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead>

                    <tr>

                        <th width="80">Code</th>

                        <th>Account Name</th>
                        <th>Type</th>

                        <th class="text-end" width="170">Debit</th>

                        <th class="text-end" width="170">Credit</th>

                    </tr>

                    </thead>

                    <tbody>

                    @forelse($accounts as $row)

                        <tr>

                            <td>{{ $row->code }}</td>

                            <td>{{ $row->name }}</td>
                            <td>{{ $row->type }}</td>

        

                            <td class="text-end">

                                {{ number_format($row->debit,2) }}

                            </td>

                            <td class="text-end">

                                {{ number_format($row->credit,2) }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5" class="text-center">

                                No Record Found

                            </td>

                        </tr>

                    @endforelse

                    </tbody>

                    <tfoot>

                    <tr>

                        <th colspan="3" class="text-end">

                            Grand Total

                        </th>

                        <th class="text-end">

                            {{ number_format($totalDebit,2) }}

                        </th>

                        <th class="text-end">

                            {{ number_format($totalCredit,2) }}

                        </th>

                    </tr>

                    </tfoot>

                </table>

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
    .getElementById('downloadTrialBalancePdf')
    .addEventListener('click', function () {

        const element =
            document.getElementById('trialBalance');


        const options = {

            margin: 10,

            filename:
                'Trial_Balance-{{ now()->format('Y-m-d') }}.pdf',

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