<form action="{{route('admin.purchase.revertStore')}}" method="post">
@csrf
<input type="hidden" name="purchase_id" value="{{$purchase->id}}">
<button type="submit" class="btn btn-danger">Revert Full Purchase</button>
</form>