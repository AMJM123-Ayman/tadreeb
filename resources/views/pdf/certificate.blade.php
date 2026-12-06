@php
    $enrollment = $certificate->enrollment;
    $course = $enrollment->course;
    $background = App\Support\Settings::get('certificate.background_path');
    $backgroundFile = $background && Illuminate\Support\Facades\Storage::disk('local')->exists($background)
        ? Illuminate\Support\Facades\Storage::disk('local')->path($background)
        : null;
    // Dates and the serial are kept left to right so Arabic pages do not flip them.
    $ltr = fn (string $text) => '<span dir="ltr">'.e($text).'</span>';
    $values = [
        'student_name' => e($enrollment->student->localName()),
        'course_title' => e($course->localName('title')),
        'dates' => e(__('From :from to :to', ['from' => '{from}', 'to' => '{to}'])),
        'serial' => e(__('Serial :serial', ['serial' => '{serial}'])),
        'issued_on' => e(__('Issued on :date', ['date' => '{date}'])),
    ];
    $values['dates'] = strtr($values['dates'], ['{from}' => $ltr($course->starts_on->toDateString()), '{to}' => $ltr($course->ends_on->toDateString())]);
    $values['serial'] = strtr($values['serial'], ['{serial}' => $ltr($certificate->serial)]);
    $values['issued_on'] = strtr($values['issued_on'], ['{date}' => $ltr($certificate->issued_on->toDateString())]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 0;
            @if ($backgroundFile)
                background: url("{{ $backgroundFile }}") no-repeat 0 0;
                background-image-resize: 6;
            @endif
        }
        body { font-family: dejavusans; color: #1f2937; }
        .frame { position: absolute; left: 10mm; top: 10mm; width: 277mm; height: 190mm; border: 3px double #1f2937; }
        .heading { position: absolute; left: 0; top: 45mm; width: 297mm; text-align: center; font-size: 30pt; font-weight: bold; }
        .field { position: absolute; width: 200mm; }
    </style>
</head>
<body dir="{{ $dir }}">
    @unless ($backgroundFile)
        <div class="frame"></div>
        <div class="heading">{{ __('Certificate of completion') }}</div>
    @endunless

    @foreach (App\Support\Settings::get('certificate.fields') as $field)
        @continue(! array_key_exists($field['field'], $values))
        @php
            $left = match ($field['align']) {
                'center' => $field['x_mm'] - 100,
                'right' => $field['x_mm'] - 200,
                default => $field['x_mm'],
            };
        @endphp
        <div class="field" style="left: {{ $left }}mm; top: {{ $field['y_mm'] }}mm; font-size: {{ $field['font_size'] }}pt; text-align: {{ $field['align'] }};">{!! $values[$field['field']] !!}</div>
    @endforeach
</body>
</html>
