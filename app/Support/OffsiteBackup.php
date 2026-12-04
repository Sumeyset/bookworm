<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Copies a finished backup to off-server storage (any S3-compatible bucket: Cloudflare R2,
 * Backblaze B2, AWS S3…) when BACKUP_DISK is set, so losing the server never loses readers' data.
 */
class OffsiteBackup
{
    public static function enabled(): bool
    {
        return filled(config('backup.disk'));
    }

    /** Upload one local backup file; keep only the newest $keep with the same prefix there. Returns an error, or null. */
    public static function push(string $localPath, string $prefix, int $keep): ?string
    {
        if (! self::enabled()) {
            return null;
        }
        try {
            $disk = Storage::disk(config('backup.disk'));
            $stream = fopen($localPath, 'r');
            $disk->writeStream('bookworm-backups/' . basename($localPath), $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            collect($disk->files('bookworm-backups'))
                ->filter(fn ($path) => str_starts_with(basename($path), $prefix))
                ->sortDesc()
                ->slice($keep)
                ->each(fn ($old) => $disk->delete($old));
        } catch (Throwable $e) {
            report($e);

            return 'Off-server copy failed: ' . $e->getMessage();
        }

        return null;
    }
}
