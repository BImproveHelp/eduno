@extends('includes.dashboard')

@section('dashboard-title', 'Help')

@section('dashboard-content')
    @php($repositoryUrl = 'https://github.com/'.config('services.github.repository'))
    <h1 class="sr-only">Help</h1>

    <section aria-labelledby="about-heading" class="flex flex-col gap-3 rounded border border-gray-300 p-4 sm:p-6">
        <h2 id="about-heading" class="flex items-center gap-2 text-xl font-semibold"><x-icon name="help" />About Eduno</h2>
        <p class="max-w-3xl leading-relaxed text-gray-600">
            Eduno is a school and college management application. It keeps your organisation, students, staff, academics,
            timetable, hostel and inventory records in one place, so day-to-day administration happens from a single dashboard.
        </p>
        <ul class="grid gap-2 text-sm text-gray-600 sm:grid-cols-3">
            <li class="flex items-start gap-2"><x-icon name="grid" size="size-4" class="mt-0.5 shrink-0" />Use the icon rail on the left to switch between modules, and the sidebar to open their pages.</li>
            <li class="flex items-start gap-2"><x-icon name="search" size="size-4" class="mt-0.5 shrink-0" />Press Ctrl+K to search every page you can open.</li>
            <li class="flex items-start gap-2"><x-icon name="sliders" size="size-4" class="mt-0.5 shrink-0" /><span>Turn modules on or off in <a href="{{ route('settings.application') }}" class="font-medium underline underline-offset-4">Application settings</a> to keep the menu simple.</span></li>
        </ul>
    </section>

    <section aria-labelledby="modules-heading" class="flex flex-col gap-4">
        <h2 id="modules-heading" class="flex items-center gap-2 text-xl font-semibold"><x-icon name="layers" />What Eduno can do</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($modules as $key => $module)
                @php($enabled = in_array($key, $enabledModules, true))
                <article class="flex flex-col gap-3 rounded border border-gray-300 bg-white p-4 transition hover:-translate-y-0.5 hover:border-gray-500 hover:shadow-sm motion-reduce:transition-none motion-reduce:hover:translate-y-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded bg-gray-900 text-white"><x-icon :name="$module['icon']" /></span>
                            <h3 class="font-semibold">{{ $module['label'] }}</h3>
                        </div>
                        @unless ($enabled)
                            <span class="shrink-0 rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-600">Turned off</span>
                        @endunless
                    </div>
                    <ul class="flex flex-col gap-1.5 text-sm text-gray-600">
                        @foreach ($module['items'] as $item)
                            <li class="flex items-start gap-2">
                                <x-icon name="check" size="size-4" class="mt-0.5 shrink-0 text-gray-400" />
                                <span>
                                    {{ $item['label'] }}
                                    @if (isset($item['children']))
                                        <span class="block text-xs text-gray-500">{{ collect($item['children'])->pluck('label')->join(', ') }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </article>
            @endforeach
        </div>
    </section>

    <section id="updates" aria-labelledby="updates-heading" class="flex scroll-mt-4 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="updates-heading" class="flex items-center gap-2 text-xl font-semibold"><x-icon name="clock" />Latest updates</h2>
                <p class="text-sm text-gray-600">Commits from the Eduno GitHub repository, newest first. Dates are in UTC.</p>
            </div>
            <a href="{{ $repositoryUrl }}/commits" target="_blank" rel="noopener" class="inline-flex items-center gap-1 py-1 text-sm font-medium hover:underline">View on GitHub @include('assets.svgs.arrow-corner')</a>
        </div>

        @if ($error)
            <p role="alert" class="rounded border border-gray-300 bg-gray-50 p-4 text-sm text-gray-600">{{ $error }}</p>
        @elseif ($commits->isEmpty())
            <p class="rounded border border-gray-300 bg-gray-50 p-4 text-sm text-gray-600">No commits on this page.</p>
        @else
            @include('partials.commit-timeline')
        @endif

        @if ($commits)
            <div>{{ $commits->links() }}</div>
        @endif
    </section>
@endsection
