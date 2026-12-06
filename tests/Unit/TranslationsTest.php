<?php

it('has no string translated twice in ar.json', function () {
    preg_match_all('/^\s*"((?:[^"\\\\]|\\\\.)*)"\s*:/m', file_get_contents(lang_path('ar.json')), $matches);

    $repeated = array_keys(array_filter(array_count_values($matches[1]), fn (int $count) => $count > 1));

    expect($repeated)->toBe([]);
});
