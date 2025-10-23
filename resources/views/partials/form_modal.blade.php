@php
    if (!isset($method)) {
        $method = 'POST';
    }
@endphp
<!-- Modal -->

<form action="{{ $action }}" method="{{ $method }}">
    @csrf
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title" id="commonTitle">Update Product:{{$data->product_id}}</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            @csrf
            <input type="number" name="unit_price" value="{{ $data->unite_price }}" min="0" step="any" class="form-control">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary">Save changes</button>
        </div>
    </div>
</form>
