<?php

namespace App\Support;

/**
 * The translations the page scripts need (resources/js/strings.json lists the keys they use
 * with t()), for the current language. Printed into the page as JSON by head-assets.
 */
class JsStrings
{
    public static function forLocale(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        if ($locale === 'en') {
            return [];
        }

        return once(function () use ($locale) {
            $keys = json_decode((string) file_get_contents(resource_path('js/strings.json')), true) ?: [];

            return collect($keys)->mapWithKeys(fn (string $key) => [$key => __($key, [], $locale)])
                ->filter(fn (string $text, string $key) => $text !== $key)
                ->all();
        });
    }
}
