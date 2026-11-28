@extends('includes.dashboard')

@section('dashboard-content')
    @php
        $stats = [
            ['label' => 'Registered students', 'value' => '1,248', 'hint' => 'Across 24 courses', 'icon' => 'users'],
            ['label' => 'Staff members', 'value' => '86', 'hint' => 'Teaching, non-teaching and contract', 'icon' => 'briefcase'],
            ['label' => 'Fees collected', 'value' => 'INR 8.4 lakh', 'hint' => '70% of this month\'s target', 'icon' => 'wallet'],
            ['label' => 'Pending admissions', 'value' => '32', 'hint' => 'Applications awaiting approval', 'icon' => 'file'],
        ];
        $modules = [
            [
                'title' => 'Student admissions', 'icon' => 'users', 'category' => 'Student Management',
                'metrics' => ['Applications received' => '148', 'Approved' => '116', 'Awaiting approval' => '32'],
                'note' => 'Application, approval and student registration.',
            ],
            [
                'title' => 'Academic setup', 'icon' => 'book', 'category' => 'Organization & Academics',
                'metrics' => ['Courses' => '24', 'Classes' => '48', 'Sections' => '96'],
                'note' => 'Academic session 2026-27, syllabus and curriculum.',
            ],
            [
                'title' => 'Staff & HR', 'icon' => 'briefcase', 'category' => 'Employee Management',
                'metrics' => ['Teachers' => '62', 'Non-teaching staff' => '18', 'Contract staff' => '6'],
                'note' => 'Recruitment, joining and staff documents.',
            ],
            [
                'title' => 'Payroll summary', 'icon' => 'wallet', 'category' => 'Payroll',
                'metrics' => ['Employees on payroll' => '86', 'Salaries processed' => '74', 'Pending processing' => '12'],
                'note' => 'Salary generation, PF, ESI, TDS and pay slips.',
            ],
            [
                'title' => 'Fee setup', 'icon' => 'credit-card', 'category' => 'Fee Management',
                'metrics' => ['Course-wise fee plans' => '24', 'Hostel fee plans' => '3', 'Installments due' => '58'],
                'note' => 'Admission fees, hostel fees and installments.',
            ],
            [
                'title' => 'Inventory & assets', 'icon' => 'box', 'category' => 'Asset Management',
                'metrics' => ['Total assets' => '386', 'Assets tagged' => '352', 'Awaiting asset tags' => '34'],
                'note' => 'Computers, projectors, furniture and lab equipment.',
            ],
        ];
        $timetable = [
            ['time' => '09:00 - 10:00', 'class' => 'DCA / Batch A', 'subject' => 'Computer fundamentals', 'faculty' => 'Asha Rao', 'room' => 'Room 101'],
            ['time' => '10:15 - 11:15', 'class' => 'PGDCA / Semester 1', 'subject' => 'Database concepts', 'faculty' => 'Vikram Das', 'room' => 'Lab 02'],
            ['time' => '11:30 - 12:30', 'class' => 'DCA / Batch B', 'subject' => 'Office applications', 'faculty' => 'Neha Patel', 'room' => 'Lab 01'],
        ];
    @endphp

    <section id="overview" class="scroll-mt-4">
        <h1 class="mb-2 text-4xl font-bold">Dashboard</h1>
        <p class="text-gray-600"><span data-dashboard-greeting>Welcome back</span>, {{ auth()->user()->name }}.</p>
        @if ($organisation)
            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm text-gray-500">
                <span class="rounded border border-gray-300 bg-gray-100 px-2 py-1 text-xs">Demo data</span>
                <p>Illustrative figures only. Management modules are not connected to live records yet.</p>
            </div>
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
                    </article>
                @endforeach
            </div>
            <p data-module-empty role="status" hidden class="mt-4 rounded border border-gray-300 p-4 text-gray-600">No management modules match your search.</p>
        </section>

        <div class="grid gap-6 xl:grid-cols-2">
            <section id="schedule" class="min-w-0 scroll-mt-4 rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Today's timetable</h2>
                <p class="mt-1 text-sm text-gray-600">Sample class and faculty allocations.</p>
                <div class="mt-4 overflow-x-auto" role="region" aria-label="Sample timetable" tabindex="0">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-gray-300 text-gray-600">
                            <tr>
                                <th scope="col" class="whitespace-nowrap pb-3 pr-4 font-medium">Time / Room</th>
                                <th scope="col" class="pb-3 pr-4 font-medium">Class / Subject</th>
                                <th scope="col" class="pb-3 font-medium">Faculty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-300">
                            @foreach ($timetable as $lesson)
                                <tr>
                                    <td class="whitespace-nowrap py-3 pr-4 align-top">{{ $lesson['time'] }}<span class="mt-1 block text-xs text-gray-500">{{ $lesson['room'] }}</span></td>
                                    <td class="py-3 pr-4 align-top">{{ $lesson['class'] }}<span class="mt-1 block text-xs text-gray-500">{{ $lesson['subject'] }}</span></td>
                                    <td class="py-3 align-top">{{ $lesson['faculty'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="announcements" class="scroll-mt-4 rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Pending work & notices</h2>
                <p class="mt-1 text-sm text-gray-600">Sample items requiring attention across departments.</p>
                <ul class="mt-4 divide-y divide-gray-300 text-sm">
                    @foreach ([['title' => 'Admission approvals', 'note' => 'Review applications and student documents.', 'count' => '32'], ['title' => 'Payroll processing', 'note' => 'Generate remaining salaries and pay slips.', 'count' => '12'], ['title' => 'Asset tracking', 'note' => 'Assign tags to newly recorded assets.', 'count' => '34'], ['title' => 'Timetable conflicts', 'note' => 'Review room and faculty allocations.', 'count' => '3']] as $task)
                        <li class="flex items-start justify-between gap-4 py-3">
                            <div>
                                <h3 class="font-medium">{{ $task['title'] }}</h3>
                                <p class="mt-1 text-xs text-gray-500">{{ $task['note'] }}</p>
                            </div>
                            <span class="rounded border border-gray-300 bg-gray-100 px-2 py-1 text-xs">{{ $task['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Fee collection report</h2>
                <p class="mt-1 text-sm text-gray-600">Sample monthly collection and outstanding dues.</p>
                <dl class="mt-4 flex flex-col gap-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-gray-600">Collection target</dt><dd>INR 12,00,000</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-600">Collected</dt><dd>INR 8,40,000</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-600">Outstanding dues</dt><dd>INR 3,60,000</dd></div>
                </dl>
                <div class="mt-4 flex justify-between gap-2 text-xs text-gray-500"><span>Collection progress</span><span>70%</span></div>
                <div role="progressbar" aria-label="Sample fee collection progress" aria-valuenow="70" aria-valuemin="0" aria-valuemax="100" class="mt-2 h-1 rounded bg-gray-200">
                    <div class="h-full w-[70%] rounded bg-gray-500"></div>
                </div>
            </section>

            <section class="rounded border border-gray-300 p-4">
                <h2 class="text-xl font-semibold">Academic calendar</h2>
                <p class="mt-1 text-sm text-gray-600">Sample events for the current academic session.</p>
                <ul class="mt-4 flex flex-col gap-4 text-sm">
                    @foreach ([['day' => 'Monday', 'title' => 'Admission review meeting', 'note' => 'Student registrations and pending approvals'], ['day' => 'Wednesday', 'title' => 'Curriculum planning', 'note' => 'Lesson plans, syllabus and course outcomes'], ['day' => 'Friday', 'title' => 'Department review', 'note' => 'Academic calendar, holidays and accreditation']] as $event)
                        <li class="flex items-start gap-3">
                            <x-icon name="calendar" class="mt-0.5 text-gray-500" />
                            <div>
                                <h3 class="font-medium">{{ $event['title'] }}</h3>
                                <p class="mt-1 text-xs text-gray-500">{{ $event['day'] }} &middot; {{ $event['note'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <footer id="help" class="scroll-mt-4 border-t border-gray-300 pt-4 text-sm text-gray-500">
            Demo organisation dashboard. Use the sidebar to explore management groups; locked menu items are coming soon.
        </footer>
    @endif
@endsection
