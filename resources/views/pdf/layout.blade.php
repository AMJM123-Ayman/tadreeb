@php($logo = App\Support\Settings::get('institute.logo_path'))
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: dejavusans; font-size: 10.5pt; color: #1f2937; }
        .head { width: 100%; border-bottom: 2px solid #1f2937; padding-bottom: 8px; margin-bottom: 18px; }
        .head td { vertical-align: middle; }
        .institute { font-size: 15pt; font-weight: bold; }
        .muted { color: #6b7280; font-size: 9pt; }
        .doc-title { font-size: 14pt; font-weight: bold; text-align: center; margin: 6px 0 16px; }
        table.fields { width: 100%; border-collapse: collapse; }
        table.fields td { padding: 7px 8px; border: 1px solid #d1d5db; }
        table.fields td.label { width: 32%; background: #f3f4f6; color: #374151; }
        .amount { font-size: 13pt; font-weight: bold; }
        .ltr { direction: ltr; }
        .stamp { border: 2px solid #b91c1c; color: #b91c1c; padding: 8px 10px; margin-bottom: 14px; font-weight: bold; }
        .signatures { width: 100%; margin-top: 40px; }
        .signatures td { width: 50%; padding-top: 30px; }
        .line { border-top: 1px solid #9ca3af; padding-top: 4px; width: 70%; }
    </style>
</head>
<body dir="{{ $dir }}">
    <table class="head">
        <tr>
            <td>
                <div class="institute">{{ App\Support\Settings::localName() }}</div>
                @if (App\Support\Settings::get('institute.address'))
                    <div class="muted">{{ App\Support\Settings::get('institute.address') }}</div>
                @endif
                @if (App\Support\Settings::get('institute.phone'))
                    <div class="muted ltr">{{ App\Support\Settings::get('institute.phone') }}</div>
                @endif
            </td>
            @if ($logo && Illuminate\Support\Facades\Storage::disk('local')->exists($logo))
                <td style="text-align: {{ $dir === 'rtl' ? 'left' : 'right' }};">
                    <img src="{{ Illuminate\Support\Facades\Storage::disk('local')->path($logo) }}" style="height: 60px;">
                </td>
            @endif
        </tr>
    </table>

    @yield('content')
</body>
</html>
