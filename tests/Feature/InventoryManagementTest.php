<?php

use App\Livewire\InventoryAssignments;
use App\Livewire\InventoryItems;
use App\Livewire\InventoryMovements;
use App\Models\User;
use Livewire\Livewire;

function inventoryTestUser(): User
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

function inventoryTestItem(User $user, string $code = 'PC1'): \App\Models\InventoryItem
{
    return $user->inventoryItems()->create(['code' => $code, 'name' => 'Desktop', 'category' => 'computers', 'unit' => 'piece', 'active' => true]);
}

test('inventory pages are authenticated and require an organisation', function () {
    $this->get(route('inventory.computers'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('inventory.purchase'))->assertRedirect(route('organisation.edit'));
    $this->actingAs(inventoryTestUser());
    foreach (['computers', 'projectors', 'furniture', 'laboratory-equipment', 'purchase', 'stock', 'consumption', 'tracking'] as $resource) {
        $this->get(route('inventory.'.$resource))->assertOk()->assertSee('Inventory & Asset Management');
    }
    $this->get(route('inventory.computers'))->assertOk()->assertSee('<title>Eduno | Computers</title>', false);
    $this->get(route('inventory.tracking'))->assertOk()->assertSee('<title>Eduno | Asset Tracking</title>', false);
});

test('asset categories validate and scope items to their owner', function () {
    $user = inventoryTestUser();
    $component = Livewire::actingAs($user)->test(InventoryItems::class, ['category' => 'computers'])
        ->call('save')->assertHasErrors(['form.code', 'form.name'])
        ->set('form.code', ' pc-1 ')->set('form.name', 'Desktop')->call('save')->assertHasNoErrors();
    $item = $user->inventoryItems()->sole();
    expect($item->code)->toBe('PC-1')->and($item->category)->toBe('computers');
    $component->set('form.code', 'PC-1')->set('form.name', 'Duplicate')->call('save')->assertHasErrors('form.code');
    $user->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'stock', 'quantity' => 1, 'occurred_on' => '2026-01-01']);
    $component->call('edit', $item->id)->set('form.unit', 'box')->call('save')->assertHasErrors('form.unit');
    expect($item->fresh()->unit)->toBe('piece');
    $component->call('delete', $item->id)->assertSee('has stock transactions or assignments');
    Livewire::actingAs($user)->test(InventoryItems::class, ['category' => 'furniture'])->assertDontSee('Desktop');
    Livewire::actingAs(inventoryTestUser())->test(InventoryItems::class, ['category' => 'computers'])
        ->assertDontSee('Desktop')->call('edit', $item->id)->assertNotFound();
});

test('purchases and stock entries add stock and consumption requires negative balance confirmation', function () {
    $user = inventoryTestUser();
    $item = inventoryTestItem($user);
    $base = ['inventory_item_id' => $item->id, 'occurred_on' => '2026-01-01'];
    Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'purchase'])
        ->set('form.inventory_item_id', $item->id)->set('form.quantity', 5)
        ->set('form.occurred_on', $base['occurred_on'])->set('form.supplier', 'Supplier')
        ->call('save')->assertHasNoErrors();
    Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'stock'])
        ->set('form.inventory_item_id', $item->id)->set('form.quantity', 2)
        ->set('form.occurred_on', $base['occurred_on'])->call('save')->assertHasNoErrors();
    $component = Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'consumption'])
        ->set('form.inventory_item_id', $item->id)->set('form.quantity', 8)
        ->set('form.occurred_on', $base['occurred_on'])->call('save')
        ->assertSee('below zero');
    expect($user->inventoryMovements()->where('type', 'consumption')->count())->toBe(0);
    $component->call('save', true)->assertSee('Transaction saved.');
    Livewire::actingAs($user)->test(InventoryItems::class, ['category' => 'computers'])->assertSee('-1 piece');
});

test('confirmations are rechecked if stock changes and receipt deletion can create a negative balance', function () {
    $user = inventoryTestUser();
    $item = inventoryTestItem($user);
    $purchase = $user->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'purchase', 'quantity' => 5, 'occurred_on' => '2026-01-01']);
    $component = Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'consumption'])
        ->set('form.inventory_item_id', $item->id)->set('form.quantity', 6)->set('form.occurred_on', '2026-01-01')
        ->call('save')->assertSee('below zero');
    $user->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'consumption', 'quantity' => 1, 'occurred_on' => '2026-01-01']);
    $component->call('save', true)->assertSee('below zero');
    expect($user->inventoryMovements()->where('type', 'consumption')->count())->toBe(1);
    $component->call('save', true)->assertSee('Transaction saved.');
    $purchases = Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'purchase'])
        ->call('delete', $purchase->id)->assertSee('below zero');
    expect($user->inventoryMovements()->whereKey($purchase->id)->exists())->toBeTrue();
    $purchases->call('delete', $purchase->id, true);
    expect($user->inventoryMovements()->whereKey($purchase->id)->exists())->toBeFalse();
});

test('editing a purchase changes its stock effect and cannot use another tenant item', function () {
    $user = inventoryTestUser();
    $item = inventoryTestItem($user);
    $foreign = inventoryTestItem(inventoryTestUser());
    $purchase = $user->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'purchase', 'quantity' => 5, 'occurred_on' => '2026-01-01']);
    $user->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'consumption', 'quantity' => 4, 'occurred_on' => '2026-01-01']);
    $component = Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'purchase'])
        ->call('edit', $purchase->id)->set('form.inventory_item_id', $foreign->id)
        ->call('save')->assertHasErrors('form.inventory_item_id')
        ->set('form.inventory_item_id', $item->id)->set('form.quantity', 2)->call('save')->assertSee('below zero');
    expect($purchase->fresh()->quantity)->toBe(5);
    $component->call('save', true)->assertSee('Transaction saved.');
    expect($item->stockBalance())->toBe(-2);
});

test('inactive items cannot be newly used but existing transactions remain editable', function () {
    $user = inventoryTestUser();
    $item = inventoryTestItem($user);
    $purchase = $user->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'purchase', 'quantity' => 5, 'occurred_on' => '2026-01-01']);
    $item->update(['active' => false]);
    Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'purchase'])
        ->set('form.inventory_item_id', $item->id)->set('form.quantity', 1)->set('form.occurred_on', '2026-01-01')
        ->call('save')->assertHasErrors('form.inventory_item_id')
        ->call('edit', $purchase->id)->set('form.quantity', 6)->call('save')->assertHasNoErrors();
    expect($purchase->fresh()->quantity)->toBe(6);
});

test('assignments require an owner scoped department or employee', function () {
    $user = inventoryTestUser();
    $item = inventoryTestItem($user);
    $user->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'stock', 'quantity' => 5, 'occurred_on' => '2026-01-01']);
    $department = $user->departments()->create(['department_code' => 'SCI', 'department_name' => 'Science', 'department_type' => 'Academic']);
    $foreign = inventoryTestUser()->departments()->create(['department_code' => 'ART', 'department_name' => 'Arts', 'department_type' => 'Academic']);
    $component = Livewire::actingAs($user)->test(InventoryAssignments::class)
        ->set('form.inventory_item_id', $item->id)->set('form.department_id', $foreign->id)
        ->set('form.quantity', 2)->set('form.assigned_on', '2026-01-01')
        ->call('save')->assertHasErrors('form.department_id')
        ->set('form.department_id', $department->id)->call('save')->assertHasNoErrors();
    $assignment = $user->inventoryAssignments()->sole();
    expect($assignment->department_id)->toBe($department->id)->and($assignment->employee_id)->toBeNull();
    $component->call('edit', $assignment->id)->set('form.quantity', 3)->call('save')->assertHasNoErrors();
    expect($assignment->fresh()->quantity)->toBe(3);
    $component->call('edit', $assignment->id)->set('form.quantity', 6)->call('save')->assertSee('exceed the stock balance');
    expect($assignment->fresh()->quantity)->toBe(3);
    $component->call('save', true)->assertSee('Assignment saved.');
    expect($assignment->fresh()->quantity)->toBe(6);
    Livewire::actingAs(inventoryTestUser())->test(InventoryAssignments::class)->call('edit', $assignment->id)->assertNotFound();
});

test('foreign stock movements cannot be edited or deleted by another owner', function () {
    $other = inventoryTestUser();
    $item = inventoryTestItem($other);
    $movement = $other->inventoryMovements()->create(['inventory_item_id' => $item->id, 'type' => 'stock', 'quantity' => 3, 'occurred_on' => '2026-01-01']);
    $user = inventoryTestUser();
    Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'stock'])->call('edit', $movement->id)->assertNotFound();
    Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'stock'])->call('delete', $movement->id)->assertNotFound();
    Livewire::actingAs($user)->test(InventoryMovements::class, ['type' => 'stock'])
        ->set('form.inventory_item_id', $item->id)->set('form.quantity', 1)->set('form.occurred_on', '2026-01-01')
        ->call('save')->assertHasErrors('form.inventory_item_id');
    expect($movement->fresh()->quantity)->toBe(3);
});
