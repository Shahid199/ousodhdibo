@extends('layouts.admin')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
.dt-loader-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.7);
    z-index: 100;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 1.5rem;
    display: none;
}
</style>
@section('content')
    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h4 class="m-0">{{ trans('cruds.customer.title_singular') }} {{ trans('global.list') }}</h4>
                    <br><br>
                    <button id="toggleSerial" class="btn btn-primary">Sort By ID</button>
                </div>
                <div class="col-lg-6">
                    @can('customer_create')
                        <a class="btn btn-sm btn-success float-right"  href="{{ route('admin.customers.create') }}">
                            {{ trans('global.add') }} {{ trans('cruds.customer.title_singular') }}
                        </a>
                    @endcan
                     @can('product_show_permission')
                        <a class="btn btn-sm btn-danger float-right" style="margin-right: 20px;" href="{{ route('admin.customers.product_show') }}">
                            View Product To Customer
                        </a>
                    @endcan
                    
                </div>
                <div class="col-lg-12">
                    
                </div>

            </div>
        </div>

        <div class="card-body">
            <div class="dt-loader-overlay" id="tableLoader">Loading...</div>
            <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Customer">
                <thead>
                    <tr>
                        <th>Customer ID</th>
                        <th>Shop Name</th>
                        <th>Shop Address</th>
                        <th>Zone Name</th>
                        <th>Mobile</th>
                        <th>Contact Person</th>
                        <th>Registered By</th>
                        <th>Status</th>
                        <th></th>
                        <th>usermac</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection
@section('scripts')
    @parent
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(function() {

            let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
            @can('customer_delete')
                let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
                let deleteButton = {
                    text: deleteButtonTrans,
                    url: "{{ route('admin.customers.massDestroy') }}",
                    className: 'btn-danger',
                    action: function(e, dt, node, config) {
                        var ids = $.map(dt.rows({
                            selected: true
                        }).data(), function(entry) {
                            return entry.id
                        });

                        if (ids.length === 0) {
                            alert('{{ trans('global.datatables.zero_selected') }}')

                            return
                        }

                        if (confirm('{{ trans('global.areYouSure') }}')) {
                            $.ajax({
                                    headers: {
                                        'x-csrf-token': _token
                                    },
                                    method: 'POST',
                                    url: config.url,
                                    data: {
                                        ids: ids,
                                        _method: 'DELETE'
                                    }
                                })
                                .done(function() {
                                    location.reload()
                                })
                        }
                    }
                }
                // dtButtons.push(deleteButton)
            @endcan

            $('.datatable-Customer thead th').each(function() {
                var title = $(this).text();
                if (title == 'usermac') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="usermac" placeholder="usermac" ></select>'
                        );
                }
                if (title == 'Customer ID') {
                    $(this).html(
                        ' <input type="text" class="form-control customer_id" name="customer_id" style="width: 80px" value="" placeholder="C ID"/>'
                        );
                }
                if (title == 'Shop Address') {
                    $(this).html(
                        ' <input type="text" class="form-control shop_address" name="shop_address" value="" placeholder="Shop Address"/>'
                        );
                }
                if (title == 'Zone Name') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="zone_id" placeholder="Zone" multiple="multiple" ></select>'
                        );
                }
                if (title == 'Mobile') {
                    $(this).html(
                        ' <input type="text" class="form-control mobile_no" name="mobile_no" value="" placeholder="Mobile No"/>'
                        );
                }
                if (title == 'Contact Person') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="contact_person" placeholder="Contact Person"  ></select>'
                        );
                }
                if (title == 'Registered By') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="registered_by" placeholder="Registered By"></select>'
                        );
                }
                if (title == 'Status') {
                    $(this).html(
                        ' <select type="text" class="form-control" id="status" placeholder="Status"></select>'
                        );
                }
                if (title == 'Shop Name') {
                    $(this).html(
                    ' <input type="text" class="form-control shop" placeholder="Shop Name" />');
                }

            });
            $("#usermac").select2({
                placeholder: "usermac",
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
            $("#contact_person").select2({
                placeholder: "Contact person",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/contact_person') }}',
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
            $("#registered_by").select2({
                placeholder: "Registered by",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/contact_person') }}',
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': _token
                    },
                    processResults: function(data) {
                        data.push({
                            id: 'Registered From App',
                            text: "Registered From App"
                        })
                        return {
                            results: data
                        };
                    }
                }
            });

            $("#zone_id").select2({
                placeholder: "Select Zone",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/zone') }}',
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

            $("#status").select2({
                placeholder: "Status",
                allowClear: true,
                ajax: {
                    url: '{{ url('ajax/customer_status') }}',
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
            let serialMode = false;
            let dtOverrideGlobals = {
                buttons: dtButtons,
                scrollY: '700px',
                scrollCollapse: true,
                scroller: true,
                processing: true,
                serverSide: true,
                retrieve: true,
                ordering: true,
                order: [[7, "desc"]],
                columnDefs: [
                {
                    orderable: true,
                    className: '',
                     targets: [7]
                },
                {
                    targets: [1,2,3,4,5,6,8], // disable status & actions columns
                    orderable: false
                }
                ],
                select: [],
                ajax: 
                {
                    url:"{{ route('admin.customers.index') }}",
                    data: function (d) {
                        d.serial_mode = serialMode;
                    }
                },
                columns: [{
                        data: 'id',
                        name: 'id',
                        width: "20%"
                    },
                    {
                        data: 'shop_name',
                        name: 'shop_name',
                        width: "20%"
                    },
                    {
                        data: 'shop_address',
                        name: 'shop_address',
                        width: "20%"
                    },
                    {
                        data: 'zone',
                        name: 'zone',
                        width: "30%",
                        render: function (data, type, row, meta) {
                            if (!data || data.trim() === '') {
                                // Add a unique ID to each dropdown so Select2 can initialize it later
                                return `<select class="zone-select" data-id="${row.id}" id="zone-${row.id}" style="width: 100%">
                                            <option value="">Select Area</option>
                                        </select>`;
                            }
                            return data;
                    }
                    },
                    // {
                    //     data: 'zone',
                    //     name: 'zone',
                    //     width: "20%"
                    // },
                    {
                        data: 'mobile',
                        name: 'mobile',
                        width: "20%"
                    },
                    {
                        data: 'contact_person',
                        name: 'contact_person',
                        width: "20%"
                    },
                    {
                        data: 'register_by_name',
                        name: 'register_by.name',
                        width: "20%"
                    },
                    {
                        data: 'status',
                        name: 'status',
                        width: "20%"
                    },
                    // {
                    //     data: 'status',
                    //     name: 'status',
                    //     orderable: true,
                    //     render: function (data, type, row, meta) {
                    //         if (serialMode) {
                    //             return meta.row + meta.settings._iDisplayStart + 1;
                    //         }
                    //         return data;
                    //     }
                    // },
                    {
                        data: 'actions',
                        name: '{{ trans('global.actions') }}',
                        width: "20%"
                    },
                    {
                        data: 'usermac',
                        name: 'usermac',
                        orderable: false,
                        searchable: false
                    }
                ],
                pageLength: 300
            };
            let table = $('.datatable-Customer').DataTable(dtOverrideGlobals);
            table.on('draw', function () {
                $('.zone-select').each(function () {
                    const select = $(this);
                    const customerId = select.data('id');
            
                    select.select2({
                        width: '100%',
                        placeholder: 'Select Area',
                        // dropdownParent: $('#myDataTableWrapper'), // change this if needed
                        ajax: {
                            url: "{{ route('admin.areas.list') }}", // backend endpoint
                            dataType: 'json',
                            delay: 250,
                            processResults: function (data) {
                                return {
                                    results: data.map(function (area) {
                                        return { id: area.id, text: area.area_name };
                                    })
                                };
                            },
                            cache: true
                        }
                    });
            
                    // on change - update zone via AJAX
                    select.on('change', function () {
                        const selectedArea = $(this).val();
                        $('#tableLoader').show();
                        $.ajax({
                            url: `areas/customer_area_update`,
                            method: 'POST',
                            data: {
                                _token: '{{ csrf_token() }}',
                                area_id: selectedArea,
                                customer_id:customerId
                            },
                            success: function () {
                                table.ajax.reload(function () {
                                    $('#tableLoader').hide();
                                });
                            }
                        });
                    });
                });
            });
            $('.button-menu-mobile').on('click', function(e) {
                $($.fn.dataTable.tables(true)).DataTable()
                    .columns.adjust();
            });
            
            $('#toggleSerial').on('click', function () {
                serialMode = !serialMode;
                $('#tableLoader').show();
                if (serialMode) {
                    // Sort by ID ascending
                    table.order([0, 'asc']).ajax.reload(function () {
                        $('#tableLoader').hide();
                    });
                } else {
                    // Sort by status descending (default)
                    table.order([7, 'desc']).ajax.reload(function () {
                        $('#tableLoader').hide();
                    });
                }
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




            $(document).on('click', '.btn-status', function(e) {
                e.preventDefault();
                var status = $(this).attr('data-status');
                var id = $(this).attr('data-id');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.customers.status') }}",
                    data: {
                        'status': status,
                        'id': id,
                        '_token': _token
                    },
                    success: function(response) {
                        table.ajax.reload();
                    }
                });
            });
            $(document).on("click", ".status-update", function() {
                // const id = $(this).val();
                const id = table.row($(this).closest('tr')).data().id;
                console.log(id);
                const status = $(this).attr('data-status');
                $.ajax({
                    type: "post",
                    url: "{{ route('admin.customers.updatemacstatus') }}",
                    headers: {
                        'x-csrf-token': _token
                    },
                    data: {
                        'status': status,
                        'id': id,
                        "_token": "{{ csrf_token() }}",
                    },
                    success: function(response) {
                        toastr.success("Successfully Updated MAC Status !!");
                        table.ajax.reload();
                    }
                });
            });

        });
    </script>

    <script>
        Dropzone.options.photoDropzone = {
            url: '{{ route('admin.customers.storeMedia') }}',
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
                $('form').append('<input type="hidden" id="photo" name="photo" value="' + response.name + '">')
            },
            removedfile: function(file) {
                file.previewElement.remove()
                if (file.status !== 'error') {
                    $('form').find('input[name="photo"]').remove()
                    this.options.maxFiles = this.options.maxFiles + 1
                }
            },
            init: function() {
                @if (isset($customer) && $customer->photo)
                    var file = {!! json_encode($customer->photo) !!}
                    this.options.addedfile.call(this, file)
                    this.options.thumbnail.call(this, file, file.preview ?? file.preview_url)
                    file.previewElement.classList.add('dz-complete')
                    $('form').append('<input type="hidden" name="photo" id="photo" value="' + file.file_name + '">')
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
