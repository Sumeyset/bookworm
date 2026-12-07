<?php

namespace App\Console\Commands;

use App\Support\OffsiteBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Saves the database to the backup folder (gzipped, optionally encrypted) and keeps the newest N copies.
 * SQLite is snapshotted with VACUUM INTO (consistent even in WAL mode, while readers write); MySQL/MariaDB and PostgreSQL use their dump tools.
 */
class BackupDatabase extends Command
{
    protected $signature = 'backup:database {--keep=14 : How many backups to keep}';

    protected $description = 'Back up the database (run daily by the scheduler)';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");
        $dir = config('backup.path');
        File::ensureDirectoryExists($dir);
        $stamp = now()->format('Y-m-d_His');

        $file = match ($config['driver']) {
            'sqlite' => is_file($config['database']) ? $this->sqlite($connection, "{$dir}/bookworm_{$stamp}.sqlite") : null,
            'mysql', 'mariadb' => $this->stream(
                'mysqldump --single-transaction --quick -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "$DB_NAME"',
                "{$dir}/bookworm_{$stamp}.sql",
                ['DB_HOST' => $config['host'], 'DB_PORT' => (string) $config['port'], 'DB_USER' => $config['username'], 'DB_NAME' => $config['database'], 'MYSQL_PWD' => (string) $config['password']],
            ),
            'pgsql' => $this->stream(
                'pg_dump -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" "$DB_NAME"',
                "{$dir}/bookworm_{$stamp}.sql",
                ['DB_HOST' => $config['host'], 'DB_PORT' => (string) $config['port'], 'DB_USER' => $config['username'], 'DB_NAME' => $config['database'], 'PGPASSWORD' => (string) $config['password']],
            ),
            default => null,
        };

        if (! $file) {
            $this->error("Backups aren't supported for the {$config['driver']} driver.");

            return self::FAILURE;
        }

        // Keep only the newest backups.
        collect(File::files($dir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'bookworm_')) // only database backups
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->slice((int) $this->option('keep'))
            ->each(fn ($f) => File::delete($f->getPathname()));

        $this->info('Backup saved: ' . basename($file));
        if ($error = OffsiteBackup::push($file, 'bookworm_', (int) $this->option('keep'))) {
            $this->error($error);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Copying the file itself can miss recent writes that still sit in the -wal file,
     * so SQLite writes a consistent snapshot first, and that snapshot is packed.
     */
    private function sqlite(string $connection, string $target): ?string
    {
        $snapshot = dirname($target) . '/.snapshot-' . bin2hex(random_bytes(6)) . '.sqlite';
        try {
            DB::connection($connection)->statement('VACUUM INTO ?', [$snapshot]);

            return $this->stream('cat "$SOURCE"', $target, ['SOURCE' => $snapshot]);
        } catch (\Throwable $e) {
            $this->error('The SQLite snapshot failed: ' . $e->getMessage());

            return null;
        } finally {
            File::delete($snapshot);
        }
    }

    /**
     * Streams the dump straight through gzip (and openssl, when a key is set) into the file,
     * so even a large database never has to fit in PHP's memory.
     */
    private function stream(string $source, string $target, array $env): ?string
    {
        $target .= '.gz';
        $pipeline = "{$source} | gzip -6";
        if ($key = config('backup.encryption_key')) {
            $target .= '.enc';
            $pipeline .= ' | openssl enc -aes-256-cbc -pbkdf2 -salt -pass env:BACKUP_ENCRYPTION_KEY';
            $env['BACKUP_ENCRYPTION_KEY'] = $key;
        }
        $pipeline .= ' > "$TARGET"';

        // bash with pipefail, so a failing dump fails the backup. Values travel as environment
        // variables, never pasted into the command line.
        $process = new Process(['bash', '-o', 'pipefail', '-c', $pipeline], null, $env + ['TARGET' => $target], null, 1800);
        $process->run();
        if (! $process->isSuccessful()) {
            $this->error(trim($process->getErrorOutput()) ?: 'The backup failed.');
            File::delete($target); // never keep a half-written backup

            return null;
        }
        @chmod($target, 0600);

        return $target;
    }
}
