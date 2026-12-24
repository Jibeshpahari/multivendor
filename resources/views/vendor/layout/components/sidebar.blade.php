<script>
    (function() {
        var html = document.documentElement;
        var KEY = 'sidebar_collapsed_pages';
        var page = @json(Route::currentRouteName() ?? request()->path());

        html.classList.add('no-transition');

        try {
            var saved = JSON.parse(localStorage.getItem(KEY)) || {};
            if (saved[page]) {
                html.classList.add('sb-collapsed');

                if (sessionStorage.getItem('sb_peek') === '1') {
                    html.classList.add('sb-peek');
                }
            }
            sessionStorage.removeItem('sb_peek');
        } catch (e) {}
    })();
</script>

@php
    $siteLogo = setting('site_logo');
    $siteTitle = setting('site_title');
    abort_if(blank($siteTitle), 500, 'The site title setting is not configured.');

    $vendorUser = auth()->user();
    $storeName = $vendorUser?->vendorProfile?->store_name ?: $vendorUser?->name ?? 'Vendor Store';
    $storeInitial = strtoupper(mb_substr($storeName, 0, 1));
    $siteInitial = mb_substr($siteTitle, 0, 1);
@endphp

<div id="sidebar">

    <div class="sidebar-logo">
        @if ($siteLogo)
            <img class="sidebar-logo-image" src="{{ asset('storage/' . ltrim($siteLogo, '/')) }}"
                alt="{{ $siteTitle }}">
        @else
            <div class="logo-mark">{{ $siteInitial }}</div>
            <span class="logo-text">{{ $siteTitle }}</span>
        @endif
    </div>

    <nav class="nav-section">
        <p class="nav-label">Main</p>
        <ul class="nav-list">
            <li class="nav-item {{ isActive('vendor.dashboard') || isActive('vendor.dashboard.*') ? 'active open' : '' }}"
                data-tip="Dashboard">
                <a href="{{ route('vendor.dashboard') }}">
                    <span class="nav-icon"><i class="fa-solid fa-gauge-high"></i></span>
                    <span class="nav-text {{ isActive('vendor.dashboard') ? 'active' : '' }}">Dashboard</span>
                </a>
            </li>
            <li class="nav-item {{ isActive('vendor.products.*') ? 'active' : '' }}" data-tip="Products">
                <a href="{{ route('vendor.products.index') }}">
                    <span class="nav-icon"><i class="fa-solid fa-box"></i></span>
                    <span class="nav-text {{ isActive('vendor.products.*') ? 'active' : '' }}">Products</span>
                </a>
            </li>
            <li class="nav-item has-sub {{ isActive('vendor.categories.*') ? 'active open' : '' }}"
                data-tip="Categories">
                <a href="javascript:void(0)">
                    <span class="nav-icon"><i class="fa-solid fa-tags"></i></span>
                    <span class="nav-text">Categories</span>
                    <i class="fa-solid fa-chevron-right nav-arrow"></i>
                </a>
                <ul class="sub-menu {{ isActive('vendor.categories.*') ? 'open' : '' }}">
                    <li class="sub-item {{ request()->query('tab', 'approved') === 'approved' ? 'active' : '' }}">
                        <a href="{{ route('vendor.categories.index', ['tab' => 'approved']) }}">
                            <span>Marketplace</span>
                            @isset($approvedCount)
                                <span class="vendor-category-menu-count">{{ $approvedCount }}</span>
                            @endisset
                        </a>
                    </li>
                    <li class="sub-item {{ request()->query('tab') === 'requests' ? 'active' : '' }}">
                        <a href="{{ route('vendor.categories.index', ['tab' => 'requests']) }}">
                            <span>My Requests</span>
                            @isset($requestCount)
                                <span class="vendor-category-menu-count">{{ $requestCount }}</span>
                            @endisset
                        </a>
                    </li>
                </ul>
            </li>
            <li class="nav-item" data-tip="Orders">
                <a href="#">
                    <span class="nav-icon"><i class="fa-solid fa-bag-shopping"></i></span>
                    <span class="nav-text">Orders</span>
                </a>
            </li>
            <li class="nav-item" data-tip="Customers">
                <a href="#">
                    <span class="nav-icon"><i class="fa-solid fa-users"></i></span>
                    <span class="nav-text">Customers</span>
                </a>
            </li>
            <li class="nav-item" data-tip="Analytics">
                <a href="#">
                    <span class="nav-icon"><i class="fa-solid fa-chart-line"></i></span>
                    <span class="nav-text">Analytics</span>
                </a>
            </li>
            <li class="nav-item" data-tip="Support">
                <a href="#">
                    <span class="nav-icon"><i class="fa-regular fa-circle-question"></i></span>
                    <span class="nav-text">Support</span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="sidebar-profile">
        <div class="profile-avatar">{{ $storeInitial }}</div>
        <div class="profile-info">
            <div class="profile-name">{{ $storeName }}</div>
            <div class="profile-role">Vendor</div>
        </div>
        <i class="fa-solid fa-ellipsis profile-more"></i>
    </div>

    <div class="sidebar-toggle" id="sidebarToggle">
        <i class="fa-solid fa-chevron-left"></i>
    </div>

</div>

@push('js')
    <script>
        $(function() {
            var STORAGE_KEY = 'sidebar_collapsed_pages';
            var PAGE_KEY = @json(Route::currentRouteName() ?? request()->path());

            var $html = $(document.documentElement);
            var $sidebar = $('#sidebar');
            var peekTimer = null;
            var suppressPeek = false;

            requestAnimationFrame(function() {
                requestAnimationFrame(function() {
                    $html.removeClass('no-transition');
                });
            });

            if ($html.hasClass('sb-peek')) {
                setTimeout(function() {
                    if (!$sidebar.is(':hover')) {
                        $html.removeClass('sb-peek');
                    }
                }, 400);
            }

            function saveSidebarState(collapsed) {
                try {
                    var saved = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
                    if (collapsed) {
                        saved[PAGE_KEY] = true;
                    } else {
                        delete saved[PAGE_KEY];
                    }
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(saved));
                } catch (e) {}
            }

            $sidebar
                .on('mouseenter', function() {
                    if (suppressPeek) return;
                    clearTimeout(peekTimer);
                    peekTimer = setTimeout(function() {
                        $html.addClass('sb-peek');
                    }, 120);
                })
                .on('mouseleave', function() {
                    suppressPeek = false;
                    clearTimeout(peekTimer);
                    $html.removeClass('sb-peek');
                });

            $sidebar.on('click', 'a[href]', function() {
                var href = $(this).attr('href');
                if (!href || href === '#' || href.indexOf('javascript:') === 0) return;
                try {
                    if ($html.hasClass('sb-collapsed') && $html.hasClass('sb-peek')) {
                        sessionStorage.setItem('sb_peek', '1');
                    }
                } catch (e) {}
            });

            $('#sidebarToggle').on('click', function() {
                var collapsed = $html.toggleClass('sb-collapsed').hasClass('sb-collapsed');

                if (collapsed) {
                    clearTimeout(peekTimer);
                    $html.removeClass('sb-peek');
                    suppressPeek = true;
                }

                saveSidebarState(collapsed);
            });

            $('.has-sub').on('click', function(e) {
                if ($(e.target).closest('.sub-menu').length) return;

                var $item = $(this);
                var $sub = $item.find('.sub-menu');
                var isOpen = $item.hasClass('open');

                $('.has-sub.open').not($item).removeClass('open')
                    .find('.sub-menu').removeClass('open');

                $item.toggleClass('open', !isOpen);
                $sub.toggleClass('open', !isOpen);
            });

            $('.sub-menu').each(function() {
                if ($(this).find('.sub-item.active').length) {
                    $(this).addClass('open')
                        .closest('.has-sub').addClass('open');
                }
            });
        });
    </script>
@endpush
