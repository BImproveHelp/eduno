@extends('includes.main')

@section('page-title', 'Welcome')

@php
    $navigation = config('navigation');
    $featuresOf = fn (array $group) => collect($group['items'])->flatMap(fn ($item) => $item['children'] ?? [$item]);
    $allFeatures = collect($navigation)->flatMap($featuresOf);
@endphp

@section('content')
    <div class="min-h-dvh bg-white text-gray-900 [&_a]:focus-visible:outline-2 [&_a]:focus-visible:outline-offset-4 [&_a]:focus-visible:outline-gray-500 [&_summary]:focus-visible:outline-2 [&_summary]:focus-visible:outline-gray-500">
        @include('partials.public-header')

        <main id="main-content">
            <section aria-labelledby="welcome-heading" class="bg-linear-to-b from-gray-200 via-gray-50 to-transparent">
                <div class="mx-auto flex max-w-4xl flex-col items-center gap-5 px-4 pb-12 pt-10 text-center sm:gap-6 sm:px-6 sm:pb-16 sm:pt-24">
                    <div class="relative inline-flex max-w-full rounded-full">
                        <a href="https://educoapp.org" class="inline-flex max-w-full items-center gap-2 rounded-full border border-gray-300 bg-white px-3 py-1 text-xs text-gray-600 hover:text-gray-900">
                            <span class="size-1.5 shrink-0 rounded-full bg-gray-500" aria-hidden="true"></span>
                            <span>educoapp.org<span class="hidden sm:inline"> &middot; Education management, in one place</span></span>
                        </a>
                        <div data-landing-beam="light" aria-hidden="true" class="pointer-events-none absolute inset-0 z-10"></div>
                    </div>
                    <h1 id="welcome-heading" class="text-balance text-3xl font-bold min-[400px]:text-4xl sm:text-5xl lg:text-6xl">A clear structure for your institution.</h1>
                    <p class="max-w-2xl text-pretty leading-relaxed text-gray-600 sm:text-lg">Bring your organisation, admissions, staff, academics, and assets together with Eduno. Explore the complete management structure, then sign in to work with your institution's records.</p>
                    <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:flex-wrap sm:justify-center">
                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded bg-gray-900 px-5 py-3 text-sm font-medium text-white hover:bg-gray-700">Open dashboard <x-icon name="arrow" class="size-4" /></a>
                        @else
                            <div class="relative grid rounded">
                                <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded bg-gray-900 px-5 py-3 text-sm font-medium text-white hover:bg-gray-700">Create an account <x-icon name="arrow" class="size-4" /></a>
                                <div data-landing-beam="dark" aria-hidden="true" class="pointer-events-none absolute inset-0 z-10"></div>
                            </div>
                            <a href="{{ route('login') }}" class="rounded border border-gray-300 bg-white/60 px-5 py-3 text-sm hover:bg-white">Login to Eduno</a>
                        @endauth
                        <a href="#modules" class="rounded px-5 py-2 text-sm text-gray-600 hover:text-gray-900 sm:py-3">Explore modules</a>
                    </div>
                    <dl class="mt-2 grid w-full max-w-2xl grid-cols-3 divide-x divide-gray-300 rounded border border-gray-300 bg-white/60 sm:mt-4">
                        <div class="flex flex-col-reverse justify-end gap-1 p-3 sm:p-4">
                            <dt class="text-xs text-gray-500">Management areas</dt>
                            <dd class="text-xl font-semibold sm:text-2xl">{{ count($navigation) }}</dd>
                        </div>
                        <div class="flex flex-col-reverse justify-end gap-1 p-3 sm:p-4">
                            <dt class="text-xs text-gray-500">Available pages</dt>
                            <dd class="text-xl font-semibold sm:text-2xl">{{ $allFeatures->whereNotNull('route')->count() }}</dd>
                        </div>
                        <div class="flex flex-col-reverse justify-end gap-1 p-3 sm:p-4">
                            <dt class="text-xs text-gray-500">Planned features</dt>
                            <dd class="text-xl font-semibold sm:text-2xl">{{ $allFeatures->whereNull('route')->count() }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section id="modules" aria-labelledby="modules-heading" class="mx-auto grid max-w-6xl scroll-mt-20 items-start gap-6 px-4 py-10 sm:px-6 sm:py-12 lg:grid-cols-[1fr_2fr] lg:gap-8">
                <div class="flex flex-col gap-4 lg:sticky lg:top-24">
                    <h2 id="modules-heading" class="text-2xl font-semibold">Explore the complete structure</h2>
                    <p class="text-gray-600">Browse every management area like a project explorer. Expand a folder to see its pages; login is required to open available pages.</p>
                    <ul class="grid grid-cols-2 gap-2 text-sm text-gray-600 lg:grid-cols-1">
                        <li class="flex items-center gap-2"><x-icon name="folder" class="size-4" /> Area or group</li>
                        <li class="flex items-center gap-2"><x-icon name="file" class="size-4" /> Page</li>
                        <li class="flex items-center gap-2"><span class="hidden rounded bg-gray-100 px-1.5 py-0.5 text-xs sm:inline">Available</span><x-icon name="check" class="size-4 sm:hidden" /> Ready to use</li>
                        <li class="flex items-center gap-2"><x-icon name="lock" class="size-4 text-gray-400" /> Coming soon</li>
                    </ul>
                </div>

                <div class="overflow-hidden rounded border border-gray-300 bg-white" data-explorer>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-300 bg-gray-100 px-3 py-2">
                        <span class="text-xs font-semibold text-gray-600">Explorer</span>
                        <div class="flex gap-1" data-explorer-controls hidden>
                            <button type="button" class="cursor-pointer rounded px-2 py-1 text-xs text-gray-600 hover:bg-gray-200 hover:text-gray-900" data-explorer-toggle="open">Expand all</button>
                            <button type="button" class="cursor-pointer rounded px-2 py-1 text-xs text-gray-600 hover:bg-gray-200 hover:text-gray-900" data-explorer-toggle="close">Collapse all</button>
                        </div>
                    </div>
                    <div class="p-1 text-sm sm:p-2 lg:max-h-[36rem] lg:overflow-y-auto">
                        <details open class="group/root">
                            <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded px-2 py-1.5 sm:py-1 font-semibold hover:bg-gray-100 [&::-webkit-details-marker]:hidden">
                                <x-icon name="chevron" class="size-4 text-gray-500 transition-transform group-open/root:rotate-90" />
                                <x-icon name="folder" class="size-4 text-gray-600" />
                                educoapp.org
                            </summary>
                            <ul class="ml-[1.05rem] border-l border-gray-200 pl-1">
                                @foreach ($navigation as $group)
                                    @php($features = $featuresOf($group))
                                    <li>
                                        <details class="group/module" @if ($loop->first) open @endif>
                                            <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded px-2 py-1.5 sm:py-1 hover:bg-gray-100 [&::-webkit-details-marker]:hidden">
                                                <x-icon name="chevron" class="size-4 text-gray-500 transition-transform group-open/module:rotate-90" />
                                                <x-icon :name="$group['icon']" class="size-4 text-gray-600" />
                                                <span class="min-w-0 flex-1 break-words sm:truncate font-medium">{{ $group['label'] }}</span>
                                                <span class="shrink-0 text-xs text-gray-500" title="Available / total pages">{{ $features->whereNotNull('route')->count() }}/{{ $features->count() }}</span>
                                            </summary>
                                            <ul class="ml-[1.05rem] border-l border-gray-200 pl-1">
                                                @foreach ($group['items'] as $item)
                                                    <li>
                                                        @isset($item['children'])
                                                            <details class="group/folder">
                                                                <summary class="flex cursor-pointer list-none items-center gap-1.5 rounded px-2 py-1.5 sm:py-1 hover:bg-gray-100 [&::-webkit-details-marker]:hidden">
                                                                    <x-icon name="chevron" class="size-4 text-gray-500 transition-transform group-open/folder:rotate-90" />
                                                                    <x-icon name="folder" class="size-4 text-gray-600" />
                                                                    <span class="min-w-0 flex-1 break-words sm:truncate">{{ $item['label'] }}</span>
                                                                </summary>
                                                                <ul class="ml-[1.05rem] border-l border-gray-200 pl-1">
                                                                    @foreach ($item['children'] as $feature)
                                                                        <li>@include('partials.landing-tree-file', ['feature' => $feature])</li>
                                                                    @endforeach
                                                                </ul>
                                                            </details>
                                                        @else
                                                            @include('partials.landing-tree-file', ['feature' => $item])
                                                        @endisset
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    </div>
                </div>
            </section>

            <section id="technology" aria-labelledby="technology-heading" class="mx-auto flex max-w-6xl scroll-mt-20 flex-col gap-6 px-4 pb-12 sm:px-6">
                <div class="flex flex-col gap-2 border-t border-gray-300 pt-10">
                    <h2 id="technology-heading" class="text-2xl font-semibold">Built with tools you know</h2>
                    <p class="max-w-2xl text-gray-600">PHP and JavaScript power Eduno, with Laravel and Blade at its core. Familiar frameworks and focused libraries keep the application easy to build on.</p>
                </div>
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ([
                        ['php', 'PHP', 'Backend language'],
                        ['javascript', 'JavaScript', 'Browser interactions'],
                        ['laravel', 'Laravel', 'Application framework'],
                        ['livewire', 'Livewire', 'Reactive components'],
                        ['tailwindcss', 'Tailwind CSS', 'Utility-first styling'],
                        ['vite', 'Vite', 'Asset tooling with Vite+'],
                    ] as [$logo, $name, $purpose])
                        <li class="group flex flex-col items-center gap-3 rounded border border-gray-200 bg-gray-50 px-3 py-5 text-center transition duration-200 ease-out hover:border-gray-300 hover:bg-white hover:shadow-md hover:shadow-gray-200/70 motion-safe:hover:-translate-y-1">
                            <x-technology-logo :name="$logo" class="text-gray-600 transition duration-200 ease-out group-hover:text-gray-900 motion-safe:group-hover:scale-110" />
                            <div class="flex flex-col gap-1">
                                <h3 class="text-sm font-semibold">{{ $name }}</h3>
                                <p class="text-xs text-gray-500">{{ $purpose }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="flex flex-col gap-3">
                    <h3 class="text-sm font-medium text-gray-600">UI libraries</h3>
                    <ul class="flex flex-wrap gap-2 text-xs text-gray-600">
                        @foreach (['Border Beam', 'MetalFx', 'Torph', 'React', 'FilePond', 'DataTables', 'CalendarJS'] as $library)
                            <li class="cursor-default rounded-full border border-gray-200 px-3 py-1.5 transition duration-200 ease-out hover:border-gray-400 hover:bg-gray-50 hover:text-gray-900 motion-safe:hover:-translate-y-0.5">{{ $library }}</li>
                        @endforeach
                    </ul>
                    <p class="text-xs leading-relaxed text-gray-500">React powers the Border Beam and MetalFx decorations; Blade and Livewire provide the application's interface.</p>
                </div>
            </section>

            <section id="getting-started" aria-labelledby="getting-started-heading" class="mx-auto flex max-w-6xl scroll-mt-20 flex-col gap-6 px-4 pb-16 sm:px-6">
                <div class="flex flex-col gap-2 border-t border-gray-300 pt-12">
                    <h2 id="getting-started-heading" class="text-2xl font-semibold">Get started with Eduno</h2>
                    <p class="text-gray-600">Set up your account first, then build your institution's workspace.</p>
                </div>
                <ol class="grid gap-4 md:grid-cols-3">
                    @foreach ([
                        ['Register and verify', 'Create an account and verify your email using the six-digit code.'],
                        ['Set up your organisation', 'Login and complete your organisation details to unlock the management pages.'],
                        ['Start managing', 'Add academic information, admissions, staff, and assets in the available modules.'],
                    ] as [$title, $description])
                        <li class="flex flex-col gap-2 rounded border border-gray-300 p-4">
                            <span class="grid size-8 place-items-center rounded bg-gray-100 text-sm font-semibold">{{ $loop->iteration }}</span>
                            <h3 class="font-semibold">{{ $title }}</h3>
                            <p class="text-sm leading-relaxed text-gray-600">{{ $description }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        </main>

        @include('partials.public-footer')
    </div>

    <script>
        document.querySelectorAll('[data-explorer]').forEach((explorer) => {
            explorer.querySelector('[data-explorer-controls]').hidden = false;
            explorer.querySelectorAll('[data-explorer-toggle]').forEach((button) => {
                button.addEventListener('click', () => {
                    const open = button.dataset.explorerToggle === 'open';
                    explorer.querySelectorAll('details').forEach((details, index) => {
                        details.open = open || index === 0;
                    });
                });
            });
        });
    </script>
@endsection
