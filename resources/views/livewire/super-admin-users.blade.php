<section class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="grid size-9 place-items-center rounded border border-gray-200 bg-white text-gray-600"><x-icon name="users" class="size-5" /></span>
            <div>
                <h1 class="text-xl font-semibold">Users</h1>
                <p class="mt-0.5 text-sm text-gray-500">Search all accounts and manage access. Passwords and OTPs are never shown.</p>
            </div>
        </div>
        <button type="button" wire:click="refreshTable" wire:loading.attr="disabled"
            class="inline-flex cursor-pointer items-center gap-2 rounded border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium hover:bg-gray-100 disabled:opacity-50">
            <x-icon name="refresh" size="size-4" />Refresh
        </button>
    </div>

    @if ($notice)
        <p role="status" class="rounded border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-900">{{ $notice }}</p>
    @endif
    @error('active')
        <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
    @enderror

    <div wire:ignore wire:key="superadmin-user-table" data-user-table data-url="{{ route('superadmin.registrations.data') }}" data-search="{{ $initialSearch }}"
        class="min-w-0 rounded border border-gray-200 bg-white px-3 pb-2">
        <p data-table-error role="alert" class="mt-3 text-sm text-red-700" hidden></p>
        <noscript><p class="py-3 text-sm text-red-700">Enable JavaScript to search and manage user accounts.</p></noscript>
        <div class="overflow-x-auto">
            <table class="display hover w-full text-left text-sm" aria-label="Registered users">
                <thead>
                    <tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col">Registered</th><th scope="col">Status</th><th scope="col">Access</th></tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <template data-user-access-toggle>
            <button type="button" role="switch" class="relative inline-flex h-6 w-11 cursor-pointer items-center rounded transition-colors motion-reduce:transition-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-gray-500 disabled:cursor-wait disabled:opacity-50">
                <span data-switch-thumb class="size-4 shrink-0 rounded bg-white transition-transform motion-reduce:transition-none" aria-hidden="true"></span>
            </button>
        </template>
        <template data-table-search-icon>
            <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-gray-400" aria-hidden="true"><x-icon name="search" size="size-4" /></span>
        </template>
    </div>
</section>
