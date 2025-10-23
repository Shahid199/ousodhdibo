@extends('layouts.admin')
@section('content')
    <div class="container-fluid">
        <h3 class="mb-4">Pre-Order Configuration</h3>
        <div class="row">
            <div class="col-md-7 bg-white p-4">
                @include('admin.settings.partials.preorder_form', ['data' => $preorder])
            </div>
            <div class="col-md-1"></div>
            <div class="col-md-4">
                <ul class="list-group">
                    <li class="list-group-item">
                        <mark>*</mark> fields are mandatory
                    </li>
                    <li class="list-group-item">Time span is <mark>07:00:00 AM</mark> to <mark>07:00:59 AM</mark> the next day</li>
                    <li class="list-group-item">Leaving <mark>activation time</mark> blank will activate it immedietly</li>
                    <li class="list-group-item">Leaving <mark>deactivation time</mark> blank will make it active forever</li>
                    <li class="list-group-item"><mark>Value</mark> will be after the <mark>de-activation</mark> date if both <mark>activation</mark> and <mark>deactivation</mark> date is given</li>
                    <li class="list-group-item">If pre-order and normal mode both turned<mark>OFF</mark> 0 stocks products are hidden from search results and ignored during orders</li>
                    <li class="list-group-item"><mark>Activate PreOrder Mode</mark> needs to be checked to make pre-order active. if activated 0 stock products are show and added to orders</li>
                    <li class="list-group-item"><mark>Activate Normal Mode</mark> ignores all pre-order settings and ignores 0 stock products from order but shows in search</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
