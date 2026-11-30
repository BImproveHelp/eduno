<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Eduno | @yield('title')</title>
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('favicon.svg') }}?v=eduno" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=eduno">
        <style>
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; font-family: system-ui, sans-serif; color: #1f2937; }
            main { display: flex; align-items: center; gap: 1rem; padding: 1rem; }
            h1 { margin: 0; padding-right: 1rem; border-right: 1px solid #d1d5db; font-size: 1.125rem; }
            p { margin: 0; }
        </style>
    </head>
    <body>
        <main>
            <h1>@yield('code')</h1>
            <p>@yield('message')</p>
        </main>
    </body>
</html>
