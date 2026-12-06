<?php

namespace App\Livewire\Rooms;

use App\Models\Room;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class RoomForm extends Component
{
    public ?Room $room = null;

    public string $name = '';

    public string $name_en = '';

    public ?int $capacity = null;

    public bool $is_active = true;

    public function mount(?Room $room = null): void
    {
        if ($room?->exists) {
            $this->authorize('update', $room);
            $this->room = $room;
            $this->fill($room->only('name', 'capacity', 'is_active'));
            $this->name_en = (string) $room->name_en;

            return;
        }

        $this->authorize('create', Room::class);
        $this->room = null;
    }

    public function save(): void
    {
        $this->room
            ? $this->authorize('update', $this->room)
            : $this->authorize('create', Room::class);

        $this->name = trim($this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('rooms', 'name')->ignore($this->room?->id)],
            'name_en' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'between:1,500'],
            'is_active' => ['boolean'],
        ]);

        $validated['name_en'] = trim((string) $validated['name_en']) ?: null;

        $room = $this->room ?? new Room;
        $room->fill($validated)->save();

        Flux::toast(variant: 'success', text: __('Room saved.'));

        $this->redirectRoute('rooms.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.rooms.room-form')
            ->title($this->room ? __('Edit room') : __('New room'));
    }
}
