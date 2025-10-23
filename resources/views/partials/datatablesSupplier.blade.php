@can($editGate)
    <a class="btn btn-xs btn-info" href="{{ route('admin.' . $crudRoutePart . '.edit', $row->id) }}">
        <i class="fa fa-pencil-alt"></i>
{{--        {{ trans('global.edit') }}--}}
    </a>
@endcan
