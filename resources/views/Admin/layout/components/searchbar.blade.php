<div id="topbar">

    @if ($search ?? false)
        <div class="search-wrap">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass s-icon"></i>
                <form method="GET">
                    <input type="text" placeholder="Search {{ Str::headline(collect(request()->segments())->last() ?? 'Dashboard') }}…"
                        id="searchInput" name="keyword" value="{{ request()->query('keyword', '') }}">
                </form>
                <div class="search-kbd">
                    <span class="kbd" id="searchModKey">Ctrl</span>
                    <span class="kbd-plus">+</span>
                    <span class="kbd">K</span>
                </div>
            </div>
        </div>
    @endif

    <div class="d-flex align-items-center gap-2 ms-auto">
        <div class="top-btn" id="darkModeBtn"><i class="fa-regular fa-moon"></i></div>
        <div class="top-btn" onclick="showAlert('info')">
            <i class="fa-regular fa-bell"></i>
            <span class="notif-dot"></span>
        </div>
        <div class="top-btn" onclick="showNotice('progress')"><i class="fa-solid fa-rotate"></i></div>
        <div class="dropdown">
            <button class="avatar-btn border-0" type="button" id="adminUserMenu" data-bs-toggle="dropdown"
                aria-expanded="false" aria-label="Open account menu">
                JD
            </button>
            <ul class="dropdown-menu dropdown-menu-end admin-user-dropdown" aria-labelledby="adminUserMenu">
                <li><a class="dropdown-item" href="{{ url('/admin/profile') }}"><i class="fa-regular fa-user me-2"></i>Profile</a></li>
                <li><a class="dropdown-item" href="{{ url('/admin/settings') }}"><i class="fa-solid fa-gear me-2"></i>Settings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('admin.logout') }}"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<style>
    .admin-user-dropdown {
        min-width: 13.5rem;
        margin-top: .65rem !important;
        padding: .5rem;
        border: 1px solid #e8edf4;
        border-radius: .85rem;
        background: #fff;
        box-shadow: 0 12px 32px rgba(27, 39, 56, .14);
    }

    .admin-user-dropdown .dropdown-item {
        display: flex;
        align-items: center;
        padding: .65rem .75rem;
        border-radius: .55rem;
        color: #344256;
        font-size: .9rem;
        transition: background-color .15s ease, color .15s ease;
    }

    .admin-user-dropdown .dropdown-item i {
        width: 1.1rem;
        color: #718198;
    }

    .admin-user-dropdown .dropdown-item:hover,
    .admin-user-dropdown .dropdown-item:focus {
        color: #2457c5;
        background: #eef4ff;
    }

    .admin-user-dropdown .dropdown-item:hover i,
    .admin-user-dropdown .dropdown-item:focus i {
        color: #2457c5;
    }

    .admin-user-dropdown .dropdown-divider {
        margin: .4rem .35rem;
        border-color: #edf0f5;
    }

    body.dark-mode .admin-user-dropdown {
        border-color: #374151;
        background: #202a38;
        box-shadow: 0 12px 32px rgba(0, 0, 0, .35);
    }

    body.dark-mode .admin-user-dropdown .dropdown-item {
        color: #d7dfeb;
    }

    body.dark-mode .admin-user-dropdown .dropdown-item i {
        color: #9aa9bd;
    }

    body.dark-mode .admin-user-dropdown .dropdown-item:hover,
    body.dark-mode .admin-user-dropdown .dropdown-item:focus {
        color: #a9c5ff;
        background: #2b3b55;
    }

    body.dark-mode .admin-user-dropdown .dropdown-item:hover i,
    body.dark-mode .admin-user-dropdown .dropdown-item:focus i {
        color: #a9c5ff;
    }

    body.dark-mode .admin-user-dropdown .dropdown-divider {
        border-color: #374151;
    }
</style>

@push('js')
    <script>
        $(function() {

            const isApple = /Mac|iPhone|iPad|iPod/i.test(
                navigator.userAgentData?.platform || navigator.platform || navigator.userAgent
            );
            if (isApple) {
                $('#searchModKey').text('⌘');
            }

            $(document).on('keydown', function(e) {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    if (!$('#searchInput').length) return;
                    e.preventDefault();
                    $('#searchInput').focus();
                }
                if (e.key === 'Escape') {
                    $('#searchInput').blur();
                }
            });

            $('#darkModeBtn').on('click', function() {
                $('body').toggleClass('dark-mode');
                const isDark = $('body').hasClass('dark-mode');
                $(this).find('i').toggleClass('fa-moon', !isDark).toggleClass('fa-sun', isDark);
                localStorage.setItem('darkMode', isDark ? '1' : '0');
            });

            if (localStorage.getItem('darkMode') === '1') {
                $('body').addClass('dark-mode');
                $('#darkModeBtn i').removeClass('fa-moon').addClass('fa-sun');
            }

        });
    </script>
@endpush
