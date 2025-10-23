@extends('layouts.admin')
@section('content')
    <style>
        .select2-container--default .select2-selection--single{
            overflow: hidden;
        }
    </style>
    <div class="row">
        <div class="col-6">
            <div class="card m-auto">
                <div class="card-header">
                    First Product
                </div>
                <div class="card-body">
                    <select class="form-control {{ $errors->has('shop') ? 'is-invalid' : '' }} product_id" name="product_id" id="first_product"></select>
                    <div class="firstProductDetails mt-4"></div>
                </div>

            </div>
        </div>
        <div class="col-6">
            <div class="card m-auto">
                <div class="card-header">
                    Second Product
                </div>
                <div class="card-body">
                    <select class="form-control {{ $errors->has('shop') ? 'is-invalid' : '' }} product_id" name="product_id" id="second_product"></select>
                    <div class="secondProductDetails mt-4"></div>
                </div>
            </div>
        </div>
        <div class="col-12 pt-4">
            <button id="marge" class="btn btn-success btn-block">Marge Product</button>
        </div>
    </div>




@endsection

@section('scripts')

        <script>
            $(function () {

                $("#first_product").select2({
                    placeholder: "Select First Product",
                    allowClear: true,
                    escapeMarkup: function(markup) {
                        return markup;
                    },
                    templateResult: function(data) {
                        return data.text;
                    },
                    ajax: {
                        url: '{{ url('ajax/products') }}',
                        type: "POST",
                        headers: {
                            'X-CSRF-TOKEN': _token
                        },
                        processResults: function (data) {
                            return {
                                results: data
                            };
                        }
                    }
                }).trigger("change").on("select2:select", function (e) {
                    $(".firstProductDetails").prepend(
                        '<table class="table table-bordered table-striped"> <tbody> ' +
                        '<tr> <th> Code </th> <td> '+e.params.data.id+' </td> </tr> ' +
                        '<tr> <th> Commercial Name </th> <td> '+e.params.data.commercial_name+' </td> </tr> ' +
                        '<tr> <th> Strength(mg/ml e.t.c.) </th> <td> '+e.params.data.strength+' </td> </tr> ' +
                        '<tr> <th> Manufacturing Company </th> <td> ABC Pharmaceuticals </td> </tr> ' +
                        '<tr> <th> Box size </th> <td> '+e.params.data.box_size+' </td> </tr> ' +
                        '<tr> <th> Product Forms </th><td> '+e.params.data.product_forms+' </td> </tr> ' +
                        '<tr> <th> Product Generics </th><td> '+e.params.data.product_generics+' </td> </tr> ' +
                        '<tr> <th> Price </th> <td> '+e.params.data.mrp+' </td> </tr> ' +
                        '<tr> <th> Sale Price </th> <td> '+e.params.data.sale_price+' </td> </tr> ' +
                        '<tr> <th> Discount </th> <td> '+e.params.data.discount+' </td> </tr> ' +
                        '<tr> <th> Unit Type </th> <td> '+e.params.data.unit_type+' </td> </tr> ' +
                        '</tbody> </table><input type="radio" name="marge_product" class="marge_product" value="'+e.params.data.id+'"> Keep This Product' );
                });

                $("#second_product").select2({
                    placeholder: "Select Second Product",
                    allowClear: true,
                    escapeMarkup: function(markup) {
                        return markup;
                    },
                    templateResult: function(data) {
                        return data.text;
                    },
                    ajax: {
                        url: '{{ url('ajax/products') }}',
                        type: "POST",
                        headers: {
                            'X-CSRF-TOKEN': _token
                        },
                        processResults: function (data) {
                            return {
                                results: data
                            };
                        }
                    }
                }).trigger("change").on("select2:select", function (e) {
                    $(".secondProductDetails").prepend(
                        '<table class="table table-bordered table-striped"> <tbody> ' +
                        '<tr> <th> Code </th> <td> '+e.params.data.id+' </td> </tr> ' +
                        '<tr> <th> Commercial Name </th> <td> '+e.params.data.commercial_name+' </td> </tr> ' +
                        '<tr> <th> Strength(mg/ml e.t.c.) </th> <td> '+e.params.data.strength+' </td> </tr> ' +
                        '<tr> <th> Manufacturing Company </th> <td> ABC Pharmaceuticals </td> </tr> ' +
                        '<tr> <th> Box size </th> <td> '+e.params.data.box_size+' </td> </tr> ' +
                        '<tr> <th> Product Forms </th><td> '+e.params.data.product_forms+' </td> </tr> ' +
                        '<tr> <th> Product Generics </th><td> '+e.params.data.product_generics+' </td> </tr> ' +
                        '<tr> <th> Price </th> <td> '+e.params.data.mrp+' </td> </tr> ' +
                        '<tr> <th> Sale Price </th> <td> '+e.params.data.sale_price+' </td> </tr> ' +
                        '<tr> <th> Discount </th> <td> '+e.params.data.discount+' </td> </tr> ' +
                        '<tr> <th> Unit Type </th> <td> '+e.params.data.unit_type+' </td> </tr> ' +
                        '</tbody> </table><input type="radio" name="marge_product" class="marge_product" value="'+e.params.data.id+'"> Keep This Product' );
                });

                $('#marge').click(function (){
                    let first_product = $('#first_product').val();
                    let second_product = $('#second_product').val();
                    let marge_product = $("input[name='marge_product']:checked").val();

                    console.log(first_product,second_product,marge_product)


                    $.ajax({
                        type: "POST",
                        url: '{{ url('admin/products/marge_product') }}',
                        data: {
                            'first_product': first_product,
                            'second_product': second_product,
                            'marge_product': marge_product,
                            '_token': '{{ csrf_token() }}'
                        },
                        success: function (response) {
                            if (response["status"] === "success") {
                                toastr.success(response["message"]);
                                window.location.href = "{{ route('admin.orders.index') }}";

                            } else {
                                toastr.error(response["message"])
                            }
                        }
                    });
                });



            });
            </script>
@endsection
