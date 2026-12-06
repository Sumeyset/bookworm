<?php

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
    file_put_contents($database, 'SQLite format 3 pretend database');
    config([
        'database.connections.backup_source' => ['driver' => 'sqlite', 'database' => $database],
        'database.default' => 'backup_source',
        'backup.path' => "{$dir}/out",
        'backup.disk' => null,
    ]);

    // Plain: gzipped.
    $this->artisan('backup:database')->assertSuccessful();
    $plain = File::glob("{$dir}/out/bookworm_*.sqlite.gz");
    expect($plain)->toHaveCount(1)->and(gzdecode(file_get_contents($plain[0])))->toBe('SQLite format 3 pretend database');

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
    expect($process->getOutput())->toBe('SQLite format 3 pretend database');

    config(['database.default' => $originalConnection]);
    File::deleteDirectory($dir);
});
