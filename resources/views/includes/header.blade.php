<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@isset($siteSettings){{ $siteSettings['meta_title'] }}@else Eduno | {{ trim($__env->yieldContent('page-title')) ?: (trim($__env->yieldContent('dashboard-title')) ?: 'Dashboard') }}@endisset</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('favicon.svg') }}?v=eduno" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=eduno">

        @isset($siteSettings)
            <meta name="description" content="{{ $siteSettings['meta_description'] }}">
            <meta property="og:title" content="{{ $siteSettings['meta_title'] }}">
            <meta property="og:description" content="{{ $siteSettings['meta_description'] }}">
            <meta property="og:type" content="website">
            @if ($siteSettings['og_image_url'] !== '')
                <meta property="og:image" content="{{ $siteSettings['og_image_url'] }}">
            @endif
            @if ($siteSettings['google_analytics_id'] !== '')
                <script async src="https://www.googletagmanager.com/gtag/js?id={{ urlencode($siteSettings['google_analytics_id']) }}"></script>
                <script>
                    window.dataLayer = window.dataLayer || [];
                    function gtag(){dataLayer.push(arguments);}
                    gtag('js', new Date());
                    gtag('config', @json($siteSettings['google_analytics_id']));
                </script>
            @endif
            @if ($siteSettings['meta_pixel_id'] !== '')
                <script>
                    !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                    n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
                    n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
                    t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}
                    (window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
                    fbq('init', @json($siteSettings['meta_pixel_id']));
                    fbq('track', 'PageView');
                </script>
            @endif
        @endisset

        @fonts

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @else
            
        @endif
    </head>
    <body class="h-[100dvh]">
