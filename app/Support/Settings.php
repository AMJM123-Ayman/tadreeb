<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    private const CACHE_KEY = 'settings.all';

    public const CURRENCIES = ['EGP', 'SAR', 'AED', 'KWD', 'QAR', 'BHD', 'OMR', 'USD'];

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'institute.name' => config('app.name'),
            'institute.name_en' => null,
            'institute.logo_path' => null,
            'institute.address' => null,
            'institute.phone' => null,
            'currency' => 'EGP',
            'attendance.certificate_threshold' => 75,
            'certificate.background_path' => null,
            'certificate.fields' => [
                ['field' => 'student_name', 'x_mm' => 148, 'y_mm' => 95, 'font_size' => 28, 'align' => 'center'],
                ['field' => 'course_title', 'x_mm' => 148, 'y_mm' => 120, 'font_size' => 18, 'align' => 'center'],
                ['field' => 'dates', 'x_mm' => 148, 'y_mm' => 135, 'font_size' => 12, 'align' => 'center'],
                ['field' => 'serial', 'x_mm' => 30, 'y_mm' => 190, 'font_size' => 10, 'align' => 'left'],
                ['field' => 'issued_on', 'x_mm' => 267, 'y_mm' => 190, 'font_size' => 10, 'align' => 'right'],
            ],
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = self::all();

        if (array_key_exists($key, $stored) && $stored[$key] !== null) {
            return $stored[$key];
        }

        return self::defaults()[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value]);

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    public static function localName(): string
    {
        $english = trim((string) self::get('institute.name_en'));

        if (app()->getLocale() === 'en' && $english !== '') {
            return $english;
        }

        return (string) self::get('institute.name');
    }

    /**
     * @return array<string, mixed>
     */
    private static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::pluck('value', 'key')->all());
    }
}
