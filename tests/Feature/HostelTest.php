<?php

use App\Livewire\HostelFloors;
use App\Livewire\HostelLayout;
use App\Livewire\HostelReport;
use App\Livewire\HostelRooms;
use App\Models\HostelBed;
use App\Models\HostelResident;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function hostelTestUser(): User
{
    $user = User::factory()->create();
    $user->organisation()->create([
        'organization_name' => 'Example School', 'organization_type' => 'School',
        'official_email' => 'school@example.com', 'phone_number' => '1234567890',
        'address_line_1' => 'Example Street', 'district' => 'Example District', 'state' => 'Example State',
        'country' => 'India', 'postal_code' => '751001', 'contact_person_name' => 'Example Contact',
        'contact_person_phone' => '1234567890',
    ]);

    return $user;
}

/**
 * @param  list<string>  $beds
 */
function hostelTestRoom(User $user, string $roomNumber = '101', array $beds = ['101-A', '101-B'], int $level = 1): \App\Models\HostelRoom
{
    $floor = $user->hostelFloors()->firstOrCreate(['level' => $level], ['name' => 'Floor '.$level]);
    $room = $user->hostelRooms()->create(['hostel_floor_id' => $floor->id, 'room_number' => $roomNumber]);
    foreach ($beds as $bedNumber) {
        $room->beds()->make(['bed_number' => $bedNumber, 'price' => 4500])->forceFill(['user_id' => $user->id])->save();
    }

    return $room;
}

function hostelTestResident(User $user, HostelBed $bed, array $overrides = []): HostelResident
{
    return $user->hostelResidents()->create([
        'hostel_bed_id' => $bed->id, 'occupied_bed_id' => $bed->id, 'name' => 'Asha Das', 'occupation' => 'B.Sc 2nd year',
        'age' => 20, 'gender' => 'female', 'phone' => '9876543210', 'guardian_name' => 'Ravi Das', 'guardian_phone' => '9876500000',
        'address' => 'Cuttack', 'aadhaar_number' => '234567890123', 'pan_number' => 'ABCDE1234F',
        'photo' => 'hostel-residents/photos/a.webp', 'aadhaar_document' => 'hostel-residents/documents/a.pdf',
        'pan_document' => 'hostel-residents/documents/p.pdf', 'allocated_at' => now(), ...$overrides,
    ]);
}

test('hostel pages are authenticated, require an organisation and open the hostel menu', function () {
    $this->get(route('hostel.floors'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('hostel.layout'))->assertRedirect(route('organisation.edit'));
    $this->actingAs(hostelTestUser());
    foreach (['floors' => 'Hostel Floors', 'rooms' => 'Rooms and Beds', 'layout' => 'Bed Allocation', 'reports' => 'Hostel Report'] as $page => $title) {
        $this->get(route('hostel.'.$page))->assertOk()
            ->assertSee('Eduno | '.$title.'</title>', false)
            ->assertSee('data-nav-group="hostel" aria-label="Hostel Management" aria-controls="nav-hostel" aria-pressed="true"', false);
    }
});

test('floors validate unique names and levels per owner and cannot be deleted while they have rooms', function () {
    $user = hostelTestUser();
    $component = Livewire::actingAs($user)->test(HostelFloors::class)
        ->call('save')->assertHasErrors(['form.name', 'form.level'])
        ->set('form.name', ' Ground ')->set('form.level', '0')->call('save')->assertHasNoErrors()
        ->set('form.name', 'Ground')->set('form.level', '1')->call('save')->assertHasErrors('form.name')
        ->set('form.name', 'First')->set('form.level', '0')->call('save')->assertHasErrors('form.level');
    $floor = $user->hostelFloors()->sole();
    expect($floor->name)->toBe('Ground');

    $user->hostelRooms()->create(['hostel_floor_id' => $floor->id, 'room_number' => '001']);
    $component->call('delete', $floor->id)->assertSee('before deleting the floor');
    expect($floor->fresh())->not->toBeNull();

    Livewire::actingAs(hostelTestUser())->test(HostelFloors::class)
        ->set('form.name', 'Ground')->set('form.level', '0')->call('save')->assertHasNoErrors()
        ->call('edit', $floor->id)->assertNotFound();
});

test('rooms are saved with uniquely numbered priced beds', function () {
    $user = hostelTestUser();
    $floor = $user->hostelFloors()->create(['name' => 'First', 'level' => 1]);
    $other = hostelTestUser()->hostelFloors()->create(['name' => 'Other', 'level' => 1]);
    hostelTestRoom($user, '102', ['B1'], level: 1);

    $component = Livewire::actingAs($user)->test(HostelRooms::class)
        ->set('form.floor_id', (string) $other->id)->set('form.room_number', '101')
        ->set('form.beds', [['id' => null, 'bed_number' => 'a1', 'price' => '4500'], ['id' => null, 'bed_number' => 'A1', 'price' => '-1']])
        ->call('save')->assertHasErrors(['form.floor_id', 'form.beds.1.bed_number', 'form.beds.1.price'])
        ->set('form.floor_id', (string) $floor->id)
        ->set('form.beds', [['id' => null, 'bed_number' => 'b1', 'price' => '4500']])
        ->call('save')->assertHasErrors('form.beds.0.bed_number')
        ->set('form.beds', [['id' => null, 'bed_number' => ' a1 ', 'price' => '4500'], ['id' => null, 'bed_number' => 'a2', 'price' => '5000.50']])
        ->call('save')->assertHasNoErrors()->assertSee('Room added with its beds.');

    $room = $user->hostelRooms()->where('room_number', '101')->sole();
    expect($room->beds()->orderBy('bed_number')->pluck('price', 'bed_number')->all())->toBe(['A1' => '4500.00', 'A2' => '5000.50']);

    $component->call('edit', $room->id)
        ->set('form.room_number', '102')->call('save')->assertHasErrors('form.room_number');
});

test('occupied beds cannot be removed and their room cannot be deleted', function () {
    $user = hostelTestUser();
    $room = hostelTestRoom($user);
    [$occupied, $free] = $room->beds()->orderBy('bed_number')->get()->all();
    hostelTestResident($user, $occupied);

    $component = Livewire::actingAs($user)->test(HostelRooms::class)->call('edit', $room->id)
        ->call('removeBed', 0)->assertHasErrors('form.beds.0.bed_number');
    $component->set('form.beds', [['id' => $free->id, 'bed_number' => '101-B', 'price' => '4000']])
        ->call('save')->assertHasErrors('form.beds');
    expect($room->beds()->count())->toBe(2);

    $component->call('delete', $room->id)->assertSee('has occupied beds');
    expect($room->fresh())->not->toBeNull();

    Livewire::actingAs(hostelTestUser())->test(HostelRooms::class)->call('edit', $room->id)->assertNotFound();
});

test('a free bed is allocated with encrypted identity numbers and private files', function () {
    Storage::fake('local');
    $user = hostelTestUser();
    $bed = hostelTestRoom($user)->beds()->orderBy('bed_number')->first();

    $component = Livewire::actingAs($user)->test(HostelLayout::class)
        ->call('selectBed', $bed->id)
        ->call('allocate')->assertHasErrors(['form.name', 'form.age', 'form.guardian_phone', 'form.pan_number', 'photo', 'aadhaarDocument', 'panDocument'])
        ->set('form', [
            'name' => 'Asha Das', 'occupation' => 'B.Sc 2nd year', 'age' => '17', 'gender' => 'female', 'phone' => '98765 43210',
            'guardian_name' => 'Ravi Das', 'guardian_phone' => '+91 98765-00000', 'address' => 'Cuttack',
            'aadhaar_number' => '2345 6789 0123', 'pan_number' => 'abcde1234f',
        ])
        ->set('photo', UploadedFile::fake()->image('photo.jpg', 400, 400))
        ->set('aadhaarDocument', UploadedFile::fake()->create('aadhaar.pdf', 100, 'application/pdf'))
        ->set('panDocument', UploadedFile::fake()->create('pan.pdf', 100, 'application/pdf'))
        ->call('allocate')->assertHasNoErrors()
        ->assertSee('Asha Das has been allocated bed 101-A.')
        ->assertSee('XXXX XXXX 0123')->assertSee('XXXXXX234F')->assertDontSee('234567890123');

    $resident = $user->hostelResidents()->sole();
    expect($resident->occupied_bed_id)->toBe($bed->id)
        ->and($resident->age)->toBe(17)
        ->and($resident->phone)->toBe('9876543210')
        ->and($resident->guardian_phone)->toBe('+919876500000')
        ->and($resident->pan_number)->toBe('ABCDE1234F')
        ->and(DB::table('hostel_residents')->value('aadhaar_number'))->not->toContain('234567890123');
    Storage::disk('local')->assertExists([$resident->photo, $resident->aadhaar_document, $resident->pan_document]);
    expect($resident->photo)->toEndWith('.webp');

    $this->actingAs($user)->get(route('hostel.resident-file', [$resident->id, 'pan']))->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs(hostelTestUser())->get(route('hostel.resident-file', [$resident->id, 'pan']))->assertNotFound();
});

test('an occupied bed cannot be allocated again and vacating keeps the resident history', function () {
    Storage::fake('local');
    $user = hostelTestUser();
    $bed = hostelTestRoom($user)->beds()->orderBy('bed_number')->first();
    $resident = hostelTestResident($user, $bed);

    $component = Livewire::actingAs($user)->test(HostelLayout::class)->call('selectBed', $bed->id)
        ->assertSee('Occupied')->assertSee('Asha Das')->assertDontSee('Allocate a student')
        ->set('form', [
            'name' => 'Other', 'occupation' => 'Student', 'age' => '20', 'gender' => 'male', 'phone' => '9876543211',
            'guardian_name' => 'Guardian', 'guardian_phone' => '9876543212', 'address' => 'Puri',
            'aadhaar_number' => '234567890124', 'pan_number' => 'ABCDE1234G',
        ])
        ->set('photo', UploadedFile::fake()->image('photo.jpg'))
        ->set('aadhaarDocument', UploadedFile::fake()->create('aadhaar.pdf', 10, 'application/pdf'))
        ->set('panDocument', UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf'))
        ->call('allocate')->assertHasErrors('form.name');
    expect($user->hostelResidents()->count())->toBe(1)
        ->and(Storage::disk('local')->allFiles('hostel-residents'))->toBe([]);

    $component->call('vacate')->assertSee('Asha Das has vacated bed 101-A.')->assertSee('Allocate a student');
    expect($resident->fresh())->occupied_bed_id->toBeNull()->hostel_bed_id->toBe($bed->id)->vacated_at->not->toBeNull();

    Livewire::actingAs(hostelTestUser())->test(HostelLayout::class)->call('selectBed', $bed->id)->assertNotFound();
});

test('guardian details are required only for residents under 18', function () {
    Storage::fake('local');
    $user = hostelTestUser();
    $bed = hostelTestRoom($user)->beds()->orderBy('bed_number')->first();

    $component = Livewire::actingAs($user)->test(HostelLayout::class)->call('selectBed', $bed->id)
        ->set('form', [
            'name' => 'Asha Das', 'occupation' => 'Working', 'age' => '17', 'gender' => 'female', 'phone' => '9876543210',
            'guardian_name' => '', 'guardian_phone' => '', 'address' => 'Cuttack',
            'aadhaar_number' => '234567890123', 'pan_number' => 'ABCDE1234F',
        ])
        ->set('photo', UploadedFile::fake()->image('photo.jpg'))
        ->set('aadhaarDocument', UploadedFile::fake()->create('aadhaar.pdf', 10, 'application/pdf'))
        ->set('panDocument', UploadedFile::fake()->create('pan.pdf', 10, 'application/pdf'))
        ->call('allocate')->assertHasErrors(['form.guardian_name', 'form.guardian_phone']);
    expect($user->hostelResidents()->exists())->toBeFalse();

    $component->set('form.age', '18')->call('allocate')->assertHasNoErrors();
    expect($user->hostelResidents()->sole())->age->toBe(18)->guardian_name->toBeNull()->guardian_phone->toBeNull();
});

test('the hostel report filters beds and residents', function () {
    $user = hostelTestUser();
    $first = hostelTestRoom($user)->beds()->orderBy('bed_number')->first();
    $upper = hostelTestRoom($user, '201', ['201-A'], level: 2)->beds()->sole();
    hostelTestResident($user, $first);
    hostelTestResident($user, $upper, ['name' => 'Bikash Nayak', 'gender' => 'male', 'phone' => '9000000001', 'occupied_bed_id' => null, 'vacated_at' => now()]);
    $floorTwo = $user->hostelFloors()->where('level', 2)->value('id');

    Livewire::actingAs($user)->test(HostelReport::class)
        ->set('status', 'available')->assertSee('101-B')->assertSee('201-A')->assertDontSee('Asha Das')
        ->set('status', 'occupied')->assertSee('Asha Das')->assertDontSee('201-A')
        ->call('clearFilters')->set('search', '98765')->assertSee('101-A')->assertDontSee('101-B')
        ->call('clearFilters')->set('floor', (string) $floorTwo)->assertSee('201-A')->assertDontSee('101-A')
        ->set('tab', 'residents')->assertSee('Bikash Nayak')->assertDontSee('Asha Das')
        ->call('clearFilters')->set('status', 'active')->assertSee('Asha Das')->assertDontSee('Bikash Nayak')
        ->call('clearFilters')->set('gender', 'male')->set('search', '9000000001')->assertSee('Bikash Nayak');

    Livewire::actingAs(hostelTestUser())->test(HostelReport::class)->assertDontSee('101-A');
});
