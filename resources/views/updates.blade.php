@extends('includes.main')

@section('page-title', 'Updates')

@section('content')
    @php($repositoryUrl = 'https://github.com/' . config('services.github.repository'))

    <div
        class="min-h-dvh bg-white text-gray-900 [&_a]:focus-visible:outline-2 [&_a]:focus-visible:outline-offset-4 [&_a]:focus-visible:outline-gray-500 [&_summary]:focus-visible:outline-2 [&_summary]:focus-visible:outline-gray-500">
        @include('partials.public-header')

        <main id="main-content" class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-10 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-4">
                <a href="{{ route('home') }}"
                    class="w-fit py-1 text-sm text-gray-500 hover:text-gray-900 flex gap-2 items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9.83 6a30.2 30.2 0 0 0-5.62 5.406A.95.95 0 0 0 4 12m5.83 6a30.2 30.2 0 0 1-5.62-5.406A.95.95 0 0 1 4 12m0 0h16"
                            fill="none" />
                    </svg>

                    Back to Eduno</a>
                <h1 class="text-3xl font-semibold sm:text-4xl">Updates &amp; fixes</h1>
                <p class="max-w-2xl leading-relaxed text-gray-600">Follow Eduno's development through the public GitHub
                    commit history. Code changes, improvements, and fixes appear here by date.</p>
                <p class="text-xs text-gray-500">Newest first &middot; Commit dates in UTC &middot; Refreshed every five
                    minutes</p>
            </header>

            <div class="grid items-start gap-10 lg:grid-cols-[2fr_1fr]">
                <section aria-label="Commit timeline" class="min-w-0">
                    @if ($error)
                        <div role="alert" class="flex flex-col gap-3 rounded border border-gray-300 bg-gray-50 p-5">
                            <h2 class="font-semibold">GitHub updates are temporarily unavailable</h2>
                            <p class="text-sm leading-relaxed text-gray-600">{{ $error }}</p>
                            <a href="{{ $repositoryUrl }}/commits"
                                class="w-fit py-1 text-sm font-medium underline underline-offset-4">View commit history on
                                GitHub</a>
                        </div>
                    @elseif ($commits->isEmpty())
                        <div class="rounded border border-gray-300 bg-gray-50 p-5">
                            <h2 class="font-semibold">No commits on this page</h2>
                            <p class="mt-2 text-sm text-gray-600">Check back for new updates, or browse the project's
                                history on GitHub.</p>
                        </div>
                    @else
                        <div class="flex flex-col gap-8">
                            @foreach (collect($commits->items())->groupBy(fn($commit) => $commit['date']->toDateString()) as $date => $dayCommits)
                                <section aria-labelledby="date-{{ $date }}" class="flex flex-col gap-4">
                                    <h2 id="date-{{ $date }}" class="text-sm font-semibold text-gray-500">
                                        {{ $dayCommits->first()['date']->format('F j, Y') }}</h2>
                                    <ol class="ml-1.5 border-l border-gray-300">
                                        @foreach ($dayCommits as $commit)
                                            <li class="relative pb-6 pl-5 last:pb-0 sm:pl-7">
                                                <span aria-hidden="true"
                                                    class="absolute -left-1.5 top-1.5 size-3 rounded-full border-2 border-white bg-gray-500"></span>
                                                <article class="flex min-w-0 flex-col gap-2">
                                                    <div
                                                        class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                                                        <time
                                                            datetime="{{ $commit['date']->toIso8601String() }}">{{ $commit['date']->format('H:i') }}
                                                            UTC</time>
                                                        <span class="break-words">{{ $commit['author'] }}</span>
                                                        <a href="{{ $repositoryUrl }}/commit/{{ $commit['sha'] }}"
                                                            class="inline-flex items-center gap-1 py-1 font-mono text-gray-600 hover:text-gray-900">{{ substr($commit['sha'], 0, 7) }}
                                                            @include('assets.svgs.arrow-corner')
                                                            <span class="sr-only">View commit on GitHub</span></a>
                                                    </div>
                                                    <h3 class="break-words font-semibold leading-relaxed">
                                                        {{ $commit['title'] }}</h3>
                                                    @if ($commit['body'] !== '')
                                                        <p
                                                            class="whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-600">
                                                            {{ $commit['body'] }}</p>
                                                    @endif
                                                </article>
                                            </li>
                                        @endforeach
                                    </ol>
                                </section>
                            @endforeach
                        </div>
                    @endif

                    @if ($commits)
                        <div class="mt-8">{{ $commits->links() }}</div>
                    @endif
                </section>

                <aside aria-labelledby="github-heading"
                    class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 bg-gray-50 p-5 lg:sticky lg:top-24">
                    <h2 id="github-heading" class="font-semibold">Developed in public</h2>
                    <p class="text-sm leading-relaxed text-gray-600">Browse the source, clone the project, or help improve
                        Eduno through GitHub.</p>
                    <a href="{{ $repositoryUrl }}"
                        class="inline-flex w-fit items-center gap-2 py-1 text-sm font-medium hover:underline">View on GitHub
                        @include('assets.svgs.arrow-corner')
</a>
                    <a href="{{ $repositoryUrl }}/issues/new/choose"
                        class="inline-flex w-fit items-center gap-2 py-1 text-sm font-medium hover:underline">Report an
                        issue @include('assets.svgs.arrow-corner')
</a>
                    <div class="flex flex-col gap-2 border-t border-gray-300 pt-4">
                        <h3 class="text-xs font-semibold text-gray-500">Clone the repository</h3>
                        <code class="break-all rounded border border-gray-200 bg-white p-3 text-xs leading-relaxed">git
                            clone {{ $repositoryUrl }}.git</code>
                        <div class="flex items-center gap-3">
                            <button type="button" hidden data-copy-command
                                data-copy-text="git clone {{ $repositoryUrl }}.git"
                                class="cursor-pointer rounded border border-gray-300 bg-white px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-500">
                                <span data-copy-label class="inline-block min-w-12">Copy</span>
                            </button>
                            <span data-copy-status role="status" class="text-xs text-gray-500"></span>
                        </div>
                    </div>
                </aside>
            </div>
        </main>

        @include('partials.public-footer')
    </div>
@endsection
