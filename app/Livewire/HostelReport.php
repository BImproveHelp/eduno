<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithHostel;
use App\Models\HostelResident;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class HostelReport extends Component
{
    use InteractsWithHostel;
    use WithPagination;

    public const TABS = ['beds' => 'Beds', 'residents' => 'Residents'];

    #[Url]
    public string $tab = 'beds';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $floor = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $gender = '';

    public function mount(): void
    {
        if (! isset(self::TABS[$this->tab])) {
            $this->tab = 'beds';
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'tab') {
            $this->tab = isset(self::TABS[$this->tab]) ? $this->tab : 'beds';
            $this->status = '';
        }
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'floor', 'status', 'gender');
        $this->resetPage();
    }

    public function render(): View
    {
        $user = $this->owner();
        $floors = $user->hostelFloors()
            ->withCount(['rooms', 'beds', 'beds as occupied_beds_count' => fn ($query) => $query->whereHas('resident')])
            ->orderBy('level')
            ->get();
        $search = mb_substr(trim($this->search), 0, 100);
        $floorId = ctype_digit($this->floor) ? (int) $this->floor : null;
        $gender = isset(HostelResident::GENDERS[$this->gender]) ? $this->gender : null;

        $rows = $this->tab === 'beds'
            ? $this->bedRows($search, $floorId, $gender)
            : $this->residentRows($search, $floorId, $gender);

        return view('livewire.hostel.reports', [
            'floors' => $floors,
            'rows' => $rows,
            'statuses' => $this->tab === 'beds'
                ? ['available' => 'Available', 'occupied' => 'Occupied']
                : ['active' => 'Staying now', 'vacated' => 'Vacated'],
        ]);
    }

    private function bedRows(string $search, ?int $floorId, ?string $gender)
    {
        $user = $this->owner();

        return $user->hostelBeds()
            ->select('hostel_beds.*')
            ->join('hostel_rooms', 'hostel_rooms.id', '=', 'hostel_beds.hostel_room_id')
            ->join('hostel_floors', 'hostel_floors.id', '=', 'hostel_rooms.hostel_floor_id')
            ->with(['room.floor', 'resident'])
            ->when($floorId !== null, fn (Builder $query) => $query->where('hostel_rooms.hostel_floor_id', $floorId))
            ->when($this->status === 'available', fn (Builder $query) => $query->whereDoesntHave('resident'))
            ->when($this->status === 'occupied', fn (Builder $query) => $query->whereHas('resident'))
            ->when($gender !== null, fn (Builder $query) => $query->whereHas('resident', fn (Builder $query) => $query->where('gender', $gender)))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('hostel_beds.bed_number', '%'.$search.'%')
                ->orWhereLike('hostel_rooms.room_number', '%'.$search.'%')
                ->orWhereHas('resident', fn (Builder $query) => $query
                    ->whereLike('name', '%'.$search.'%')
                    ->orWhereLike('phone', '%'.$search.'%'))))
            ->orderBy('hostel_floors.level')
            ->orderBy('hostel_rooms.room_number')
            ->orderBy('hostel_beds.bed_number')
            ->paginate(15);
    }

    private function residentRows(string $search, ?int $floorId, ?string $gender)
    {
        return $this->owner()->hostelResidents()
            ->with('bed.room.floor')
            ->when($floorId !== null, fn (Builder $query) => $query->whereHas('bed.room', fn (Builder $query) => $query->where('hostel_floor_id', $floorId)))
            ->when($this->status === 'active', fn (Builder $query) => $query->whereNotNull('occupied_bed_id'))
            ->when($this->status === 'vacated', fn (Builder $query) => $query->whereNull('occupied_bed_id'))
            ->when($gender !== null, fn (Builder $query) => $query->where('gender', $gender))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereLike('name', '%'.$search.'%')
                ->orWhereLike('phone', '%'.$search.'%')
                ->orWhereLike('guardian_phone', '%'.$search.'%')
                ->orWhereHas('bed', fn (Builder $query) => $query
                    ->whereLike('bed_number', '%'.$search.'%')
                    ->orWhereHas('room', fn (Builder $query) => $query->whereLike('room_number', '%'.$search.'%')))))
            ->orderByRaw('occupied_bed_id is null')
            ->orderBy('name')
            ->paginate(15);
    }
}
