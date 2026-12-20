<div class="table-responsive">
    <table class="table table-striped productTable table-sm text-nowrap">
    <thead>
        <tr>
            <th>SL</th>
            <th>Product</th>
            <th>Product Id</th>
            <th>Qty</th>
            <th>Free</th>
            <th>Total Qty</th>
            <th>TP</th>
            <th>Total TP</th>
            <th>VAT %</th>
            <th>VAT Amt</th>
            <th>R Disc %</th>
            <th>R Disc Amt</th>
            <th>Net</th>
            <th>S Disc %</th>
            <th>S Disc Amt</th>
            <th>Pree Month Disc</th>
            <th>TK Disc</th>
            <th>Final</th>
            <th>Purchase Price</th>
        </tr>
    </thead>
    <tbody>
    @foreach($purchase->products as $key => $row)
        <tr data-row="{{ $row->id }}">
            <td>{{ $key+1 }}</td>
            <td>
                {{ $row->product->product_forms->name }}
                {{ $row->product->commercial_name }}
            </td>
            <td>
                <input type="number"
                       class="form-control form-control-sm editable"
                       data-id="{{ $row->id }}"
                       data-field="{{ $row->product_id }}"
                       value="{{ $row->product_id }}"
                       style="width:90px">
            </td>
            @foreach([
                'quantity','free_quantity','total_quantity',
                'tp','total_tp',
                'vat_per','vat_amount',
                'rdisc_per','rdisc_amount',
                'net_value',
                'sdisc_per','sdisc_amount',
                'mpodisc_amount',
                'tk_dis_amount',
                'final_amount',
                'purchase_price'
            ] as $field)

            <td>
                <input type="number"
                       step="0.01"
                       class="form-control form-control-sm editable"
                       data-id="{{ $row->id }}"
                       data-field="{{ $field }}"
                       value="{{ $row->$field }}"
                       style="width:90px">
            </td>

            @endforeach
        </tr>
    @endforeach
    </tbody>
</table>
</div>
