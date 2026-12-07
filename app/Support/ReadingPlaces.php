<?php

namespace App\Support;

/** Reader themes that put the page somewhere: scenery around it, matching paper, ink and type. */
class ReadingPlaces
{
    public const PLACES = [
        'medieval' => ['name' => 'Medieval scriptorium', 'emoji' => '🕯️', 'tone' => 'light'],
        'library' => ['name' => 'Old library', 'emoji' => '📚', 'tone' => 'light'],
        'space' => ['name' => 'Starship', 'emoji' => '🪐', 'tone' => 'dark'],
        'seaside' => ['name' => 'Seaside cottage', 'emoji' => '🌊', 'tone' => 'light'],
        'teahouse' => ['name' => 'Tea house', 'emoji' => '🍵', 'tone' => 'light'],
        'desert' => ['name' => 'Desert night', 'emoji' => '🏜️', 'tone' => 'dark'],
    ];

    public static function all(): array
    {
        return self::PLACES;
    }
}
