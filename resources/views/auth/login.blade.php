@extends('layouts.app')

@section('content')
<style>
    body {
        background: linear-gradient(135deg, #0f172a, #1e293b);
        min-height: 100vh;
    }

    .auth-wrapper {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
    }

    .auth-card {
        display: flex;
        width: 900px;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        background: #fff;
    }

    .auth-left {
        width: 50%;
        background: linear-gradient(135deg, #54beaf, #0f172a);
        color: #fff;
        padding: 40px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .auth-left h2 {
        font-weight: 600;
        margin-bottom: 10px;
    }

    .auth-left p {
        opacity: 0.8;
    }

    .auth-right {
        width: 50%;
        padding: 40px;
    }

    .form-control {
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 14px;
    }

    .btn-login {
        background: #0f172a;
        color: #fff;
        border-radius: 8px;
        padding: 10px;
        font-weight: 500;
        transition: 0.3s;
    }

    .btn-login:hover {
        background: #54beaf;
        color: #fff;
    }

    .form-title {
        font-weight: 600;
        margin-bottom: 20px;
    }

    .remember-label {
        font-size: 13px;
    }

    .forgot-link {
        font-size: 13px;
        color: #0f172a;
    }

    .forgot-link:hover {
        text-decoration: underline;
    }
</style>

@if (config('visual.theme', 'brand') === 'brand')
<style>
    body.login-page {
        margin: 0;
        background: radial-gradient(ellipse at 8% 8%, #d3ebff, transparent 45%),
                    radial-gradient(ellipse at 95% 95%, #d8f1dc, transparent 40%), #eef5fa;
    }
    .auth-wrapper {
        min-height: 100vh;
        padding: 32px 20px;
    }
    .auth-card {
        width: 940px;
        max-width: 100%;
        min-height: 520px;
        border: 1px solid #c9deec;
        border-radius: 26px;
        box-shadow: 0 22px 65px rgba(20, 59, 100, .18);
    }
    .auth-left {
        position: relative;
        overflow: hidden;
        width: 48%;
        padding: 44px;
        background: linear-gradient(145deg, #075b9f, #103665 65%, #18684b);
        color: white;
        isolation: isolate;
    }
    .auth-left::before, .auth-left::after {
        content: "";
        position: absolute;
        z-index: -1;
        width: 300px;
        height: 300px;
        border: 1px solid rgba(255, 255, 255, .18);
        border-radius: 50%;
        right: -150px;
        bottom: -120px;
        box-shadow: 0 0 0 24px rgba(255,255,255,.035), 0 0 0 50px rgba(255,255,255,.035);
    }
    .auth-left::after { right: -200px; bottom: -170px; }
    .login-brand-logo {
        width: 154px;
        max-width: 100%;
        padding: 8px;
        margin-bottom: 28px;
        background: white;
        border-radius: 16px;
    }
    .login-brand-caption {
        color: #b5e98e;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .16em;
        text-transform: uppercase;
        margin-bottom: 10px;
    }
    .auth-left h2 { font-size: 32px; font-weight: 700; line-height: 1.2; }
    .auth-left p { color: #e1f0fc; opacity: 1; line-height: 1.6; }
    .auth-right {
        width: 52%;
        padding: 48px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .auth-right .form-title {
        color: #103665;
        font-size: 30px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .login-intro { color: #51677d; margin-bottom: 24px; }
    .login-field-label { color: #173c65; font-weight: 600; margin-bottom: 6px; }
    .auth-right .form-control {
        height: 48px;
        padding: 10px 14px;
        background: #f5f9fc;
        border: 1px solid #b9d0e2;
        border-radius: 12px;
        color: #102c50;
    }
    .auth-right .form-control:focus {
        background: white;
        border-color: #0877c5;
        box-shadow: 0 0 0 3px rgba(8, 119, 197, .18);
    }
    .auth-right .btn-login {
        background: linear-gradient(105deg, #0865bb, #104b87);
        border: 0;
        border-radius: 12px;
        min-height: 48px;
        font-weight: 700;
        box-shadow: 0 5px 12px rgba(8, 101, 187, .2);
    }
    .auth-right .btn-login:hover { background: #196637; }
    .auth-right .forgot-link { color: #07529a; font-weight: 600; }
    .auth-right .remember-label { color: #344e68; }
    @media (max-width: 700px) {
        .auth-card { flex-direction: column; min-height: 0; }
        .auth-left, .auth-right { width: 100%; padding: 26px; }
        .login-brand-logo { width: 100px; margin-bottom: 12px; }
        .auth-left h2 { font-size: 24px; }
    }
</style>
@endif

<div class="auth-wrapper">
    <div class="auth-card">

        <!-- Left Side -->
        <div class="auth-left">
            @if (config('visual.theme', 'brand') === 'brand')
                <img class="login-brand-logo" src="{{ asset('Curehealth.png') }}" alt="{{ trans('panel.site_title') }}">
                <div class="login-brand-caption">Health management</div>
            @endif
            <h2>{{ trans('panel.site_title') }}</h2>
            <p>Welcome back. Manage your system efficiently with a clean and secure experience.</p>
        </div>

        <!-- Right Side -->
        <div class="auth-right">
            <h4 class="form-title">{{ trans('global.login') }}</h4>
            @if (config('visual.theme', 'brand') === 'brand')
                <p class="login-intro">Sign in to access your dashboard.</p>
            @endif

            @if(session()->has('message'))
                <p class="alert alert-info">
                    {{ session()->get('message') }}
                </p>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="form-group mb-3">
                    @if (config('visual.theme', 'brand') === 'brand')
                        <label class="login-field-label" for="email">{{ trans('global.login_email') }}</label>
                    @endif
                    <input id="email" type="email"
                        class="form-control {{ $errors->has('email') ? ' is-invalid' : '' }}"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="{{ trans('global.login_email') }}">

                    @if($errors->has('email'))
                        <div class="invalid-feedback">
                            {{ $errors->first('email') }}
                        </div>
                    @endif
                </div>

                <div class="form-group mb-3">
                    @if (config('visual.theme', 'brand') === 'brand')
                        <label class="login-field-label" for="password">{{ trans('global.login_password') }}</label>
                    @endif
                    <input id="password" type="password"
                        class="form-control {{ $errors->has('password') ? ' is-invalid' : '' }}"
                        name="password"
                        required
                        placeholder="{{ trans('global.login_password') }}">

                    @if($errors->has('password'))
                        <div class="invalid-feedback">
                            {{ $errors->first('password') }}
                        </div>
                    @endif
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <input type="checkbox" name="remember" id="remember">
                        <label for="remember" class="remember-label">
                            {{ trans('global.remember_me') }}
                        </label>
                    </div>

                    @if(Route::has('password.request'))
                        <a href="{{ route('password.request') }}" class="forgot-link">
                            {{ trans('global.forgot_password') }}
                        </a>
                    @endif
                </div>

                <button type="submit" class="btn btn-login w-100">
                    {{ trans('global.login') }}
                </button>
            </form>
        </div>

    </div>
</div>
@endsection
