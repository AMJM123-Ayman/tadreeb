<?php

use App\Enums\RolePreset;
use App\Livewire\Rooms\RoomForm;
use App\Livewire\Rooms\RoomIndex;
use App\Livewire\Trainers\TrainerForm;
use App\Models\Room;
use App\Models\Trainer;
use App\Models\User;
use Livewire\Livewire;

it('creates a room from the form', function () {
    $this->actingAs(staff(RolePreset::Admin));

    Livewire::test(RoomForm::class)
        ->set('name', 'قاعة 1')
        ->set('name_en', 'Room 1')
        ->set('capacity', 24)
        ->call('save')
        ->assertHasNoErrors();

    expect(Room::where('name', 'قاعة 1')->value('capacity'))->toBe(24);
});

it('refuses a second room with the same name', function () {
    $this->actingAs(staff(RolePreset::Admin));
    Room::factory()->create(['name' => 'قاعة الحاسب']);

    Livewire::test(RoomForm::class)
        ->set('name', 'قاعة الحاسب')
        ->set('capacity', 20)
        ->call('save')
        ->assertHasErrors(['name' => 'unique']);
});

it('rejects a room with no seats', function () {
    $this->actingAs(staff(RolePreset::Admin));

    Livewire::test(RoomForm::class)
        ->set('name', 'قاعة')
        ->set('capacity', 0)
        ->call('save')
        ->assertHasErrors('capacity');
});

it('lets a registrar view rooms but not add one', function () {
    $this->actingAs(staff(RolePreset::Registrar));

    $this->get(route('rooms.index'))->assertOk();
    $this->get(route('rooms.create'))->assertForbidden();

    Livewire::test(RoomForm::class)->assertForbidden();
});

it('refuses rooms to an accountant', function () {
    $this->actingAs(staff(RolePreset::Accountant))
        ->get(route('rooms.index'))
        ->assertForbidden();
});

it('paginates the room list', function () {
    $this->actingAs(staff(RolePreset::Admin));
    Room::factory()->count(25)->create();

    $rooms = Livewire::test(RoomIndex::class)->instance()->rooms;

    expect($rooms->count())->toBe(20)
        ->and($rooms->total())->toBe(25);
});

it('links a trainer to a staff account', function () {
    $this->actingAs(staff(RolePreset::Admin));
    $account = staff(RolePreset::Trainer);

    Livewire::test(TrainerForm::class)
        ->set('name', 'أحمد سمير')
        ->set('phone', '01001234567')
        ->set('specialty', 'برمجة')
        ->set('user_id', $account->id)
        ->call('save')
        ->assertHasNoErrors();

    expect($account->fresh()->trainer->name)->toBe('أحمد سمير');
});

it('refuses to link a staff account that already has a trainer', function () {
    $this->actingAs(staff(RolePreset::Admin));
    $account = staff(RolePreset::Trainer);
    Trainer::factory()->create(['user_id' => $account->id]);

    Livewire::test(TrainerForm::class)
        ->set('name', 'مدرب آخر')
        ->set('user_id', $account->id)
        ->call('save')
        ->assertHasErrors(['user_id' => 'unique']);
});

it('shows the english room name only on english screens when it is filled', function () {
    $room = Room::factory()->create(['name' => 'قاعة 2', 'name_en' => null]);

    app()->setLocale('en');
    expect($room->localName())->toBe('قاعة 2');
});

it('writes an audit row when a trainer phone changes', function () {
    $this->actingAs(staff(RolePreset::Admin));
    $trainer = Trainer::factory()->create(['phone' => '0100']);

    $trainer->update(['phone' => '0111']);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'updated',
        'auditable_type' => $trainer->getMorphClass(),
        'auditable_id' => $trainer->id,
    ]);
});

it('does not let a user without rooms access open the edit page', function () {
    $room = Room::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('rooms.edit', $room))
        ->assertForbidden();
});
