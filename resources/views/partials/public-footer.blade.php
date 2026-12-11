@php($repositoryUrl = 'https://github.com/'.config('services.github.repository'))

<footer class="bg-gray-900 text-gray-400 [&_a]:focus-visible:outline-gray-300">
    <div class="mx-auto grid max-w-6xl grid-cols-2 gap-8 px-4 py-10 sm:px-6 sm:py-12 md:grid-cols-[2fr_1fr_1fr_1fr]">
        <div class="col-span-2 flex flex-col gap-4 md:col-span-1">
            <a href="{{ route('home') }}" class="flex w-fit items-center gap-2 text-white" aria-label="Eduno home">
                <span class="grid size-8 place-items-center rounded bg-white text-sm font-bold text-gray-900" aria-hidden="true">E</span>
                <span class="font-semibold">Eduno</span>
            </a>
            <p class="max-w-sm text-sm leading-relaxed">Education management for organisations, admissions, staff, academics, and assets &mdash; in one connected workspace.</p>
            <a href="https://educoapp.org" class="inline-flex w-fit items-center gap-1 py-1 text-sm text-white underline-offset-4 hover:underline">educoapp.org @include('assets.svgs.arrow-corner')</a>
        </div>
        <nav aria-labelledby="footer-explore" class="flex flex-col gap-1 text-sm">
            <h2 id="footer-explore" class="mb-2 font-semibold text-white">Explore</h2>
            <a href="{{ route('home') }}#modules" class="w-fit py-1 hover:text-white">Modules</a>
            <a href="{{ route('home') }}#getting-started" class="w-fit py-1 hover:text-white">Getting started</a>
            <a href="{{ route('home') }}#technology" class="w-fit py-1 hover:text-white">Technology</a>
            <div class="flex min-w-0 items-center gap-2">
                <a href="{{ route('updates') }}" class="shrink-0 py-1 hover:text-white">Updates</a>
                <a href="{{ route('updates') }}" data-latest-commit data-feed-url="{{ route('updates.latest') }}" aria-label="Latest commit" class="min-w-0 max-w-32 flex-1">
                    <div data-commit-label class="block truncate rounded bg-white px-2.5 py-1 text-[11px] leading-5 text-gray-900">Latest commit</div>
                </a>
            </div>
        </nav>
        <nav aria-labelledby="footer-account" class="flex flex-col gap-1 text-sm">
            <h2 id="footer-account" class="mb-2 font-semibold text-white">Account</h2>
            @auth
                <a href="{{ route('dashboard') }}" class="w-fit py-1 hover:text-white">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="w-fit py-1 hover:text-white">Login</a>
                <a href="{{ route('register') }}" class="w-fit py-1 hover:text-white">Register</a>
                <a href="{{ route('forgot-password') }}" class="w-fit py-1 hover:text-white">Forgot password</a>
            @endauth
        </nav>
        <nav aria-labelledby="footer-github" class="col-span-2 flex flex-col gap-1 text-sm md:col-span-1">
            <h2 id="footer-github" class="mb-2 font-semibold text-white">GitHub</h2>
            <a href="{{ $repositoryUrl }}" class="inline-flex w-fit items-center gap-1 py-1 hover:text-white">Source code @include('assets.svgs.arrow-corner') </a>
            <a href="{{ $repositoryUrl }}/issues/new/choose" class="inline-flex w-fit items-center gap-1 py-1 hover:text-white">Report an issue @include('assets.svgs.arrow-corner') </a>
            <p class="mt-1 max-w-xs text-xs leading-relaxed">Browse or clone the public repository and follow development on GitHub.</p>
        </nav>
    </div>
    <div class="border-t border-gray-800">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 py-4 text-center text-xs sm:flex-row sm:px-6 sm:text-left">
            <p>&copy; {{ now()->year }} Eduno &middot; educoapp.org</p>
            <a href="#main-content" class="py-1 hover:text-white">Back to top &uarr;</a>
        </div>
    </div>
    <div class="mx-auto max-w-6xl px-4 pb-8 pt-2 sm:px-6 sm:pb-12">
        <a href="https://educoapp.org" class="mx-auto block w-fit rounded focus-visible:outline-2 focus-visible:outline-offset-4">
            <span class="footer-wordmark">educoapp.org</span>
        </a>
    </div>
</footer>
