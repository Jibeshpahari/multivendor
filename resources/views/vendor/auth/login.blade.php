@extends('vendor.layout.auth', ['title' => 'Vendor Login'])

@section('content')
    <div class="login-card">

        <div class="brand">
            <span class="brand-mark">M</span>
            <span class="brand-name">Multivendor</span>
        </div>

        <div class="card-header-text">
            <h2>Welcome back</h2>
            <p>Sign in to your vendor account to continue.</p>
        </div>

        <div class="alert-custom{{ $errors->has('error') ? ' show' : '' }}" id="loginAlert" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span id="alertMsg">{{ $errors->first('error') ?: 'Enter your Vendor ID or email and password.' }}</span>
        </div>

        @if (session('error'))
            <div class="alert-custom show" role="alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <form id="loginForm" action="{{ route('vendor.login.post') }}" method="POST" novalidate>
            @csrf

            <div class="form-group">
                <label class="form-label" for="email">Vendor ID or email</label>
                <div class="input-group-custom">
                    <i class="bi bi-envelope input-icon"></i>
                    <input type="text" id="email" name="email" class="form-control-custom"
                        value="{{ old('email') }}" placeholder="Vendor ID or email"
                        autocomplete="username" required />
                </div>
                @error('email')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="input-group-custom">
                    <i class="bi bi-lock input-icon"></i>
                    <input type="password" id="password" name="password" class="form-control-custom has-toggle"
                        data-pw-toggle placeholder="Enter your password"
                        autocomplete="current-password" required />
                    <button type="button" class="toggle-pw" id="togglePw"
                        aria-label="Toggle password visibility" data-pw-toggle-btn>
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </button>
                </div>
                @error('password')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-options">
                <label class="custom-check">
                    <input type="checkbox" id="remember" name="remember_me" />
                    <span class="check-label">Keep me signed in</span>
                </label>
                <a href="#" class="forgot-link">Forgot password?</a>
            </div>

            <button type="submit" class="btn-login" id="submitBtn">
                <span id="btnText">Sign in to vendor portal</span>
                <i class="bi bi-arrow-right" id="btnIcon"></i>
                <span id="btnSpinner" style="display:none; align-items:center; gap:6px;">
                    <i class="bi bi-arrow-repeat"
                        style="animation: spin 0.8s linear infinite; display:inline-block;"></i>
                    Signing in…
                </span>
            </button>
        </form>

        <div class="divider"><span>or continue with</span></div>

        <div class="sso-grid">
            <a href="#" class="btn-sso google">
                <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844a4.14 4.14 0 0 1-1.796 2.716v2.259h2.908c1.702-1.567 2.684-3.875 2.684-6.615z" fill="#4285F4" />
                    <path d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 0 0 9 18z" fill="#34A853" />
                    <path d="M3.964 10.706A5.41 5.41 0 0 1 3.682 9c0-.593.102-1.17.282-1.706V4.962H.957A8.996 8.996 0 0 0 0 9c0 1.452.348 2.827.957 4.038l3.007-2.332z" fill="#FBBC05" />
                    <path d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 0 0 .957 4.962L3.964 7.294C4.672 5.163 6.656 3.58 9 3.58z" fill="#EA4335" />
                </svg>
                Google
            </a>
            <a href="#" class="btn-sso microsoft">
                <svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="0" y="0" width="8.5" height="8.5" fill="#F25022" />
                    <rect x="9.5" y="0" width="8.5" height="8.5" fill="#7FBA00" />
                    <rect x="0" y="9.5" width="8.5" height="8.5" fill="#00A4EF" />
                    <rect x="9.5" y="9.5" width="8.5" height="8.5" fill="#FFB900" />
                </svg>
                Microsoft
            </a>
        </div>

        <div class="form-footer">
            New to Multivendor? <a href="#" class="forgot-link">Register as a vendor</a>.
        </div>

    </div>
@endsection

@push('js')
    <script>
        const loginForm = document.getElementById('loginForm');
        const email = document.getElementById('email');
        const password = document.getElementById('password');
        const submitButton = document.getElementById('submitBtn');
        const loginAlert = document.getElementById('loginAlert');

        loginForm.addEventListener('submit', event => {
            const alertBox = document.getElementById('loginAlert');

            if (!email.value.trim() || !password.value) {
                event.preventDefault();
                document.getElementById('alertMsg').textContent = 'Enter your Vendor ID or email and password.';
                alertBox.classList.add('show');
                return;
            }

            loginAlert.classList.remove('show');
            submitButton.disabled = true;
            document.getElementById('btnText').style.display = 'none';
            document.getElementById('btnIcon').style.display = 'none';
            document.getElementById('btnSpinner').style.display = 'inline-flex';
        });
    </script>
@endpush