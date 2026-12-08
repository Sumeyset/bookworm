<?php

/** Every translation file covers the same strings and keeps their :placeholders. */
function langFile(string $locale): array
{
    return json_decode(file_get_contents(dirname(__DIR__, 2) . "/lang/{$locale}.json"), true, flags: JSON_THROW_ON_ERROR);
}

function placeholders(string $text): array
{
    preg_match_all('/:[a-z_]+/', $text, $m);
    $found = array_unique($m[0]);
    sort($found);

    return $found;
}

test('az, tr and ru translate the same strings', function () {
    $az = array_keys(langFile('az'));
    sort($az);
    foreach (['tr', 'ru'] as $locale) {
        $keys = array_keys(langFile($locale));
        sort($keys);
        expect($keys)->toBe($az);
    }
});

test('translations keep their placeholders', function () {
    foreach (['az', 'tr', 'ru'] as $locale) {
        foreach (langFile($locale) as $key => $value) {
            expect(placeholders($value))->toBe(placeholders($key), "{$locale}: {$key}");
        }
    }
});

test('the Bookworm name is never translated', function () {
    foreach (['az', 'tr', 'ru'] as $locale) {
        foreach (langFile($locale) as $key => $value) {
            if (stripos($key, 'bookworm') !== false) {
                expect(str_contains($value, 'Bookworm'))->toBeTrue("{$locale}: {$key}");
            }
        }
    }
});
