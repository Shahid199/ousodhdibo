@extends('layouts.admin')

@section('styles')
<style>
    .table td,
    .table th {
        vertical-align: middle;
        white-space: nowrap;
    }

    .form-control {
        min-width: 100px;
    }

    .loading {
        opacity: .5;
        pointer-events: none;
    }
</style>
@endsection

@section('content')

<div class="card">

    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="mb-0">Product Sale Price Update</h4>

        <button class="btn btn-success" id="updateBtn">
            Update All
        </button>
    </div>

    <div class="card-body">

        <!-- ================= FILTER ================= -->

        <div class="row mb-3">

            <div class="col-md-4">
                <label>Company</label>

                <select id="company_id" class="form-control">
                    <option value="">Select Company</option>

                    @foreach($companies as $company)
                        <option value="{{ $company->id }}">
                            {{ $company->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100" id="loadProducts">
                    Load Products
                </button>
            </div>

        </div>

        <!-- ================= TABLE ================= -->

        <div class="table-responsive">

            <table class="table table-bordered table-striped" id="productTable">

                <thead>

                    <tr>
                        <th width="50">SL</th>
                        <th>Product</th>
                        <th width="80">Unit Price</th>
                        <th width="120">MRP</th>
                        <th width="120">Sale Price</th>
                        <th width="120">Discount</th>
                    </tr>

                </thead>

                <tbody>

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection

@section('scripts')

<script>

$(document).ready(function () {

    /*
    ========================================
    LOAD PRODUCTS
    ========================================
    */

    $('#loadProducts').on('click', function () {

        let company_id = $('#company_id').val();

        if (!company_id) {
            alert('Please select company');
            return;
        }

        $('#productTable tbody').html(`
            <tr>
                <td colspan="6" class="text-center">
                    Loading...
                </td>
            </tr>
        `);

        $.ajax({

            url: "{{ route('admin.products.load_company_products') }}",
            type: "GET",

            data: {
                company_id: company_id
            },

            success: function (res) {

                let html = '';

                if (res.data.length === 0) {

                    html += `
                        <tr>
                            <td colspan="6" class="text-center">
                                No product found
                            </td>
                        </tr>
                    `;

                } else {

                    $.each(res.data, function (index, item) {

                        html += `
                            <tr>

                                <td>
                                    ${index + 1}
                                </td>

                                <td>
                                    ${item.name}
                                </td>
                                <td>
                                  ${item.unite_price}
                                </td>

                                <td>

                                    <input 
                                        type="number"
                                        step="0.01"
                                        class="form-control mrp"
                                        value="${item.mrp}"
                                        data-id="${item.id}"
                                    >

                                </td>

                                <td>

                                    <input 
                                        type="number"
                                        step="0.01"
                                        class="form-control sale_price"
                                        value="${item.sale_price}"
                                        data-id="${item.id}"
                                    >

                                </td>

                                <td>

                                    <input 
                                        type="number"
                                        step="0.01"
                                        class="form-control discount"
                                        value="${item.discount ?? 0}"
                                        data-id="${item.id}"
                                    >

                                </td>

                            </tr>
                        `;
                    });
                }

                $('#productTable tbody').html(html);
            }
        });

    });

    /*
    ========================================
    UPDATE ALL PRODUCTS
    ========================================
    */

    $('#updateBtn').on('click', function () {

        let products = [];

        $('#productTable tbody tr').each(function () {

            let row = $(this);

            let id = row.find('.mrp').data('id');

            if (!id) {
                return;
            }

            products.push({

                id: id,

                mrp: row.find('.mrp').val(),

                sale_price: row.find('.sale_price').val(),

                discount: row.find('.discount').val()

            });
        });

        if (products.length === 0) {
            alert('No product found');
            return;
        }

        $('#updateBtn')
            .prop('disabled', true)
            .text('Updating...');

        $.ajax({

            url: "{{ route('admin.products.update_sale_price') }}",

            type: "POST",

            data: {
                _token: "{{ csrf_token() }}",
                products: products
            },

            success: function (res) {

                alert(res.message);

                console.log(res);

                $('#updateBtn')
                    .prop('disabled', false)
                    .text('Update All');
            },

            error: function (xhr) {

                alert('Something went wrong');

                console.log(xhr.responseText);

                $('#updateBtn')
                    .prop('disabled', false)
                    .text('Update All');
            }

        });

    });

});

</script>

@endsection