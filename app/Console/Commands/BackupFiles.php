<?php

namespace App\Console\Commands;

use App\Support\OffsiteBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Packs readers' files (PDFs, EPUBs, photos, voice messages, uploaded covers) into
 * storage/app/backups/files_*.tar.gz and keeps the newest N. Pair with backup:database.
 */
class BackupFiles extends Command
{
    protected $signature = 'backup:files {--keep=7 : How many file backups to keep}';

    protected $description = 'Back up uploaded files (run daily by the scheduler)';

    public function handle(): int
    {
        $dir = config('backup.path');
        File::ensureDirectoryExists($dir);
        $target = $dir . '/files_' . now()->format('Y-m-d_His') . '.tar.gz';

        $process = new Process(['tar', '-czf', $target, '-C', storage_path('app'), '--exclude=backups', 'private', 'public'], null, null, null, 1800);
        $process->run();
        if (! $process->isSuccessful() || ! is_file($target)) {
            $this->error('File backup failed: ' . trim($process->getErrorOutput()));
            File::delete($target);

            return self::FAILURE;
        }

        collect(File::glob($dir . '/files_*.tar.gz'))
            ->sortDesc()
            ->slice((int) $this->option('keep'))
            ->each(fn ($old) => File::delete($old));

        $this->info('Files saved: ' . basename($target) . ' (' . round(filesize($target) / 1024 / 1024, 1) . ' MB)');
        if ($error = OffsiteBackup::push($target, 'files_', (int) $this->option('keep'))) {
            $this->error($error);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
