<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The Christmas season: a few weeks each winter when the site dresses up (snow, lights,
 * a countdown banner) and the Christmas things (the Christmas tree shelf, the Christmas set) are out.
 * Outside it they're packed away and come back next December. Change the dates in config/bookworm.php.
 */
class Season
{
    /** [from MMDD, to MMDD], wrapping over New Year. */
    public static function window(): array
    {
        return [config('bookworm.christmas.from', '1201'), config('bookworm.christmas.to', '0110')];
    }

    public static function isChristmas(?CarbonInterface $date = null): bool
    {
        $forced = config('bookworm.christmas.force');
        if ($forced === 'on' || $forced === 'off') {
            return $forced === 'on';
        }
        $today = ($date ?? now())->format('md');
        [$from, $to] = self::window();

        return $from <= $to ? ($today >= $from && $today <= $to) : ($today >= $from || $today <= $to);
    }

    /** When this season's last day ends (in the app's timezone), or null outside the season. */
    public static function christmasEnds(?CarbonInterface $date = null): ?CarbonImmutable
    {
        if (! self::isChristmas($date)) {
            return null;
        }
        $now = CarbonImmutable::instance($date ?? now());
        [$from, $to] = self::window();
        $end = self::onDate($now->year, $to)->endOfDay();
        // Wrapping over New Year: in December, the season ends next January.
        if ($from > $to && $now->format('md') >= $from) {
            $end = $end->addYear();
        }
        // Forced on outside the dates (testing): count down to the next end date.
        if ($end->lessThan($now)) {
            $end = $end->addYear();
        }

        return $end;
    }

    /** When the next season starts (its first day, at midnight). */
    public static function christmasStarts(?CarbonInterface $date = null): CarbonImmutable
    {
        $now = CarbonImmutable::instance($date ?? now());
        $start = self::onDate($now->year, self::window()[0])->startOfDay();

        return $start->lessThanOrEqualTo($now) ? $start->addYear() : $start;
    }

    private static function onDate(int $year, string $mmdd): CarbonImmutable
    {
        return CarbonImmutable::create($year, (int) substr($mmdd, 0, 2), (int) substr($mmdd, 2, 2), 0, 0, 0, config('app.timezone'));
    }
}
