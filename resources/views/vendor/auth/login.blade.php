@extends('vendor.layout.auth', ['title' => 'Vendor Login'])

@php
    $siteLogo = setting('site_logo');
    $siteTitle = setting('site_title');
    abort_if(blank($siteTitle), 500, 'The site title setting is not configured.');
@endphp
@section('content')
<div class="auth-shell">
    @include('vendor.auth.partials.brand-panel', ['heading' => 'Run your store from', 'accent' => 'one place.'])

    <main class="form-panel">
        <div class="card">
            <div class="brand">
                @if ($siteLogo)
                    <img class="auth-site-logo" src="{{ asset('storage/' . ltrim($siteLogo, '/')) }}" alt="{{ $siteTitle }}">
                @else
                    <span class="brand-name">{{ $siteTitle }}</span>
                @endif
            </div>

            <div class="card-header-text">
                <h2>Welcome back</h2>
                <p>Sign in to your vendor account to continue.</p>
            </div>

            @if (session('success'))
                <div class="alert-success-custom" role="status">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->has('error') || session('error'))
                <div class="alert-custom show" role="alert">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ $errors->first('error') ?: session('error') }}</span>
                </div>
            @endif

            <form class="auth-form" action="{{ route('vendor.login.post') }}" method="POST" novalidate>
                @csrf

                <div class="form-group">
                    <label class="form-label required" for="email">Email address</label>
                    <div class="input-group-custom">
                        <i class="fa-regular fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" class="form-control-custom" value="{{ old('email') }}"
                            placeholder="you@example.com" autocomplete="email" required
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                    </div>
                    @error('email')
                        <div class="field-error" id="email-error">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-group">
                    <label class="form-label required" for="password">Password</label>
                    <div class="input-group-custom">
                        <i class="fa-solid fa-lock input-icon"></i>
                        <input type="password" id="password" name="password" class="form-control-custom has-toggle"
                            placeholder="Enter your password" autocomplete="current-password" required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <button type="button" class="toggle-pw" aria-label="Show password"><i class="fa-regular fa-eye-slash"></i></button>
                    </div>
                    @error('password')
                        <div class="field-error" id="password-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-options">
                    <label class="custom-check">
                        <input type="checkbox" name="remember_me">
                        <span>Keep me signed in</span>
                    </label>
                    <a href="#" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="btn-login">
                    <span>Sign in</span>
                    <i class="fa-solid fa-arrow-right"></i>
                    <span class="login-spinner"><i class="fa-solid fa-arrows-rotate"></i> Signing in…</span>
                </button>
            </form>

            <div class="form-footer">
                New to {{ $siteTitle }}? <a href="{{ route('vendor.register.view') }}">Register as a vendor</a>
            </div>
        </div>
    </main>
</div>
@endsection