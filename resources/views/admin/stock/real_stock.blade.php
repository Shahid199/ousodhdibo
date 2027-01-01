@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="stock-real-stock"] thead th {
        background-color: #145b60 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="stock-real-stock"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="stock-real-stock"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="stock-real-stock"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <style>
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #27759c !important;
            border: 1px solid #27759c !important;
        }
        .border-right{
            border-right: 2px solid #f1556c !important;
        }
    </style>
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <h4 class="m-0" style="display: inline">Real Stock List</h4>
                    <form action="{{route('admin.real_stock.download')}}" method="post" class="float-right">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">
                            Download
                        </button>    
                    </form>
                </div>
                <div class="col-md-5 d-flex justify-content-center">
                    <h4 class="text-danger px-2 d-inline border-right">Total<span class="m-1">{{$totalStockValue}} </span> Tk</h4>
                    <h4 class="text-danger px-2 d-inline">Page Total<span class="total ml-1 mr-1">0 </span> Tk</h4>
                </div>
                <div class="col-md-5 d-flex">
                    <select class="form-control {{ $errors->has('product_generics_id') ? 'is-invalid' : '' }}"
                        name="product_generics_id" id="product_generics_id" multiple="multiple"></select>
                    <select class="form-control {{ $errors->has('manufacturing_company_id') ? 'is-invalid' : '' }}"
                        name="manufacturing_company_id" id="manufacturing_company_id"multiple="multiple"></select>
                </div>
            </div>

        </div>

        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-real-stock" data-ui-grid="stock-real-stock">
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Purchase Date</th>
                        <th>Previous Purchase Price</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Stock Value</th>
                        <th>Sale Price</th>
                        <th>Status</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
    <div class="modal fade" id="commonModal" tabindex="-1" role="dialog" aria-labelledby="commonModalTitle" data-bs-backdrop="static"
        aria-hidden="true">
        <div class="modal-dialog  modal-dialog-centered" role="document" id="commonModalBody">

        </div>
    </div>
@endsection
@section('scripts')
    @parent
    <script src="{{ asset('/js/app.js') }}"></script>
    <script>
        $(document).on("click", ".openModal", function(e) {
            const pid = e.currentTarget.dataset.product_id;
            let route = "{{ route('ajax.render_modal') }}?product_id=" + pid + "&id=" + e.currentTarget.dataset.id;
            axios.get(route)
                .then(({
                    data
                }) => {
                    $("#commonModalBody").html(data);
                })
        });
        $(document).ready(function() {
            
            $('.datatable-real-stock thead th').each(function() {
                var title = $(this).text();
                if (title == 'Status') {
                    $(this).html(
                        '<select type="text" class="form-control status" id="status" name="status" ><option value="All">All</option><option value="Active">Active</option><option value="Inactive">Inactive</option></select>'
                    );
                    $(".status").select2();
                }
                if (title == 'Sale Price') {
                    $(this).html(
                        ' <input type="text" class="form-control sale_price" name="sale_price" placeholder="Sale Price" />'
                    );
                }
                
                if (title == 'Product ID') {
                    $(this).html(
                        ' <input type="text" class="form-control product_id" name="product_id" placeholder="Product ID" />'
                    );
                }
                if (title == 'Product Name') {
                    $(this).html(
                        ' <input type="text" class="form-control product_name" name="product_name" placeholder="Product Commercial Name" />'
                    );
                }
                if (title == 'Quantity') {
                    $(this).html(
                        '<select type="text" class="form-control quantity" id="quantity" name="quantity" ><option>All</option><option value="1">Positive</option><option value="0">Zero</option><option value="-1">Negative</option></select>'
                    );
                    $(".quantity").select2();
                }
            });

            var table = $('.datatable-real-stock').DataTable({
                // buttons: [],
                columnDefs: [{
                    targets: 0
                }],
                select: [],
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.real_stock.index') }}",
                    data: function(d) {
                        d.product_generics_id = $('#product_generics_id').val();
                        d.manufacturing_company_id = $('#manufacturing_company_id').val();
                    }
                },
                columns: [{
                        data: 'product_id',
                          render: function (data, type, row) {
                                return ` <a href="products/${data}/edit" target="_blank" rel="nofollow" style="font-weight: bold; color: green;font-size: 18px;">${data}</a>`;
                        }
                    },
                    {
                        data: 'product_name',
                          render: function (data, type, row) {
                                return ` <a href="#" style="color: black;font-size: 14px;">${data}</a>`;
                        }
                    },
                    {
                        data: 'purchase_date',
                        searchable: false
                    },
                    {
                        data: 'latest_purchase_price',
                        searchable: false
                    },
                    {
                        data: 'quantity'
                    },
                    {
                        data: null,
                        render: (data) => {
                            return data.unite_price;
                        },
                        searchable: false
                    },
                    {
                        data: null,
                        searchable: false,
                        render: function(data) {
                            return (data.quantity * data.unite_price).toFixed(2);
                        }
                    },
                    {
                        data: 'sale_price'
                    },
                    {
                        data: 'status'
                    },
                ],
                ordering: false,
                pageLength: 100,
                footerCallback: function(row, data, start, end, display) {
                    var api = this.api();
                    var numRows = api.rows().count();

                    var intVal = function(i) {
                        return typeof i === "string" ? i.replace(/[\$,]/g, "") * 1 : typeof i ===
                            "number" ? i : 0;
                    };

                    // console.log(data);
                    // pageTotal = api.column(5).data().reduce(function (a, b) {
                    //     return +intVal(a) + +intVal(b);
                    // }, 0);

                    // quantity = api.column(4).data().reduce(function (a, b) {
                    //     return +intVal(a) + +intVal(b);
                    // }, 0);
                    pageTotal = data.filter(f => f.unite_price > 0 && f.quantity > 0).map(d =>
                        parseFloat(d.unite_price * d.quantity)).reduce((acc, curr) => acc + curr, 0);

                    $('.total').empty().append((pageTotal).toFixed(2));

                },
            });

            $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });

            $("#manufacturing_company_id").select2({
                placeholder: "Select a Manufacturing Company",
                ajax: {
                    url: "{{ url('ajax/manufacturingCompany') }}",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': _token
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                }
            }).on("select2:select", function(e) {
                table.ajax.reload();
            }).on("select2:unselecting", function(e) {
                table.ajax.reload();
            });

            $("#product_generics_id").select2({
                placeholder: "Select a Generic Name",
                ajax: {
                    url: "{{ url('ajax/productGenerics') }}",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': _token
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                },
                insertTag: function(data, tag) {
                    data.push(tag);
                }
            }).on("select2:select", function(e) {
                table.ajax.reload();
            }).on("select2:unselecting", function(e) {
                table.ajax.reload();
            });


            //

            table.columns().every(function() {
                var table = this;
                $('input', this.header()).on('keyup change', function() {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });
                $('select', this.header()).on('keyup change', function() {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });
            });

            $(document).on('click', 'span.select2-selection__choice__remove', function() {
                table.ajax.reload();
            })
        });
    </script>
@endsection
