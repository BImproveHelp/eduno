<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithHostel;
use App\Models\HostelBed;
use App\Models\HostelResident;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;
use Throwable;

class HostelLayout extends Component
{
    use InteractsWithHostel;
    use WithFileUploads;

    private const EMPTY_FORM = [
        'name' => '', 'occupation' => '', 'age' => '', 'gender' => '', 'phone' => '', 'guardian_name' => '', 'guardian_phone' => '',
        'address' => '', 'aadhaar_number' => '', 'pan_number' => '',
    ];

    #[Url(as: 'floor')]
    public ?int $floorId = null;

    #[Url(as: 'bed')]
    public ?int $bedId = null;

    public array $form = self::EMPTY_FORM;

    public $photo = null;

    public $aadhaarDocument = null;

    public $panDocument = null;

    public string $notice = '';

    public function mount(): void
    {
        if ($this->floorId !== null && ! $this->owner()->hostelFloors()->whereKey($this->floorId)->exists()) {
            $this->floorId = null;
        }
        if ($this->bedId !== null && $this->findBed($this->bedId) === null) {
            $this->bedId = null;
        }
        $this->floorId ??= $this->owner()->hostelFloors()->orderBy('level')->value('id');
    }

    public function selectFloor(int $id): void
    {
        $this->floorId = $this->owner()->hostelFloors()->findOrFail($id)->id;
        $this->closeBed();
    }

    public function selectBed(int $id): void
    {
        $bed = $this->findBed($id);
        abort_if($bed === null, 404);
        $this->closeBed();
        $this->bedId = $bed->id;
        $this->floorId = $bed->room->hostel_floor_id;
    }

    public function closeBed(): void
    {
        $this->reset('bedId', 'form', 'photo', 'aadhaarDocument', 'panDocument', 'notice');
        $this->resetValidation();
    }

    public function allocate(): void
    {
        $user = $this->owner();
        $bed = $this->bedId === null ? null : $this->findBed($this->bedId);
        abort_if($bed === null, 404);
        $this->normaliseForm();
        $guardianRequired = $this->guardianRequired();
        $data = $this->validate([
            'form.name' => ['required', 'string', 'max:120'],
            'form.occupation' => ['required', 'string', 'max:150'],
            'form.age' => ['required', 'integer', 'between:5,100'],
            'form.gender' => ['required', Rule::in(array_keys(HostelResident::GENDERS))],
            'form.phone' => ['required', 'regex:/^\+?[0-9]{10,15}$/'],
            'form.guardian_name' => [Rule::requiredIf($guardianRequired), 'nullable', 'string', 'max:120'],
            'form.guardian_phone' => [Rule::requiredIf($guardianRequired), 'nullable', 'regex:/^\+?[0-9]{10,15}$/'],
            'form.address' => ['required', 'string', 'max:500'],
            'form.aadhaar_number' => ['required', 'regex:/^[2-9][0-9]{11}$/'],
            'form.pan_number' => ['required', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=5000,max_height=5000'],
            'aadhaarDocument' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'extensions:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'panDocument' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'extensions:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'form.phone.regex' => 'Enter a valid phone number with 10 to 15 digits.',
            'form.guardian_phone.regex' => 'Enter a valid phone number with 10 to 15 digits.',
            'form.aadhaar_number.regex' => 'Enter a valid 12-digit Aadhaar number.',
            'form.pan_number.regex' => 'Enter a valid PAN, for example ABCDE1234F.',
            'form.guardian_name.required' => 'A guardian is required for students under '.HostelResident::ADULT_AGE.'.',
            'form.guardian_phone.required' => 'A guardian phone number is required for students under '.HostelResident::ADULT_AGE.'.',
        ], [
            'aadhaarDocument' => 'Aadhaar card',
            'panDocument' => 'PAN card',
        ])['form'];
        $data['age'] = (int) $data['age'];
        $data['guardian_name'] = ($data['guardian_name'] ?? '') === '' ? null : $data['guardian_name'];
        $data['guardian_phone'] = ($data['guardian_phone'] ?? '') === '' ? null : $data['guardian_phone'];

        $paths = [];
        try {
            $encoded = (new ImageManager(Driver::class))->read($this->photo->getRealPath())->scaleDown(1200, 1200)->toWebp(85);
            $paths['photo'] = 'hostel-residents/photos/'.Str::uuid().'.webp';
            if (! Storage::disk('local')->put($paths['photo'], (string) $encoded)) {
                throw new RuntimeException('The resident photo could not be stored.');
            }
            foreach (['aadhaar_document' => $this->aadhaarDocument, 'pan_document' => $this->panDocument] as $field => $file) {
                $path = $file->store('hostel-residents/documents', 'local');
                if ($path === false) {
                    throw new RuntimeException('A resident document could not be stored.');
                }
                $paths[$field] = $path;
            }

            DB::transaction(function () use ($user, $bed, $data, $paths) {
                $locked = $user->hostelBeds()->lockForUpdate()->find($bed->id);
                if ($locked === null || $locked->resident()->exists()) {
                    throw ValidationException::withMessages(['form.name' => 'This bed is no longer available. Choose another bed.']);
                }
                $user->hostelResidents()->create([
                    ...$data, ...$paths,
                    'hostel_bed_id' => $locked->id,
                    'occupied_bed_id' => $locked->id,
                    'allocated_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                if (! Storage::disk('local')->delete($path)) {
                    report(new RuntimeException('An unused hostel resident file could not be removed.'));
                }
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                $this->addError('form.name', 'This bed is no longer available. Choose another bed.');

                return;
            }
            throw $exception;
        }

        $this->reset('form', 'photo', 'aadhaarDocument', 'panDocument');
        $this->notice = $data['name'].' has been allocated bed '.$bed->bed_number.'.';
    }

    public function vacate(): void
    {
        $bed = $this->bedId === null ? null : $this->findBed($this->bedId);
        abort_if($bed === null, 404);
        $name = DB::transaction(function () use ($bed) {
            $resident = $this->owner()->hostelResidents()->where('occupied_bed_id', $bed->id)->lockForUpdate()->first();
            if ($resident === null) {
                return null;
            }
            $resident->forceFill(['occupied_bed_id' => null, 'vacated_at' => now()])->save();

            return $resident->name;
        });
        $this->resetValidation();
        $this->notice = $name === null ? 'This bed is already available.' : $name.' has vacated bed '.$bed->bed_number.'.';
    }

    public function render(): View
    {
        $user = $this->owner();
        $floors = $user->hostelFloors()
            ->withCount(['rooms', 'beds', 'beds as occupied_beds_count' => fn ($query) => $query->whereHas('resident')])
            ->orderByDesc('level')
            ->get();
        $floor = $floors->firstWhere('id', $this->floorId);
        $rooms = $floor === null ? collect() : $floor->rooms()
            ->with(['beds' => fn ($query) => $query->with('resident:id,occupied_bed_id,name,gender')->orderBy('bed_number')])
            ->orderBy('room_number')
            ->get();
        $bed = $this->bedId === null ? null : $this->findBed($this->bedId)?->load('resident');

        return view('livewire.hostel.layout', [
            'floors' => $floors,
            'floor' => $floor,
            'rooms' => $rooms,
            'bed' => $bed,
            'guardianRequired' => $this->guardianRequired(),
        ]);
    }

    private function guardianRequired(): bool
    {
        $age = $this->form['age'] ?? '';

        return ! \is_scalar($age) || ! ctype_digit((string) $age) || (int) $age < HostelResident::ADULT_AGE;
    }

    private function findBed(int $id): ?HostelBed
    {
        return $this->owner()->hostelBeds()->with('room.floor')->find($id);
    }

    private function normaliseForm(): void
    {
        foreach (self::EMPTY_FORM as $key => $default) {
            $value = $this->form[$key] ?? $default;
            if (\is_string($value)) {
                $this->form[$key] = trim($value);
            }
        }
        foreach (['phone', 'guardian_phone', 'aadhaar_number'] as $key) {
            if (\is_string($this->form[$key])) {
                $this->form[$key] = preg_replace('/[\s-]+/', '', $this->form[$key]);
            }
        }
        if (\is_string($this->form['pan_number'])) {
            $this->form['pan_number'] = strtoupper($this->form['pan_number']);
        }
    }
}
