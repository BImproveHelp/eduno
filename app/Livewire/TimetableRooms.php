<?php

namespace App\Livewire;

use App\Models\TimetableRoom;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class TimetableRooms extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $editingId = null;

    public array $form = ['code' => '', 'name' => '', 'type' => '', 'capacity' => '', 'active' => true];

    public string $search = '';

    public string $notice = '';

    public function boot(): void
    {
        abort_unless($this->owner()->cachedOrganisation() !== null, 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function edit(int $id): void
    {
        $room = $this->owner()->timetableRooms()->findOrFail($id);
        $this->resetValidation();
        $this->reset('notice');
        $this->editingId = $room->id;
        $this->form = [
            'code' => $room->code, 'name' => $room->name, 'type' => $room->type,
            'capacity' => (string) ($room->capacity ?? ''), 'active' => $room->active,
        ];
    }

    public function cancel(): void
    {
        $this->reset('form', 'editingId', 'notice');
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = $this->owner();
        $room = $this->editingId === null ? null : $user->timetableRooms()->findOrFail($this->editingId);
        if (\is_string($this->form['code'] ?? null)) {
            $this->form['code'] = strtoupper(trim($this->form['code']));
        }
        if (\is_string($this->form['name'] ?? null)) {
            $this->form['name'] = trim($this->form['name']);
        }
        $data = $this->validate([
            'form.code' => ['required', 'string', 'max:50', Rule::unique('timetable_rooms', 'code')->where('user_id', $user->id)->ignore($room?->id)],
            'form.name' => ['required', 'string', 'max:120'],
            'form.type' => ['required', Rule::in(['classroom', 'lab'])],
            'form.capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'form.active' => ['required', 'boolean'],
        ])['form'];
        $data['capacity'] = $data['capacity'] === '' ? null : $data['capacity'];

        try {
            if ($room === null) {
                $user->timetableRooms()->create($data);
            } else {
                $room->update($data);
            }
        } catch (UniqueConstraintViolationException $exception) {
            if (! $user->timetableRooms()->where('code', $data['code'])->when($room, fn ($query) => $query->whereKeyNot($room->id))->exists()) {
                throw $exception;
            }
            $this->addError('form.code', 'This room code is already in use.');

            return;
        }

        $message = $room === null ? 'Room added.' : 'Room updated.';
        $this->cancel();
        $this->notice = $message;
        $this->resetPage();
    }

    public function render(): View
    {
        $user = $this->owner();
        $search = trim($this->search);
        $query = $user->timetableRooms()->orderBy('name')->orderBy('id');
        if ($search !== '') {
            $query->where(fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('code', '%'.$search.'%'));
        }
        if ($search !== '' || Paginator::resolveCurrentPage() !== 1) {
            $rooms = $query->paginate(10);
        } else {
            $cached = Cache::remember('users:'.$user->id.':timetable-rooms:first-page', 300, function () use ($query) {
                $page = $query->paginate(10);

                return ['items' => $page->getCollection()->map(fn (TimetableRoom $room) => $room->getAttributes())->all(), 'total' => $page->total()];
            });
            $rooms = new LengthAwarePaginator(
                TimetableRoom::hydrate($cached['items']), $cached['total'], 10, 1,
                ['path' => Paginator::resolveCurrentPath()],
            );
        }

        return view('livewire.timetable-rooms', ['rooms' => $rooms]);
    }

    private function owner(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
