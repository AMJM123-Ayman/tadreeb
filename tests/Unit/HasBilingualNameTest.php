<?php

use App\Models\Concerns\HasBilingualName;
use Illuminate\Database\Eloquent\Model;

function bilingualThing(array $attributes): Model
{
    $model = new class extends Model
    {
        use HasBilingualName;

        protected $guarded = [];
    };

    return $model->forceFill($attributes);
}

it('uses the english name in english', function () {
    app()->setLocale('en');

    expect(bilingualThing(['name' => 'قاعة ٢', 'name_en' => 'Room 2'])->localName())->toBe('Room 2');
});

it('falls back to the arabic name when english is empty', function () {
    app()->setLocale('en');

    expect(bilingualThing(['name' => 'قاعة ٢', 'name_en' => null])->localName())->toBe('قاعة ٢')
        ->and(bilingualThing(['name' => 'قاعة ٢', 'name_en' => '  '])->localName())->toBe('قاعة ٢');
});

it('always uses the arabic name in arabic', function () {
    app()->setLocale('ar');

    expect(bilingualThing(['name' => 'قاعة ٢', 'name_en' => 'Room 2'])->localName())->toBe('قاعة ٢');
});

it('reads other fields such as a course title', function () {
    app()->setLocale('en');

    expect(bilingualThing(['title' => 'برمجة', 'title_en' => 'Programming'])->localName('title'))->toBe('Programming');
});
