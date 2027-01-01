@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="stock-index"] thead th {
        background-color: #145b60 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="stock-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="stock-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="stock-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <style>
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #27759c !important;
            border: 1px solid #27759c !important;
        }

        .border-right {
            border-right: 2px solid #f1556c !important;
        }
    </style>
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <h4 class="m-0" style="display: inline">Stock List</h4>
                    <form action="{{ route('admin.stock.download') }}" method="post" class="float-right">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">
                            Download
                        </button>
                    </form>
                </div>
                <div class="col-md-5 d-flex justify-content-center">
                    <h4 class="text-danger px-2 d-inline border-right">Total<span class="m-1">{{ $totalStockValue }}
                        </span> Tk</h4>
                    <h4 class="text-danger px-2 d-inline">Page Total<span class="total ml-1 mr-1">0 </span> Tk</h4>
                </div>
                <div class="col-md-5 d-flex">
                    <select class="form-control {{ $errors->has('product_generics_id') ? 'is-invalid' : '' }}"
                        name="product_generics_id" id="product_generics_id" multiple="multiple"></select>
                    <select class="form-control {{ $errors->has('manufacturing_company_id') ? 'is-invalid' : '' }}"
                        name="manufacturing_company_id" id="manufacturing_company_id" multiple="multiple"></select>
                </div>
            </div>

        </div>

        <div class="card-body">
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-stock" data-ui-grid="stock-index">
                <thead>
                    <tr>
                        <th>Product ID</th>
                        <th>Product Name</th>
                        <th>Purchase Date</th>
                        <th>Previous Purchase Price</th>
                        <th>Quantity</th>
                        <!--<th>Unit Price</th>-->
                        <!--<th>Stock Value</th>-->
                    </tr>
                </thead>
            </table>
        </div>
    </div>
    <div class="modal fade" id="commonModal" tabindex="-1" role="dialog" aria-labelledby="commonModalTitle"
        data-bs-backdrop="static"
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

            $('.datatable-stock thead th').each(function() {
                var title = $(this).text();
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

            var table = $('.datatable-stock').DataTable({
                // buttons: [],
                columnDefs: [{
                    targets: 0
                }],
                select: [],
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.stock.index') }}",
                    data: function(d) {
                        d.product_generics_id = $('#product_generics_id').val();
                        d.manufacturing_company_id = $('#manufacturing_company_id').val();
                    }
                },
                columns: [{
                        data: 'product_id'
                    },
                    {
                        data: 'product_name'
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
                    // @can('stock_edit')
                    //     {
                    //         data: null,
                    //         render: (data) => {
                    //             return data.unite_price +
                    //                 '<button data-toggle="modal" data-target="#commonModal" data-product_id="' +
                    //                 data.product_id +
                    //                 '" data-id="' + data.id +
                    //                 '" class="openModal ml-2 btn btn-xs btn-outline-danger"><i class="fa fa-pencil-alt"></i></button>';
                    //         },
                    //         searchable: false
                    //     },
                    // @else
                    //     {
                    //         data: null,
                    //         render: (data) => {
                    //             return data.unite_price;
                    //         },
                    //         searchable: false
                    //     },
                    // @endcan {
                    //     data: null,
                    //     searchable: false,
                    //     render: function(data) {
                    //         return (data.quantity * data.unite_price).toFixed(2);
                    //     }
                    // }
                ],
                ordering: false,
                lengthMenu: [50,100,200,{label:'All', value: -1}],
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
