<?php

namespace App\Livewire\Students;

use App\Models\Student;
use App\Support\Phone;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class StudentForm extends Component
{
    public ?Student $student = null;

    public string $name = '';

    public string $name_en = '';

    public string $phone = '';

    public string $email = '';

    public string $national_id = '';

    public string $birth_date = '';

    public string $address = '';

    public bool $is_active = true;

    public function mount(?Student $student = null): void
    {
        if ($student?->exists) {
            $this->authorize('update', $student);
            $this->student = $student;
            $this->name = $student->name;
            $this->name_en = (string) $student->name_en;
            $this->phone = $student->phone;
            $this->email = (string) $student->email;
            $this->national_id = (string) $student->national_id;
            $this->birth_date = (string) $student->birth_date?->toDateString();
            $this->address = (string) $student->address;
            $this->is_active = $student->is_active;

            return;
        }

        $this->authorize('create', Student::class);
        $this->student = null;
    }

    public function save(): void
    {
        $this->student
            ? $this->authorize('update', $this->student)
            : $this->authorize('create', Student::class);

        $this->name = trim($this->name);
        $this->phone = Phone::normalize($this->phone);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'phone' => ['required', 'digits_between:7,15', Rule::unique('students', 'phone')->ignore($this->student?->id)],
            'email' => ['nullable', 'email', 'max:255'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        foreach (['name_en', 'email', 'national_id', 'birth_date', 'address'] as $field) {
            $validated[$field] = trim((string) $validated[$field]) ?: null;
        }

        $student = $this->student ?? new Student;
        $student->fill($validated)->save();

        Flux::toast(variant: 'success', text: __('Student saved.'));

        $this->redirectRoute('students.show', $student, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.students.student-form')
            ->title($this->student ? __('Edit student') : __('New student'));
    }
}
