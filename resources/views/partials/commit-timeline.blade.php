{{-- Expects $commits (a page of commits) and $repositoryUrl. --}}
<div class="flex flex-col gap-8">
    @foreach (collect($commits->items())->groupBy(fn($commit) => $commit['date']->toDateString()) as $date => $dayCommits)
        <section aria-labelledby="date-{{ $date }}" class="flex flex-col gap-4">
            <h2 id="date-{{ $date }}" class="text-sm font-semibold text-gray-500">
                {{ $dayCommits->first()['date']->format('F j, Y') }}</h2>
            <ol class="ml-1.5 border-l border-gray-300">
                @foreach ($dayCommits as $commit)
                    <li class="relative pb-6 pl-5 last:pb-0 sm:pl-7">
                        <span aria-hidden="true"
                            class="absolute -left-1.5 top-1.5 size-3 rounded border-2 border-white bg-gray-500"></span>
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
