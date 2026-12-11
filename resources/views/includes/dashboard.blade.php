@extends('includes.main')

@section('content')
    <div data-dashboard class="relative flex h-dvh bg-white text-gray-900">
        <a href="#main-content" class="sr-only z-50 rounded bg-white p-3 focus:not-sr-only focus:absolute">Skip to content</a>
        @include('includes.navbar')
        <button data-nav-overlay type="button" aria-label="Close navigation" class="absolute inset-0 z-10 bg-black/25 md:hidden" hidden></button>

        <div class="min-w-0 flex-1 overflow-y-auto">
            <header class="flex min-h-16 flex-wrap items-center justify-between gap-2 border-b border-gray-300 px-4 py-2 sm:gap-4 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button data-nav-toggle type="button" aria-label="Toggle navigation" aria-controls="dashboard-navigation" aria-expanded="false" class="rounded border border-gray-300 p-2 md:hidden">
                        <x-icon name="menu" />
                    </button>
                    <nav aria-label="Breadcrumb">
                        <ol class="flex flex-wrap items-center gap-2 text-sm">
                            @if (request()->routeIs('dashboard'))
                                <li aria-current="page">Dashboard</li>
                            @else
                                <li><a href="{{ route('dashboard') }}" class="underline underline-offset-4 hover:text-gray-600">Dashboard</a></li>
                                <li aria-hidden="true" class="text-gray-500">/</li>
                                <li aria-current="page">@yield('dashboard-title')</li>
                            @endif
                        </ol>
                    </nav>
                </div>
                <div class="flex min-w-0 flex-wrap items-center gap-2 sm:gap-4">
                    <div data-quick-search class="relative">
                        <label class="flex w-36 items-center gap-2 rounded border border-gray-300 px-2 py-2 focus-within:outline focus-within:outline-gray-500 sm:w-64">
                            <x-icon name="search" class="size-4 text-gray-500" />
                            <span class="sr-only">Search menus</span>
                            <input data-quick-search-input type="search" placeholder="Search menus" autocomplete="off" aria-controls="quick-search-results" aria-describedby="quick-search-shortcut" aria-keyshortcuts="Control+K Meta+K" class="w-full min-w-0 bg-transparent text-sm outline-none">
                            <kbd id="quick-search-shortcut" class="hidden shrink-0 text-xs text-gray-500 sm:inline">Ctrl + K</kbd>
                        </label>
                        <div id="quick-search-results" data-quick-search-results hidden class="absolute left-0 z-50 mt-1 max-h-80 w-72 max-w-[calc(100vw-2rem)] overflow-y-auto rounded border border-gray-300 bg-white p-1 sm:right-0 sm:left-auto">
                            <p data-quick-search-status role="status" aria-live="polite" class="px-3 py-2 text-xs text-gray-500"></p>
                            <ul>
                                @foreach (auth()->user()->navigationGroups() as $group)
                                    @foreach ($group['items'] as $item)
                                        @foreach ($item['children'] ?? [$item] as $entry)
                                            @if (isset($entry['route']))
                                                <li data-quick-search-item data-search-text="{{ $entry['label'].' '.$group['label'].' '.(isset($item['children']) ? $item['label'] : '') }}" hidden>
                                                    <a href="{{ route($entry['route']).(isset($entry['fragment']) ? '#'.$entry['fragment'] : '') }}" class="block rounded px-3 py-2 text-sm hover:bg-gray-100 focus:bg-gray-100">
                                                        <span class="block font-medium">{{ $entry['label'] }}</span>
                                                        <span class="block text-xs text-gray-500">{{ $group['label'] }}@if (isset($item['children'])) &middot; {{ $item['label'] }}@endif</span>
                                                    </a>
                                                </li>
                                            @endif
                                        @endforeach
                                    @endforeach
                                @endforeach
                                <li data-quick-search-item data-search-text="Update profile Account" hidden>
                                    <a href="{{ route('profile.edit') }}" class="block rounded px-3 py-2 text-sm hover:bg-gray-100 focus:bg-gray-100">
                                        <span class="block font-medium">Update profile</span>
                                        <span class="block text-xs text-gray-500">Account</span>
                                    </a>
                                </li>
                                <li data-quick-search-item data-search-text="Application settings modules menu Account" hidden>
                                    <a href="{{ route('settings.application') }}" class="block rounded px-3 py-2 text-sm hover:bg-gray-100 focus:bg-gray-100">
                                        <span class="block font-medium">Application settings</span>
                                        <span class="block text-xs text-gray-500">Account</span>
                                    </a>
                                </li>
                                <li data-quick-search-item data-search-text="Help about modules updates commits" hidden>
                                    <a href="{{ route('help') }}" class="block rounded px-3 py-2 text-sm hover:bg-gray-100 focus:bg-gray-100">
                                        <span class="block font-medium">Help</span>
                                        <span class="block text-xs text-gray-500">About Eduno and latest updates</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <a href="{{ request()->routeIs('dashboard') ? '#announcements' : route('dashboard').'#announcements' }}" class="rounded p-2 text-gray-600 hover:bg-gray-100" aria-label="View announcements">
                        <x-icon name="bell" />
                    </a>
                    <details id="profile" data-profile-menu class="relative">
                        <summary class="max-w-28 cursor-pointer truncate list-none rounded px-2 py-2 text-sm hover:bg-gray-100 sm:max-w-56 [&::-webkit-details-marker]:hidden">
                            {{ auth()->user()->name }}
                        </summary>
                        <div class="absolute right-0 z-40 mt-2 w-60 rounded border border-gray-300 bg-white p-1 shadow-lg">
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm hover:bg-gray-100"><x-icon name="user" size="size-4" class="text-gray-500" />Update profile</a>
                            <a href="{{ route('organisation.edit') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm hover:bg-gray-100"><x-icon name="building" size="size-4" class="text-gray-500" />Organisation information</a>
                            <a href="{{ route('settings.application') }}" class="flex items-center gap-2.5 rounded px-3 py-2 text-sm hover:bg-gray-100"><x-icon name="sliders" size="size-4" class="text-gray-500" />Application settings</a>
                            <div class="my-1 border-t border-gray-200"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="group flex w-full cursor-pointer items-center gap-2.5 rounded px-3 py-2 text-left text-sm text-gray-900 transition-colors hover:bg-red-50 hover:text-red-700 focus-visible:bg-red-50 focus-visible:text-red-700"><x-icon name="logout" size="size-4" class="text-gray-500 group-hover:text-red-600" />Logout</button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>

            <main id="main-content" class="flex flex-col gap-6 p-4 sm:p-6">
                @if (session('status'))
                    <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ session('status') }}</p>
                @endif
                @yield('dashboard-content')
            </main>
        </div>
    </div>
@endsection
