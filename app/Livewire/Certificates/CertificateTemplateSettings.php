<?php

namespace App\Livewire\Certificates;

use App\Models\Setting;
use App\Support\Settings;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Certificate template')]
class CertificateTemplateSettings extends Component
{
    use WithFileUploads;

    public const FIELDS = ['student_name', 'course_title', 'dates', 'serial', 'issued_on'];

    /** @var list<array{field: string, x_mm: int|string, y_mm: int|string, font_size: int|string, align: string}> */
    public array $fields = [];

    /** @var TemporaryUploadedFile|null */
    public $background = null;

    public function mount(): void
    {
        $this->authorize('update', Setting::class);
        $this->fields = array_values(Settings::get('certificate.fields'));
    }

    public function save(): void
    {
        $this->authorize('update', Setting::class);

        $this->validate([
            'background' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'fields' => ['required', 'array', 'size:'.count(self::FIELDS)],
            'fields.*.field' => ['required', 'in:'.implode(',', self::FIELDS), 'distinct'],
            'fields.*.x_mm' => ['required', 'integer', 'between:0,297'],
            'fields.*.y_mm' => ['required', 'integer', 'between:0,210'],
            'fields.*.font_size' => ['required', 'integer', 'between:6,72'],
            'fields.*.align' => ['required', 'in:left,center,right'],
        ]);

        $values = ['certificate.fields' => array_map(fn (array $f) => [
            'field' => $f['field'],
            'x_mm' => (int) $f['x_mm'],
            'y_mm' => (int) $f['y_mm'],
            'font_size' => (int) $f['font_size'],
            'align' => $f['align'],
        ], $this->fields)];

        if ($this->background) {
            $values['certificate.background_path'] = $this->background->store('branding', 'local');
            $this->background = null;
        }

        Settings::setMany($values);

        Flux::toast(variant: 'success', text: __('Certificate template saved.'));
    }

    public function removeBackground(): void
    {
        $this->authorize('update', Setting::class);

        Settings::set('certificate.background_path', null);
        Flux::toast(text: __('Background removed.'));
    }

    public function render(): View
    {
        return view('livewire.certificates.certificate-template-settings', [
            'hasBackground' => Settings::get('certificate.background_path') !== null,
        ]);
    }
}
