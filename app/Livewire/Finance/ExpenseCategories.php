<?php

namespace App\Livewire\Finance;

use App\Models\ExpenseCategory;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Expense categories')]
class ExpenseCategories extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $name_en = '';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('manage', ExpenseCategory::class);
    }

    /**
     * @return Collection<int, ExpenseCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return ExpenseCategory::withCount('vouchers')->orderBy('name')->get();
    }

    public function edit(int $id): void
    {
        $category = ExpenseCategory::findOrFail($id);

        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->name_en = (string) $category->name_en;
        $this->is_active = $category->is_active;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'name', 'name_en', 'is_active');
        $this->resetErrorBag();
    }

    public function save(): void
    {
        $this->authorize('manage', ExpenseCategory::class);

        $this->name = trim($this->name);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('expense_categories', 'name')->ignore($this->editingId)],
            'name_en' => ['nullable', 'string', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $validated['name_en'] = trim((string) $validated['name_en']) ?: null;

        $category = $this->editingId ? ExpenseCategory::findOrFail($this->editingId) : new ExpenseCategory;
        $category->fill($validated)->save();

        $this->cancelEdit();
        unset($this->categories);
        Flux::toast(variant: 'success', text: __('Category saved.'));
    }
}
