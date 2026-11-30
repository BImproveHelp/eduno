@php
    $sources = collect(\App\Models\AdmissionEnquiry::SOURCES)->mapWithKeys(fn ($source) => [$source => \Illuminate\Support\Str::headline($source)])->all();
    $statuses = collect(\App\Models\AdmissionEnquiry::STATUSES)->mapWithKeys(fn ($status) => [$status => \Illuminate\Support\Str::headline($status)])->all();
    $tabClass = fn (bool $active) => 'cursor-pointer rounded-t px-4 py-2 text-sm '.($active ? 'bg-gray-200 font-semibold' : 'hover:bg-gray-100');
@endphp
<div class="flex w-full flex-col gap-6">
    <p class="text-gray-600">Record walk-in, phone and website enquiries, track follow-ups and convert interested students into applications.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif
    <nav aria-label="Enquiry sections" class="flex flex-wrap gap-2 border-b border-gray-300">
        <button type="button" wire:click="showList(false)" @if ($tab === 'list' && ! $showBin) aria-current="page" @endif class="{{ $tabClass($tab === 'list' && ! $showBin) }}">Enquiries</button>
        <button type="button" wire:click="create" @if ($tab === 'form') aria-current="page" @endif class="{{ $tabClass($tab === 'form') }}">{{ $editingId ? 'Edit enquiry' : 'Add enquiry' }}</button>
        @if ($tab === 'follow-ups')
            <button type="button" aria-current="page" class="{{ $tabClass(true) }}">Follow-ups</button>
        @endif
        <button type="button" wire:click="showList(true)" @if ($tab === 'list' && $showBin) aria-current="page" @endif class="{{ $tabClass($tab === 'list' && $showBin) }}">Bin</button>
    </nav>

    @if ($tab === 'form')
        <form wire:submit="save" novalidate class="flex flex-col gap-6 rounded border border-gray-300 p-4 sm:p-6">
            <div>
                <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit enquiry' : 'Add enquiry' }}</h2>
                <p class="mt-2 text-sm text-gray-600">Fields marked * are required. The enquiry number is generated automatically.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2">
                <x-field id="enquiry-student-name" label="Student name" model="form.student_name" required maxlength="150" />
                <x-field id="enquiry-guardian-name" label="Guardian name" model="form.guardian_name" maxlength="150" />
                <x-field id="enquiry-phone" label="Phone" model="form.phone" type="tel" required maxlength="16" hint="7 to 15 digits, optionally starting with +." />
                <x-field id="enquiry-email" label="Email" model="form.email" type="email" maxlength="255" />
                <x-field id="enquiry-session" label="Academic session" model="form.academic_session_id" :options="$sessions" placeholder="Not decided" />
                <x-field id="enquiry-course" label="Course of interest" model="form.course_id" :options="$courses" placeholder="Not decided" />
                <x-field id="enquiry-source" label="Source" model="form.source" :options="$sources" required />
                <x-field id="enquiry-date" label="Enquiry date" model="form.enquiry_date" type="date" required />
                <x-field id="enquiry-next-follow-up" label="Next follow-up" model="form.next_follow_up_on" type="date" />
                <x-field id="enquiry-status" label="Status" model="form.status" :options="$statuses" required />
                <x-field id="enquiry-notes" class="md:col-span-2" label="Notes" model="form.notes" type="textarea" maxlength="5000" />
            </div>
            <div class="flex flex-wrap justify-end gap-4">
                <button type="button" wire:click="showList(false)" class="cursor-pointer text-sm underline underline-offset-4">Cancel</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">{{ $editingId ? 'Save changes' : 'Add enquiry' }}</button>
            </div>
        </form>
    @endif

    @if ($tab === 'follow-ups' && $followUpEnquiry)
        <section class="flex flex-col gap-6 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="follow-up-heading">
            <div>
                <h2 id="follow-up-heading" class="text-xl font-semibold">Follow-ups for {{ $followUpEnquiry->student_name }}</h2>
                <p class="mt-1 text-sm text-gray-600">{{ $followUpEnquiry->enquiry_no }} · {{ $followUpEnquiry->phone }} · Status: {{ \Illuminate\Support\Str::headline($followUpEnquiry->status) }}</p>
            </div>
            @unless (in_array($followUpEnquiry->status, ['converted', 'closed'], true))
                <form wire:submit="saveFollowUp" novalidate class="grid gap-4 md:grid-cols-2">
                    <x-field id="follow-up-date" label="Follow-up date" model="followUp.followed_up_on" type="date" required />
                    <x-field id="follow-up-mode" label="Mode" model="followUp.mode" :options="collect(\App\Models\AdmissionEnquiryFollowUp::MODES)->mapWithKeys(fn ($mode) => [$mode => \Illuminate\Support\Str::headline($mode)])->all()" required />
                    <x-field id="follow-up-remark" class="md:col-span-2" label="Remark" model="followUp.remark" type="textarea" required maxlength="2000" />
                    <x-field id="follow-up-next" label="Next follow-up" model="followUp.next_follow_up_on" type="date" hint="Leave empty if no further follow-up is planned." />
                    <div class="flex items-end justify-end md:col-span-2">
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveFollowUp" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">Record follow-up</button>
                    </div>
                </form>
            @endunless
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-300 text-gray-600"><tr><th scope="col" class="p-3">Date</th><th scope="col" class="p-3">Mode</th><th scope="col" class="p-3">Remark</th><th scope="col" class="p-3">Next follow-up</th></tr></thead>
                    <tbody>
                        @forelse ($followUpEnquiry->followUps as $item)
                            <tr wire:key="follow-up-{{ $item->id }}" class="border-b border-gray-300">
                                <td class="p-3">{{ $item->followed_up_on->format('d M Y') }}</td>
                                <td class="p-3">{{ \Illuminate\Support\Str::headline($item->mode) }}</td>
                                <td class="p-3 whitespace-pre-line">{{ $item->remark }}</td>
                                <td class="p-3">{{ $item->next_follow_up_on?->format('d M Y') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-3 text-gray-600">No follow-ups recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($tab === 'list')
        <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="enquiry-list-heading">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="enquiry-list-heading" class="text-xl font-semibold">{{ $showBin ? 'Enquiry bin' : 'Enquiries' }}</h2>
                    @if (! $showBin && $dueCount)
                        <p class="mt-1 text-sm text-gray-600">{{ $dueCount }} follow-up{{ $dueCount === 1 ? ' is' : 's are' }} due today or overdue.</p>
                    @endif
                </div>
                <div class="flex flex-wrap items-end gap-4">
                    <div class="w-full sm:w-56">
                        <label for="enquiry-search" class="mb-1 block text-sm text-gray-600">Search name, phone or number</label>
                        <input id="enquiry-search" type="search" maxlength="100" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
                    </div>
                    <div class="w-full sm:w-40">
                        <label for="enquiry-status-filter" class="mb-1 block text-sm text-gray-600">Status</label>
                        <select id="enquiry-status-filter" wire:model.live="statusFilter" class="w-full rounded border border-gray-300 p-2">
                            <option value="">All</option>
                            @foreach ($statuses as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                        </select>
                    </div>
                    @unless ($showBin)
                        <label class="inline-flex items-center gap-2 pb-2 text-sm"><input type="checkbox" wire:model.live="dueOnly" class="size-4 accent-gray-600"> Due follow-ups only</label>
                    @endunless
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-300 text-gray-600">
                        <tr><th scope="col" class="p-3">Number</th><th scope="col" class="p-3">Student</th><th scope="col" class="p-3">Phone</th><th scope="col" class="p-3">Course</th><th scope="col" class="p-3">Next follow-up</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($enquiries as $enquiry)
                            <tr wire:key="enquiry-row-{{ $enquiry->id }}" class="border-b border-gray-300">
                                <td class="p-3">{{ $enquiry->enquiry_no }}</td>
                                <td class="p-3">{{ $enquiry->student_name }}</td>
                                <td class="p-3">{{ $enquiry->phone }}</td>
                                <td class="p-3">{{ $enquiry->course?->course_name ?? '—' }}</td>
                                <td class="p-3">{{ $enquiry->next_follow_up_on?->format('d M Y') ?? '—' }}</td>
                                <td class="p-3">{{ \Illuminate\Support\Str::headline($enquiry->status) }}</td>
                                <td class="p-3">
                                    <div class="flex flex-wrap gap-3">
                                        @if ($showBin)
                                            <button type="button" wire:click="restore({{ $enquiry->id }})" class="cursor-pointer underline underline-offset-4">Restore</button>
                                            <button type="button" wire:click="permanentlyDelete({{ $enquiry->id }})" wire:confirm="Permanently delete this enquiry and its follow-ups? This cannot be undone." class="cursor-pointer underline underline-offset-4">Delete permanently</button>
                                        @else
                                            <button type="button" wire:click="edit({{ $enquiry->id }})" class="cursor-pointer underline underline-offset-4">Edit</button>
                                            <button type="button" wire:click="openFollowUps({{ $enquiry->id }})" class="cursor-pointer underline underline-offset-4">Follow-ups</button>
                                            @if ($enquiry->status !== 'converted')
                                                <button type="button" wire:click="convert({{ $enquiry->id }})" class="cursor-pointer underline underline-offset-4">Convert to application</button>
                                            @endif
                                            <button type="button" wire:click="moveToBin({{ $enquiry->id }})" wire:confirm="Move this enquiry to the bin?" class="cursor-pointer underline underline-offset-4">Move to bin</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-3 text-gray-600">No enquiries found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $enquiries->links() }}
        </section>
    @endif
</div>
