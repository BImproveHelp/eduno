<?php

use App\Models\AcademicSession;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $startYear = '';

    public string $endYear = '';

    public string $search = '';

    public string $notice = '';

    #[Locked]
    public ?int $editingId = null;

    public function boot(): void
    {
        abort_unless(auth()->user()?->cachedOrganisation(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $session = auth()->user()->academicSessions()->findOrFail($id);
        $this->editingId = $session->id;
        $this->startYear = $session->start_year;
        $this->endYear = $session->end_year;
        $this->notice = '';
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'startYear', 'endYear', 'notice');
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = auth()->user();
        $session = $this->editingId === null
            ? null
            : $user->academicSessions()->findOrFail($this->editingId);

        $data = $this->validate([
            'startYear' => ['required', 'integer', 'digits:4', 'min:1000', 'max:9999'],
            'endYear' => ['required', 'integer', 'digits:4', 'min:1000', 'max:9999', 'gt:startYear'],
        ], [
            'endYear.gt' => 'The end year must be later than the start year.',
        ], ['startYear' => 'start year', 'endYear' => 'end year']);

        $this->validate([
            'startYear' => [
                Rule::unique('academic_sessions', 'start_year')
                    ->where('user_id', $user->id)
                    ->where('end_year', $data['endYear'])
                    ->ignore($session?->id),
            ],
        ], ['startYear.unique' => 'This academic session already exists.']);

        try {
            if ($session) {
                $session->update(['start_year' => $data['startYear'], 'end_year' => $data['endYear']]);
            } else {
                $user->academicSessions()->create(['start_year' => $data['startYear'], 'end_year' => $data['endYear']]);
            }
        } catch (UniqueConstraintViolationException $exception) {
            $duplicate = $user->academicSessions()
                ->where('start_year', $data['startYear'])
                ->where('end_year', $data['endYear'])
                ->when($session, fn ($query) => $query->whereKeyNot($session->id))
                ->exists();

            if (! $duplicate) {
                throw $exception;
            }

            $this->addError('startYear', 'This academic session already exists.');

            return;
        }

        $this->notice = $session ? 'Academic session updated.' : 'Academic session created.';
        $this->reset('editingId', 'startYear', 'endYear');
        $this->resetPage();
    }

    public function sessions(): LengthAwarePaginator
    {
        $user = auth()->user();
        $search = trim($this->search);
        $query = $user->academicSessions()->orderByDesc('start_year')->orderByDesc('end_year')->orderByDesc('id');

        if ($search !== '' && (! ctype_digit($search) || strlen($search) > 4)) {
            $query->whereRaw('1 = 0');
        } elseif ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('start_year', 'like', '%'.$search.'%')
                    ->orWhere('end_year', 'like', '%'.$search.'%');
            });
        }

        if ($search === '' && Paginator::resolveCurrentPage() === 1) {
            $cached = Cache::remember(AcademicSession::firstPageCacheKey($user->id), 300, function () use ($query) {
                $page = $query->paginate(10);

                return [
                    'items' => collect($page->items())->map(fn (AcademicSession $session) => $session->only(['id', 'start_year', 'end_year']))->all(),
                    'total' => $page->total(),
                ];
            });

            return new LengthAwarePaginator($cached['items'], $cached['total'], 10, 1, [
                'path' => Paginator::resolveCurrentPath(),
            ]);
        }

        return $query->paginate(10)->through(fn (AcademicSession $session) => $session->only(['id', 'start_year', 'end_year']));
    }
};
?>

<div class="flex w-full flex-col gap-6">
    <p class="text-gray-600">Create and manage academic sessions by selecting their start and end years.</p>

    @if ($notice)
        <p role="status" class="rounded border border-gray-300 p-4 text-sm text-gray-600">{{ $notice }}</p>
    @endif

    <form wire:submit="save" novalidate class="flex flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6">
        <h2 class="text-xl font-semibold">{{ $editingId ? 'Edit academic session' : 'Add academic session' }}</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <div class="min-w-0">
                <label for="start-year" class="mb-1 block text-sm text-gray-600">Start year *</label>
                <input id="start-year" type="number" min="1000" max="9999" step="1" required wire:model="startYear"
                    aria-describedby="start-year-error" @error('startYear') aria-invalid="true" @enderror
                    class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                <p id="start-year-error" role="alert" class="mt-1 text-xs text-red-600">@error('startYear'){{ $message }}@enderror</p>
            </div>
            <div class="min-w-0">
                <label for="end-year" class="mb-1 block text-sm text-gray-600">End year *</label>
                <input id="end-year" type="number" min="1000" max="9999" step="1" required wire:model="endYear"
                    aria-describedby="end-year-error" @error('endYear') aria-invalid="true" @enderror
                    class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500 aria-invalid:border-red-600">
                <p id="end-year-error" role="alert" class="mt-1 text-xs text-red-600">@error('endYear'){{ $message }}@enderror</p>
            </div>
        </div>
        <div class="flex flex-wrap justify-end gap-4">
            @if ($editingId)
                <button type="button" wire:click="cancelEdit" class="cursor-pointer text-sm underline underline-offset-4 hover:text-gray-600">Cancel</button>
            @endif
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="w-full cursor-pointer rounded border border-gray-300 bg-gray-100 p-2 hover:bg-gray-200 disabled:opacity-50 sm:w-auto">
                {{ $editingId ? 'Save changes' : 'Add session' }}
            </button>
        </div>
    </form>

    <section class="flex min-w-0 flex-col gap-4 rounded border border-gray-300 p-4 sm:p-6" aria-labelledby="sessions-heading">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 id="sessions-heading" class="text-xl font-semibold">Academic sessions</h2>
            <div class="w-full sm:w-64">
                <label for="session-search" class="mb-1 block text-sm text-gray-600">Search by year</label>
                <input id="session-search" type="search" wire:model.live.debounce.300ms="search" maxlength="4" placeholder="Search year"
                    class="w-full rounded border border-gray-300 p-2 focus:outline-2 focus:outline-offset-2 focus:outline-gray-500">
                @if (trim($search) !== '' && (! ctype_digit(trim($search)) || strlen(trim($search)) > 4))
                    <p class="mt-1 text-xs text-red-600">Enter up to four digits to search.</p>
                @endif
            </div>
        </div>
        <p wire:loading wire:target="search, nextPage, previousPage, gotoPage" role="status" class="text-sm text-gray-600">Loading sessions...</p>
        @php($sessions = $this->sessions())
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-300 text-gray-600">
                    <tr><th scope="col" class="p-3">Start year</th><th scope="col" class="p-3">End year</th><th scope="col" class="p-3">Action</th></tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $session)
                        <tr wire:key="session-{{ $session['id'] }}" class="border-b border-gray-300">
                            <td class="p-3">{{ $session['start_year'] }}</td>
                            <td class="p-3">{{ $session['end_year'] }}</td>
                            <td class="p-3"><button type="button" wire:click="edit({{ $session['id'] }})" class="cursor-pointer underline underline-offset-4 hover:text-gray-600" aria-label="Edit session {{ $session['start_year'] }} to {{ $session['end_year'] }}">Edit</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="p-3 text-gray-600">No academic sessions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($sessions->hasPages())
            <nav aria-label="Academic sessions pagination" class="flex flex-wrap items-center justify-between gap-4 text-sm">
                <span>Showing {{ $sessions->firstItem() }} to {{ $sessions->lastItem() }} of {{ $sessions->total() }} sessions</span>
                <div class="flex gap-2">
                    <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($sessions->onFirstPage()) class="rounded border border-gray-300 px-3 py-2 enabled:cursor-pointer enabled:hover:bg-gray-100 disabled:opacity-50">Previous</button>
                    <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $sessions->hasMorePages()) class="rounded border border-gray-300 px-3 py-2 enabled:cursor-pointer enabled:hover:bg-gray-100 disabled:opacity-50">Next</button>
                </div>
            </nav>
        @endif
    </section>
</div>
