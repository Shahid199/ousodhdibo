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

<div class="auth-wrapper">
    <div class="auth-card">

        <!-- Left Side -->
        <div class="auth-left">
            <h2>{{ trans('panel.site_title') }}</h2>
            <p>Welcome back. Manage your system efficiently with a clean and secure experience.</p>
        </div>

        <!-- Right Side -->
        <div class="auth-right">
            <h4 class="form-title">{{ trans('global.login') }}</h4>

            @if(session()->has('message'))
                <p class="alert alert-info">
                    {{ session()->get('message') }}
                </p>
            @endif

            <form action="{{ route('login') }}" method="POST">
                @csrf

                <div class="form-group mb-3">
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