<?php

use App\Support\ReadingQuotes;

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

test('every string the pages ask for has a translation', function () {
    $root = dirname(__DIR__, 2);
    $az = langFile('az');
    $missing = [];
    foreach (['resources/views', 'app'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/{$dir}")) as $file) {
            if (! str_ends_with($file, '.php')) {
                continue;
            }
            preg_match_all('/(?:__|trans_choice|@lang)\(\s*(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\$]|\\\\.)*")/s', file_get_contents($file), $m);
            foreach ($m[1] as $literal) {
                $key = $literal[0] === '"'
                    ? stripcslashes(substr($literal, 1, -1))
                    : str_replace(["\\'", '\\\\'], ["'", '\\'], substr($literal, 1, -1));
                if (! preg_match('/^[a-z_]+\.[a-z_.]+$/', $key) && ! array_key_exists($key, $az)) {
                    $missing[] = $key . '  (' . str_replace($root . '/', '', $file) . ')';
                }
            }
        }
    }

    expect(array_unique($missing))->toBe([]);
});

test('every reading quote and its author is translated', function () {
    foreach (['az', 'tr', 'ru'] as $locale) {
        $strings = langFile($locale);
        foreach (ReadingQuotes::QUOTES as [$text, $author]) {
            expect(array_key_exists($text, $strings) && array_key_exists($author, $strings))->toBeTrue("{$locale}: {$text}");
        }
    }
});
