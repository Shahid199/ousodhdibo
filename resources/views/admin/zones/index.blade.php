@extends('layouts.admin')
@section('content')
<div class="card">
    <div class="card-header">

        <div class="row align-items-center">
            <div class="col-6">
                <h4 class="m-0"> {{ trans('cruds.zone.title_singular') }} {{ trans('global.list') }}</h4>
            </div>
            @can('zone_create')<div class="col-6">
                <a class="btn btn-success btn-sm float-right" href="{{ route('admin.zones.create') }}">
                    <i class="fa fa-plus"></i>  {{ trans('global.add') }} {{ trans('cruds.zone.title_singular') }}
                </a>
            </div>@endcan
        </div>
    </div>

    <div class="card-body">
        <table class=" table table-bordered table-striped table-hover ajaxTable datatable datatable-Zone">
            <thead>
                <tr>
                    <th width="10">

                    </th>
                    <th>
                        {{ trans('cruds.zone.fields.id') }}
                    </th>
                    <th>
                        {{ trans('cruds.zone.fields.zone_name') }}
                    </th>
                    <th>
                        {{ trans('cruds.zone.fields.areas') }}
                    </th>
                    <th>
                        Delv. Info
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
<script>
    $(function () {
  let dtButtons = $.extend(true, [], $.fn.dataTable.defaults.buttons)
@can('zone_delete')
  let deleteButtonTrans = '{{ trans('global.datatables.delete') }}';
  let deleteButton = {
    text: deleteButtonTrans,
    url: "{{ route('admin.zones.massDestroy') }}",
    className: 'btn-danger',
    action: function (e, dt, node, config) {
      var ids = $.map(dt.rows({ selected: true }).data(), function (entry) {
          return entry.id
      });

      if (ids.length === 0) {
        alert('{{ trans('global.datatables.zero_selected') }}')

        return
      }

      if (confirm('{{ trans('global.areYouSure') }}')) {
        $.ajax({
          headers: {'x-csrf-token': _token},
          method: 'POST',
          url: config.url,
          data: { ids: ids, _method: 'DELETE' }})
          .done(function () { location.reload() })
      }
    }
  }
  // dtButtons.push(deleteButton)
@endcan

  let dtOverrideGlobals = {
    //   buttons: [],
      processing: true,
      serverSide: true,
      retrieve: true,
      aaSorting: [],
      ordering:false,
    ajax: "{{ route('admin.zones.index') }}",
    columns: [
      { data: 'placeholder', name: 'placeholder' },
{ data: 'id', name: 'id' },
{ data: 'zone_name', name: 'zone_name' },
{ data: 'areas', name: 'areas' },
{data: 'delivery',name: 'delivery'},
{ data: 'actions', name: '{{ trans('global.actions') }}' }
    ],
    orderCellsTop: true,
    order: [[ 1, 'desc' ]],
    pageLength: 100,
  };
  let table = $('.datatable-Zone').DataTable(dtOverrideGlobals);
  $('a[data-toggle="tab"]').on('shown.bs.tab click', function(e){
      $($.fn.dataTable.tables(true)).DataTable()
          .columns.adjust();
  });
  $('.button-menu-mobile').on('click', function(e) {
        $($.fn.dataTable.tables(true)).DataTable()
            .columns.adjust();
    });

});

</script>
@endsection
