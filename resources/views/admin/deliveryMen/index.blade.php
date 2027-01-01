@extends('layouts.admin')


@section('content')
{{-- Visual styles for this table. The legacy theme skips these rules. --}}
@if (config('visual.theme', 'brand') === 'brand')
<style>
    .brand-ui table[data-ui-grid="deliverymen-index"] thead th {
        background-color: #174779 !important;
        border-bottom: 3px solid #48a742 !important;
        color: #fff;
        padding: 10px 12px;
    }
    .brand-ui table[data-ui-grid="deliverymen-index"] tbody tr:nth-child(even) {
        background-color: #fff;
    }
    .brand-ui table[data-ui-grid="deliverymen-index"] tbody tr:nth-child(odd) {
        background-color: #f0f7fa;
    }
    .brand-ui table[data-ui-grid="deliverymen-index"] tbody tr:hover {
        background-color: #e0f2e6;
    }
</style>
@endif

@can('delivery_man_create')
<div style="margin-bottom: 10px;" class="row">
    <div class="col-lg-12">
        <a class="btn btn-success" href="{{ route('admin.delivery-men.create') }}">
            {{ trans('global.add') }} {{ trans('cruds.deliveryMan.title_singular') }}
        </a>
    </div>
</div>

@endcan
<div class="card">
    <div class="card-header">
        {{ trans('cruds.deliveryMan.title_singular') }} {{ trans('global.list') }}
    </div>

    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-DeliveryMan" data-ui-grid="deliverymen-index">
            <thead>
                <tr>
                    <th width="10">

                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.id') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.name') }}
                    </th>
                    <th>
                        Code
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.age') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.phone') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.address') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.sex') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.photo') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.nid') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.nid_photo') }}
                    </th>
                    <th>
                        {{ trans('cruds.deliveryMan.fields.cv') }}
                    </th>
                    <th>
                        status
                    </th>
                    <th>
                        &nbsp;
                    </th>
                </tr>
            </thead>
        </table>
    </div>
</div>


@endsection
@section('scripts')
@parent
<script src="{{ asset('/js/app.js') }}"></script>
<script>
    $(document).ready(function() {
    let table = $('.datatable-DeliveryMan').DataTable({
        processing: true,
        serverSide: true,
        retrieve: true,
        aaSorting: [],
        ordering: false,
        ajax: "{{ route('admin.delivery-men.index') }}",
        columns: [
            { data: 'placeholder', name: 'placeholder' },
            { data: 'id', name: 'id' },
            { data: 'name', name: 'name' },
            { data: 'code', name: 'code' },
            { data: 'age', name: 'age' },
            { data: 'phone', name: 'phone' },
            { data: 'address', name: 'address' },
            { data: 'sex', name: 'sex' },
            { data: 'photo', name: 'photo', sortable: false, searchable: false },
            { data: 'nid', name: 'nid' },
            { data: 'nid_photo', name: 'nid_photo', sortable: false, searchable: false },
            { data: 'cv', name: 'cv', sortable: false, searchable: false },
            { data: 'status', name: 'status' },
            { data: 'actions', name: '{{ trans("global.actions") }}' }
        ],
        orderCellsTop: true,
        order: [[1, 'desc']],
        pageLength: 100,
        initComplete: function () {
            $('.status-filter-container').remove();

            let statusHeader = $('.datatable-DeliveryMan thead th').eq(12);
            statusHeader.html(`
                <div class="status-filter-container">
                    <select class="form-control status-filter">
                        <option value="All">All</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            `);
            let nameHeader = $('.datatable-DeliveryMan thead th').eq(2);
                nameHeader.html(`
                    <input type="text" class="form-control name-filter" name="name" placeholder="Delv. Name" />
                `);
            let phoneHeader = $('.datatable-DeliveryMan thead th').eq(5);
                phoneHeader.html(`
                    <input type="text" class="form-control phone-filter" name="phone" placeholder="Phone" />
                `);
            let codeHeader = $('.datatable-DeliveryMan thead th').eq(3);
                codeHeader.html(`
                    <input type="text" class="form-control code-filter" name="code" placeholder="Code" />
                `);

            $(".status-filter").select2();
            $('.name-filter').on('keyup', function() {
                let table = $('.datatable-DeliveryMan').DataTable();
                table.column(2).search($(this).val()).draw();
            });
             $('.phone-filter').on('keyup', function() {
                let table = $('.datatable-DeliveryMan').DataTable();
                table.column(5).search($(this).val()).draw();
            });
            $('.code-filter').on('keyup', function() {
                let table = $('.datatable-DeliveryMan').DataTable();
                table.column(3).search($(this).val()).draw();
            });
        }
    });

    $(document).on('change', '.status-filter', function() {
        let value = $(this).val();
        console.log("Selected value: ", value);
        // table.column(12).search(value).draw();
        table.column('status:name').search(value).draw();
    });

    $('a[data-toggle="tab"]').on('shown.bs.tab click', function() {
        $($.fn.dataTable.tables(true)).DataTable().columns.adjust();
    });
});

</script>

<script>
    Dropzone.options.photoDropzone = {
    url: '{{ route('admin.delivery-men.storeMedia') }}',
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
    success: function (file, response) {
      $('form').find('input[name="photo"]').remove()
      $('form').append('<input type="hidden" name="photo" value="' + response.name + '">')
    },
    removedfile: function (file) {
      file.previewElement.remove()
      if (file.status !== 'error') {
        $('form').find('input[name="photo"]').remove()
        this.options.maxFiles = this.options.maxFiles + 1
      }
    },
    init: function () {
@if(isset($deliveryMan) && $deliveryMan->photo)
      var file = {!! json_encode($deliveryMan->photo) !!}
          this.options.addedfile.call(this, file)
      this.options.thumbnail.call(this, file, file.preview ?? file.preview_url)
      file.previewElement.classList.add('dz-complete')
      $('form').append('<input type="hidden" name="photo" value="' + file.file_name + '">')
      this.options.maxFiles = this.options.maxFiles - 1
@endif
    },
    error: function (file, response) {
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
<script>
    Dropzone.options.nidPhotoDropzone = {
    url: '{{ route('admin.delivery-men.storeMedia') }}',
    maxFilesize: 2, // MB
    acceptedFiles: '.jpeg,.jpg,.png,.gif',
    maxFiles: 1,
    addRemoveLinks: true,
    headers: {'X-CSRF-TOKEN': "{{ csrf_token() }}"},
    params: {size: 2, width: 4096, height: 4096},
    success: function (file, response) {
      $('form').find('input[name="nid_photo"]').remove()
      $('form').append('<input type="hidden" name="nid_photo" value="' + response.name + '">')},
    removedfile: function (file) {
      file.previewElement.remove()
      if (file.status !== 'error') {
        $('form').find('input[name="nid_photo"]').remove()
        this.options.maxFiles = this.options.maxFiles + 1
      }
    },
    init: function () {
@if(isset($deliveryMan) && $deliveryMan->nid_photo)
      var file = {!! json_encode($deliveryMan->nid_photo) !!}
      this.options.addedfile.call(this, file)
      this.options.thumbnail.call(this, file, file.preview ?? file.preview_url)
      file.previewElement.classList.add('dz-complete')
      $('form').append('<input type="hidden" name="nid_photo" value="' + file.file_name + '">')
      this.options.maxFiles = this.options.maxFiles - 1
@endif
    },
    error: function (file, response) {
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
<script>
    Dropzone.options.cvDropzone = {
    url: '{{ route('admin.delivery-men.storeMedia') }}',
    maxFilesize: 5, // MB
    maxFiles: 1,
    addRemoveLinks: true,
    headers: {
      'X-CSRF-TOKEN': "{{ csrf_token() }}"
    },
    params: {
      size: 5
    },
    success: function (file, response) {
      $('form').find('input[name="cv"]').remove()
      $('form').append('<input type="hidden" name="cv" value="' + response.name + '">')
    },
    removedfile: function (file) {
      file.previewElement.remove()
      if (file.status !== 'error') {
        $('form').find('input[name="cv"]').remove()
        this.options.maxFiles = this.options.maxFiles + 1
      }
    },
    init: function () {
@if(isset($deliveryMan) && $deliveryMan->cv)
      var file = {!! json_encode($deliveryMan->cv) !!}
          this.options.addedfile.call(this, file)
      file.previewElement.classList.add('dz-complete')
      $('form').append('<input type="hidden" name="cv" value="' + file.file_name + '">')
      this.options.maxFiles = this.options.maxFiles - 1
@endif
    },
     error: function (file, response) {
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

