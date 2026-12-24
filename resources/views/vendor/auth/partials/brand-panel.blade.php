<aside class="brand-panel">
    @if ($siteLogo)
        <img class="auth-site-logo" src="{{ asset('storage/' . ltrim($siteLogo, '/')) }}" alt="{{ $siteTitle }}">
    @else
        <div class="site-name">{{ $siteTitle }}</div>
    @endif

    <h1>{{ $heading }} <span>{{ $accent }}</span></h1>
    <p class="panel-lead">Manage your products, orders and payouts in one place.</p>

    <div class="journey" aria-hidden="true">
        <div class="j-stage">
            <div class="orbit"><span><i class="fa-solid fa-box"></i></span><span><i
                        class="fa-solid fa-truck"></i></span><span><i class="fa-solid fa-indian-rupee-sign"></i></span>
            </div>
            <div class="j-slide" style="--d:0s"><i class="fa-solid fa-user-plus"></i></div>
            <div class="j-slide" style="--d:3s"><i class="fa-solid fa-circle-check"></i></div>
            <div class="j-slide" style="--d:6s"><i class="fa-solid fa-box-open"></i></div>
            <div class="j-slide" style="--d:9s"><i class="fa-solid fa-bag-shopping"></i></div>
            <div class="j-slide" style="--d:12s"><i class="fa-solid fa-wallet"></i></div>
            <div class="j-slide" style="--d:15s"><i class="fa-solid fa-users"></i></div>
            <div class="j-slide" style="--d:18s"><i class="fa-solid fa-shield-halved"></i></div>
        </div>
    </div>

    <div class="deco" aria-hidden="true"><i class="d1"></i><i class="d2"></i><i class="d3"></i><i
            class="d4"></i><i class="d5"></i><i class="d6"></i><i class="d7"></i></div>
</aside>

@push('js')
    <script>
        jQuery(function($) {
            $('.toggle-pw').off('click.auth').on('click.auth', function() {
                const $button = $(this);
                const $input = $button.siblings('input');
                const show = $input.prop('type') === 'password';
                $input.prop('type', show ? 'text' : 'password');
                $button.find('i').toggleClass('fa-eye', show).toggleClass('fa-eye-slash', !show);
                $button.attr('aria-label', show ? 'Hide password' : 'Show password');
            });

            $('.auth-form').on('submit', function(event) {
                const $form = $(this);
                setTimeout(function() {
                    if (event.isDefaultPrevented()) return; // validation stopped the submit
                    const $button = $form.find('.btn-login').prop('disabled', true);
                    $button.children().addClass('is-hidden').filter('.login-spinner')
                        .removeClass('is-hidden').addClass('is-visible');
                });
            });
        });
    </script>
@endpush
