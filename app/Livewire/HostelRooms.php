<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithHostel;
use App\Models\HostelResident;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class HostelRooms extends Component
{
    use InteractsWithHostel;
    use WithPagination;

    public const MAX_BEDS = 20;

    #[Locked]
    public ?int $editingId = null;

    public array $form = ['floor_id' => '', 'room_number' => '', 'beds' => [['id' => null, 'bed_number' => '', 'price' => '']]];

    public string $search = '';

    public string $floorFilter = '';

    public string $notice = '';

    public string $actionError = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFloorFilter(): void
    {
        $this->resetPage();
    }

    public function addBed(): void
    {
        if (\count($this->form['beds']) < self::MAX_BEDS) {
            $this->form['beds'][] = ['id' => null, 'bed_number' => '', 'price' => end($this->form['beds'])['price'] ?? ''];
        }
    }

    public function removeBed(int $index): void
    {
        $bedId = $this->form['beds'][$index]['id'] ?? null;
        if ($bedId !== null && $this->occupiedBedIds([$bedId]) !== []) {
            $this->addError('form.beds.'.$index.'.bed_number', 'This bed is occupied. Vacate it before removing it.');

            return;
        }
        unset($this->form['beds'][$index]);
        $this->form['beds'] = array_values($this->form['beds']);
        $this->resetValidation();
    }

    public function edit(int $id): void
    {
        $room = $this->owner()->hostelRooms()->with(['beds' => fn ($query) => $query->orderBy('bed_number')])->findOrFail($id);
        $this->cancel();
        $this->editingId = $room->id;
        $this->form = [
            'floor_id' => (string) $room->hostel_floor_id,
            'room_number' => $room->room_number,
            'beds' => $room->beds->map(fn ($bed) => ['id' => $bed->id, 'bed_number' => $bed->bed_number, 'price' => $bed->price])->all(),
        ];
    }

    public function cancel(): void
    {
        $this->reset('form', 'editingId', 'notice', 'actionError');
        $this->resetValidation();
    }

    public function save(): void
    {
        $user = $this->owner();
        $room = $this->editingId === null ? null : $user->hostelRooms()->findOrFail($this->editingId);
        if (\is_string($this->form['room_number'] ?? null)) {
            $this->form['room_number'] = strtoupper(trim($this->form['room_number']));
        }
        foreach ($this->form['beds'] ?? [] as $index => $bed) {
            if (\is_array($bed) && \is_string($bed['bed_number'] ?? null)) {
                $this->form['beds'][$index]['bed_number'] = strtoupper(trim($bed['bed_number']));
            }
        }
        $data = $this->validate([
            'form.floor_id' => ['required', 'integer', Rule::exists('hostel_floors', 'id')->where('user_id', $user->id)],
            'form.room_number' => ['required', 'string', 'max:20', Rule::unique('hostel_rooms', 'room_number')->where('user_id', $user->id)->ignore($room?->id)],
            'form.beds' => ['required', 'array', 'min:1', 'max:'.self::MAX_BEDS],
            'form.beds.*.id' => ['nullable', 'integer'],
            'form.beds.*.bed_number' => ['required', 'string', 'max:20', 'distinct'],
            'form.beds.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
        ], [
            'form.room_number.unique' => 'This room number is already in use.',
            'form.beds.required' => 'Add at least one bed.',
            'form.beds.*.bed_number.required' => 'Enter a bed number.',
            'form.beds.*.bed_number.distinct' => 'Each bed needs a different number.',
            'form.beds.*.price.required' => 'Enter a price.',
        ])['form'];

        try {
            DB::transaction(function () use ($user, $room, $data) {
                $current = $room === null ? null : $user->hostelRooms()->lockForUpdate()->findOrFail($room->id);
                if (! $user->hostelFloors()->lockForUpdate()->find($data['floor_id'])) {
                    throw ValidationException::withMessages(['form.floor_id' => 'This floor is no longer available.']);
                }
                $existingIds = $current?->beds()->pluck('id')->all() ?? [];
                $submittedIds = array_values(array_filter(array_column($data['beds'], 'id')));
                if (array_diff($submittedIds, $existingIds) !== []) {
                    throw ValidationException::withMessages(['form.beds' => 'The bed list changed. Reload the room and try again.']);
                }
                $removedIds = array_values(array_diff($existingIds, $submittedIds));
                if ($this->occupiedBedIds($removedIds, lock: true) !== []) {
                    throw ValidationException::withMessages(['form.beds' => 'An occupied bed cannot be removed. Vacate it first.']);
                }
                $this->ensureBedNumbersAreFree($data['beds'], $existingIds);

                $attributes = ['hostel_floor_id' => (int) $data['floor_id'], 'room_number' => $data['room_number']];
                if ($current === null) {
                    $current = $user->hostelRooms()->create($attributes);
                } else {
                    $current->update($attributes);
                    $current->beds()->whereKey($removedIds)->delete();
                }
                foreach ($data['beds'] as $bed) {
                    $values = ['bed_number' => $bed['bed_number'], 'price' => $bed['price']];
                    if ($bed['id']) {
                        $current->beds()->whereKey($bed['id'])->update($values);
                    } else {
                        $current->beds()->make($values)->forceFill(['user_id' => $user->id])->save();
                    }
                }
            });
        } catch (UniqueConstraintViolationException) {
            $this->addError('form.room_number', 'This room or one of its bed numbers is already in use. Check the numbers and try again.');

            return;
        }

        $this->cancel();
        $this->notice = $room === null ? 'Room added with its beds.' : 'Room updated.';
    }

    public function delete(int $id): void
    {
        $this->reset('notice', 'actionError');
        $deleted = DB::transaction(function () use ($id) {
            $room = $this->owner()->hostelRooms()->lockForUpdate()->findOrFail($id);
            if ($this->occupiedBedIds($room->beds()->pluck('id')->all(), lock: true) !== []) {
                return false;
            }

            return (bool) $room->delete();
        });

        if (! $deleted) {
            $this->actionError = 'This room has occupied beds. Vacate them before deleting the room.';

            return;
        }
        if ($this->editingId === $id) {
            $this->cancel();
        }
        $this->notice = 'Room deleted.';
    }

    public function render(): View
    {
        $user = $this->owner();
        $search = mb_substr(trim($this->search), 0, 100);
        $rooms = $user->hostelRooms()
            ->with(['floor:id,name', 'beds' => fn ($query) => $query->withExists('resident')->orderBy('bed_number')])
            ->when(ctype_digit($this->floorFilter), fn ($query) => $query->where('hostel_floor_id', (int) $this->floorFilter))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('room_number', '%'.$search.'%')
                ->orWhereHas('beds', fn ($query) => $query->whereLike('bed_number', '%'.$search.'%'))))
            ->orderBy('room_number')
            ->paginate(10);

        return view('livewire.hostel.rooms', [
            'rooms' => $rooms,
            'floors' => $user->hostelFloors()->orderBy('level')->pluck('name', 'id')->all(),
        ]);
    }

    /**
     * @param  list<int>  $bedIds
     * @return list<int>
     */
    private function occupiedBedIds(array $bedIds, bool $lock = false): array
    {
        if ($bedIds === []) {
            return [];
        }

        return HostelResident::query()->where('user_id', $this->owner()->id)->whereIn('occupied_bed_id', $bedIds)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->pluck('occupied_bed_id')->all();
    }

    /**
     * @param  list<array{id: int|string|null, bed_number: string}>  $beds
     * @param  list<int>  $ownBedIds
     */
    private function ensureBedNumbersAreFree(array $beds, array $ownBedIds): void
    {
        $taken = $this->owner()->hostelBeds()->whereIn('bed_number', array_column($beds, 'bed_number'))
            ->whereKeyNot($ownBedIds)->pluck('bed_number')->all();
        $errors = [];
        foreach ($beds as $index => $bed) {
            if (\in_array($bed['bed_number'], $taken, true)) {
                $errors['form.beds.'.$index.'.bed_number'] = 'Bed '.$bed['bed_number'].' already exists in another room.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
