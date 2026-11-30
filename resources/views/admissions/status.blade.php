@extends('includes.main')

@section('page-title', 'Application Status')

@section('content')
    <main class="grid min-h-dvh place-items-center bg-white p-4 text-gray-900">
        <div class="flex w-full max-w-md flex-col gap-4 rounded border border-gray-300 p-6">
            <div>
                <p class="text-sm text-gray-600">{{ $organisation->organization_name }}</p>
                <h1 class="text-3xl font-bold">Application status</h1>
                <p class="mt-1 text-sm text-gray-600">Enter the application number you received and the student's date of birth.</p>
            </div>
            <form method="POST" action="{{ route('admissions.public.status.check', $slug) }}" novalidate data-inline-validation class="flex flex-col gap-4">
                @csrf
                <div>
                    <label for="application_no" class="mb-1 block text-sm text-gray-600">Application number</label>
                    <input id="application_no" name="application_no" type="text" maxlength="30" value="{{ old('application_no', request('application_no')) }}" required placeholder="e.g. APP-2026-0001" aria-describedby="application_no-error" @error('application_no') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                    <p id="application_no-error" role="alert" class="mt-1 text-xs text-red-600" @unless ($errors->has('application_no')) hidden @endunless>@error('application_no'){{ $message }}@enderror</p>
                </div>
                <div>
                    <label for="date_of_birth" class="mb-1 block text-sm text-gray-600">Date of birth</label>
                    <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', request('date_of_birth')) }}" required aria-describedby="date_of_birth-error" @error('date_of_birth') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600">
                    <p id="date_of_birth-error" role="alert" class="mt-1 text-xs text-red-600" @unless ($errors->has('date_of_birth')) hidden @endunless>@error('date_of_birth'){{ $message }}@enderror</p>
                </div>
                <button type="submit" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200">Check status</button>
            </form>
            @if ($checked)
                <div role="status" class="rounded border border-gray-300 p-4 text-sm">
                    @if ($application)
                        <p><strong>{{ $application->application_no }}</strong> · {{ trim($application->first_name.' '.$application->last_name) }}</p>
                        <p class="mt-1">Status: <strong>{{ \Illuminate\Support\Str::headline($application->status) }}</strong></p>
                        @if ($application->submitted_at)
                            <p class="mt-1 text-gray-600">Submitted on {{ $application->submitted_at->format('d M Y') }}</p>
                        @endif
                    @else
                        <p>No application matches those details. Check the number and date of birth and try again.</p>
                    @endif
                </div>
            @endif
            @if ($organisation->accepting_applications)
                <a href="{{ route('admissions.public', $slug) }}" class="text-center text-sm underline underline-offset-4">Go to the application form</a>
            @endif
        </div>
    </main>
@endsection
