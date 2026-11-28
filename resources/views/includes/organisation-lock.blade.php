<section aria-labelledby="registration-heading" class="relative min-h-96">
    <div aria-hidden="true" class="pointer-events-none flex select-none flex-col gap-6 opacity-50 blur-sm">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @for ($i = 0; $i < 4; $i++)
                <div class="rounded border border-gray-300 p-4">
                    <div class="h-3 w-24 rounded bg-gray-200"></div>
                    <div class="mt-4 h-6 w-12 rounded bg-gray-200"></div>
                </div>
            @endfor
        </div>
        <div class="grid gap-4 xl:grid-cols-3">
            @for ($i = 0; $i < 3; $i++)
                <div class="flex h-40 flex-col gap-4 rounded border border-gray-300 p-4">
                    <div class="h-3 w-20 rounded bg-gray-200"></div>
                    <div class="h-4 w-3/4 rounded bg-gray-200"></div>
                    <div class="mt-auto h-1 w-full rounded bg-gray-200"></div>
                </div>
            @endfor
        </div>
        <div class="grid gap-6 xl:grid-cols-2">
            <div class="h-48 rounded border border-gray-300"></div>
            <div class="h-48 rounded border border-gray-300"></div>
        </div>
    </div>
    <div class="absolute inset-0 grid place-items-center p-4">
        <div class="flex max-w-sm flex-col items-center gap-3 rounded border border-gray-300 bg-white p-6 text-center">
            <h2 id="registration-heading" class="text-xl font-semibold">Complete registration</h2>
            <p class="text-sm text-gray-600">Add your organisation information to unlock your dashboard.</p>
            <a href="{{ route('organisation.edit') }}" class="inline-flex items-center gap-2 rounded border border-gray-300 bg-gray-100 p-2 text-sm hover:bg-gray-200">
                <x-icon name="lock" />
                Complete Registration
            </a>
        </div>
    </div>
</section>
