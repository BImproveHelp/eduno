<div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 sm:p-6" data-admissions>
    <header class="flex flex-col gap-2">
        <p class="text-sm text-gray-600">{{ $organisation->organization_name }}</p>
        <h1 class="text-3xl font-bold">Online admission application</h1>
        <p class="text-gray-600">Complete every section and submit. Keep your application number to check its status later.
            <a href="{{ route('admissions.public.status', $slug) }}" class="underline underline-offset-4">Check application status</a></p>
    </header>
    @if ($submittedNumber)
        <section role="status" class="flex flex-col gap-2 rounded border border-gray-300 p-6">
            <h2 class="text-xl font-semibold">Application submitted</h2>
            @if ($submittedNumber !== 'RECEIVED')
                <p>Your application number is <strong>{{ $submittedNumber }}</strong>. Please note it down.</p>
            @else
                <p>Your application has been received.</p>
            @endif
            <p class="text-sm text-gray-600">The institute will review your application. You can check its status using your application number and date of birth.</p>
        </section>
    @else
        @include('livewire.admissions.partials.application-form', [
            'public' => true,
            'heading' => 'Application form',
            'submitLabel' => 'Submit application',
            'canDraft' => false,
            'hasPhoto' => false,
            'photoUrl' => null,
            'existingDocuments' => collect(),
        ])
    @endif
</div>
