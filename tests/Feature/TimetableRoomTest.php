<?php

use App\Livewire\TimetableRooms;
use App\Models\User;
use Livewire\Livewire;

function timetableRoomUser(): User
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

test('room setup requires authentication and an organisation', function () {
    $this->get(route('timetable.rooms'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('timetable.rooms'))->assertRedirect(route('organisation.edit'));
    $this->actingAs(timetableRoomUser())->get(route('timetable.rooms'))->assertOk()->assertSee('Add room');
});

test('rooms validate data and can be created and edited', function () {
    $user = timetableRoomUser();
    $component = Livewire::actingAs($user)->test(TimetableRooms::class)
        ->call('save')->assertHasErrors(['form.code', 'form.name', 'form.type'])
        ->set('form.code', ' lab-1 ')->set('form.name', 'Computer Lab')
        ->set('form.type', 'lab')->set('form.capacity', '0')
        ->call('save')->assertHasErrors(['form.capacity'])
        ->set('form.capacity', '30')->call('save')->assertHasNoErrors();
    $room = $user->timetableRooms()->sole();
    expect($room->code)->toBe('LAB-1')->and($room->active)->toBeTrue();

    $component->call('edit', $room->id)->set('form.name', 'Science Lab')
        ->set('form.active', false)->call('save')->assertHasNoErrors();
    expect($room->fresh()->name)->toBe('Science Lab')->and($room->fresh()->active)->toBeFalse();

    $component->set('form.code', 'lab-1')->set('form.name', 'Duplicate')
        ->set('form.type', 'classroom')->call('save')->assertHasErrors(['form.code']);
    expect($user->timetableRooms()->count())->toBe(1);
});

test('rooms and their cached lists are isolated between owners', function () {
    $other = timetableRoomUser();
    $room = $other->timetableRooms()->create(['code' => 'A1', 'name' => 'Private Lab', 'type' => 'lab']);
    $user = timetableRoomUser();
    Livewire::actingAs($user)->test(TimetableRooms::class)
        ->assertDontSee('Private Lab')->call('edit', $room->id)->assertNotFound();

    Livewire::actingAs($user)->test(TimetableRooms::class)
        ->set('form.code', 'A1')->set('form.name', 'My Room')->set('form.type', 'classroom')
        ->call('save')->assertHasNoErrors()->assertSee('My Room');
});
