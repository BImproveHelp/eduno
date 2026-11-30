@extends('includes.dashboard')

@section('dashboard-content')
    <section id="overview" class="scroll-mt-4">
        <h1 class="mb-2 text-4xl font-bold">Dashboard</h1>
        <p class="text-gray-600"><span data-dashboard-greeting>Welcome back</span>, {{ auth()->user()->name }}.</p>
        @if ($organisation)
            @php
                $stats = [
                    ['label' => 'Registered students', 'value' => number_format($overview['students']), 'hint' => 'Across '.number_format($overview['student_courses']).' courses; excludes the bin', 'icon' => 'users'],
                    ['label' => 'Staff members', 'value' => number_format($overview['staff']), 'hint' => 'Teaching, non-teaching and contract; excludes the bin', 'icon' => 'briefcase'],
                    ['label' => 'Fees collected', 'value' => 'Coming soon', 'hint' => 'Fee collection is not available yet', 'icon' => 'wallet'],
                    ['label' => 'Pending admissions', 'value' => number_format($overview['pending_approvals']), 'hint' => 'Submitted or under review', 'icon' => 'file'],
                ];
                $modules = [
                    [
                        'title' => 'Student admissions', 'icon' => 'users', 'category' => 'Student Management',
                        'metrics' => ['Applications received' => number_format($overview['applications_received']), 'Awaiting approval' => number_format($overview['pending_approvals']), 'Awaiting registration' => number_format($overview['pending_registration'])],
                        'note' => 'Submitted applications, approvals and registration.', 'route' => 'admissions.applications',
                    ],
                    [
                        'title' => 'Academic setup', 'icon' => 'book', 'category' => 'Organization & Academics',
                        'metrics' => ['Courses' => number_format($overview['courses']), 'Classes' => number_format($overview['classes']), 'Sections' => number_format($overview['sections'])],
                        'note' => 'Courses exclude those in the bin.', 'route' => 'courses.index',
                    ],
                    [
                        'title' => 'Staff & HR', 'icon' => 'briefcase', 'category' => 'Employee Management',
                        'metrics' => ['Teachers' => number_format($overview['staff_categories']['teaching']), 'Non-teaching staff' => number_format($overview['staff_categories']['non_teaching']), 'Contract staff' => number_format($overview['staff_categories']['contractual'])],
                        'note' => 'Employee records exclude the bin.', 'route' => 'employees.teachers',
                    ],
                    [
                        'title' => 'Payroll summary', 'icon' => 'wallet', 'category' => 'Payroll',
                        'metrics' => ['Status' => 'Coming soon'], 'note' => 'Payroll processing is not available yet.', 'route' => null,
                    ],
                    [
                        'title' => 'Fee setup', 'icon' => 'credit-card', 'category' => 'Fee Management',
                        'metrics' => ['Status' => 'Coming soon'], 'note' => 'Fee collection and installments are not available yet.', 'route' => null,
                    ],
                    [
                        'title' => 'Inventory & assets', 'icon' => 'box', 'category' => 'Asset Management',
                        'metrics' => $overview['inventory'] === null
                            ? ['Status' => 'Migration required']
                            : ['Asset item types' => number_format($overview['inventory']['asset_types']), 'Other inventory items' => number_format($overview['inventory']['other_items']), 'Assignments' => number_format($overview['inventory']['assignments'])],
                        'note' => $overview['inventory'] === null ? 'Run the pending inventory migration to see this data.' : 'Item types and department or employee assignments.',
                        'route' => $overview['inventory'] === null ? null : 'inventory.tracking',
                    ],
                ];
                $tasks = [
                    ['title' => 'Admission approvals', 'note' => 'Submitted or under-review applications.', 'count' => $overview['pending_approvals'], 'route' => 'admissions.approvals'],
                    ['title' => 'Student registrations', 'note' => 'Approved applications awaiting registration.', 'count' => $overview['pending_registration'], 'route' => 'admissions.registrations'],
                    ['title' => 'Enquiry follow-ups', 'note' => 'Follow-ups due today or earlier.', 'count' => $overview['follow_ups_due'], 'route' => 'admissions.enquiries'],
                ];
            @endphp
            <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($stats as $stat)
                    <div class="rounded border border-gray-300 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm text-gray-600">{{ $stat['label'] }}</p>
                            <x-icon :name="$stat['icon']" class="text-gray-500" />
                        </div>
                        <p class="mt-3 text-2xl font-semibold">{{ $stat['value'] }}</p>
                        <p class="mt-2 text-xs text-gray-500">{{ $stat['hint'] }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    @if (! $organisation)
        @include('includes.organisation-lock')
    @else
        <section id="management" class="scroll-mt-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-semibold">Management overview</h2>
                <label class="flex items-center gap-2 rounded border border-gray-300 p-2">
                    <x-icon name="search" class="size-4 text-gray-500" />
                    <input data-module-search type="search" aria-label="Search management modules" placeholder="Search modules" class="w-40 min-w-0 bg-transparent text-sm outline-none">
                </label>
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($modules as $module)
                    <article data-module-card data-module-title="{{ strtolower($module['title'].' '.$module['category'].' '.$module['note']) }}" class="flex flex-col gap-4 rounded border border-gray-300 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="mb-1 text-xs text-gray-500">{{ $module['category'] }}</p>
                                <h3 class="font-semibold">{{ $module['title'] }}</h3>
                            </div>
                            <x-icon :name="$module['icon']" class="text-gray-500" />
                        </div>
                        <dl class="flex flex-col gap-2 text-sm">
                            @foreach ($module['metrics'] as $label => $value)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-600">{{ $label }}</dt>
                                    <dd class="font-medium">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <p class="mt-auto border-t border-gray-300 pt-3 text-xs text-gray-500">{{ $module['note'] }}</p>
                        @if ($module['route'])
                            <a href="{{ route($module['route']) }}" class="text-sm underline underline-offset-4">Open {{ $module['title'] }}</a>
                        @endif
                    </article>
                @endforeach
            </div>
            <p data-module-empty role="status" hidden class="mt-4 rounded border border-gray-300 p-4 text-gray-600">No management modules match your search.</p>
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section id="schedule" class="min-w-0 scroll-mt-4 rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Today's timetable</h2>
                <p class="mt-2 text-sm text-gray-600">Timetable scheduling is not available yet.</p>
            </section>

            <section id="announcements" class="scroll-mt-4 rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Pending work & notices</h2>
                <ul class="mt-4 divide-y divide-gray-300 text-sm">
                    @foreach ($tasks as $task)
                        <li class="flex items-start justify-between gap-4 py-3">
                            <div>
                                <h3 class="font-medium"><a href="{{ route($task['route']) }}" class="underline underline-offset-4">{{ $task['title'] }}</a></h3>
                                <p class="mt-1 text-xs text-gray-500">{{ $task['note'] }}</p>
                            </div>
                            <span class="rounded border border-gray-300 bg-gray-100 px-2 py-1 text-xs">{{ number_format($task['count']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Fee collection report</h2>
                <p class="mt-2 text-sm text-gray-600">Fee collection reporting is not available yet.</p>
            </section>

            <section class="rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Academic calendar</h2>
                <p class="mt-1 text-sm text-gray-600">Ongoing and upcoming events and holidays.</p>
                <ul class="mt-4 flex flex-col gap-4 text-sm">
                    @forelse ($overview['events'] as $event)
                        <li class="flex items-start gap-3">
                            <x-icon name="calendar" class="mt-0.5 text-gray-500" />
                            <div>
                                <h3 class="font-medium">{{ $event['title'] }}</h3>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ \Illuminate\Support\Carbon::parse($event['starts_on'])->format('d M Y') }}
                                    @if ($event['ends_on'] !== $event['starts_on']) – {{ \Illuminate\Support\Carbon::parse($event['ends_on'])->format('d M Y') }} @endif
                                    &middot; {{ ucfirst($event['category']) }}
                                </p>
                            </div>
                        </li>
                    @empty
                        <li class="text-gray-600">No ongoing or upcoming events.</li>
                    @endforelse
                </ul>
                <a href="{{ route('academic-content.calendar') }}" class="mt-4 inline-block text-sm underline underline-offset-4">Open academic calendar</a>
            </section>
        </div>

        <footer id="help" class="scroll-mt-4 border-t border-gray-300 pt-4 text-sm text-gray-500">
            Figures reflect your organisation's records. Unavailable modules are marked as coming soon.
        </footer>
    @endif
@endsection
