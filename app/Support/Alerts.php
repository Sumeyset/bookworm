<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Tells the people running Bookworm when something is wrong, instead of waiting for readers to notice:
 *  - an error on the site (at most one email per kind of error every 30 minutes),
 *  - a full disk, missing backups, or background jobs that keep failing (checked hourly).
 *
 * Sends to ALERT_EMAIL (or every admin when it's empty), and to ALERT_WEBHOOK_URL if set
 * (a Slack/Discord/Telegram-bridge style webhook that accepts {"text": "..."}).
 */
class Alerts
{
    public static function enabled(): bool
    {
        return app()->environment('production') || (bool) config('services.alerts.always');
    }

    /** Called for every reported exception (bootstrap/app.php). */
    public static function exception(Throwable $e): void
    {
        if (! self::enabled() || ! self::worthAlerting($e)) {
            return;
        }
        $key = 'alert:exception:' . md5(get_class($e) . '|' . $e->getFile() . '|' . $e->getLine());
        if (! self::firstTime($key, now()->addMinutes(30))) {
            return; // already told someone about this one recently (or too many alerts this hour)
        }
        $where = str_replace(base_path() . '/', '', $e->getFile()) . ':' . $e->getLine();
        $url = app()->runningInConsole() ? 'console' : request()->method() . ' ' . request()->fullUrl();
        self::send(
            'Error on Bookworm: ' . class_basename($e),
            "Something went wrong on the site.\n\n"
            . 'Error: ' . get_class($e) . "\n"
            . 'Message: ' . str($e->getMessage())->limit(500) . "\n"
            . "Where: {$where}\n"
            . "Request: {$url}\n"
            . 'Time: ' . now()->toDateTimeString() . "\n\n"
            . 'More in storage/logs and on /admin. (Similar errors are grouped for 30 minutes.)',
        );
    }

    /** Hourly: disk space, backups, failed background jobs. Returns the problems found. */
    public static function checkHealth(): array
    {
        $problems = [];

        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        if ($free !== false && $total) {
            $percent = $free / $total * 100;
            if ($percent < 10) {
                $problems[] = sprintf('Disk almost full: %.1f GB free (%.0f%%).', $free / 1e9, $percent);
            }
        }

        $lastBackup = collect(File::glob(config('backup.path') . '/bookworm_*'))->map(fn ($f) => filemtime($f))->max();
        if (! $lastBackup || $lastBackup < now()->subHours(36)->getTimestamp()) {
            $problems[] = 'No database backup in the last 36 hours. Check the scheduler (cron) and `php artisan backup:database`.';
        }

        try {
            $failed = DB::table('failed_jobs')->where('failed_at', '>=', now()->subHour())->count();
            if ($failed >= 5) {
                $problems[] = "{$failed} background jobs failed in the last hour (`php artisan queue:failed`).";
            }
        } catch (Throwable) {
            // no failed_jobs table: nothing to check
        }

        if ($problems && self::enabled() && self::firstTime('alert:health:' . md5(implode('|', $problems)), now()->addHours(6))) {
            self::send('Bookworm needs attention', "The hourly check found:\n\n- " . implode("\n- ", $problems) . "\n\nThis repeats every 6 hours until fixed.");
        }

        return $problems;
    }

    /** At most this many alert emails go out in an hour, whatever happens. */
    public const MAX_PER_HOUR = 6;

    /**
     * True the first time a key is seen in the window, and only while the hourly cap isn't reached.
     * Kept in the database cache, not the file cache: when the file cache is what's broken
     * (wrong folder owner, full disk), the grouping must still work, or every failure sends an email.
     * If nothing can be remembered at all, stay quiet rather than flood the inbox.
     */
    private static function firstTime(string $key, \DateTimeInterface $until): bool
    {
        foreach (array_unique(['database', config('cache.default')]) as $store) {
            try {
                $cache = Cache::store($store);
                if (! $cache->add($key, true, $until)) {
                    return false;
                }
                $hour = 'alert:count:' . now()->format('YmdH');
                $cache->add($hour, 0, now()->addHours(2));

                return $cache->increment($hour) <= self::MAX_PER_HOUR;
            } catch (Throwable) {
                // try the next store
            }
        }

        return false;
    }

    private static function worthAlerting(Throwable $e): bool
    {
        // Normal "not found / not allowed / invalid form / too many requests" aren't problems.
        foreach ([
            ValidationException::class,
            AuthenticationException::class,
            AuthorizationException::class,
            ModelNotFoundException::class,
            TokenMismatchException::class,
            HttpExceptionInterface::class,
        ] as $ignored) {
            if ($e instanceof $ignored) {
                return $e instanceof HttpExceptionInterface && $e->getStatusCode() >= 500;
            }
        }

        return true;
    }

    private static function send(string $subject, string $text): void
    {
        try {
            $to = array_filter([config('services.alerts.email')])
                ?: User::where('is_admin', true)->pluck('email')->filter()->all();
            foreach ($to as $address) {
                Mail::raw($text, fn ($message) => $message->to($address)->subject($subject));
            }
            if ($hook = config('services.alerts.webhook')) {
                Http::timeout(5)->post($hook, ['text' => $subject . "\n" . $text, 'content' => $subject . "\n" . $text]);
            }
        } catch (Throwable $alertFailed) {
            // Never let an alert cause another error (or a loop); just note it.
            Log::warning('Could not send an alert: ' . $alertFailed->getMessage());
        }
    }
}
