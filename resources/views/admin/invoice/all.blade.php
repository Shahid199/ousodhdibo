@extends('layouts.print')

@section('content')
<style>

    body {
        font-family: 'Arial', sans-serif;
        font-size: 13.5px;
        color: #000;
        margin: 0;
        padding: 0;
    }

    .invoice-container {
        width: 100%;
        border: 3px solid #000;
        padding: 6px 6px;
        box-sizing: border-box;
        border: none;
    }

    .invoice-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 3px solid #000;
        padding-bottom: 3px;
        margin-bottom: 5px;
    }

    .invoice-header img {
        height: 55px;
        object-fit: contain;
    }

    .company-info {
        flex-grow: 1;
        text-align: center;
        line-height: 1.2;
    }

    .company-info h2 {
        font-size: 18px;
        font-weight: bold;
        margin: 0;
        text-transform: uppercase;
    }

    .company-info p {
        margin: 1px 0;
        font-size: 12px;
    }

    .invoice-title {
        text-align: center;
        font-size: 20px;
        font-weight: bold;
        margin: 3px 0 5px;
        text-decoration: underline;
        text-transform: uppercase;
    }

    .invoice-details {
        width: 100%;
        border-collapse: collapse;
        font-size: 20px;
        margin-bottom: 3px;
    }

    .invoice-details td {
        padding: 1px 3px;
        border: none;
    }
    .delivery-table {
        width: 50%;
        font-size: 20px;
        border-collapse: collapse;
        font-family: Arial, sans-serif;
    }

    .delivery-table th, .delivery-table td {
        text-align: left;
        padding: 2px 2px;
    }

    .delivery-table-wrapper {
        page-break-inside: avoid; /* Prevent breaking inside table */
        page-break-before: auto;   /* Don't force page break before */
        page-break-after: auto;    /* Don't force page break after */
    }
    table.product-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }

    table.product-table th,
    table.product-table td {
        border: 2px solid #000;
        padding: 3px 2px;
        text-align: center;
        font-size: 20px;
        vertical-align: middle;
        word-wrap: break-word;
    }

    /* Adjusted column widths */
    table.product-table th:nth-child(1),
    table.product-table td:nth-child(1) { width: 5%; }
    table.product-table th:nth-child(2),
    table.product-table td:nth-child(2) { width: 34%; text-align: left; }
    table.product-table th:nth-child(3),
    table.product-table td:nth-child(3) { width: 9%; }
    table.product-table th:nth-child(4),
    table.product-table td:nth-child(4) { width: 8%; }
    table.product-table th:nth-child(5),
    table.product-table td:nth-child(5) { width: 13%; }
    table.product-table th:nth-child(6),
    table.product-table td:nth-child(6) { width: 10%; }
    table.product-table th:nth-child(7),
    table.product-table td:nth-child(7) { width: 11%; }

    .delivery-info {
        border: 2px solid #000;
        padding: 3px 6px;
        font-size: 20px;
        line-height: 1;
        margin-top: 3px;
    }

    .delivery-info p {
        margin: 2px 0;
        white-space: nowrap;
    }

    .delivery-info strong {
        display: inline-block;
        width: 115px;
    }

    .totals-table {
        width: 100%;
        margin-top: 2px;
        font-size: 20px;
        border-collapse: collapse;
    }

    .totals-table td {
        /*padding: 1px 1px;*/
        border: none;
    }

    .totals-table tr td:first-child {
        text-align: right;
        width: 90%;
    }

    .totals-table tr td:last-child {
        text-align: right;
        width: 10%;
    }

    .footer-section {
        margin-top: 4px;
        font-size: 18px;
        line-height: 1.2;
        border-top: 2px solid #000;
        padding-top: 3px;
    }

    .footer-section ol {
        margin: 0;
        padding-left: 18px;
    }

    .footer-section li {
        margin-bottom: 1px;
    }

    .footer-section strong {
        color: #c00;
    }
    
    .page-break {
    page-break-after: always;
    }
    
    @media print {
        .page-break {
            page-break-after: always;
        }
    }

    /*@media print {*/
    /*    body {*/
            transform: scale(0.96); /* ✅ shrink slightly to fit page */
    /*        transform-origin: top left;*/
    /*    }*/
    /*}*/
</style>


@foreach ($invoices as $invoice)
    @if($invoice->total_quantity <= 0)
        <div class="invoice-container">
            <!-- Header -->
            <div class="invoice-header">
                <div>
                    <img src="{{ asset('Curehealth.png') }}" alt="Logo">
                </div>
                <div class="company-info">
                    <h2>SAS HEALTH SOLUTIONS LIMITED</h2>
                    <p>Phone: 01602969809 | Email: info@sashealth.ltd</p>
                    <p>180/C, SHERE BANGLA ROAD, HAZARIBAGH, DHAKA -1209</p>
                </div>
            </div>
            <div class="invoice-title">Invoice</div>
            <table class="invoice-details">
                <tr>
                    <td><strong>Invoice ID:</strong>{{ $invoice->id }}</td>
                    <td class="text-right"><strong>Invoice Date:</strong>{{ $invoice->date }}</td>
                </tr>
            </table>
            <p style="text-align: center; font-weight: bold; font-size: 18px; color: red;">
                No Data Found 
            </p>
        </div>
    @else
    <div class="page-break">
        <div class="invoice-container">
        <!-- Header -->
        <div class="invoice-header">
            <div>
                <img src="{{ asset('Curehealth.png') }}" alt="Logo">
            </div>
            <div class="company-info">
                <h2>SAS HEALTH SOLUTIONS LIMITED</h2>
                <p>Phone: 01602969809 | Email: info@sashealth.ltd</p>
                <p>180/C, SHERE BANGLA ROAD, HAZARIBAGH, DHAKA -1209</p>
            </div>
        </div>
    
        <!-- Title -->
        <div class="invoice-title">Invoice</div>
    
        <!-- Invoice Info -->
        <table class="invoice-details">
            <tr>
                <td><strong>Invoice ID:</strong> {{ $invoice->id }}</td>
                <td colspan="3"></td>
                <!--<td style="text-align: center; vertical-align: middle;">-->
                <!--    <img -->
                <!--        src="https://bwipjs-api.metafloor.com/?bcid=code128&text={{ urlencode(url('admin/invoice/' . $invoice->invoice_id)) }}&scale=3&height=3" -->
                <!--        alt="Barcode"-->
                <!--        style="max-width: 200px; height: 50px;"-->
                <!--    />-->
                <!--</td>-->
                <td class="text-right"><strong>Invoice Date:</strong> {{ $invoice->date }}</td>
            </tr>
        </table>
    
        <!-- Product Table -->
        <table class="product-table">
            <thead>
                <tr>
                    <th width="5%">SL</th>
                    <th width="35%">Product</th>
                    <th width="10%">MRP</th>
                    <th width="10%">Qty</th>
                    <th width="15%">Total MRP</th>
                    <th width="10%">Total Disc</th>
                    <th width="15%">Net Pay</th>
                </tr>
            </thead>
            <tbody>
                @php
                $i = 1;
                @endphp
                @foreach($invoice->products as $products)
                    <tr>
                        @if($products->delivered_quantity > 0)
                            <td>{{ $i++ }}</td>
                            <td class="text-left">{{ $products->form_name }} {{ $products->commercial_name }}({{ $products->box_size }} Pcs)</td>
                            <td>{{ number_format($products->mrp,2) }}</td>
                            <td>{{ $products->delivered_quantity }}</td>
                            <td>{{ number_format($products->delivered_quantity * $products->mrp,2) }}</td>
                            <td>{{ number_format($products->delivered_quantity * $products->discount_amount,2) }}</td>
                            <td>{{ number_format($products->delivered_quantity * $products->sale_price,2) }}</td>
                        @endif
                    </tr>
                @endforeach
                <tr>
                    <td colspan="3" class="text-right"><strong>Total</strong></td>
                    <td class="text-center"><strong>{{ $invoice->total_quantity }}</strong></td>
                    <td><strong>{{ number_format($invoice->total_mrp,2) }}</strong></td>
                    <td><strong>{{ number_format($invoice->total_discount_amount,2) }}</strong></td>
                    <td><strong>{{ number_format($invoice->total_mrp - $invoice->total_discount_amount,2) }}</strong></td>
                </tr>
            </tbody>
        </table>
    
        <!-- Delivery Info -->
        
        <div class="delivery-table-wrapper">
            <h4 style="margin: 8px 0 3px; font-size: 20px;"><b>Delivery Details</b></h4>
            <table class="delivery-table">
            <tr>
                <td>Shop Name</td>
                <td>{{ $invoice->customer_info->shop_name }}</td>
            </tr>
            <tr>
                <td>Phone</td>
                <td>{{ $invoice->phone }}</td>
            </tr>
            <tr>
                @if($invoice->customer_info->zone != null)
                    <td>Zone</td>
                    <td>{{$invoice->customer_info->zone->zone_name }}</td>
                @else
                <td>Zone</td>
                    <td>N/A</td>
                @endif
            </tr>
             <tr>
                @if($invoice->customer_info->area != null)
                    <td>Area</td>
                    <td>{{$invoice->customer_info->area->area_name }}</td>
                @else
                    <td>Area</td>
                    <td>N/A</td>
                @endif
            </tr>
            <tr>
                <td>Address</td>
                <td>{{ $invoice->customer_info->shop_address }}</td>
            </tr>
            <tr>
                <td>Delivery Man</td>
                <td>{{$invoice->delivery->name ?? "NOT ASSIGNED"}}({{$invoice->delivery->phone ?? "NOT ASSIGNED"}})</td>
            </tr>
    </table>
        </div>
    
    
        <!-- Totals -->
        <table class="totals-table">
            <tr><td><strong>Total MRP:</strong></td><td>{{  number_format($invoice->total_mrp,2) }}</td></tr>
            <tr><td><strong>Total Discount:</strong></td><td>{{  number_format($invoice->total_discount_amount,2) }}</td></tr>
            <tr><td><strong>Total:</strong></td><td>{{  number_format($invoice->total_mrp - $invoice->total_discount_amount,2) }}</td></tr>
            <tr><td><strong>Special Dis ({{  number_format($invoice->addi_discount,2) }}%):</strong></td><td>{{  number_format($invoice->addi_discount_amount,2) }}</td></tr>
            <tr><td><strong>(+/-) Round:</strong></td><td>{{  number_format($invoice->delivered_amount_after_round - $invoice->delivered_amount_after_discount,2) }}</td></tr>
            <tr><td><strong>Net Payable:</strong></td><td><strong>{{  number_format($invoice->delivered_amount_after_round,2) }}</strong></td></tr>
        </table>
    
        <!-- Footer -->
        <div class="footer-section">
            <ol>
                <li>দয়া করে মূল্য পরিশোধ করে পণ্য গ্রহণ করুন।</li>
                <li>কোনো প্রোডাক্ট রিটার্ন করলে কোনো ধরনের অফার প্রযোজ্য হবে না।</li>
                <li>আমাদের পক্ষ থেকে কোনো সমস্যা থাকলে আমরা সমাধান করে দিবো।</li>
                <li>ডেলিভারি সম্পর্কিত কোনো অভিযোগ বা পরামর্শ থাকলে এই নম্বরে (01602969809) এ যোগাযোগ করুন</li>
            </ol>
        </div>
    </div>
</div>
    @endif
@endforeach
@endsection

