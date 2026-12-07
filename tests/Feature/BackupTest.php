<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

test('nightly backups pack the database and readers’ files, and copy both off the server', function () {
    config(['backup.disk' => 'offsite']);
    config(['filesystems.disks.offsite' => ['driver' => 'local', 'root' => storage_path('framework/testing/offsite')]]);
    File::deleteDirectory(storage_path('framework/testing/offsite'));
    $before = File::glob(storage_path('app/backups/*'));

    $this->artisan('backup:files')->assertSuccessful();

    $new = array_values(array_diff(File::glob(storage_path('app/backups/*')), $before));
    expect($new)->toHaveCount(1)->and(basename($new[0]))->toStartWith('files_');
    expect(Storage::disk('offsite')->files('bookworm-backups'))->toHaveCount(1);

    File::delete($new);
    File::deleteDirectory(storage_path('framework/testing/offsite'));
});

test('database backups are streamed, gzipped and can be encrypted', function () {
    $dir = storage_path('framework/testing/db-backups');
    File::deleteDirectory($dir);
    File::ensureDirectoryExists($dir);
    $database = "{$dir}/source.sqlite";
    $originalConnection = config('database.default');
    $source = new PDO("sqlite:{$database}");
    $source->exec("PRAGMA journal_mode = WAL; CREATE TABLE shelf (title TEXT); INSERT INTO shelf VALUES ('pretend database')");
    $titleIn = function (string $sqlite) use ($dir): string {
        file_put_contents("{$dir}/restored.sqlite", $sqlite);
        $title = (new PDO("sqlite:{$dir}/restored.sqlite"))->query('SELECT title FROM shelf')->fetchColumn();
        unlink("{$dir}/restored.sqlite");

        return $title;
    };
    config([
        'database.connections.backup_source' => ['driver' => 'sqlite', 'database' => $database],
        'database.default' => 'backup_source',
        'backup.path' => "{$dir}/out",
        'backup.disk' => null,
    ]);

    // Plain: gzipped.
    $this->artisan('backup:database')->assertSuccessful();
    $plain = File::glob("{$dir}/out/bookworm_*.sqlite.gz");
    // The snapshot includes rows still waiting in the WAL file, and leaves no temporary copy behind.
    expect($plain)->toHaveCount(1)->and($titleIn(gzdecode(file_get_contents($plain[0]))))->toBe('pretend database')
        ->and(File::glob("{$dir}/out/.snapshot-*"))->toBe([]);

    // With a key: encrypted, and openssl gets the original back.
    config(['backup.encryption_key' => 'correct horse battery staple']);
    $this->travel(2)->seconds();
    $this->artisan('backup:database')->assertSuccessful();
    $encrypted = File::glob("{$dir}/out/bookworm_*.sqlite.gz.enc");
    expect($encrypted)->toHaveCount(1)->and(file_get_contents($encrypted[0]))->not->toContain('pretend');

    $process = new Process(
        ['bash', '-c', 'openssl enc -d -aes-256-cbc -pbkdf2 -pass env:KEY -in "$FILE" | gunzip'],
        null, ['KEY' => 'correct horse battery staple', 'FILE' => $encrypted[0]],
    );
    $process->mustRun();
    expect($titleIn($process->getOutput()))->toBe('pretend database');

    config(['database.default' => $originalConnection]);
    DB::purge('backup_source');
    $source = null;
    File::deleteDirectory($dir);
});
