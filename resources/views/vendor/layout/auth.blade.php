<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="description" content="{{ $title ?? 'Vendor' }}" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#ffffff" />

    {{-- Favicons --}}
    @include('global.components.favicon')
    
    {{-- <link rel="manifest" href="{{ asset('site.webmanifest') }}" /> --}}

    <title>{{ empty($title) ? '' : $title . ' | ' }}{{ setting('site_title') }}</title>

    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="{{ asset('assets/global/css/bootstrap.min.css') }}">
    <!-- Font Awesome 7 -->
    <link rel="stylesheet" href="{{ asset('assets/global/css/fontawesome-7.3.1.min.css') }}">
    <script src="https://ajax.googleapis.com/ajax/libs/webfont/1.6.26/webfont.js"></script>
    <script>
        WebFont.load({
            google: {
                families: [
                    "Public Sans:300,400,500,600,700",
                    "DM Sans:300,400,500,600",
                    "Syne:700,800",
                    "Poppins:300,400,500,600,700,800",
                    "Inter:300,400,500,600,700",
                    "Cookie:300,400,500,600,700,800",
                ]
            },
            custom: {
                // Font Awesome is loaded separately above, so only Simple Line Icons are loaded here.
                families: ["simple-line-icons"],
                urls: ["{{ asset('assets/vendor/css/fonts.min.css') }}"],
            },
            active: function() {
                sessionStorage.fonts = true;
            },
        });
    </script>
    <link href="{{ asset('assets/vendor/css/login.css') }}" rel="stylesheet" />
    @stack('css')

    <!-- CSRF Token (Laravel) -->
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    <!-- jQuery -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>

<body>
    @yield('content')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('assets/vendor/js/script.js') }}"></script>
    @stack('js')
</body>

</html>
