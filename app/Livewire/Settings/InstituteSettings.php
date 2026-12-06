<?php

namespace App\Livewire\Settings;

use App\Models\Setting;
use App\Support\Settings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Institute settings')]
class InstituteSettings extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $name_en = '';

    public string $address = '';

    public string $phone = '';

    public string $currency = 'EGP';

    public int $threshold = 75;

    /** @var UploadedFile|null */
    public $logo = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Setting::class);

        $this->name = (string) Settings::get('institute.name');
        $this->name_en = (string) Settings::get('institute.name_en');
        $this->address = (string) Settings::get('institute.address');
        $this->phone = (string) Settings::get('institute.phone');
        $this->currency = (string) Settings::get('currency');
        $this->threshold = (int) Settings::get('attendance.certificate_threshold');
    }

    public function save(): void
    {
        $this->authorize('update', Setting::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'currency' => ['required', Rule::in(Settings::CURRENCIES)],
            'threshold' => ['required', 'integer', 'between:0,100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $values = [
            'institute.name' => trim($validated['name']),
            'institute.name_en' => trim((string) $validated['name_en']),
            'institute.address' => trim((string) $validated['address']),
            'institute.phone' => trim((string) $validated['phone']),
            'currency' => $validated['currency'],
            'attendance.certificate_threshold' => (int) $validated['threshold'],
        ];

        if ($this->logo) {
            $values['institute.logo_path'] = $this->logo->store('branding', 'local');
            $this->logo = null;
        }

        Settings::setMany($values);

        Flux::toast(variant: 'success', text: __('Settings saved.'));
    }

    public function render(): View
    {
        return view('livewire.settings.institute-settings', [
            'hasLogo' => Settings::get('institute.logo_path') !== null,
            'canUpdate' => auth()->user()->can('update', Setting::class),
        ]);
    }
}
