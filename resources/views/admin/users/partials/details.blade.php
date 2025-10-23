<table class="table table-sm table-bordered table-striped">
    <tbody>
        <tr>
            <th>
                {{ trans('cruds.user.fields.id') }}
            </th>
            <td>
                {{ $user->id }}
            </td>
            <th>
                {{ trans('cruds.user.fields.name') }}
            </th>
            <td>
                {{ $user->name }}
            </td>
        </tr>
        <tr>
            <th>
                {{ trans('cruds.user.fields.email') }}
            </th>
            <td>
                {{ $user->email }}
            </td>
            <th>
                {{ trans('cruds.user.fields.roles') }}
            </th>
            <td>
                <span class="label label-info">{{ $user->roles->map->title }}</span>
            </td>
        </tr>
    </tbody>
</table>
