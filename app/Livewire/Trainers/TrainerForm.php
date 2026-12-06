<?php

namespace App\Livewire\Trainers;

use App\Models\Trainer;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class TrainerForm extends Component
{
    public ?Trainer $trainer = null;

    public string $name = '';

    public string $name_en = '';

    public string $phone = '';

    public string $specialty = '';

    public ?int $user_id = null;

    public bool $is_active = true;

    public function mount(?Trainer $trainer = null): void
    {
        if ($trainer?->exists) {
            $this->authorize('update', $trainer);
            $this->trainer = $trainer;
            $this->name = $trainer->name;
            $this->name_en = (string) $trainer->name_en;
            $this->phone = (string) $trainer->phone;
            $this->specialty = (string) $trainer->specialty;
            $this->user_id = $trainer->user_id;
            $this->is_active = $trainer->is_active;

            return;
        }

        $this->authorize('create', Trainer::class);
        $this->trainer = null;
    }

    /**
     * Staff accounts that are free to link, plus the one already linked.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function accounts(): Collection
    {
        return User::query()
            ->where(fn ($q) => $q
                ->whereDoesntHave('trainer')
                ->when($this->trainer?->user_id, fn ($q, $id) => $q->orWhere('id', $id)))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function save(): void
    {
        $this->trainer
            ? $this->authorize('update', $this->trainer)
            : $this->authorize('create', Trainer::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'specialty' => ['nullable', 'string', 'max:150'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('trainers', 'user_id')->ignore($this->trainer?->id)],
            'is_active' => ['boolean'],
        ]);

        foreach (['name_en', 'phone', 'specialty'] as $field) {
            $validated[$field] = trim((string) $validated[$field]) ?: null;
        }

        $trainer = $this->trainer ?? new Trainer;
        $trainer->fill($validated)->save();

        Flux::toast(variant: 'success', text: __('Trainer saved.'));

        $this->redirectRoute('trainers.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.trainers.trainer-form')
            ->title($this->trainer ? __('Edit trainer') : __('New trainer'));
    }
}
