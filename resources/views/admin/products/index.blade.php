@extends('layouts.admin')
@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="products-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="products-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="products-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="products-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-6">
                    <h4 class="m-0">{{ trans('cruds.product.title_singular') }} {{ trans('global.list') }}</h4>
                </div>
                <div class="col-6">
                    <form action="{{route('admin.products.download')}}" method="post" class="float-right">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm">
                            Download All
                        </button>    
                    </form>
                    <a class="btn btn-success btn-sm float-right ml-1" href="{{ route('admin.products.create') }}">
                        <i class="fa fa-plus"></i> {{ trans('global.add') }} {{ trans('cruds.product.title_singular') }}
                    </a>
                    <a class="btn btn-success btn-sm float-right" href="{{ route('admin.products.sale_price_update_page') }}">
                        Product Price Update
                    </a>
                    &nbsp;&nbsp;&nbsp;&nbsp;
                </div>
            </div>
        </div>

        <div class="card-body">
            <table class="table table-bordered table-striped table-hover ajaxTable datatable datatable-Product" data-ui-grid="products-index">
                <thead>
                    <tr>
                        <th>SL</th>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Commercial Name</th>
                        <th>Full Name</th>
                        <th>MRP</th>
                        <th>Sale Price</th>
                        <th>Discount</th>
                        <th>Company Name</th>
                        <th>Generics</th>
                        <th>Form</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection
@section('scripts')
    @parent
    <script>
        $(function() {

            $('.datatable-Product thead th').each(function() {
                var title = $(this).text();
                if (title == 'Status') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="status" placeholder="Status" ></select>'
                        );
                }
                if (title == 'ID') {
                    $(this).html(
                        ' <input type="text" class="form-control " style="width: 80px"  id="id" name="id"  placeholder="ID" />'
                        );
                }
                if (title == 'Commercial Name') {
                    $(this).html(
                        ' <input type="text" class="form-control "  id="commercial_name" name="commercial_name"  placeholder="Commercial Name" />'
                        );
                }

                if (title == 'Company Name') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="manufacturing_company_id" placeholder="Company Name" ></select>'
                        );
                }

                if (title == 'Generics') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="product_generics_id" placeholder="Generics" ></select>'
                        );
                }

                if (title == 'Form') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="product_forms_id" placeholder="Form" ></select>'
                        );
                }

            });


            $("#manufacturing_company_id").select2({
                placeholder: "Manufacturing Company",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/manufacturingCompany') }}',
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                }
            });

            $("#product_forms_id").select2({
                placeholder: "Product Forms",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/productForms') }}',
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                }
            });
            $("#product_generics_id").select2({
                placeholder: "Product Generics",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/productGenerics') }}',
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}"
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                }
            });


            $("#status").select2({
                placeholder: "Status",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/product-status') }}',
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
            });

            {{-- $(document).on('click', '.btn-status', function(e) { --}}
            {{--    e.preventDefault(); --}}
            {{--    var status = $(this).attr('data-status'); --}}
            {{--    var id = $(this).attr('data-id'); --}}
            {{--    $.ajax({ --}}
            {{--        type: "post", --}}
            {{--        url: "{{ route('admin.invoice.status') }}", --}}
            {{--        data: { --}}
            {{--            'status': status, --}}
            {{--            'id': id, --}}
            {{--            '_token': _token --}}
            {{--        }, --}}
            {{--        success: function(response) { --}}
            {{--            table.ajax.reload(); --}}
            {{--        } --}}
            {{--    }); --}}
            {{-- }); --}}


            let dtOverrideGlobals = {
                buttons: [],
                processing: true,
                serverSide: true,
                retrieve: true,
                ordering: false,
                ajax: "{{ route('admin.products.index') }}",
                columns: [{
                        data: 'placeholder',
                        name: 'placeholder',
                        render: function(data, type, row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        }
                    },
                    {
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'photo',
                        name: 'photo',
                        sortable: false,
                        searchable: false
                    },
                    {
                        data: 'commercial_name',
                        name: 'commercial_name'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'mrp',
                        name: 'mrp'
                    },
                    {
                        data: 'sale_price',
                        name: 'sale_price'
                    },
                    {
                        data: 'discount',
                        name: 'discount'
                    },
                    {
                        data: 'manufacturing_company_name',
                        name: 'manufacturing_company.name'
                    },
                    {
                        data: 'product_generics_name',
                        name: 'product_generics.name'
                    },
                    {
                        data: 'product_forms_name',
                        name: 'product_forms.name'
                    },

                    {
                        data: 'status',
                        name: 'status'
                    },

                    {
                        data: 'actions',
                        name: '{{ trans('global.actions') }}',
                        searchable: false
                    }
                ],
                orderCellsTop: true,
                order: [
                    [1, 'desc']
                ],
                pageLength: 100,
            };
            let table = $('.datatable-Product').DataTable(dtOverrideGlobals);
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });



            table.columns().every(function() {
                var table = this;
                $('input', this.header()).on('keyup change', function() {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });
                $('select', this.header()).on('change', function() {
                    if (table.search() !== this.value) {
                        table.search(this.value).draw();
                    }
                });
            });



            $(document).on("click", ".status-update", function() {
                const id = $(this).val();
                const status = $(this).attr('data-status');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.products.status') }}",
                    headers: {
                        'x-csrf-token': _token
                    },
                    data: {
                        'status': status,
                        'id': id,
                        "_token": "{{ csrf_token() }}",
                    },
                    success: function(response) {
                        toastr.success("Successfully Updated Product Status !!");
                        table.ajax.reload();
                    }
                });
            });

        });
    </script>

    <script>
        Dropzone.options.photoDropzone = {
            url: '{{ route('admin.products.storeMedia') }}',
            maxFilesize: 2, // MB
            acceptedFiles: '.jpeg,.jpg,.png,.gif',
            maxFiles: 1,
            addRemoveLinks: true,
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}"
            },
            params: {
                size: 2,
                width: 4096,
                height: 4096
            },
            success: function(file, response) {
                $('form').find('input[name="photo"]').remove()
                $('form').append('<input type="hidden" name="photo" value="' + response.name + '">')
            },
            removedfile: function(file) {
                file.previewElement.remove()
                if (file.status !== 'error') {
                    $('form').find('input[name="photo"]').remove()
                    this.options.maxFiles = this.options.maxFiles + 1
                }
            },
            init: function() {
                @if (isset($product) && $product->photo)
                    var file = {!! json_encode($product->photo) !!}
                    this.options.addedfile.call(this, file)
                    this.options.thumbnail.call(this, file, file.preview ?? file.preview_url)
                    file.previewElement.classList.add('dz-complete')
                    $('form').append('<input type="hidden" name="photo" value="' + file.file_name + '">')
                    this.options.maxFiles = this.options.maxFiles - 1
                @endif
            },
            error: function(file, response) {
                if ($.type(response) === 'string') {
                    var message = response //dropzone sends it's own error messages in string
                } else {
                    var message = response.errors.file
                }
                file.previewElement.classList.add('dz-error')
                _ref = file.previewElement.querySelectorAll('[data-dz-errormessage]')
                _results = []
                for (_i = 0, _len = _ref.length; _i < _len; _i++) {
                    node = _ref[_i]
                    _results.push(node.textContent = message)
                }

                return _results
            }
        }
    </script>
@endsection
