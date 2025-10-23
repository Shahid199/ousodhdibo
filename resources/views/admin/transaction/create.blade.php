@extends('layouts.admin')

@section('content')
    <div class="card">
        <div class="card-header">
            <a href="{{ route('admin.transaction.index') }}" class="btn btn-link morphicbutton">
                <i class="fas fa-arrow-circle-left"></i> Back to {{ trans('cruds.transactions.title') }}
            </a>
        </div>
        <div class="card-body glowing_shadows">
            <form action="{{ route('admin.transaction.store') }}" method="POST">
                @csrf
                <div class="row transaction_form">
                    <div class="col-sm-2">
                        <div class="form-group">
                            <label for="transaction_head" class="label">Transaction Head</label>
                            <select name="transaction_head" id="transaction_head" class="custom-select" required>
                                <option value="" data-type="">&mdash;&mdash;</option>
                                @foreach ($trxheads as $trxhead)
                                    <option value="{{ $trxhead->id }}" data-type="{{ $trxhead->transaction_type }}">
                                        {{ $trxhead->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-2">
                        <div class="form-group" id="dtp">
                            <label for="date_range" class="label">Date</label>
                            <input type="text" id="date_range" placeholder="Pick a date" data-format="dd/MM/yyyy"
                                class="form-control" disabled>
                        </div>
                        <div class="form-group" id="dtp_month" style="display: none">
                            <label for="user_type" class="label">User Type</label>
                            <select name="user_type" id="user_type" class="custom-select">
                                <option value="">&mdash;&mdash;</option>
                                <option value="dm">Deliveryman</option>
                                <option value="emp">Employee</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="form-group">
                            <label for="referenced_to" class="label">References</label>

                            <select id="referenced_to" name="referenced_to" placeholder="Reference ID ie: toplist,purchase id"
                                class="custom-select" disabled>
                                <option selected>&mdash;&mdash;</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-sm-2">
                        <div class="form-group">
                            <label for="payable_amount" class="label">Total amount</label>
                            <input type="number" min="1" step="0.01" class="form-control" name="payable_amount" value="1"
                                id="payable_amount" disabled>
                        </div>
                        <div class="form-group">
                            <label for="due_amount" class="label">Due Amount</label>
                            <input type="number" min="0" step="0.01" class="form-control" name="due_amount" value="0"
                                id="due_amount" disabled>
                        </div>
                    </div>
                    <div class="col-sm-2">
                        <div class="form-group">
                            <label for="received_amount" class="label">Amount</label>
                            <input type="number" min="1" step="0.01" class="form-control" name="received_amount" value="1"
                                id="received_amount">
                        </div>
                    </div>
                    <div class="w-100"></div>
                    <div class="col-sm-7 transaction_form__note">
                        <label for="transaction_note" class="label">Transaction Note (optional)</label>
                        <textarea name="transaction_note" id="" rows="2" class="form-control"></textarea>
                    </div>
                </div>
                <input type="hidden" name="reference_of" id="reference_of" value="">
                <button type="submit" class="mt-4 btn btn-primary">Submit</button>
            </form>
        </div>
    </div>
@endsection

@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script>
    //window.axios = require('axios');
    
    window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
    
    var head, headText, userType;
    
    $(function () {
        $("#referenced_to").select2({
            placeholder: {
                id: "-1",
                text: "——"
            }
        });
    
        $('#date_range').datetimepicker({
            format: 'Y-MM-DD',
            // defaultDate: '2023-07-23'
        }).on("dp.change", (e) => {
            let _data = [];
            window.axios.get('/admin/transaction/getdata', {
                params: {
                    date: e.currentTarget.value,
                    head
                }
            }).then(async ({ data }) => {
    
                $("#referenced_to").select2().html('');
                _data.push({
                    id: "-1",
                    text: "——"
                })
                if (head == 2) {
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `#${d.id}-${d.delivery.code}(${d.delivery.phone})-৳${d.totalSum}`
                        })
                    }
                } else if (head == 1) {
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `#${d.id}-${d.executive?.name ?? d.voucher_no}-৳${d.amount}`
                        })
                    }
                } else if (head == 5) {
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `#${d.id}-${d.executive?.name ?? d.voucher_no}-৳${d.amount}`
                        })
                    }
                }
                $("#referenced_to").select2({ data: _data });
            }).catch(err => {
                // window.alert(err.response.data.message ?? "Something went wrong");
            });
        })
            ;
    });
    
    $("#transaction_head").on("change", (event) => {
        let { type } = event.target.options[event.target.selectedIndex].dataset;
        console.log("ksjdhjsdk");
        head = parseInt(event.currentTarget.value);
        if (type) {
            try {
                headText = event.target.options[event.target.selectedIndex].text.trim();
                $("#user_type").prop("selectedIndex", 0).trigger("change");
                $("#reference_of").val(headText);
                $("#date_range").prop("disabled", false);
                $("#referenced_to").prop("disabled", false);
                if (head === 3 || head === 4 || head === 6 || head === 7) {
                    $("#dtp").hide();
                    $("#dtp_month").show();
                } else if (head===2 || head === 1 || head === 5) {
                    $("#dtp_month").hide();
                    $("#dtp").show();
                } else {
                    $("#date_range").prop("disabled", "disabled");
                    $("#dtp_month").prop("disabled", "disabled");
                    $("#referenced_to").prop("disabled", "disabled");
                    $("#payable_amount").prop("disabled", false);
                }
            } catch (error) {
                console.log(error);
            }
    
        } else {
            $("#reference_of").val("");
            $("#date_range").prop("disabled", "disabled");
            $("#referenced_to").prop("disabled", "disabled");
        }
    });
    $("#user_type").on("change", (e) => {
        userType = e.currentTarget.value;
        
        if (head === 3) {
            window.axios.get('/admin/transaction/get_salary_loan_data', {
                params: {
                    userType,
                    head
                }
            }).then(async ({ data }) => {
    
                let _data = [];
                $("#referenced_to").select2().html('');
                _data.push({
                    id: "-1",
                    text: "——"
                })
                if (userType == "dm") {
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `${d.name}#${d.code}(${d.phone})`
                        })
                    }
                } else {
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `${d.name}#(${d.phone})`
                        })
                    }
                }
                $("#referenced_to").select2({ data: _data });
            }).catch(err => {
                // window.alert(err.response.data.message ?? "Something went wrong");
            });
        } else if (head === 4) {
            window.axios.get('/admin/transaction/get_salary_loan_data', {
                params: {
                    userType,
                    head
                }
            }).then(async ({ data }) => {
                let _data = [];
                $("#referenced_to").select2().html('');
                _data.push({
                    id: "-1",
                    text: "——"
                })
                if (userType == "dm") {
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `${d.name}#${d.code}(${d.phone})`
                        })
                    }
                } else {
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `${d.name} ${d.phone} ${d.email}`
                        })
                    }
                }
                $("#referenced_to").select2({ data: _data });
            }).catch(err => {
                 window.alert(err.response.data.message ?? "Something went wrong");
            });
        } else if (head === 6) {
            window.axios.get('/admin/transaction/get_salary_loan_data', {
                params: {
                    userType,
                    head
                }
            }).then(async ({ data }) => {
                let _data = [];
                $("#referenced_to").select2().html('');
                _data.push({
                    id: "-1",
                    text: "——"
                })
                if (userType == "dm") {
                    for await (const d of data) {
                        _data.push({
                            "id": d.referenced_to,
                            "text": `${d.delivery_man.code}(${d.delivery_man.phone})-৳${d.due_amount}`
                        })
                    }
                } else {
                    for await (const d of data) {
                        _data.push({
                            "id": d.referenced_to,
                            "text": `${d.user.name}#(${d.user.phone})-৳${d.due_amount}`
                        })
                    }
                }
                $("#referenced_to").select2({ data: _data });
            }).catch(err => {
                // window.alert(err.response.data.message ?? "Something went wrong");
            });
        } else if (head === 7) {
            window.axios.get('/admin/transaction/get_salary_loan_data', {
                params: {
                    userType,
                    head
                }
            }).then(async ({ data }) => {
                let _data = [];
                $("#referenced_to").select2().html('');
                _data.push({
                    id: "-1",
                    text: "——"
                });
    
                if (userType == "dm") {
                    console.log(data);
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `${d.name}#${d.code}(${d.phone})`
                        })
                    }
                } else {
                    console.log(data);
                    for await (const d of data) {
                        _data.push({
                            "id": d.id,
                            "text": `${d.name} ${d.phone} ${d.email}`
                        })
                    }
                }
    
                $("#referenced_to").select2({ data: _data });
            }).catch(err => {
                // window.alert(err.response.data.message ?? "Something went wrong");
            });
        }
    });
    $("#referenced_to").on("change", _.debounce((e) => {
        let transaction_head = $("#transaction_head option:selected");
        let selection = $(e.target).select2('data')[0];
        const re = /[^৳]*$/g
    
        if (selection && selection.id != "-1") {
            if (head === 2) {
                let _bdt = re.exec(selection.text);
                if (_bdt[0] && _bdt["index"] != 0) {
                    $("#payable_amount").val(parseFloat(_bdt[0].replaceAll(",", "")));
                    window.axios(`/admin/transaction/reference_data?head=${transaction_head.val()}&ref_id=${e.target.value}`)
                        .then(res => {
                            if (res.data.new_transaction) {
                                let _due = parseFloat(_bdt[0].replaceAll(",", ""));
                                $("#due_amount").val(_due);
                                $("#received_amount").attr({ max: _due });
                            } else {
                                $("#due_amount").val(res.data.due_amount);
                                $("#received_amount").attr({ max: parseFloat(res.data.due_amount) });
                            }
                        })
                } else {
                    $("#payable_amount").val(0);
                    $("#received_amount").attr({ max: 99999999 });
                }
            } else if (head === 3 || head === 4) {
                console.log(e.target.value);
                window.axios('/admin/transaction/reference_data', {
                    params: {
                        head: transaction_head.val(),
                        ref_id: e.target.value,
                        userType
                    }
                })
                    .then(res => {
                        if (res.data) {
                            $("#payable_amount").val(res.data.current_salary).attr({ disabled: false });
                            if (parseInt(res.data.current_salary) > 0) {
                                $("#received_amount").attr({ max: res.data.current_salary });
                            }
                        } else {
                            $("#payable_amount").val(0);
                            $("#received_amount").val(0);
                        }
                    }).catch(err => {
                        window.alert(err.response.data.message ?? "Something went wrong");
                    });
            } else if (head === 1) {
                let _bdt = re.exec(selection.text);
                if (_bdt[0] && _bdt["index"] != 0) {
                    $("#payable_amount").val(parseFloat(_bdt[0].replaceAll(",", "")));
                    window.axios('/admin/transaction/reference_data', {
                        params: {
                            head: transaction_head.val(),
                            ref_id: e.target.value
                        }
                    }).then(res => {
                        if (res.data.new_transaction) {
                            let _due = parseFloat(_bdt[0].replaceAll(",", ""));
                            $("#due_amount").val(_due);
                            $("#received_amount").attr({ max: _due });
                        } else {
                            if(res.data.due_amount == "0.00"){
                                window.alert("Purchase record has no due remaining");
                                $("#referenced_to").prop("selectedIndex",0).trigger("change");
                            }
                            $("#due_amount").val(res.data.due_amount);
                            $("#received_amount").attr({ max: parseFloat(res.data.due_amount) });
                        }
                    }).catch(err => {
                        window.alert(err.response.data.message ?? "Something went wrong");
                    });
                } else {
                    $("#payable_amount").val(0);
                    $("#received_amount").attr({ max: 999999999 });
                }
            } else if (head === 5) {
                let _bdt = re.exec(selection.text);
                if (_bdt[0] && _bdt["index"] != 0) {
                    $("#payable_amount").val(parseFloat(_bdt[0].replaceAll(",", "")));
                    window.axios('/admin/transaction/reference_data', {
                        params: {
                            head: transaction_head.val(),
                            ref_id: e.target.value
                        }
                    }).then(res => {
                        if (res.data.new_transaction) {
                            let _due = parseFloat(_bdt[0].replaceAll(",", ""));
                            $("#due_amount").val(_due);
                            $("#received_amount").attr({ max: _due });
                        } else {
                            $("#due_amount").val(res.data.due_amount);
                            $("#received_amount").attr({ max: parseFloat(res.data.due_amount) });
                        }
                    }).catch(err => {
                        window.alert(err.response.data.message ?? "Something went wrong");
                    });
                } else {
                    $("#payable_amount").val(0);
                    $("#received_amount").attr({ max: 999999999 });
                }
            } else if (head === 6) {
                let _bdt = re.exec(selection.text);
                if (_bdt[0] && _bdt["index"] != 0) {
                    $("#payable_amount").val(parseFloat(_bdt[0].replaceAll(",", "")));
                    window.axios('/admin/transaction/reference_data', {
                        params: {
                            head: transaction_head.val(),
                            ref_id: e.target.value
                        }
                    }).then(res => {
                        let _due = parseFloat(_bdt[0].replaceAll(",", ""));
                        $("#due_amount").val(_due);
                        $("#received_amount").attr({ max: _due });
    
                    }).catch(err => {
                        window.alert(err.response.data.message ?? "Something went wrong");
                    });
                } else {
                    $("#payable_amount").val(0);
                    $("#received_amount").attr({ max: 999999999 });
                }
            } else if (head === 7) {
                $("#payable_amount").val("").attr({ "disabled": false });
                $("#payable_amount").val("").attr({ "disabled": false });
            }
        } else {
            $("#payable_amount").val(0).attr({ disabled: "disabled" });
            $("#received_amount").attr({ max: 999999999 });
        }
    }, 50));
    
    $("#payable_amount").on("keyup", _.debounce((e) => {
        if (head <= 7) {
            $("#received_amount").attr({ max: e.currentTarget.value });
        } else {
            $("#received_amount").attr({ max: e.currentTarget.value, min: e.currentTarget.value });
        }
    }, 50));
    // $("#received_amount").on("keyup", _.debounce((e) => {
    //     if(head > 7){
    //         $("#due_amount").val($("#payable_amount").val()-e.currentTarget.value);
    //     }
    // }, 50));
</script>
    <!--<script src="{{ asset('/js/transaction.js') }}"></script>-->
@endsection
