@extends('vendor.layout.auth', ['title' => 'Vendor Registration'])

@php
    $siteLogo = setting('site_logo');
    $siteTitle = setting('site_title');
    abort_if(blank($siteTitle), 500, 'The site title setting is not configured.');
@endphp

@section('content')
    <div class="auth-shell">
        @include('vendor.auth.partials.brand-panel', ['heading' => 'Bring your store to', 'accent' => 'more buyers.'])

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
                    <h2>Create your vendor account</h2>
                    <p>Complete three short sections to sell on {{ $siteTitle }}.</p>
                </div>

                @if ($errors->has('error') || session('error'))
                    <div class="alert-custom show" role="alert">
                        <span>{{ $errors->first('error') ?: session('error') }}</span>
                    </div>
                @endif

                <form class="auth-form" action="{{ route('vendor.register.post') }}" method="POST" novalidate>
                    @csrf

                    <div class="sec is-open">
                        <button type="button" class="sec-head" aria-expanded="true">
                            <span class="sec-num" data-num="1">1</span> Your profile <span class="sec-sum"></span>
                        </button>
                        <div class="sec-body">
                            <div class="form-group">
                                <label class="form-label required" for="name">Full name</label>
                                <div class="input-group-custom">
                                    <i class="fa-regular fa-user input-icon"></i>
                                    <input type="text" id="name" name="name" class="form-control-custom" value="{{ old('name') }}"
                                        placeholder="Your full name" autocomplete="name" required maxlength="255"
                                        data-msg-required="Full name is required."
                                        data-msg-maxlength="Full name must not exceed 255 characters.">
                                    
                                </div>
                                @error('name') <div class="field-error">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-group">
                                <label class="form-label required" for="email">Email address</label>
                                <div class="input-group-custom">
                                    <i class="fa-regular fa-envelope input-icon"></i>
                                    <input type="email" id="email" name="email" class="form-control-custom" value="{{ old('email') }}"
                                        placeholder="you@example.com" autocomplete="email" required maxlength="255"
                                        data-msg-required="Email is required."
                                        data-msg-invalid="Enter a valid email address."
                                        data-msg-maxlength="Email address must not exceed 255 characters.">
                                    
                                </div>
                                @error('email') <div class="field-error">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-group">
                                <label class="form-label required" for="phone">Phone number</label>
                                <div class="input-group-custom">
                                    <i class="fa-solid fa-phone input-icon"></i>
                                    <input type="tel" id="phone" name="phone" class="form-control-custom" value="{{ old('phone') }}"
                                        placeholder="10-digit mobile number" autocomplete="tel-national" required pattern="[0-9]{10}" maxlength="10"
                                        data-msg-required="Phone number is required."
                                        data-msg-invalid="Enter a 10-digit mobile number.">
                                    
                                </div>
                                @error('phone') <div class="field-error">{{ $message }}</div> @enderror
                            </div>
                            <button type="button" class="sec-next">Save and continue</button>
                        </div>
                    </div>
                    <div class="sec is-open">
                        <button type="button" class="sec-head" aria-expanded="true">
                            <span class="sec-num" data-num="2">2</span> Your shop <span class="sec-sum"></span>
                        </button>
                        <div class="sec-body">
                            <div class="form-group">
                                <label class="form-label required" for="store_name">Store name</label>
                                <div class="input-group-custom">
                                    <i class="fa-solid fa-store input-icon"></i>
                                    <input type="text" id="store_name" name="store_name" class="form-control-custom" value="{{ old('store_name') }}"
                                        placeholder="Your store name" autocomplete="organization" required maxlength="255"
                                        data-msg-required="Store name is required."
                                        data-msg-maxlength="Store name must not exceed 255 characters.">
                                    
                                </div>
                                @error('store_name') <div class="field-error">{{ $message }}</div> @enderror
                            </div>
                            <button type="button" class="sec-next">Save and continue</button>
                        </div>
                    </div>
                    <div class="sec is-open">
                        <button type="button" class="sec-head" aria-expanded="true">
                            <span class="sec-num" data-num="3">3</span> Password <span class="sec-sum"></span>
                        </button>
                        <div class="sec-body">
                            <div class="form-group">
                                <label class="form-label required" for="password">Password</label>
                                <div class="input-group-custom">
                                    <i class="fa-solid fa-lock input-icon"></i>
                                    <input type="password" id="password" name="password" class="form-control-custom has-toggle"
                                        placeholder="At least 8 characters" autocomplete="new-password" required minlength="8"
                                        data-msg-required="Password is required."
                                        data-msg-minlength="Password must be at least 8 characters.">
                                    <button type="button" class="toggle-pw" aria-label="Show password"><i class="fa-regular fa-eye-slash"></i></button>
                                </div>
                                @error('password') <div class="field-error">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-group">
                                <label class="form-label required" for="password_confirmation">Confirm password</label>
                                <div class="input-group-custom">
                                    <i class="fa-solid fa-lock input-icon"></i>
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control-custom has-toggle"
                                        placeholder="Re-enter password" autocomplete="new-password" required
                                        data-msg-required="Please confirm your password."
                                        data-msg-match="Passwords do not match.">
                                    <button type="button" class="toggle-pw" aria-label="Show password"><i class="fa-regular fa-eye-slash"></i></button>
                                </div>
                                @error('password_confirmation') <div class="field-error">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-login">
                        <span>Start selling</span>
                        <i class="fa-solid fa-arrow-right"></i>
                        <span class="login-spinner"><i class="fa-solid fa-arrows-rotate"></i> Submitting…</span>
                    </button>
                </form>

                <div class="form-footer">
                    Already have an account? <a href="{{ route('vendor.login.view') }}">Sign in</a>
                </div>
            </div>
        </main>
    </div>
@endsection

@push('js')
    <script>
jQuery(function ($) {
    const $form = $('.auth-form').addClass('is-stepped');
    const $secs = $form.find('.sec');

    function open($s) {
        $secs.removeClass('is-open').find('.sec-head').attr('aria-expanded', 'false');
        $s.addClass('is-open').find('.sec-head').attr('aria-expanded', 'true');
    }

    function check($s, show) {
        let ok = true;
        $s.find('input').each(function () {
            let msg = '';
            const $input = $(this);
            if (!this.value.trim()) msg = $input.data('msgRequired') || 'This field is required.';
            else if (this.id === 'password' && this.value.length < 8) msg = $input.data('msgMinlength');
            else if (this.id === 'password_confirmation' && this.value !== $('#password').val()) msg = $input.data('msgMatch');
            else if (this.maxLength > 0 && this.value.length > this.maxLength) msg = $input.data('msgMaxlength');
            else if (!this.checkValidity()) msg = $input.data('msgInvalid') || this.validationMessage;

            if (show) {
                const $group = $(this).closest('.form-group');
                $group.find('.js-msg').remove();
                $input.toggleClass('is-bad', !!msg).attr('aria-invalid', !!msg);
                if (msg) $('<div class="js-msg" role="alert"></div>').text(msg).appendTo($group);
            }
            if (msg) ok = false;
        });
        return ok;
    }

    function mark($s, done) {
        const $num = $s.toggleClass('is-done', done).find('.sec-num');
        $num.html(done ? '<i class="fa-solid fa-check"></i>' : $num.data('num'));
        const text = $s.find('input:not([type=password])').first().val();
        $s.find('.sec-sum').text(done ? (text || 'Done') : '');
    }

    function next($s) {
        if (!check($s, true)) return;
        mark($s, true);
        const $todo = $secs.not('.is-done').first();
        if ($todo.length) {
            open($todo);
            $todo.find('input').first().trigger('focus');
        } else {
            $s.removeClass('is-open');
            $form.find('.btn-login').trigger('focus');
        }
    }

    $form.on('click', '.sec-head', function () { open($(this).closest('.sec')); });
    $form.on('click', '.sec-next', function () { next($(this).closest('.sec')); });
    $form.on('keydown', 'input', function (e) {
        const $s = $(this).closest('.sec');
        if (e.key === 'Enter' && $s.find('.sec-next').length) { e.preventDefault(); next($s); }
    });
    $form.on('input', 'input', function () {
        const $s = $(this).closest('.sec');
        if ($s.hasClass('is-done') && !check($s, false)) mark($s, false);
    });
    $form.on('submit', function (e) {
        let $bad = null;
        $secs.each(function () {
            const ok = check($(this), true);
            mark($(this), ok);
            if (!ok && !$bad) $bad = $(this);
        });
        if ($bad) { e.preventDefault(); open($bad); }
    });

    // Open the section with a server error, otherwise the first one
    const $error = $secs.has('.field-error').first();
    open($error.length ? $error : $secs.first());
});
    </script>
@endpush