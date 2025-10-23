@extends('layouts.admin')
@section('content')
    <div class="card">
        <div class="card-header">
            {{ trans('global.show') }} <strong>{{ $auth->name }}</strong> {{ trans('global.profile_information') }}
        </div>

        <div class="card-body">
            <div class="form-group">
                <form action="{{ route('admin.update.profile') }}" method="post">
                    @csrf
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input1">Name</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->name }}"
                                        placeholder="Enter Name">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input2">Designation</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->designation }}"
                                        placeholder="Enter Designation">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input3">Department</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->department }}"
                                        placeholder="Enter Department">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input4">Salary</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->current_salary }}"
                                        placeholder="Enter Salary">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input5">Active Loan</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->current_loan }}"
                                        placeholder="Enter Active Loan">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input6">Joining Date</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->joining_date }}"
                                        placeholder="Enter Joining Date">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input7">Leaving Date</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->leaving_date }}"
                                        placeholder="Enter Leaving Date">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input8">Work Address</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->work_address }}"
                                        placeholder="Enter Work Address">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input9">Work Email</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->work_email }}"
                                        placeholder="Enter input 9">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input10">Work Phone</label>
                                    <input type="text" class="form-control" value="+880{{ $auth->detail->work_phone }}"
                                        placeholder="Enter Work Phone">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input11">Home Address</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->home_address }}"
                                        placeholder="Enter Home Address">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input12">Home Phone</label>
                                    <input type="text" class="form-control" value="+880{{ $auth->detail->home_phone }}"
                                        placeholder="Enter Home Phone">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input13">Citizenship</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->citizenship }}"
                                        placeholder="Enter Citizenship">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input14">NID</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->nid_no }}"
                                        placeholder="Enter NID">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input15">Passport No</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->passport_no }}"
                                        placeholder="Enter Passport No">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input16">Gender</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->gender }}"
                                        placeholder="Enter Gender">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input17">Date of birth</label>
                                    <input type="text" class="form-control" value="{{ $auth->detail->dob }}"
                                        placeholder="Enter Date of birth">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input18">Marital Status</label>
                                    <input type="text" class="form-control"
                                        value="{{ $auth->detail->marital_status }}"
                                        placeholder="Enter Marital Status">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input19">Education</label>
                                    <textarea class="form-control" rows="1"
                                        placeholder="Enter Education">{{ $auth->detail->education }}
                                    </textarea>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input20">Emergency Contact Name</label>
                                    <input type="text" class="form-control"
                                        value="{{ $auth->detail->emgergency_contact_name }}"
                                        placeholder="Enter Emergency Contact">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="form-group">
                                    <label for="input20">Emergency Contact Phone</label>
                                    <input type="text" class="form-control"
                                        value="+880{{ $auth->detail->emgergency_contact_phone }}"
                                        placeholder="Enter Emergency Contact">
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="form-group mt-3">
                                <button type="submit" class="btn btn-primary">Submit</button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
