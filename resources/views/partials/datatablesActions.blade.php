@if(isset($viewGate) && $viewGate)
    @can($viewGate)
        <a class="btn btn-xs btn-primary" href="{{ route('admin.' . $crudRoutePart . '.show', $row->id) }}">
            <i class="fa fa-eye"></i>
        </a>
    @endcan
@endif
@can($editGate)
    <a class="btn btn-xs btn-info" href="{{ route('admin.' . $crudRoutePart . '.edit', $row->id) }}">
        <i class="fa fa-pencil-alt"></i>
{{--        {{ trans('global.edit') }}--}}
    </a>
@endcan
@can($deleteGate)
{{--    <form action="{{ route('admin.' . $crudRoutePart . '.destroy', $row->id) }}" method="POST" onsubmit="return confirm('{{ trans('global.areYouSure') }}');" style="display: inline-block;">--}}
{{--        <input type="hidden" name="_method" value="DELETE">--}}
{{--        <input type="hidden" name="_token" value="{{ csrf_token() }}">--}}
{{--        <button type="submit" class="btn btn-xs btn-danger" value="{{ trans('global.delete') }}"><i class="fa fa-trash"></i></button>--}}
{{--    </form>--}}
@endcan
