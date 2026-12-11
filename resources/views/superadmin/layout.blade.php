<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>Eduno | Superadmin - @yield('title', 'Dashboard')</title>
        @fonts
        @livewireStyles
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body data-superadmin class="min-h-dvh bg-gray-50 font-space-grotesk text-gray-900">
        @auth('superadmin')
            <header class="border-b border-gray-200 bg-white">
                <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <a href="{{ route('superadmin.dashboard') }}" class="font-semibold">Eduno <span class="text-gray-500">/ Superadmin</span></a>
                    <div class="flex flex-wrap items-center gap-1 text-sm font-medium">
                        @foreach ([
                            ['superadmin.dashboard', 'grid', 'Overview'],
                            ['superadmin.registrations.index', 'users', 'Users'],
                            ['superadmin.settings.edit', 'settings', 'Landing settings'],
                        ] as [$route, $icon, $label])
                            <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
                                @class(['inline-flex items-center gap-2 rounded px-3 py-2 hover:bg-gray-100', 'bg-gray-100 text-gray-900' => request()->routeIs($route), 'text-gray-600' => ! request()->routeIs($route)])>
                                <x-icon :name="$icon" size="size-4" />{{ $label }}
                            </a>
                        @endforeach
                        <form method="POST" action="{{ route('superadmin.logout') }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-2 rounded border border-gray-300 px-3 py-1.5 hover:bg-gray-100"><x-icon name="logout" size="size-4" />Sign out</button>
                        </form>
                    </div>
                </nav>
            </header>
        @endauth

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
            @if (session('status'))
                <p role="status" class="mb-6 rounded border border-green-200 bg-green-50 p-3 text-sm text-green-900">{{ session('status') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="mb-6 rounded border border-red-200 bg-red-50 p-3 text-sm text-red-900">{{ session('error') }}</p>
            @endif
            @yield('content')
        </main>
        @livewireScripts
    </body>
</html>
