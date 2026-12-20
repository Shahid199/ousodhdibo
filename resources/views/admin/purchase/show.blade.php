@extends('layouts.print')

@section('content')
<style>

    .body {
        font-family: 'Arial', sans-serif;
        font-size: 15px; /* Increased from 13.5px */
        color: #000;
        margin: 0;
        padding: 0;
    }

.company-info {
    text-align: center;
    line-height: 1.2;
}
    .invoice-header img {
        height: 65px; /* Slightly bigger logo */
        object-fit: contain;
    }
    .company-info h2 {
        font-size: 20px; /* Increased */
        font-weight: bold;
    }
    
    .company-info p {
        font-size: 14px; /* Increased */
    }
    
    table.product-table th,
    table.product-table td {
        border: 3px solid #000; /* Thicker & darker */
        padding: 5px 3px; /* Slightly more padding */
        font-size: 18px; /* Larger font for readability */
        text-align: center;
        vertical-align: middle;
        word-wrap: break-word;
    }
    
    table.product-table th:nth-child(2),
    table.product-table td:nth-child(2) {
        text-align: left;
    }
    
    .totals-table td {
        font-size: 18px; /* Bigger totals font */
        border: none;
    }
    
    .totals-table tr td:first-child {
        text-align: right;
        font-weight: bold;
    }
    
    .totals-table tr td:last-child {
        text-align: right;
        font-weight: bold;
    }
    .table-wrapper {
    overflow-x: auto;
}
@page {
    size: A4 landscape; /* Landscape page */
    margin: 10mm;
}

@media print {
    body {
        transform: scale(0.95); /* Slight shrink */
        transform-origin: top left;
    }
    table.product-table th,
    table.product-table td {
        font-size: 10px; /* Reduce font */
        padding: 2px 2px; /* Reduce padding */
    }
}

</style>

    <div class="card">
        <div class="invoice-header">
            <div class="company-info">
                <h2>SAS HEALTH SOLUTIONS LIMITED</h2>
                <p>Phone: 01717203980 | Email: info@sashealth.ltd</p>
                <p>180/C, SHERE BANGLA ROAD, HAZARIBAGH, DHAKA -1209</p>
            </div>
        </div>
        <div class="card-body">
            <div class="form-group">
                <div style="display: flex; gap: 20px; flex-wrap: wrap;">
    <div style="flex: 1; min-width: 300px;">
        <div class="table-wrapper">
            <table class="table table-bordered table-striped">
            <tbody>
                <tr>
                    <th>Purchase ID</th>
                    <td>{{ $purchase->id }}</td>
                </tr>
                <tr>
                    <th>Date</th>
                    <td>{{ $purchase->dates }}</td>
                </tr>
                <tr>
                    <th>Voucher No</th>
                    <td>{{ $purchase->voucher_no }}</td>
                </tr>
                <tr>
                    <th>Reference</th>
                    <td>{{ $purchase->reference ?? 'N/A' }}</td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>

    <div style="flex: 1; min-width: 300px;">
        <table class="table table-bordered table-striped">
            <tbody>
                <tr>
                    <th>Supplier</th>
                    <td>{{ $purchase->supplier->name }}</td>
                </tr>
                <!--<tr>-->
                <!--    <th>Special Discount</th>-->
                <!--    <td>{{ $purchase->sdisc_per }}%</td>-->
                <!--</tr>-->
                <tr>
                    <th>Pre Month Discount</th>
                    <td>{{ $purchase->mpodisc_per }}%</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
             <div class="col-12"> 
                 <table class="table productTable table-blue">
                    <thead>
                    <tr>
                        <th>SL</th>
                        <th>Product Code</th>
                        <th>Product Name</th>
                        <th>Quantity</th>
                        <th>Free Quantity</th>
                        <th>Total Quantity</th>
                        <th>TP</th>
                        <th>Total TP</th>
                        <th>Vat %</th>
                        <th>Vat Amount</th>
                        <th>Rdisc %</th>
                        <th>Rdisc Amount</th>
                        <th>Net Amount</th>
                        <th>S.disc. Per</th>
                        <th>Sdisc Amount</th>
                        <th>Pree Month disc Amount</th>
                        <th>TK dis</th>
                        <th>Final Amount</th>
                        <th>Unit Amount</th>
                        
                    </tr>
                    </thead>
                    <tbody>
                    @php
                        $total = 0;
                    @endphp
                    @foreach($purchase->products as $key => $product)

                        <tr>
                            <td>{{ $key+1 }}</td>
                            <td>{{ $product->product_id }}</td>
                            <td>{{ $product->product->product_forms->name.' '.$product->product->commercial_name.' ('.$product->product->box_size.' '.$product->product->unit_type.')', }}</td>
                            <td>{{ $product->quantity }}</td>
                            <td>{{ $product->free_quantity }}</td>
                            <td>{{ $product->total_quantity }}</td>
                            <td>{{ $product->tp }}</td>
                            <td>{{ $product->total_tp }}</td>
                            <td>{{ $product->vat_per }}</td>
                            <td>{{ $product->vat_amount }}</td>
                            <td>{{ $product->rdisc_per }}</td>
                            <td>{{ $product->rdisc_amount }}</td>
                            <td>{{ $product->net_value }}</td>
                            <td>{{ $product->sdisc_per }}</td>
                            <td>{{ $product->sdisc_amount }}</td>
                            <td>{{ $product->mpodisc_amount }}</td>
                            <td>{{ $product->tk_dis_amount }}</td>
                            <td>{{ $product->final_amount }}</td>
                            <td>{{ $product->purchase_price }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td></td>
                        <td>Total</td>
                        <td>{{ $purchase->quantity_total }}</td>
                        <td>{{ $purchase->free_quantity_total }}</td>
                        <td>{{ $purchase->quantity_total + $purchase->free_quantity_total }}</td>
                        <td>{{ $purchase->tp_total }}</td>
                        <td>{{ $purchase->total_tp_total }}</td>
                        <td></td>
                        <td>{{ $purchase->vat_total }}</td>
                        <td></td>
                        <td>{{ $purchase->rdisc_total }}</td>
                        <td>{{ $purchase->net_total }}</td>
                        <td></td>
                        <td>{{ $purchase->sdisc_total }}</td>
                        <td>{{ $purchase->mpodisc_total }}</td>
                        <td></td>
                        <td>{{ $purchase->final_val_total }}</td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

