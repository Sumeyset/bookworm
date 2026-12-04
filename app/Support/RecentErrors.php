<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/** Errors from the last day of logs, for the admin dashboard (reads only the end of each log file). */
class RecentErrors
{
    /** Which log files to read (tests point this at their own file). */
    public static ?string $glob = null;

    /** @return array<int, array{at: Carbon, message: string}> newest first */
    public static function lastDay(int $limit = 5): array
    {
        $since = now()->subDay();
        $files = collect(File::glob(self::$glob ?? storage_path('logs/laravel*.log')))
            ->sortByDesc(fn ($f) => filemtime($f))
            ->filter(fn ($f) => filemtime($f) >= $since->getTimestamp())
            ->take(2);

        $errors = [];
        foreach ($files as $file) {
            $handle = fopen($file, 'r');
            $size = filesize($file);
            fseek($handle, max(0, $size - 512 * 1024)); // the last 512 KB is plenty
            $chunk = stream_get_contents($handle);
            fclose($handle);
            preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/m', $chunk, $matches, PREG_SET_ORDER);
            foreach ($matches as [, $time, , $message]) {
                $at = Carbon::parse($time);
                if ($at->gte($since)) {
                    $errors[] = ['at' => $at, 'message' => mb_strimwidth(trim(preg_replace('/\s+\{.*$/', '', $message)), 0, 200, '…')];
                }
            }
        }

        return collect($errors)->sortByDesc('at')->values()->all();
    }
}
