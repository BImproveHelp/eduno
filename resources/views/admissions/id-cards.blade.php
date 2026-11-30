<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Eduno | Student ID cards</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('favicon.svg') }}?v=eduno" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}?v=eduno">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
    <style>
        @page { size: A4; margin: 10mm; }
        @media print { .no-print { display: none; } .id-card { break-inside: avoid; } }
    </style>
</head>
<body class="bg-white text-gray-900">
    <main class="mx-auto flex max-w-[190mm] flex-col gap-4 p-4 print:p-0">
        <div class="no-print flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-bold">Student ID cards ({{ $students->count() }})</h1>
            <button type="button" onclick="window.print()" class="cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200">Print</button>
        </div>
        <div class="grid grid-cols-2 gap-4">
            @foreach ($students as $student)
                @php $guardian = $student->guardians->firstWhere('is_primary', true) ?? $student->guardians->first(); @endphp
                <article class="id-card flex h-[54mm] flex-col overflow-hidden rounded border border-gray-400">
                    <header class="flex items-center gap-2 bg-gray-800 px-3 py-1.5 text-white">
                        @if ($organisation->organization_logo)
                            <img src="{{ route('organisation.logo') }}" alt="" class="size-7 rounded bg-white object-contain">
                        @endif
                        <p class="truncate text-sm font-semibold">{{ $organisation->organization_name }}</p>
                    </header>
                    <div class="flex flex-1 gap-3 p-3">
                        @if ($student->photo_path)
                            <img src="{{ route('admissions.files.student-photo', $student->id) }}" alt="Photo of {{ $student->fullName() }}" class="h-[30mm] w-[24mm] shrink-0 rounded border border-gray-300 object-cover">
                        @else
                            <div class="grid h-[30mm] w-[24mm] shrink-0 place-items-center rounded border border-gray-300 text-xs text-gray-500">No photo</div>
                        @endif
                        <dl class="flex min-w-0 flex-col gap-0.5 text-[10px] leading-tight">
                            <div><dt class="sr-only">Name</dt><dd class="truncate text-sm font-bold">{{ $student->fullName() }}</dd></div>
                            <div class="flex gap-1"><dt class="text-gray-600">ID:</dt><dd class="font-mono font-semibold">{{ $student->student_code }}</dd></div>
                            <div class="flex gap-1"><dt class="text-gray-600">Course:</dt><dd class="truncate">{{ $student->course?->course_name }}</dd></div>
                            <div class="flex gap-1"><dt class="text-gray-600">Class:</dt><dd class="truncate">{{ $student->academicClass?->name }}@if ($student->academicSection) · {{ $student->academicSection->name }}@endif</dd></div>
                            <div class="flex gap-1"><dt class="text-gray-600">Session:</dt><dd>{{ $student->academicSession?->start_year }}-{{ $student->academicSession?->end_year }}</dd></div>
                            @if ($student->blood_group)
                                <div class="flex gap-1"><dt class="text-gray-600">Blood group:</dt><dd>{{ $student->blood_group }}</dd></div>
                            @endif
                            @if ($guardian?->phone)
                                <div class="flex gap-1"><dt class="text-gray-600">Guardian:</dt><dd class="truncate">{{ $guardian->phone }}</dd></div>
                            @endif
                        </dl>
                    </div>
                    <footer class="border-t border-gray-300 px-3 py-1 text-[9px] text-gray-600">
                        {{ $validUntil ? 'Valid until '.$validUntil->format('d M Y') : 'Admission no. '.$student->admission_no }}
                    </footer>
                </article>
            @endforeach
        </div>
    </main>
</body>
</html>
