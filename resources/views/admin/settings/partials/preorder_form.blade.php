<form method="POST" action="{{ route('admin.settings.preorder.post') }}">
    @csrf
    <input type="hidden" name="id" value="{{ $preorder->id ?? 0 }}">
    @if (!is_null($preorder))

        <div class="row mb-4">
            <div class="col-md-12">
                <label for="name" class="font-weight-bold text-monospace">Name</label>
                <input type="text" name="name" class="form-control" value="{{ $preorder->name }}" readonly>
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-md-4">
                <label for="name" class="font-weight-bold text-monospace">Value *</label>
                <input name="setting_value" type="number" min="0" class="form-control" value="{{ $preorder->setting_value }}" required>
            </div>
            <div class="col-md-4">
                <label for="name" class="font-weight-bold text-monospace">Activation Time *</label>
                <input type="date" name="activation_time" class="form-control" value="{{ $preorder->activation_time }}" required>
            </div>
            <div class="col-md-4">
                <label for="name" class="font-weight-bold text-monospace">De-activation Time</label>
                <input type="date" name="deactivation_time" class="form-control" value="{{ $preorder->deactivation_time }}">
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="is_active" value="0" checked hidden>
                <input type="checkbox" id="is_active" name="is_active" value="1" class="custom-control-input" @if($preorder->is_active==1)checked @endif>
                <label for="is_active" class="ml-2 font-weight-bold custom-control-label">
                    Activate PreOrder Mode
                </label>
            </div>
            <div class="col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="value1" value="0" checked hidden>
                <input type="checkbox" id="value1" name="value1" value="1" class="custom-control-input" @if($preorder->value1==1)checked @endif>
                <label for="value1" class="ml-2 font-weight-bold custom-control-label">
                    Activate Normal Mode
                </label>
            </div>
            <div class="col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="value2" value="0" checked hidden>
                <input type="checkbox" id="value2" name="value2" value="1" class="custom-control-input"  @if($preorder->value2==1)checked @endif>
                <label for="value2" class="ml-2 font-weight-bold custom-control-label">
                    Turn off pre-order
                </label>
            </div>
            <div class="d-none col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="recurring_event" value="0" checked hidden>
                <input type="checkbox" name="recurring_event" id="recurring_event" value="1"
                    class="custom-control-input"  @if($preorder->recurring_event==1)checked @endif>
                <label for="recurring_event" class="ml-2 font-weight-bold custom-control-label">
                    Repeat Event?
                </label>
            </div>
        </div>
    @else
        <div class="row mb-4">
            <div class="col-md-12">
                <label for="name" class="font-weight-bold text-monospace">Name</label>
                <input type="text" name="name" class="form-control" value="Pre-Order" readonly>
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-md-4">
                <label for="name" class="font-weight-bold text-monospace">Value *</label>
                <input type="number" min="0" name="setting_value" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label for="name" class="font-weight-bold text-monospace">Activation Time *</label>
                <input type="date" name="activation_time" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label for="name" class="font-weight-bold text-monospace">De-activation Time</label>
                <input type="date" name="deactivation_time" class="form-control">
            </div>
        </div>
        <div class="row mb-4">
            <div class="col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="is_active" value="0" checked hidden>
                <input type="checkbox" id="is_active" name="is_active" value="1" class="custom-control-input">
                <label for="is_active" class="ml-2 font-weight-bold custom-control-label">
                    Activate PreOrder Mode
                </label>
            </div>
            <div class="col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="value1" value="0" checked hidden>
                <input type="checkbox" id="value1" name="value1" value="1" class="custom-control-input">
                <label for="value1" class="ml-2 font-weight-bold custom-control-label">
                    Activate Normal Mode
                </label>
            </div>
            <div class="col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="value2" value="0" checked hidden>
                <input type="checkbox" id="value2" name="value2" value="1" class="custom-control-input">
                <label for="value2" class="ml-2 font-weight-bold custom-control-label">
                    Turn off pre-order
                </label>
            </div>
            <div class="d-none col-md-4 custom-control custom-checkbox">
                <input type="checkbox" name="recurring_event" value="0" checked hidden>
                <input type="checkbox" name="recurring_event" id="recurring_event" value="1"
                    class="custom-control-input">
                <label for="recurring_event" class="ml-2 font-weight-bold custom-control-label">
                    Repeat Event?
                </label>
            </div>
        </div>
    @endif
    <button type="submit" class="btn btn-success">Save or Update</button>
</form>
