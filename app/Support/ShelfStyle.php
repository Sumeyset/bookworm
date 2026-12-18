<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Shelf styles a reader can pick for their profile: the living tree (dressed
 * up with decorations from the Acorn shop) or one of the photo bookshelves.
 */
class ShelfStyle
{
    /** key => [name, description] */
    public const STYLES = [
        'tree' => ['Living tree', 'Your tree, dressed with the decorations you collect in the Acorn shop.'],
        'christmas' => ['Christmas tree shelf', 'A tree-shaped bookshelf by a crackling fireplace.'],
        'wall' => ['Library bookcase', 'A walnut and library-green bookcase, lit shelf by shelf, with your covers on show.'],
        'window' => ['Window nook', 'Built-in shelves around a window seat. The view changes with the time of day and the season.'],
    ];

    /** Styles that are only out in a season (see Season); the rest of the year readers see their tree. */
    public const SEASONAL = ['christmas' => 'christmas'];

    /**
     * Styles for Bookworm Pro members. Readers who already picked one keep it;
     * only new picks need Pro (and only once Pro can be bought, see Pro::locked).
     */
    public const PRO = ['window'];

    public static function isPro(string $key): bool
    {
        return in_array($key, self::PRO, true);
    }

    public static function keys(): array
    {
        return array_keys(self::STYLES);
    }

    /** Whether a style can be picked and shown right now (seasonal ones only in their season). */
    public static function available(string $key): bool
    {
        return array_key_exists($key, self::STYLES)
            && (! isset(self::SEASONAL[$key]) || Season::isChristmas());
    }

    /** The styles that can be picked right now. */
    public static function availableKeys(): array
    {
        return array_values(array_filter(self::keys(), fn ($key) => self::available($key)));
    }

    /**
     * The style a reader's shelf shows. A seasonal style they picked is kept, but out of season
     * their shelf shows the living tree until it comes back.
     *
     * @return array{key: string, name: string, scene: string|null}
     */
    public static function for(User $user): array
    {
        $key = self::available((string) $user->shelf_style) ? $user->shelf_style : 'tree';

        return ['key' => $key, 'name' => self::STYLES[$key][0], 'scene' => ShelfScene::has($key) ? $key : null];
    }

    /** The season (northern hemisphere) for a date: spring | summer | autumn | winter. */
    public static function season(CarbonInterface $date): string
    {
        return match ((int) $date->format('n')) {
            3, 4, 5 => 'spring',
            6, 7, 8 => 'summer',
            9, 10, 11 => 'autumn',
            default => 'winter',
        };
    }
}
