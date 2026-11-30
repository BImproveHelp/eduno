@php
    $statuses = ['pending' => 'Pending review'] + collect(\App\Models\AdmissionApplication::STATUSES)->reject(fn ($status) => $status === 'draft')
        ->mapWithKeys(fn ($status) => [$status => \Illuminate\Support\Str::headline($status)])->all();
    $actionClass = 'cursor-pointer rounded border border-gray-300 p-2 text-sm hover:bg-gray-100 disabled:opacity-50';
@endphp
<div class="flex w-full flex-col gap-6">
    <p class="text-gray-600">Review submitted applications, verify documents and approve, reject or waitlist them. Approved applications move to Student Registration.</p>
    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif
    @if ($actionError)
        <p role="alert" class="rounded border border-red-600 p-4 text-sm text-red-600">{{ $actionError }}</p>
    @endif

    @if ($reviewing)
        <section class="flex flex-col gap-6 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="review-heading">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-4">
                    @if ($reviewing->photo_path)
                        <img src="{{ route('admissions.files.application-photo', $reviewing->id) }}" alt="Photo of {{ $reviewing->fullName() }}" class="size-20 rounded border border-gray-300 object-cover">
                    @endif
                    <div>
                        <h2 id="review-heading" class="text-xl font-semibold">{{ $reviewing->fullName() }}</h2>
                        <p class="mt-1 text-sm text-gray-600">{{ $reviewing->application_no }} · {{ \Illuminate\Support\Str::headline($reviewing->channel) }} · Status: <strong>{{ \Illuminate\Support\Str::headline($reviewing->status) }}</strong></p>
                        <p class="mt-1 text-sm text-gray-600">{{ $reviewing->course?->course_name }} · {{ $reviewing->academicSession?->start_year }}-{{ $reviewing->academicSession?->end_year }}@if ($reviewing->academicClass) · {{ $reviewing->academicClass->name }}@endif</p>
                    </div>
                </div>
                <button type="button" wire:click="closeReview" class="cursor-pointer text-sm underline underline-offset-4">Back to list</button>
            </div>
            @if ($seats && $seats['capacity'] > 0)
                <p @class(['rounded border p-3 text-sm', 'border-red-600 text-red-600' => $seats['taken'] >= $seats['capacity'], 'border-gray-300 text-gray-600' => $seats['taken'] < $seats['capacity']])>
                    Seats: {{ $seats['taken'] }} of {{ $seats['capacity'] }} approved or registered for this course and session.
                    @if ($seats['taken'] >= $seats['capacity']) Capacity reached — approval is still allowed. @endif
                </p>
            @endif
            <dl class="grid gap-x-6 gap-y-3 text-sm md:grid-cols-3">
                @foreach ([
                    'Date of birth' => $reviewing->date_of_birth?->format('d M Y'),
                    'Gender' => \Illuminate\Support\Str::headline((string) $reviewing->gender),
                    'Category' => strtoupper((string) $reviewing->category),
                    'Phone' => $reviewing->phone,
                    'Email' => $reviewing->email,
                    'Father' => $reviewing->father_name,
                    'Mother' => $reviewing->mother_name,
                    'Guardian' => $reviewing->guardian_name.' ('.$reviewing->guardian_relation.')',
                    'Guardian phone' => $reviewing->guardian_phone,
                    'Address' => $reviewing->current_address.', '.$reviewing->city.', '.$reviewing->state.' '.$reviewing->pincode,
                    'Submitted' => $reviewing->submitted_at?->format('d M Y H:i'),
                ] as $term => $value)
                    <div wire:key="review-term-{{ \Illuminate\Support\Str::slug($term) }}">
                        <dt class="text-gray-600">{{ $term }}</dt>
                        <dd class="font-medium break-words">{{ $value === null || $value === '' ? 'Not provided' : $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="flex flex-col gap-2">
                <h3 class="font-semibold">Previous education</h3>
                @if ($reviewing->educations->isEmpty())
                    <p class="text-sm text-gray-600">No qualifications provided.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-gray-300 text-gray-600"><tr><th scope="col" class="p-2">Qualification</th><th scope="col" class="p-2">Board / university</th><th scope="col" class="p-2">Year</th><th scope="col" class="p-2">Marks</th></tr></thead>
                            <tbody>
                                @foreach ($reviewing->educations as $education)
                                    <tr wire:key="review-education-{{ $education->id }}" class="border-b border-gray-300">
                                        <td class="p-2">{{ $education->qualification }}</td>
                                        <td class="p-2">{{ $education->board_or_university }}</td>
                                        <td class="p-2">{{ $education->passing_year }}</td>
                                        <td class="p-2">{{ $education->marks }} ({{ $education->marks_type }})</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <h3 class="font-semibold">Documents</h3>
                @if ($reviewing->documents->isEmpty())
                    <p class="text-sm text-gray-600">No documents uploaded.</p>
                @else
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach ($reviewing->documents as $document)
                            <li wire:key="review-document-{{ $document->id }}" class="flex flex-wrap items-center gap-4">
                                <span class="min-w-40 font-medium">{{ \App\Models\AdmissionApplication::DOCUMENT_TYPES[$document->document_type] ?? $document->document_type }}</span>
                                <a href="{{ route('admissions.files.application-document', $document->id) }}" class="underline underline-offset-4">Download {{ $document->original_name }}</a>
                                <label class="inline-flex items-center gap-2">
                                    <input type="checkbox" wire:click="toggleVerified({{ $document->id }})" @checked($document->verified) class="size-4 accent-gray-600"> Verified
                                </label>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="flex flex-col gap-4">
                <div>
                    <label for="review-remarks" class="mb-1 block text-sm text-gray-600">Remarks <span class="text-xs">(required when rejecting)</span></label>
                    <textarea id="review-remarks" wire:model="remarks" rows="3" maxlength="2000" aria-describedby="review-remarks-error" @error('remarks') aria-invalid="true" @enderror class="w-full rounded border border-gray-300 p-2 aria-invalid:border-red-600"></textarea>
                    <p id="review-remarks-error" role="alert" class="mt-1 text-xs text-red-600">@error('remarks'){{ $message }}@enderror</p>
                </div>
                <div class="flex flex-wrap justify-end gap-3">
                    @foreach (['under_review' => 'Move to review', 'waitlisted' => 'Waitlist', 'rejected' => 'Reject', 'approved' => 'Approve'] as $decision => $label)
                        @if (in_array($reviewing->status, \App\Models\AdmissionApplication::TRANSITIONS[$decision], true))
                            <button type="button" wire:key="decision-{{ $decision }}" wire:click="decide('{{ $decision }}')" wire:loading.attr="disabled" wire:target="decide"
                                @if ($decision === 'rejected') wire:confirm="Reject this application?" @endif
                                class="{{ $actionClass }} {{ $decision === 'approved' ? 'bg-gray-100 font-semibold' : '' }}">{{ $label }}</button>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <h3 class="font-semibold">Status history</h3>
                <ol class="flex flex-col gap-1 text-sm text-gray-600">
                    @foreach ($reviewing->statusHistories as $history)
                        <li wire:key="history-{{ $history->id }}">{{ $history->created_at?->format('d M Y H:i') }} — {{ $history->from_status ? \Illuminate\Support\Str::headline($history->from_status).' → ' : '' }}{{ \Illuminate\Support\Str::headline($history->to_status) }}@if ($history->remarks): {{ $history->remarks }}@endif</li>
                    @endforeach
                </ol>
            </div>
        </section>
    @else
        <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="approval-list-heading">
            <h2 id="approval-list-heading" class="text-xl font-semibold">Applications for review</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <label for="approval-search" class="mb-1 block text-sm text-gray-600">Search name, phone or number</label>
                    <input id="approval-search" type="search" maxlength="100" wire:model.live.debounce.300ms="search" class="w-full rounded border border-gray-300 p-2">
                </div>
                <div>
                    <label for="approval-status" class="mb-1 block text-sm text-gray-600">Status</label>
                    <select id="approval-status" wire:model.live="statusFilter" class="w-full rounded border border-gray-300 p-2">
                        <option value="">All</option>
                        @foreach ($statuses as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="approval-session" class="mb-1 block text-sm text-gray-600">Session</label>
                    <select id="approval-session" wire:model.live="sessionFilter" class="w-full rounded border border-gray-300 p-2">
                        <option value="">All</option>
                        @foreach ($sessions as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="approval-course" class="mb-1 block text-sm text-gray-600">Course</label>
                    <select id="approval-course" wire:model.live="courseFilter" class="w-full rounded border border-gray-300 p-2">
                        <option value="">All</option>
                        @foreach ($courses as $value => $text)<option value="{{ $value }}">{{ $text }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="approval-from" class="mb-1 block text-sm text-gray-600">Submitted from</label>
                    <input id="approval-from" type="date" wire:model.live="fromDate" class="w-full rounded border border-gray-300 p-2">
                </div>
                <div>
                    <label for="approval-to" class="mb-1 block text-sm text-gray-600">Submitted to</label>
                    <input id="approval-to" type="date" wire:model.live="toDate" class="w-full rounded border border-gray-300 p-2">
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-300 text-gray-600">
                        <tr><th scope="col" class="p-3">Number</th><th scope="col" class="p-3">Student</th><th scope="col" class="p-3">Course</th><th scope="col" class="p-3">Session</th><th scope="col" class="p-3">Submitted</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr wire:key="approval-row-{{ $application->id }}" class="border-b border-gray-300">
                                <td class="p-3">{{ $application->application_no }}</td>
                                <td class="p-3">{{ $application->fullName() }}</td>
                                <td class="p-3">{{ $application->course?->course_name ?? '—' }}</td>
                                <td class="p-3">{{ $application->academicSession ? $application->academicSession->start_year.'-'.$application->academicSession->end_year : '—' }}</td>
                                <td class="p-3">{{ $application->submitted_at?->format('d M Y') ?? '—' }}</td>
                                <td class="p-3">{{ \Illuminate\Support\Str::headline($application->status) }}</td>
                                <td class="p-3"><button type="button" wire:click="review({{ $application->id }})" class="cursor-pointer underline underline-offset-4">Review</button></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="p-3 text-gray-600">No applications match the filters.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $applications->links() }}
        </section>
    @endif
</div>
