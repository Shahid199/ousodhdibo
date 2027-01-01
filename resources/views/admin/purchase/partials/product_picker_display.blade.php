<script>
    function purchaseProductName(product) {
        var parts = [product.product_forms, product.commercial_name].filter(Boolean);
        var pack = [product.box_size, product.unit_type].filter(Boolean).join(' ');
        if (pack) parts.push('(' + pack + ')');
        if (parts.length) return parts.join(' ');

        var parsed = new DOMParser().parseFromString(product.text_name || '', 'text/html');
        var name = parsed.querySelector('b');
        return name ? name.textContent.trim() : '';
    }

    function purchaseProductLabel(product) {
        var label = $('<div class="purchase-product-label"></div>');
        $('<strong></strong>').text(purchaseProductName(product)).appendTo(label);
        var status = (product.text_name || '').match(/<div[^>]*>\s*(Active|Inactive)\s*<\/div>/i);
        if (status) {
            $('<div></div>').text(status[1])
                .css('color', status[1].toLowerCase() === 'active' ? 'green' : 'red')
                .appendTo(label);
        }
        if (product.mrp != null && product.mrp !== '') {
            $('<div></div>').text('MRP: ' + product.mrp).appendTo(label);
        }
        if (product.manufacturing_company) {
            $('<div></div>').text('Company: ' + product.manufacturing_company).appendTo(label);
        }
        if (product.real_stock && product.real_stock.quantity != null) {
            $('<div></div>').text('Real Stock: ' + product.real_stock.quantity).appendTo(label);
        }
        return label;
    }
</script>
