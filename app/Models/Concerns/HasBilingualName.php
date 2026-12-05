<?php

namespace App\Models\Concerns;

/**
 * Staff type names in Arabic; the English copy is optional, so English
 * screens fall back to Arabic instead of showing a blank.
 */
trait HasBilingualName
{
    public function localName(string $field = 'name'): string
    {
        $english = trim((string) $this->getAttribute($field.'_en'));

        if (app()->getLocale() === 'en' && $english !== '') {
            return $english;
        }

        return (string) $this->getAttribute($field);
    }
}
