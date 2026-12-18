@php
    $siteFavicon = setting('site_favicon');
    $siteFaviconDirectory = $siteFavicon ? dirname($siteFavicon) : null;
@endphp

<!-- Favicon set -->
@if ($siteFavicon)
    <link rel="icon" href="{{ asset('storage/' . ltrim($siteFavicon, '/')) }}" />
    <link rel="icon" type="image/png" sizes="32x32"
        href="{{ asset('storage/' . ltrim($siteFaviconDirectory . '/favicon-32x32.png', '/')) }}" />
    <link rel="icon" type="image/png" sizes="16x16"
        href="{{ asset('storage/' . ltrim($siteFaviconDirectory . '/favicon-16x16.png', '/')) }}" />
    <link rel="apple-touch-icon" sizes="180x180"
        href="{{ asset('storage/' . ltrim($siteFaviconDirectory . '/apple-touch-icon.png', '/')) }}" />
@else
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/global/images/favicon.ico') }}" />
    <link rel="icon" type="image/png" sizes="32x32"
        href="{{ asset('assets/global/images/favicon-32x32.png') }}" />
    <link rel="icon" type="image/png" sizes="16x16"
        href="{{ asset('assets/global/images/favicon-16x16.png') }}" />
    <link rel="apple-touch-icon" sizes="180x180"
        href="{{ asset('assets/global/images/apple-touch-icon.png') }}" />
@endif
    