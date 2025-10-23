<table class="table text-center">
    <tr>
        <td style="text-align: left">
            Delivery Man : {{ $toplist->delivery->name }} <br>
            Code  : {{ $toplist->delivery->code  }}<br>
            Phone : {{ $toplist->delivery->phone }}
        </td>
        <td>
            Mobile: 01860998499
        </td>
        <td>
            Email: curehealth.helpline@gmail.com
        </td>
        <td>Printed Date & time: {{ date('Y-m-d H:i:s') }}</td>
    </tr>
</table>