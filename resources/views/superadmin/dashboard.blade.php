@extends('superadmin.layout')

@section('title', 'Overview')

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-gray-500">Site administration</p>
            <h1 class="mt-1 flex items-center gap-2 text-2xl font-semibold"><x-icon name="grid" />Overview</h1>
        </div>
        <a href="{{ route('superadmin.registrations.index') }}" class="inline-flex items-center gap-2 rounded bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"><x-icon name="users" size="size-4" />Manage users</a>
    </div>

    <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ([
            ['chart', 'Unique visitor sessions', $visitorCount, 'Anonymous browser sessions that visited a tracked public page.'],
            ['clock', 'Waiting for activation', $waitlistCount, 'Pending registration requests awaiting review.'],
            ['check', 'Active accounts', $activeUserCount, 'Accounts currently permitted to sign in.'],
        ] as [$icon, $label, $count, $description])
            <div class="flex items-start gap-4 rounded border border-gray-200 bg-white p-5">
                <span class="grid size-10 shrink-0 place-items-center rounded bg-gray-100 text-gray-700"><x-icon :name="$icon" /></span>
                <div>
                    <dt class="text-sm font-medium text-gray-600">{{ $label }}</dt>
                    <dd class="mt-1 text-3xl font-semibold tracking-tight">{{ number_format($count) }}</dd>
                    <p class="mt-1 text-sm text-gray-500">{{ $description }}</p>
                </div>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 rounded border border-gray-200 bg-white p-5" aria-labelledby="registration-chart-title">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="registration-chart-title" class="flex items-center gap-2 text-lg font-semibold"><x-icon name="calendar" />Registrations by date</h2>
            <p class="text-sm text-gray-500">Last 30 days · {{ number_format($registrationChart['total']) }} {{ Str::plural('registration', $registrationChart['total']) }}</p>
        </div>
        <div class="relative mt-4 h-72">
            <canvas data-registration-chart data-labels='@json($registrationChart['labels'])' data-counts='@json($registrationChart['counts'])'
                role="img" aria-label="Daily registrations over the last 30 days, {{ $registrationChart['total'] }} in total"></canvas>
        </div>
        <p data-chart-error role="alert" class="mt-2 text-sm text-red-700" hidden></p>
    </section>

    <section class="mt-6 rounded border border-gray-200 bg-white p-5">
        <h2 class="flex items-center gap-2 text-lg font-semibold"><x-icon name="home" />Landing page</h2>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-gray-600">Update the search and social preview details, or configure supported analytics IDs. Arbitrary scripts are not accepted.</p>
        <a href="{{ route('superadmin.settings.edit') }}" class="mt-3 inline-flex items-center gap-2 rounded border border-gray-300 px-4 py-2 text-sm font-medium hover:bg-gray-50"><x-icon name="settings" size="size-4" />Manage landing settings</a>
    </section>
@endsection
