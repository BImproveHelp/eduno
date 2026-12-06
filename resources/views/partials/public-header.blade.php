<a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-20 focus:rounded focus:bg-white focus:p-3">Skip to content</a>

<header class="sticky top-0 z-10 border-b border-gray-200 bg-white/70 backdrop-blur">
    <nav aria-label="Main navigation" class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-4 py-3 sm:gap-3 sm:px-6">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="Eduno home">
            <span class="grid size-8 place-items-center rounded bg-gray-900 text-sm font-bold text-white" aria-hidden="true">E</span>
            <span class="flex flex-col leading-tight">
                <span class="font-semibold">Eduno</span>
                <span class="text-xs text-gray-500 max-[374px]:hidden">educoapp.org</span>
            </span>
        </a>
        <div class="flex items-center gap-1 text-sm sm:gap-4">
            <a href="{{ route('home') }}#modules" class="hidden text-gray-600 hover:text-gray-900 sm:block">Modules</a>
            <a href="{{ route('home') }}#getting-started" class="hidden text-gray-600 hover:text-gray-900 sm:block">Getting started</a>
            @auth
                <a href="{{ route('dashboard') }}" class="rounded bg-gray-900 px-2 py-2 text-white hover:bg-gray-700 sm:px-3">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="hidden text-gray-600 hover:text-gray-900 sm:block">Login</a>
                <a href="{{ route('register') }}" class="rounded bg-gray-900 px-2 py-2 text-white hover:bg-gray-700 sm:px-3">Register</a>
            @endauth
            <a href="https://github.com/{{ config('services.github.repository') }}" aria-label="View Eduno repository on GitHub" title="View repository on GitHub" class="grid size-10 shrink-0 place-items-center rounded text-gray-600 hover:bg-gray-100 hover:text-gray-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-900">
                <x-icon name="github" />
            </a>
            <details class="relative sm:hidden" data-mobile-menu>
                <summary class="grid size-10 cursor-pointer list-none place-items-center rounded border border-gray-300 bg-white text-gray-600 hover:bg-gray-100 [&::-webkit-details-marker]:hidden" aria-label="Open menu">
                    <x-icon name="menu" />
                </summary>
                <div class="absolute right-0 top-12 flex w-56 flex-col rounded border border-gray-300 bg-white p-2 shadow-lg">
                    <a href="{{ route('home') }}#modules" class="rounded px-3 py-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900">Modules</a>
                    <a href="{{ route('home') }}#getting-started" class="rounded px-3 py-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900">Getting started</a>
                    @guest
                        <a href="{{ route('login') }}" class="rounded px-3 py-2 text-gray-600 hover:bg-gray-100 hover:text-gray-900">Login</a>
                    @endguest
                </div>
            </details>
        </div>
    </nav>
</header>
